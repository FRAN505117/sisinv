<?php

declare(strict_types=1);

namespace App\Controllers;

use App\Dao\ReporteDAO;
use App\Helpers\Respuesta;
use App\Helpers\Sesion;
use Dompdf\Dompdf;
use Dompdf\Options;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Spreadsheet;
use PhpOffice\PhpSpreadsheet\Style\Alignment;
use PhpOffice\PhpSpreadsheet\Style\Border;
use PhpOffice\PhpSpreadsheet\Style\Fill;
use PhpOffice\PhpSpreadsheet\Writer\Xlsx;

class ReportesController
{
    public function dashboard(): void
    {
        $dao = new ReporteDAO();
        Respuesta::ok($dao->obtenerDashboard());
    }

    public function datos(): void
    {
        $tipo = trim((string) ($_GET['tipo'] ?? 'existencias'));
        $idAlmacen = isset($_GET['idalmacen']) && $_GET['idalmacen'] !== '' ? (int) $_GET['idalmacen'] : null;
        $idCategoria = isset($_GET['idcategoria']) && $_GET['idcategoria'] !== '' ? (int) $_GET['idcategoria'] : null;
        $tipoMov = trim((string) ($_GET['tipomov'] ?? ''));
        $desde = trim((string) ($_GET['desde'] ?? ''));
        $hasta = trim((string) ($_GET['hasta'] ?? ''));
        $soloBajo = (string) ($_GET['solobajo'] ?? '') === '1';

        $dao = new ReporteDAO();

        if ($tipo === 'movimientos') {
            $res = $dao->reporteMovimientos($tipoMov, $idAlmacen, $desde, $hasta);
            Respuesta::ok(['tipo' => 'movimientos', ...$res]);
        }

        if ($tipo === 'bajostock') {
            $res = $dao->reporteBajoStock($idAlmacen, $idCategoria);
            Respuesta::ok(['tipo' => 'bajostock', ...$res]);
        }

        $res = $dao->reporteExistencias($idAlmacen, $idCategoria, $soloBajo);
        Respuesta::ok(['tipo' => 'existencias', ...$res]);
    }

    public function exportar(): void
    {
        $formato = strtolower(trim((string) ($_GET['formato'] ?? 'pdf')));
        if (!in_array($formato, ['pdf', 'xlsx'], true)) {
            Respuesta::error('Formato de exportación inválido (usa pdf o xlsx)', 422);
        }

        $tipo = trim((string) ($_GET['tipo'] ?? 'existencias'));
        $idAlmacen = isset($_GET['idalmacen']) && $_GET['idalmacen'] !== '' ? (int) $_GET['idalmacen'] : null;
        $idCategoria = isset($_GET['idcategoria']) && $_GET['idcategoria'] !== '' ? (int) $_GET['idcategoria'] : null;
        $tipoMov = trim((string) ($_GET['tipomov'] ?? ''));
        $desde = trim((string) ($_GET['desde'] ?? ''));
        $hasta = trim((string) ($_GET['hasta'] ?? ''));
        $soloBajo = (string) ($_GET['solobajo'] ?? '') === '1';

        $usuarioActual = Sesion::usuarioActual();
        $generadoPor = $usuarioActual ? "{$usuarioActual['nombre']} ({$usuarioActual['usuario']})" : 'Sistema';
        $fechaEmision = date('Y-m-d H:i');

        $dao = new ReporteDAO();

        if ($tipo === 'movimientos') {
            $datos = $dao->reporteMovimientos($tipoMov, $idAlmacen, $desde, $hasta);
            $estructura = $this->armarTablaMovimientos($datos, $tipoMov, $desde, $hasta);
            $slug = 'movimientos';
        } elseif ($tipo === 'bajostock') {
            $datos = $dao->reporteBajoStock($idAlmacen, $idCategoria);
            $estructura = $this->armarTablaBajoStock($datos);
            $slug = 'reabastecimiento';
        } else {
            $datos = $dao->reporteExistencias($idAlmacen, $idCategoria, $soloBajo);
            $estructura = $this->armarTablaExistencias($datos, $soloBajo);
            $slug = 'existencias';
        }

        $nombreArchivo = "sisinv_{$slug}_" . date('Ymd_His') . ".{$formato}";

        if ($formato === 'pdf') {
            $this->enviarPdf($estructura, $generadoPor, $fechaEmision, $nombreArchivo);
        }

        $this->enviarExcel($estructura, $generadoPor, $fechaEmision, $nombreArchivo);
    }

