<?php

declare(strict_types=1);

namespace App\Helpers;

use App\Core\Config;
use DomainException;
use FTP\Connection;
use RuntimeException;

class FtpCliente
{
    private ?Connection $conn = null;
    private string $host;
    private int $puerto;
    private string $usuario;
    private string $clave;
    private string $raiz;
    private bool $pasivo;
    private bool $tls;

    private const EXTENSIONES_PERMITIDAS = [
        'pdf', 'jpg', 'jpeg', 'png', 'webp',
        'xlsx', 'xls', 'csv', 'txt',
        'doc', 'docx', 'zip',
    ];

    private const TAMANO_MAXIMO_BYTES = 15728640; // 15 MB

    public function __construct()
    {
        $entorno = Config::get('APP_ENV', '');
        if (!in_array($entorno, ['desarrollo', 'produccion'], true)) {
            throw new RuntimeException('APP_ENV debe ser desarrollo o produccion');
        }

        $this->host = trim(Config::get('FTP_HOST', '127.0.0.1'));
        $this->puerto = (int) Config::get('FTP_PORT', '21');
        $this->usuario = trim(Config::get('FTP_USER', 'sisinv'));
        $this->clave = Config::get('FTP_PASS', '');
        $raizConfigurada = Config::get('FTP_ROOT', '/');
        if (!is_string($raizConfigurada) || trim($raizConfigurada) === '') {
            throw new RuntimeException('FTP_ROOT debe contener una raíz remota configurada');
        }
        $this->raiz = $this->normalizarRuta($raizConfigurada, true);
        $this->pasivo = strtolower(trim(Config::get('FTP_PASIVO', 'true'))) !== 'false';
        $tls = strtolower(trim(Config::get('FTP_TLS', 'false')));
        if (!in_array($tls, ['true', 'false'], true)) {
            throw new RuntimeException('FTP_TLS debe ser true o false');
        }
        $this->tls = $tls === 'true';
        if ($entorno === 'produccion' && !$this->tls) {
            throw new RuntimeException('La configuración de producción requiere FTPS con FTP_TLS=true');
        }
    }

    public function __destruct()
    {
        $this->cerrar();
    }

    public function conectar(): void
    {
        if ($this->conn !== null) {
            return;
        }

        if (!function_exists('ftp_connect')) {
            throw new RuntimeException('La extensión PHP ext-ftp no está habilitada en php.ini');
        }

        if ($this->tls && !function_exists('ftp_ssl_connect')) {
            throw new RuntimeException('La extensión PHP ext-ftp no admite FTPS en esta instalación');
        }

        $conn = $this->tls
            ? @ftp_ssl_connect($this->host, $this->puerto, 8)
            : @ftp_connect($this->host, $this->puerto, 8);
        if ($conn === false) {
            throw new RuntimeException(
                "No se pudo conectar con el servidor FTP en {$this->host}:{$this->puerto}. Verifica que el servicio esté activo y que el transporte esté configurado."
            );
        }

        if (!@ftp_login($conn, $this->usuario, $this->clave)) {
            @ftp_close($conn);
            throw new RuntimeException(
                'El servidor FTP rechazó la autenticación; revisa la configuración local.'
            );
        }

        @ftp_pasv($conn, $this->pasivo);
        $this->conn = $conn;
    }

    public function cerrar(): void
    {
        if ($this->conn !== null) {
            @ftp_close($this->conn);
            $this->conn = null;
        }
    }

    public function probarConexion(): array
    {
        $this->conectar();
        $pwd = @ftp_pwd($this->conn);

        return [
            'conectado' => true,
            'host' => $this->host,
            'puerto' => $this->puerto,
            'usuario' => $this->usuario,
            'pasivo' => $this->pasivo,
            'directorioactual' => $pwd !== false ? $pwd : '/',
        ];
    }

