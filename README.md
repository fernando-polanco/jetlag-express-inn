# Jetlag Express Inn

Sitio web para gestionar reservas de un hotel cercano al aeropuerto (sin pagos en línea).
Proyecto de la materia Desarrollo de Aplicaciones Web.

## Etapa actual

**Etapa 2 (en desarrollo):** migración a backend con **PHP 8.x nativo**, **MySQL/MariaDB (PDO)** y notificaciones por correo electrónico.

- **Implementado:** Base de datos relacional (`database/schema.sql`, `seed.sql`, `migrations/`), conexión PDO validada, panel de administración (`/admin/`) con gestión de habitaciones, tipos, reservas, búsqueda AJAX/JSON, exportación CSV y reenvío de notificaciones, autenticación real de huéspedes (`login.php`, `actions/auth-*.php`, `includes/auth_guard.php`), catálogo público y vistas dedicadas (`index.php`, `rooms.php`, `about.php`, `availability.php`, `contact.php`), flujo completo de reservas de huéspedes (`reservations.php`, `actions/reservation-*.php` con creación atómica, historial, cancelación, comprobantes reales y notificaciones transaccionales UTF-8 vía `Mailer.php`), gestión de perfil y carga segura de avatares (`account.php`, `actions/account-*.php`, `assets/uploads/avatars/`), seguridad (sesiones, CSRF, encabezados HTTP, protección de directorios) y guías técnicas.
- **Pendiente de validación externa:** Pruebas de entrega real de correos vía SMTP/Sendmail en entorno con credenciales de correo activas y verificación manual en Linux/macOS.

## Stack tecnológico

- **Frontend:** HTML5, CSS3 y JavaScript Vanilla (ES6+), sin frameworks ni herramientas de build.
- **Backend:** PHP 8.x puro (estándar PSR-12) y MySQL/MariaDB mediante PDO.
- **Entorno oficial:** [XAMPP](https://www.apachefriends.org/) (Apache 2.4, MariaDB/MySQL, PHP 8.x con `pdo_mysql`, `mbstring` y `fileinfo`, Sendmail).

## Instalación rápida en XAMPP

> Para instrucciones detalladas en **Windows, Linux y macOS** (permisos, Virtual Hosts, logs y solución de errores), consulta la [Guía de configuración XAMPP](docs/xampp-setup.md).

1. Clona el repositorio dentro de `<xampp>/htdocs` (en la raíz o en un subdirectorio):
   ```bash
   git clone https://github.com/fernando-polanco/jetlag-express-inn.git
   ```
2. Inicia **Apache** y **MySQL** desde XAMPP.
3. Crea la base de datos y los usuarios en MySQL/phpMyAdmin (no uses `root` de forma permanente en la app) e importa en orden:
   - `database/schema.sql`
   - `database/seed.sql`
4. Copia `config/database.example.php` a `config/database.php` e introduce las credenciales del usuario de aplicación.
5. *(Opcional)* Copia `config/app.local.example.php` a `config/app.local.php` si necesitas fijar manualmente `base_url`, `debug` o `timezone`. En Apache se autodetecta automáticamente.
6. Crea el administrador inicial por CLI:
   ```bash
   php database/create-admin.php "Administrador" admin@jetlagexpressinn.com "TuContrasenaSegura123"
   ```
7. Configura `php.ini` y `sendmail.ini` (o `sendmail` del sistema) para el envío de correos de confirmación/cancelación.
8. Accede en el navegador:
   - Sitio público: `http://localhost/<ruta-en-htdocs>/`
   - Panel de administración: `http://localhost/<ruta-en-htdocs>/admin/`

## Documentación

- [Guía de configuración XAMPP](docs/xampp-setup.md)
- [Arquitectura del sistema](docs/architecture.md)
- [Base de datos](docs/database.md)
- [Recursos, paleta y herramientas](docs/resources.md)
- [Lista de requisitos (To Do)](docs/todo.md)

## Integrantes del equipo

|<img src="assets/team/roberto.jpg" width="250" height="300" >|<img src="assets/team/joel.jpeg" width="250" height="300" >|<img src="assets/team/ruben.jpeg" width="250" height="300" >|<img src="assets/team/polanco.jpg" width="250" height="300" >|
|:---:|:---:|:---:|:---:|
|**Azarcoya Fajardo<br>Roberto Carlos**|**Basto Chavarría<br>Joel Humberto**|**Loría Pech<br>Moisés Rubén**|**Polanco Casares<br>Fernando**|