    private function armarTablaExistencias(array $datos, bool $soloBajo): array
    {
        $encabezados = [
            'Código',
            'Producto',
            'Categoría',
            'Almacén',
            'Unidad',
            'Existencia',
            'Mínimo',
            'Estado',
            'Costo Unit.',
            'Precio Unit.',
            'Valor Costo',
            'Valor Venta',
        ];
        $alineacion = ['L', 'L', 'L', 'L', 'L', 'R', 'R', 'C', 'R', 'R', 'R', 'R'];
        $tiposCol = ['T', 'T', 'T', 'T', 'T', 'N', 'N', 'T', 'M', 'M', 'M', 'M'];

        $filas = [];
        foreach ($datos['filas'] as $f) {
            $filas[] = [
                $f['codigobarras'] ?: '—',
                $f['producto'],
                $f['categoria'],
                $f['almacen'],
                $f['unidadmedida'] ?: 'Unid.',
                $f['cantidad'],
                $f['stockminimo'],
                $f['estado'],
                $f['costo'],
                $f['precio'],
                $f['valorcosto'],
                $f['valorventa'],
            ];
        }

        $tot = $datos['totales'];
        $filaTotal = [
            '',
            "TOTAL ({$tot['registros']} registros)",
            '',
            '',
            '',
            $tot['unidades'],
            '',
            "{$tot['bajominimo']} bajo mín.",
            '',
            '',
            $tot['valorcosto'],
            $tot['valorventa'],
        ];

        return [
            'titulo' => 'Reporte de Inventario Valorizado',
            'subtitulo' => $soloBajo ? 'Filtro: Solo artículos bajo stock mínimo' : 'Existencias activas por almacén',
            'encabezados' => $encabezados,
            'alineacion' => $alineacion,
            'tipos' => $tiposCol,
            'filas' => $filas,
            'total' => $filaTotal,
        ];
    }

    private function armarTablaMovimientos(array $datos, string $tipoMov, string $desde, string $hasta): array
    {
        $encabezados = [
            'Folio',
            'Fecha',
            'Tipo',
            'Origen',
            'Destino',
            'Proveedor',
            'Motivo',
            'Líneas',
            'Unidades',
            'Importe Costo',
            'Usuario',
        ];
        $alineacion = ['C', 'L', 'C', 'L', 'L', 'L', 'L', 'R', 'R', 'R', 'L'];
        $tiposCol = ['T', 'T', 'T', 'T', 'T', 'T', 'T', 'I', 'N', 'M', 'T'];

        $filas = [];
        foreach ($datos['filas'] as $f) {
            $filas[] = [
                '#' . $f['idmovimiento'],
                $f['fecha'],
                ucfirst((string) $f['tipo']),
                $f['almacenorigen'] ?: '—',
                $f['almacendestino'] ?: '—',
                $f['proveedor'] ?: '—',
                $f['motivo'] ?: '—',
                $f['totallineas'],
                $f['totalunidades'],
                $f['totalcosto'],
                $f['username'],
            ];
        }

        $tot = $datos['totales'];
        $filaTotal = [
            '',
            "TOTAL ({$tot['registros']} mov.)",
            '',
            '',
            '',
            '',
            '',
            '',
            $tot['unidades'],
            $tot['valorcosto'],
            '',
        ];

        $detallesFiltro = [];
        if ($tipoMov !== '') {
            $detallesFiltro[] = "Tipo: {$tipoMov}";
        }
        if ($desde !== '') {
            $detallesFiltro[] = "Desde: {$desde}";
        }
        if ($hasta !== '') {
            $detallesFiltro[] = "Hasta: {$hasta}";
        }

        return [
            'titulo' => 'Reporte de Movimientos de Inventario',
            'subtitulo' => count($detallesFiltro) > 0 ? implode(' · ', $detallesFiltro) : 'Todos los movimientos registrados',
            'encabezados' => $encabezados,
            'alineacion' => $alineacion,
            'tipos' => $tiposCol,
            'filas' => $filas,
            'total' => $filaTotal,
        ];
    }