    public function listar(string $rutaRelativa = '', bool $crearSiNoExiste = false): array
    {
        $rutaLimpia = $this->normalizarRuta($rutaRelativa);
        $rutaRemota = $this->resolverRutaRemota($rutaLimpia);
        $this->conectar();

        if ($crearSiNoExiste && $rutaLimpia !== '') {
            $this->asegurarDirectorio($rutaLimpia);
        }

        if (!@ftp_chdir($this->conn, $rutaRemota)) {
            throw new DomainException("La carpeta '{$rutaLimpia}' no existe en el servidor FTP");
        }

        $lineas = @ftp_rawlist($this->conn, '.');
        $elementos = [];

        if (is_array($lineas) && count($lineas) > 0) {
            foreach ($lineas as $linea) {
                $parsed = $this->parsearLineaRawlist((string) $linea, $rutaLimpia);
                if ($parsed !== null) {
                    $elementos[] = $parsed;
                }
            }
        } else {
            $nombres = @ftp_nlist($this->conn, '.');
            if (is_array($nombres)) {
                foreach ($nombres as $nombreBruto) {
                    $nombre = basename(str_replace('\\', '/', (string) $nombreBruto));
                    if ($nombre === '' || $nombre === '.' || $nombre === '..') {
                        continue;
                    }
                    $rutaItem = $rutaLimpia !== '' ? "{$rutaLimpia}/{$nombre}" : $nombre;
                    $tamano = @ftp_size($this->conn, $nombre);
                    $esCarpeta = ($tamano === -1);
                    $mod = @ftp_mdtm($this->conn, $nombre);

                    $elementos[] = [
                        'nombre' => $nombre,
                        'ruta' => $rutaItem,
                        'tipo' => $esCarpeta ? 'carpeta' : 'archivo',
                        'tamano' => $esCarpeta ? 0 : max(0, $tamano),
                        'tamanotxt' => $esCarpeta ? '—' : $this->formatearBytes(max(0, $tamano)),
                        'modificado' => $mod > 0 ? date('Y-m-d H:i', $mod) : '—',
                        'extension' => $esCarpeta ? '' : strtolower(pathinfo($nombre, PATHINFO_EXTENSION)),
                    ];
                }
            }
        }

        usort($elementos, static function (array $a, array $b): int {
            if ($a['tipo'] !== $b['tipo']) {
                return $a['tipo'] === 'carpeta' ? -1 : 1;
            }
            return strcasecmp($a['nombre'], $b['nombre']);
        });

        return [
            'ruta' => $rutaLimpia,
            'elementos' => $elementos,
        ];
    }

    public function crearCarpeta(string $rutaPadre, string $nombreCarpeta): string
    {
        $padreLimpio = $this->normalizarRuta($rutaPadre);
        $nombreLimpio = $this->sanitizarNombre($nombreCarpeta);

        if ($nombreLimpio === '') {
            throw new DomainException('Debes indicar un nombre válido para la carpeta');
        }

        $rutaNueva = $padreLimpio !== '' ? "{$padreLimpio}/{$nombreLimpio}" : $nombreLimpio;
        $remota = $this->resolverRutaRemota($rutaNueva);
        $this->conectar();

        if (@ftp_chdir($this->conn, $remota)) {
            throw new DomainException("Ya existe una carpeta llamada '{$nombreLimpio}' en esta ubicación");
        }

        if (!@ftp_mkdir($this->conn, $remota)) {
            throw new RuntimeException("No se pudo crear la carpeta '{$nombreLimpio}' en el servidor FTP");
        }

        return $rutaNueva;
    }

