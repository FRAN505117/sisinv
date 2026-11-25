# SisInv — Sistema de Gestión de Inventario

Sistema web cliente-servidor (N-Capas / MVC) para abarrotes y papelería con backend en PHP 8 (API JSON) y frontend en React + Vite + Bootstrap 5.3.

## 1. Requisitos previos
- XAMPP con PHP 8.x (Apache y MySQL/MariaDB) en `C:\xampp`
- Node.js LTS y npm
- Composer (apuntando a `C:\xampp\php\php.exe`)
- FileZilla Server local (puerto 21)
- Cuenta en Brevo para envío SMTP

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