    private function armarTablaBajoStock(array $datos): array
    {
        $encabezados = [
            'Código',
            'Producto',
            'Categoría',
            'Proveedor',
            'Almacén',
            'Existencia',
            'Mínimo',
            'Máximo',
            'Faltante mín.',
            'Sugerido pedir',
            'Costo Unit.',
            'Inversión Est.',
        ];
        $alineacion = ['L', 'L', 'L', 'L', 'L', 'R', 'R', 'R', 'R', 'R', 'R', 'R'];
        $tiposCol = ['T', 'T', 'T', 'T', 'T', 'N', 'N', 'N', 'N', 'N', 'M', 'M'];

        $filas = [];
        foreach ($datos['filas'] as $f) {
            $filas[] = [
                $f['codigobarras'] ?: '—',
                $f['producto'],
                $f['categoria'],
                $f['proveedor'] ?: 'Sin asignar',
                $f['almacen'],
                $f['cantidad'],
                $f['stockminimo'],
                $f['stockmaximo'],
                $f['faltante'],
                $f['sugerido'],
                $f['costo'],
                $f['inversion'],
            ];
        }

        $tot = $datos['totales'];
        $filaTotal = [
            '',
            "TOTAL ({$tot['registros']} alertas)",
            '',
            '',
            '',
            '',
            '',
            '',
            $tot['faltante'],
            $tot['sugerido'],
            '',
            $tot['inversion'],
        ];

        return [
            'titulo' => 'Reporte de Alertas de Reabastecimiento',
            'subtitulo' => 'Artículos activos por debajo de su stock mínimo por almacén',
            'encabezados' => $encabezados,
            'alineacion' => $alineacion,
            'tipos' => $tiposCol,
            'filas' => $filas,
            'total' => $filaTotal,
        ];
    }