    public function subirArchivo(string $rutaDestino, string $archivoTemporal, string $nombreOriginal): array
    {
        self::validarArchivo($archivoTemporal, $nombreOriginal);
        $tamano = (int) filesize($archivoTemporal);

        $nombreLimpio = self::sanitizarNombre($nombreOriginal);

        $ext = strtolower(pathinfo($nombreLimpio, PATHINFO_EXTENSION));

        $carpetaLimpia = $this->normalizarRuta($rutaDestino);
        if ($carpetaLimpia !== '') {
            $this->asegurarDirectorio($carpetaLimpia);
        }

        $rutaArchivo = $carpetaLimpia !== '' ? "{$carpetaLimpia}/{$nombreLimpio}" : $nombreLimpio;
        $remota = $this->resolverRutaRemota($rutaArchivo);
        $this->conectar();

        if (!@ftp_put($this->conn, $remota, $archivoTemporal, FTP_BINARY)) {
            throw new RuntimeException("Error al transferir '{$nombreLimpio}' hacia FileZilla Server");
        }

        return [
            'nombre' => $nombreLimpio,
            'ruta' => $rutaArchivo,
            'tamano' => $tamano,
        ];
    }

    public function obtenerContenidoArchivo(string $rutaArchivo): array
    {
        $rutaLimpia = $this->normalizarRuta($rutaArchivo);
        if ($rutaLimpia === '') {
            throw new DomainException('Ruta de archivo inválida');
        }

        $remota = $this->resolverRutaRemota($rutaLimpia);
        $this->conectar();
        $stream = fopen('php://temp', 'r+');
        if ($stream === false) {
            throw new RuntimeException('No se pudo abrir flujo temporal para la descarga');
        }

        if (!@ftp_fget($this->conn, $stream, $remota, FTP_BINARY)) {
            fclose($stream);
            throw new DomainException('No se pudo descargar el archivo o no existe en el servidor FTP');
        }

        rewind($stream);
        $contenido = stream_get_contents($stream);
        fclose($stream);

        $nombre = basename($rutaLimpia);
        $ext = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));

        return [
            'nombre' => $nombre,
            'mime' => $this->obtenerMimePorExtension($ext),
            'contenido' => $contenido !== false ? $contenido : '',
        ];
    }

    public function renombrar(string $rutaActual, string $nuevoNombre): string
    {
        $actualLimpia = $this->normalizarRuta($rutaActual);
        if ($actualLimpia === '') {
            throw new DomainException('Elemento a renombrar inválido');
        }

        $nombreLimpio = $this->sanitizarNombre($nuevoNombre);
        if ($nombreLimpio === '') {
            throw new DomainException('El nuevo nombre no es válido');
        }

        $dirPadre = dirname($actualLimpia);
        $nuevaRuta = ($dirPadre === '.' || $dirPadre === '')
            ? $nombreLimpio
            : "{$dirPadre}/{$nombreLimpio}";

        $remotaActual = $this->resolverRutaRemota($actualLimpia);
        $remotaNueva = $this->resolverRutaRemota($nuevaRuta);
        $this->conectar();

        if (!@ftp_rename($this->conn, $remotaActual, $remotaNueva)) {
            throw new DomainException('No se pudo renombrar el elemento (verifica que el destino no exista)');
        }

        return $nuevaRuta;
    }

    public function eliminar(string $ruta, string $tipo): void
    {
        $rutaLimpia = $this->normalizarRuta($ruta);
        if ($rutaLimpia === '') {
            throw new DomainException('No se puede eliminar el directorio raíz');
        }

        $remota = $this->resolverRutaRemota($rutaLimpia);
        $this->conectar();

        if ($tipo === 'carpeta') {
            if (!@ftp_rmdir($this->conn, $remota)) {
                throw new DomainException('No se pudo eliminar la carpeta. Asegúrate de que esté vacía.');
            }
            return;
        }

        if (!@ftp_delete($this->conn, $remota)) {
            throw new DomainException('No se pudo eliminar el archivo en el servidor FTP');
        }
    }

    private function asegurarDirectorio(string $rutaRelativa): void
    {
        $segmentos = array_filter(explode('/', $rutaRelativa), static fn(string $s): bool => $s !== '');
        $acumulada = '';

        foreach ($segmentos as $seg) {
            $acumulada = $acumulada !== '' ? "{$acumulada}/{$seg}" : $seg;
            $remota = $this->resolverRutaRemota($acumulada);
            if (!@ftp_chdir($this->conn, $remota)) {
                @ftp_mkdir($this->conn, $remota);
            }
        }
    }

    private function normalizarRuta(string $ruta, bool $esConfiguracion = false): string
    {
        $limpia = trim($ruta);
        if (str_contains($limpia, "\0")) {
            throw new DomainException('Ruta no permitida por seguridad');
        }
        if (!$esConfiguracion && preg_match('/^(?:[\/\\\\]|[A-Za-z]:)/', $limpia)) {
            throw new DomainException('Las rutas FTP deben ser relativas a FTP_ROOT');
        }
        $limpia = str_replace('\\', '/', $limpia);
        $partes = explode('/', $limpia);
        $seguras = [];

        foreach ($partes as $parte) {
            $parte = trim($parte);
            if ($parte === '' || $parte === '.') {
                continue;
            }
            if ($parte === '..') {
                throw new DomainException('Ruta no permitida por seguridad');
            }
            $seguras[] = $parte;
        }

        return implode('/', $seguras);
    }

    private function resolverRutaRemota(string $rutaRelativa): string
    {
        if ($this->raiz === '') {
            return $rutaRelativa === '' ? '/' : '/' . $rutaRelativa;
        }
        return $rutaRelativa === ''
            ? '/' . $this->raiz
            : '/' . $this->raiz . '/' . $rutaRelativa;
    }

    public static function validarArchivo(string $archivoTemporal, string $nombreOriginal): void
    {
        if (!is_uploaded_file($archivoTemporal) && !is_file($archivoTemporal)) {
            throw new DomainException('No se recibió un archivo válido para subir');
        }

        $tamano = filesize($archivoTemporal);
        if ($tamano === false || $tamano <= 0) {
            throw new DomainException('El archivo está vacío o no se pudo leer');
        }
        if ($tamano > self::TAMANO_MAXIMO_BYTES) {
            throw new DomainException('El archivo excede el límite permitido de 15 MB');
        }

        $nombre = self::sanitizarNombre($nombreOriginal);
        $extension = strtolower(pathinfo($nombre, PATHINFO_EXTENSION));
        if ($extension === '' || !in_array($extension, self::EXTENSIONES_PERMITIDAS, true)) {
            throw new DomainException(
                'Extensión no permitida. Usa: ' . implode(', ', self::EXTENSIONES_PERMITIDAS)
            );
        }
        self::validarMimeArchivo($archivoTemporal, $extension);
    }

    private static function sanitizarNombre(string $nombre): string
    {
        if (!Entrada::nombreFtpValido($nombre)) {
            throw new DomainException('El nombre debe tener de 1 a 120 caracteres válidos y no puede ser un nombre reservado de Windows');
        }
        return $nombre;
    }

    private static function validarMimeArchivo(string $archivo, string $extension): void
    {
        if (!function_exists('finfo_open')) {
            throw new RuntimeException('La extensión PHP fileinfo no está habilitada');
        }

        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        if ($finfo === false) {
            throw new RuntimeException('No se pudo iniciar la verificación MIME del archivo');
        }
        $mime = finfo_file($finfo, $archivo);
        finfo_close($finfo);
        if (!is_string($mime)) {
            throw new DomainException('No se pudo determinar el tipo real del archivo');
        }

        $permitidos = match ($extension) {
            'pdf' => ['application/pdf'],
            'jpg', 'jpeg' => ['image/jpeg'],
            'png' => ['image/png'],
            'webp' => ['image/webp'],
            'xlsx' => ['application/vnd.openxmlformats-officedocument.spreadsheetml.sheet', 'application/zip', 'application/x-zip', 'application/x-zip-compressed'],
            'xls' => ['application/vnd.ms-excel', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
            'csv' => ['text/plain', 'text/csv', 'application/csv'],
            'txt' => ['text/plain'],
            'doc' => ['application/msword', 'application/x-ole-storage', 'application/CDFV2', 'application/octet-stream'],
            'docx' => ['application/vnd.openxmlformats-officedocument.wordprocessingml.document', 'application/zip', 'application/x-zip', 'application/x-zip-compressed'],
            'zip' => ['application/zip', 'application/x-zip', 'application/x-zip-compressed'],
            default => [],
        };
        if (!in_array(strtolower($mime), array_map('strtolower', $permitidos), true)) {
            throw new DomainException("El tipo real del archivo ({$mime}) no corresponde con la extensión .{$extension}");
        }
    }

    private function parsearLineaRawlist(string $linea, string $rutaBase): ?array
    {
        $linea = trim($linea);
        if ($linea === '' || str_starts_with($linea, 'total ')) {
            return null;
        }

        $esCarpeta = false;
        $tamano = 0;
        $fecha = '—';
        $nombre = '';

        // Formato Unix: drwxr-xr-x 1 ftp ftp 0 Nov 26 11:20 nombre
        if (preg_match('/^([d\-l])[rwxstST\-]{9}\s+\d+\s+\S+\s+\S+\s+(\d+)\s+([A-Za-z]{3}\s+\d+\s+[\d:]+)\s+(.+)$/', $linea, $m)) {
            $esCarpeta = ($m[1] === 'd');
            $tamano = $esCarpeta ? 0 : (int) $m[2];
            $fecha = trim($m[3]);
            $nombre = trim($m[4]);
        } elseif (preg_match('/^(\d{2}-\d{2}-\d{2,4}\s+\d{2}:\d{2}[AP]M)\s+(<DIR>|\d+)\s+(.+)$/i', $linea, $m)) {
            // Formato DOS / FileZilla Server Windows: 11-26-26 11:20AM <DIR> nombre
            $fecha = trim($m[1]);
            $esCarpeta = strtoupper($m[2]) === '<DIR>';
            $tamano = $esCarpeta ? 0 : (int) $m[2];
            $nombre = trim($m[3]);
        } else {
            return null;
        }

        if ($nombre === '' || $nombre === '.' || $nombre === '..') {
            return null;
        }

        $rutaItem = $rutaBase !== '' ? "{$rutaBase}/{$nombre}" : $nombre;

        return [
            'nombre' => $nombre,
            'ruta' => $rutaItem,
            'tipo' => $esCarpeta ? 'carpeta' : 'archivo',
            'tamano' => $tamano,
            'tamanotxt' => $esCarpeta ? '—' : $this->formatearBytes($tamano),
            'modificado' => $fecha,
            'extension' => $esCarpeta ? '' : strtolower(pathinfo($nombre, PATHINFO_EXTENSION)),
        ];
    }

    private function formatearBytes(int $bytes): string
    {
        if ($bytes < 1024) {
            return "{$bytes} B";
        }
        if ($bytes < 1048576) {
            return number_format($bytes / 1024, 1) . ' KB';
        }
        return number_format($bytes / 1048576, 2) . ' MB';
    }

    private function obtenerMimePorExtension(string $ext): string
    {
        return match ($ext) {
            'pdf' => 'application/pdf',
            'jpg', 'jpeg' => 'image/jpeg',
            'png' => 'image/png',
            'webp' => 'image/webp',
            'xlsx' => 'application/vnd.openxmlformats-officedocument.spreadsheetml.sheet',
            'xls' => 'application/vnd.ms-excel',
            'csv' => 'text/csv; charset=utf-8',
            'txt' => 'text/plain; charset=utf-8',
            'doc' => 'application/msword',
            'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
            'zip' => 'application/zip',
            default => 'application/octet-stream',
        };
    }
}