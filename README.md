# SisInv — Sistema de Gestión de Inventario

Sistema web cliente-servidor (N-Capas / MVC) para abarrotes y papelería con backend en PHP 8 (API JSON) y frontend en React + Vite + Bootstrap 5.3.

## 1. Requisitos previos
- XAMPP con PHP 8.x (Apache y MySQL/MariaDB) en `C:\xampp`
- Node.js LTS y npm
- Composer (apuntando a `C:\xampp\php\php.exe`)
- FileZilla Server local (puerto 21)
- Cuenta en Brevo para envío SMTP

## Inicializar la cuenta de administrador
El esquema no contiene cuentas con contraseñas predeterminadas. Después de importar
`database/schema.sql` en la base seleccionada, crea la primera cuenta una sola vez
desde la carpeta `api` con PHP CLI. El comando requiere nombre, usuario y correo
como argumentos, y lee la contraseña desde STDIN; no la incluyas en los argumentos
ni en el repositorio. Solo funciona cuando la tabla `usuarios` está vacía:

```powershell
php bin/bootstrap-admin.php "Nombre Administrador" admin admin@example.local
```

## Pruebas API aisladas
Las pruebas de integración requieren una base desechable `sisinv_qa`. No ejecutes
el esquema ni la suite contra `sisinv`. Desde `cmd.exe`, crea la base si no existe
y carga el esquema indicando explícitamente el destino:

```bat
D:\xampp\mysql\bin\mysql.exe -u root -p -e "CREATE DATABASE IF NOT EXISTS sisinv_qa CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci"
D:\xampp\mysql\bin\mysql.exe -u root -p --default-character-set=utf8mb4 sisinv_qa < database\schema.sql
```

Inicializa un administrador solo para QA y arranca una instancia API local que
fuerza `DB_NAME=sisinv_qa` sin modificar `api/.env`:

```powershell
cd api
$env:DB_NAME = 'sisinv_qa'
php -S 127.0.0.1:8080 -t . index.php
```

En otra terminal, define las credenciales temporales de esa cuenta y ejecuta:

```powershell
$env:SISINV_TEST_DB = 'sisinv_qa'
$env:SISINV_BASE_URL = 'http://127.0.0.1:8080'
$env:SISINV_USER = 'sisinvqa'
$env:SISINV_PASSWORD = '<contraseña temporal de QA>'
python -m unittest discover -s qa -p 'test_*.py' -v
```

## 2. Habilitar extensiones en `C:\xampp\php\php.ini`
Abre `C:\xampp\php\php.ini` y verifica que estas líneas no tengan punto y coma (`;`) al inicio:
```ini
extension=pdo_mysql
extension=mbstring
extension=openssl
extension=ftp
extension=gd
extension=zip
extension=fileinfo
extension=xml
upload_max_filesize = 20M
post_max_size = 25M