    private function enviarPdf(array $est, string $generadoPor, string $fechaEmision, string $nombreArchivo): void
    {
        $esc = static fn(string $v): string => htmlspecialchars($v, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');

        $ths = '';
        foreach ($est['encabezados'] as $idx => $col) {
            $align = match ($est['alineacion'][$idx]) {
                'R' => 'right',
                'C' => 'center',
                default => 'left',
            };
            $ths .= "<th style=\"text-align:{$align};\">{$esc((string) $col)}</th>";
        }

        $trs = '';
        if (count($est['filas']) === 0) {
            $colspan = count($est['encabezados']);
            $trs = "<tr><td colspan=\"{$colspan}\" style=\"text-align:center;padding:12px;color:#666;\">Sin registros para los filtros seleccionados.</td></tr>";
        } else {
            foreach ($est['filas'] as $fila) {
                $trs .= '<tr>';
                foreach ($fila as $idx => $valor) {
                    $align = match ($est['alineacion'][$idx]) {
                        'R' => 'right',
                        'C' => 'center',
                        default => 'left',
                    };
                    $formateado = $this->formatearCeldaTexto($valor, $est['tipos'][$idx]);
                    $trs .= "<td style=\"text-align:{$align};\">{$esc($formateado)}</td>";
                }
                $trs .= '</tr>';
            }
        }

        $tfoot = '<tr>';
        foreach ($est['total'] as $idx => $valor) {
            $align = match ($est['alineacion'][$idx]) {
                'R' => 'right',
                'C' => 'center',
                default => 'left',
            };
            $formateado = $valor === '' ? '' : $this->formatearCeldaTexto($valor, $est['tipos'][$idx]);
            $tfoot .= "<th style=\"text-align:{$align};\">{$esc($formateado)}</th>";
        }
        $tfoot .= '</tr>';

        $html = <<<HTML
<!DOCTYPE html>
<html lang="es">
<head>
<meta charset="UTF-8">
<style>
  @page { margin: 14mm 12mm; }
  body { font-family: "DejaVu Sans", sans-serif; font-size: 8.5px; color: #1f2937; }
  .header { border-bottom: 2px solid #1e293b; padding-bottom: 8px; margin-bottom: 10px; }
  .brand { font-size: 13px; font-weight: bold; color: #0f172a; }
  .title { font-size: 11px; font-weight: bold; margin-top: 2px; color: #1e293b; }
  .meta { font-size: 8px; color: #475569; margin-top: 4px; }
  table { width: 100%; border-collapse: collapse; margin-top: 6px; }
  thead th { background-color: #1e293b; color: #ffffff; padding: 5px 4px; font-size: 8px; border: 1px solid #1e293b; }
  tbody td { padding: 4px; border: 1px solid #cbd5e1; }
  tbody tr:nth-child(even) { background-color: #f8fafc; }
  tfoot th { background-color: #e2e8f0; color: #0f172a; padding: 5px 4px; border: 1px solid #94a3b8; font-weight: bold; }
  .footer { margin-top: 10px; font-size: 7.5px; color: #64748b; text-align: right; }
</style>
</head>
<body>
  <div class="header">
    <div class="brand">SisInv — Sistema de Control de Inventario (Abarrotes y Papelería)</div>
    <div class="title">{$esc($est['titulo'])}</div>
    <div class="meta">
      {$esc($est['subtitulo'])}  |  Emitido: {$esc($fechaEmision)}  |  Generado por: {$esc($generadoPor)}
    </div>
  </div>
  <table>
    <thead><tr>{$ths}</tr></thead>
    <tbody>{$trs}</tbody>
    <tfoot>{$tfoot}</tfoot>
  </table>
  <div class="footer">Documento generado automáticamente por SisInv · {$esc($fechaEmision)}</div>
</body>
</html>
HTML;

        $options = new Options();
        $options->set('isRemoteEnabled', false);
        $options->set('defaultFont', 'DejaVu Sans');

        $dompdf = new Dompdf($options);
        $dompdf->loadHtml($html, 'UTF-8');
        $dompdf->setPaper('letter', 'landscape');
        $dompdf->render();

        $salida = $dompdf->output();

        header('Content-Type: application/pdf');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($salida));
        header('Cache-Control: no-store');

        echo $salida;
        exit;
    }

    private function enviarExcel(array $est, string $generadoPor, string $fechaEmision, string $nombreArchivo): void
    {
        $spreadsheet = new Spreadsheet();
        $sheet = $spreadsheet->getActiveSheet();
        $sheet->setTitle('Reporte SisInv');

        $numCols = count($est['encabezados']);
        $ultimaCol = Coordinate::stringFromColumnIndex($numCols);

        // Encabezado institucional
        $sheet->setCellValue('A1', "SisInv — {$est['titulo']}");
        $sheet->mergeCells("A1:{$ultimaCol}1");
        $sheet->getStyle('A1')->getFont()->setBold(true)->setSize(13);

        $sheet->setCellValue('A2', "{$est['subtitulo']} | Emitido: {$fechaEmision} | Por: {$generadoPor}");
        $sheet->mergeCells("A2:{$ultimaCol}2");
        $sheet->getStyle('A2')->getFont()->setSize(9)->getColor()->setARGB('FF475569');

        // Encabezados de tabla (fila 4)
        $filaHeader = 4;
        foreach ($est['encabezados'] as $idx => $tituloCol) {
            $colLetra = Coordinate::stringFromColumnIndex($idx + 1);
            $sheet->setCellValue("{$colLetra}{$filaHeader}", $tituloCol);
        }

        $rangoHeader = "A{$filaHeader}:{$ultimaCol}{$filaHeader}";
        $sheet->getStyle($rangoHeader)->applyFromArray([
            'font' => ['bold' => true, 'color' => ['argb' => 'FFFFFFFF']],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FF1E293B'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF1E293B']],
            ],
        ]);

        // Filas de datos
        $filaActual = 5;
        foreach ($est['filas'] as $filaDatos) {
            foreach ($filaDatos as $idx => $valor) {
                $colLetra = Coordinate::stringFromColumnIndex($idx + 1);
                $celda = "{$colLetra}{$filaActual}";
                $tipoCol = $est['tipos'][$idx];

                if (in_array($tipoCol, ['N', 'M', 'I'], true) && is_numeric($valor)) {
                    $sheet->setCellValue($celda, (float) $valor);
                    $formatoNum = match ($tipoCol) {
                        'M' => '$#,##0.00',
                        'I' => '#,##0',
                        default => '#,##0.###',
                    };
                    $sheet->getStyle($celda)->getNumberFormat()->setFormatCode($formatoNum);
                } else {
                    $sheet->setCellValue($celda, (string) $valor);
                }

                $alineacion = match ($est['alineacion'][$idx]) {
                    'R' => Alignment::HORIZONTAL_RIGHT,
                    'C' => Alignment::HORIZONTAL_CENTER,
                    default => Alignment::HORIZONTAL_LEFT,
                };
                $sheet->getStyle($celda)->getAlignment()->setHorizontal($alineacion);
            }
            $filaActual++;
        }

        // Fila de totales
        foreach ($est['total'] as $idx => $valor) {
            $colLetra = Coordinate::stringFromColumnIndex($idx + 1);
            $celda = "{$colLetra}{$filaActual}";
            $tipoCol = $est['tipos'][$idx];

            if ($valor !== '' && in_array($tipoCol, ['N', 'M', 'I'], true) && is_numeric($valor)) {
                $sheet->setCellValue($celda, (float) $valor);
                $formatoNum = match ($tipoCol) {
                    'M' => '$#,##0.00',
                    'I' => '#,##0',
                    default => '#,##0.###',
                };
                $sheet->getStyle($celda)->getNumberFormat()->setFormatCode($formatoNum);
            } else {
                $sheet->setCellValue($celda, (string) $valor);
            }
        }

        $rangoTotal = "A{$filaActual}:{$ultimaCol}{$filaActual}";
        $sheet->getStyle($rangoTotal)->applyFromArray([
            'font' => ['bold' => true],
            'fill' => [
                'fillType' => Fill::FILL_SOLID,
                'startColor' => ['argb' => 'FFE2E8F0'],
            ],
            'borders' => [
                'allBorders' => ['borderStyle' => Border::BORDER_THIN, 'color' => ['argb' => 'FF94A3B8']],
            ],
        ]);

        if ($filaActual > 5) {
            $rangoCuerpo = 'A5:' . $ultimaCol . ($filaActual - 1);
            $sheet->getStyle($rangoCuerpo)->getBorders()->getAllBorders()
                ->setBorderStyle(Border::BORDER_THIN)
                ->getColor()->setARGB('FFCBD5E1');
        }

        for ($i = 1; $i <= $numCols; $i++) {
            $colLetra = Coordinate::stringFromColumnIndex($i);
            $sheet->getColumnDimension($colLetra)->setAutoSize(true);
        }

        $writer = new Xlsx($spreadsheet);
        ob_start();
        $writer->save('php://output');
        $contenido = (string) ob_get_clean();

        header('Content-Type: application/vnd.openxmlformats-officedocument.spreadsheetml.sheet');
        header('Content-Disposition: attachment; filename="' . $nombreArchivo . '"');
        header('Content-Length: ' . strlen($contenido));
        header('Cache-Control: no-store');

        echo $contenido;
        exit;
    }

    private function formatearCeldaTexto(mixed $valor, string $tipo): string
    {
        if ($valor === null || $valor === '') {
            return '';
        }
        if ($tipo === 'M' && is_numeric($valor)) {
            return '$' . number_format((float) $valor, 2, '.', ',');
        }
        if ($tipo === 'N' && is_numeric($valor)) {
            $txt = rtrim(rtrim(number_format((float) $valor, 3, '.', ','), '0'), '.');
            return $txt !== '' ? $txt : '0';
        }
        if ($tipo === 'I' && is_numeric($valor)) {
            return number_format((float) $valor, 0, '.', ',');
        }
        return (string) $valor;
    }
}