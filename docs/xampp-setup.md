# Guía de Configuración de XAMPP — Jetlag Express Inn

Guía técnica multiplataforma (Windows, Linux y macOS) para instalar, configurar, asegurar y mantener **Jetlag Express Inn** en un entorno local con **XAMPP** (Apache, MariaDB/MySQL, PHP 8.x y Sendmail).

> **Nota sobre rutas y versiones:** Las rutas mostradas son las predeterminadas de cada sistema operativo, pero pueden variar según el instalador, la versión de XAMPP o una instalación personalizada. Verifica siempre la ubicación real antes de editar archivos.

---

## A. Instalación y Directorios

### A.1 Rutas habituales por sistema operativo

| Sistema operativo | Directorio base habitual | Directorio público (`htdocs`) |
| --- | --- | --- |
| **Windows** | `C:\xampp\` | `C:\xampp\htdocs\` |
| **Linux** | `/opt/lampp/` | `/opt/lampp/htdocs/` |
| **macOS (nativo)** | `/Applications/XAMPP/xamppfiles/` | `/Applications/XAMPP/xamppfiles/htdocs/` |
| **macOS (XAMPP-VM)** | Montaje en `/Volumes/` (o `~/.bitnami/`) | `/opt/lampp/htdocs/` dentro de la VM |

> **macOS (Apple Silicon vs. Intel):** El instalador nativo de XAMPP para macOS está compilado para arquitectura `x86_64` y en equipos Apple Silicon (M1/M2/M3/M4) puede ejecutarse mediante Rosetta 2 o mediante la variante XAMPP-VM. Verifica en qué ruta quedó instalado con `ls -la /Applications/XAMPP/`.

### A.2 Ubicación del proyecto

El proyecto puede colocarse en la raíz de `htdocs` o dentro de cualquier subdirectorio (incluidos nombres con espacios), ya que `BASE_URL` se autodetecta automáticamente en `config/config.php` mediante `App::resolveBaseUrl()`:

- En subdirectorio: `<htdocs>/daw/jetlag-express-inn` → `http://localhost/daw/jetlag-express-inn/`
- En raíz de `htdocs`: `<htdocs>/jetlag-express-inn` → `http://localhost/jetlag-express-inn/`
- Con Virtual Host dedicado: `http://jetlag.local/`

### A.3 Cómo localizar los binarios y archivos reales

- **Windows (PowerShell):**
  ```powershell
  Get-Command php, mysql, httpd -ErrorAction SilentlyContinue
  C:\xampp\php\php.exe --ini
  ```
- **Linux / macOS:**
  ```bash
  which php mysql httpd apachectl
  php --ini
  ```

### A.4 Iniciar y detener Apache y MySQL/MariaDB

- **Windows:** Abrir **XAMPP Control Panel** (`C:\xampp\xampp-control.exe`) y pulsar **Start** / **Stop** en **Apache** y **MySQL**.
- **Linux:**
  ```bash
  sudo /opt/lampp/lampp start
  sudo /opt/lampp/lampp stop
  sudo /opt/lampp/lampp startapache
  sudo /opt/lampp/lampp startmysql
  ```
- **macOS (nativo):** Usar **manager-osx** en `/Applications/XAMPP/` o por terminal:
  ```bash
  sudo /Applications/XAMPP/xamppfiles/xampp start
  sudo /Applications/XAMPP/xamppfiles/xampp stop
  ```

### A.5 Puertos habituales

| Servicio | Puerto estándar | Alternativo frecuente |
| --- | --- | --- |
| Apache HTTP | `80` | `8080` |
| Apache HTTPS | `443` | `8443` |
| MySQL / MariaDB | `3306` | `3307` |

### A.6 Configuración de Virtual Host (opcional)

Útil si deseas acceder con un dominio local limpio como `http://jetlag.local/`:

1. Añade en el archivo `hosts` del sistema (`127.0.0.1 jetlag.local`):
   - Windows: `C:\Windows\System32\drivers\etc\hosts` (como Administrador)
   - Linux / macOS: `/etc/hosts` (con `sudo`)
2. Agrega en `httpd-vhosts.conf`:
   ```apache
   <VirtualHost *:80>
       ServerName jetlag.local
       DocumentRoot "C:/xampp/htdocs/daw/jetlag-express-inn"
       <Directory "C:/xampp/htdocs/daw/jetlag-express-inn">
           Options -Indexes +FollowSymLinks
           AllowOverride All
           Require all granted
       </Directory>
   </VirtualHost>
   ```
3. Reinicia Apache para aplicar cambios.

---

## B. Archivos de Configuración

| Componente | Archivo | Ruta habitual (Windows / Linux / macOS) | Reinicio requerido |
| --- | --- | --- | --- |
| Apache principal | `httpd.conf` | `C:\xampp\apache\conf\httpd.conf`<br>`/opt/lampp/etc/httpd.conf`<br>`/Applications/XAMPP/xamppfiles/etc/httpd.conf` | Apache |
| Virtual Hosts | `httpd-vhosts.conf` | `.../apache/conf/extra/httpd-vhosts.conf`<br>`.../etc/extra/httpd-vhosts.conf` | Apache |
| PHP | `php.ini` | `C:\xampp\php\php.ini`<br>`/opt/lampp/etc/php.ini`<br>`/Applications/XAMPP/xamppfiles/etc/php.ini` | Apache |
| MariaDB / MySQL | `my.ini` / `my.cnf` | `C:\xampp\mysql\bin\my.ini`<br>`/opt/lampp/etc/my.cnf`<br>`/Applications/XAMPP/xamppfiles/etc/my.cnf` | MySQL |
| Sendmail | `sendmail.ini` | `C:\xampp\sendmail\sendmail.ini` (en Linux/macOS se configura `msmtp` o `sendmail` del sistema) | No (se invoca por petición) |
| Proyecto (global) | `config/config.php` | `<proyecto>/config/config.php` | No |
| Proyecto (BD) | `config/database.php` | `<proyecto>/config/database.php` (gitignored) | No |
| Proyecto (plantilla BD) | `config/database.example.php` | `<proyecto>/config/database.example.php` | No |
| Proyecto (local) | `config/app.local.php` | `<proyecto>/config/app.local.php` (opcional, gitignored) | No |
| Reglas Apache locales | `.htaccess` | `<proyecto>/.htaccess` y `<proyecto>/{config,src,includes,database}/.htaccess` | No |

### Parámetros clave a verificar

- **`httpd.conf`**:
  - Confirmar que el `<Directory>` que cubre `htdocs` tenga `AllowOverride All` (indispensable para que funcionen los `.htaccess` de protección de directorios).
  - Confirmar que `LoadModule rewrite_module modules/mod_rewrite.so` esté descomentado si se usa reescritura.
  - Si se usa Virtual Hosts, verificar que `Include conf/extra/httpd-vhosts.conf` (o `etc/extra/httpd-vhosts.conf`) esté habilitado.
- **`my.ini` / `my.cnf`**:
  - `character-set-server=utf8mb4`
  - `collation-server=utf8mb4_unicode_ci`
- **`config/config.php` y `config/app.local.php`**:
  - `APP_BASE_URL` (variable de entorno) o `base_url` en `config/app.local.php` permiten fijar la ruta base manualmente; si se dejan sin definir (`null`), se autodetecta desde Apache.
- **`config/database.php`**:
  - Copiar `config/database.example.php` a `config/database.php` y colocar las credenciales del usuario de aplicación (nunca `root` sin contraseña ni marcadores `CAMBIAR_*`).

---

## C. Configuración PHP

### C.1 Comprobar extensiones requeridas

El proyecto requiere tres extensiones habilitadas: `pdo_mysql`, `mbstring` y `fileinfo`.

- **Windows:**
  ```powershell
  C:\xampp\php\php.exe -m | Select-String -Pattern "pdo_mysql|mbstring|fileinfo"
  ```
- **Linux / macOS:**
  ```bash
  php -m | grep -E "pdo_mysql|mbstring|fileinfo"
  ```

Si falta alguna en `php.ini`, descomenta (quita el `;` inicial) de:
```ini
extension=pdo_mysql
extension=mbstring
extension=fileinfo
```
En Windows XAMPP las DLLs viven en `C:\xampp\php\ext\` (`php_pdo_mysql.dll`, `php_mbstring.dll`, `php_fileinfo.dll`). Reinicia Apache tras editar `php.ini`.

### C.2 Parámetros recomendados: Desarrollo vs. Producción

| Parámetro | Desarrollo local (XAMPP) | Producción |
| --- | --- | --- |
| `date.timezone` | `America/Merida` | Zona horaria del hotel |
| `file_uploads` | `On` | `On` |
| `upload_max_filesize` | `4M` (la app limita a 2 MB) | `4M` |
| `post_max_size` | `8M` | `8M` |
| `memory_limit` | `128M` | `128M` – `256M` |
| `display_errors` | `Off` (o `On` solo si `APP_DEBUG=true`) | `Off` |
| `log_errors` | `On` | `On` |
| `session.use_strict_mode` | `1` (reforzado también en `Security.php`) | `1` |
| `session.cookie_httponly` | `1` | `1` |
| `session.cookie_secure` | `0` en HTTP local / `1` con HTTPS | `1` (HTTPS obligatorio) |
| `session.cookie_samesite` | `Lax` | `Lax` |

---

## D. Permisos y Usuarios del Sistema Operativo

> **Prohibición:** Nunca utilices `chmod 777` ni otorgues control total a `Everyone` como solución. Identifica siempre primero el usuario efectivo de Apache y otorga permisos mínimos.

### D.1 Windows (NTFS)

- **Usuario de Apache y MySQL:** Cuando se inician desde **XAMPP Control Panel**, Apache (`httpd.exe`) y MySQL (`mysqld.exe`) se ejecutan bajo la cuenta de sesión del usuario de Windows actual. Si se instalan como servicios de Windows, suelen ejecutarse bajo `LOCAL SYSTEM` o una cuenta de servicio específica.
- **Panel de XAMPP:** Ejecútalo como Administrador solo si instalaste XAMPP en una ruta protegida (como `C:\Program Files`) o si necesitas instalar/iniciar servicios de Windows o abrir puertos privilegiados.
- **Consultar permisos NTFS actuales:**
  ```powershell
  icacls C:\xampp\htdocs\daw\jetlag-express-inn\config\database.php
  icacls C:\xampp\htdocs\daw\jetlag-express-inn\assets\images\rooms
  icacls C:\xampp\htdocs\daw\jetlag-express-inn\assets\uploads\avatars
  ```
- **Permisos recomendados:**
  - Código y configuración (`config/`, `src/`, `includes/`, `database/`): solo lectura para el usuario de Apache; escritura únicamente para el desarrollador.
  - Directorios de carga (`assets/images/rooms/` y `assets/uploads/avatars/`): lectura y escritura exclusivamente para el usuario que ejecuta Apache.

### D.2 Linux

1. **Identificar el usuario y grupo efectivos de Apache** (en XAMPP Linux suele ser `daemon`, en sistemas Debian/Ubuntu `www-data`, en RHEL `apache`):
   ```bash
   ps -eo user,group,comm | grep -E "httpd|apache2"
   grep -E "^(User|Group) " /opt/lampp/etc/httpd.conf
   ```
2. **Identificar usuario de MySQL/MariaDB:**
   ```bash
   ps -eo user,group,comm | grep -E "mysqld|mariadbd"
   ```
3. **Consultar propietarios y permisos actuales:**
   ```bash
   ls -la /opt/lampp/htdocs/jetlag-express-inn/
   ls -la /opt/lampp/htdocs/jetlag-express-inn/assets/images/rooms/
   ```
4. **Aplicar permisos mínimos** (suponiendo usuario de Apache `daemon` y tu usuario `<tu_usuario>`):
   ```bash
   # Propietario: tu usuario; grupo: daemon
   sudo chown -R <tu_usuario>:daemon /opt/lampp/htdocs/jetlag-express-inn
   sudo find /opt/lampp/htdocs/jetlag-express-inn -type d -exec chmod 750 {} +
   sudo find /opt/lampp/htdocs/jetlag-express-inn -type f -exec chmod 640 {} +

   # Solo los directorios de imágenes subidas requieren escritura para Apache
   sudo chmod 770 /opt/lampp/htdocs/jetlag-express-inn/assets/images/rooms
   sudo chmod 770 /opt/lampp/htdocs/jetlag-express-inn/assets/uploads/avatars

   # Restringir aún más config/database.php
   sudo chmod 640 /opt/lampp/htdocs/jetlag-express-inn/config/database.php
   ```
   Si prefieres mantener tu grupo personal y otorgar acceso puntual mediante ACL (`setfacl`):
   ```bash
   sudo setfacl -m u:daemon:rwx /opt/lampp/htdocs/jetlag-express-inn/assets/images/rooms
   ```

### D.3 macOS (Intel y Apple Silicon)

1. **Identificar el usuario efectivo de Apache:**
   ```bash
   ps aux | grep httpd
   grep -E "^(User|Group) " /Applications/XAMPP/xamppfiles/etc/httpd.conf
   ```
2. **Consultar permisos POSIX y ACL:**
   ```bash
   ls -le /Applications/XAMPP/xamppfiles/htdocs/jetlag-express-inn/assets/images/rooms/
   ```
3. **Configurar permisos de escritura para imágenes sin `777`:**
   ```bash
   sudo chown -R $(whoami):daemon /Applications/XAMPP/xamppfiles/htdocs/jetlag-express-inn
   sudo chmod 750 /Applications/XAMPP/xamppfiles/htdocs/jetlag-express-inn
   sudo chmod 770 /Applications/XAMPP/xamppfiles/htdocs/jetlag-express-inn/assets/images/rooms
   ```
   Si el directorio usa ACLs de macOS y necesitas conceder escritura puntual al usuario `daemon`:
   ```bash
   sudo chmod +a "daemon allow list,add_file,search,add_subdirectory,delete_child,readattr,writeattr,readextattr,writeextattr,readsecurity" \
     /Applications/XAMPP/xamppfiles/htdocs/jetlag-express-inn/assets/images/rooms
   ```
   En **Apple Silicon** con **XAMPP-VM**, recuerda que los archivos dentro de la máquina virtual se gestionan con el usuario de la VM (`daemon` / `root` dentro del montaje) y pueden requerir habilitar el montaje en la interfaz de XAMPP-VM.

---

## E. Usuarios MySQL

> **Regla de seguridad:** Nunca utilices `root` como usuario permanente de conexión en `config/database.php`. Separa el usuario administrativo (para importar esquema y migraciones) del usuario de aplicación (para PHP).

### E.1 Acceso a phpMyAdmin

Abre `http://localhost/phpmyadmin/` con el servicio MySQL iniciado.

### E.2 Creación de la base de datos y usuarios (SQL)

Ejecuta en phpMyAdmin (pestaña **SQL**) o mediante CLI como `root`:

```sql
CREATE DATABASE IF NOT EXISTS jetlag_express_inn
  CHARACTER SET utf8mb4
  COLLATE utf8mb4_unicode_ci;

-- 1. Usuario administrativo (solo para migraciones e importación inicial)
CREATE USER IF NOT EXISTS 'jetlag_admin'@'localhost'
  IDENTIFIED BY 'TU_CONTRASENA_ADMIN_SEGURA';
GRANT ALL PRIVILEGES ON jetlag_express_inn.* TO 'jetlag_admin'@'localhost';

-- 2. Usuario de aplicación (privilegios mínimos para config/database.php)
CREATE USER IF NOT EXISTS 'jetlag_app'@'localhost'
  IDENTIFIED BY 'TU_CONTRASENA_APP_SEGURA';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
  ON jetlag_express_inn.* TO 'jetlag_app'@'localhost';

-- Si la aplicación conecta por 127.0.0.1 (TCP) además de localhost (socket):
CREATE USER IF NOT EXISTS 'jetlag_app'@'127.0.0.1'
  IDENTIFIED BY 'TU_CONTRASENA_APP_SEGURA';
GRANT SELECT, INSERT, UPDATE, DELETE, EXECUTE
  ON jetlag_express_inn.* TO 'jetlag_app'@'127.0.0.1';

FLUSH PRIVILEGES;
```

### E.3 Configurar `config/database.php` y comprobar PDO

Copia `config/database.example.php` a `config/database.php` y configura `'user' => 'jetlag_app'` con su contraseña. Comprueba la conexión desde la raíz del proyecto:

```bash
php -r "require 'includes/bootstrap.php'; Database::connection(); echo 'PDO OK' . PHP_EOL;"
```

---

## F. Instalación de la Base de Datos

Ejecuta los archivos en este **orden exacto** sobre la base de datos `jetlag_express_inn`:

1. `database/schema.sql` — Tablas, vistas, función, procedimientos almacenados y triggers.
2. `database/seed.sql` — Catálogo inicial de 5 tipos y 8 habitaciones.
3. `database/migrations/001-phase-0-check-constraints.sql` — Solo si estás actualizando una base de datos creada antes de la Fase 0 (`schema.sql` ya incluye estas restricciones para instalaciones limpias).
4. `database/create-admin.php` — Crea el usuario administrador inicial por CLI.

### F.1 Mediante phpMyAdmin

1. Selecciona `jetlag_express_inn` en el panel izquierdo.
2. Ve a **Importar** → selecciona `database/schema.sql` → **Continuar**.
3. Repite el paso con `database/seed.sql`.
4. Ejecuta `create-admin.php` desde terminal (no es accesible vía navegador).

### F.2 Mediante CLI

```bash
mysql -u jetlag_admin -p jetlag_express_inn < database/schema.sql
mysql -u jetlag_admin -p jetlag_express_inn < database/seed.sql
php database/create-admin.php "Administrador" admin@jetlagexpressinn.com "TuContrasenaSegura123"
```

*(En Windows, usa `C:\xampp\mysql\bin\mysql.exe` y `C:\xampp\php\php.exe`; en Linux `/opt/lampp/bin/mysql` y `/opt/lampp/bin/php`; en macOS `/Applications/XAMPP/xamppfiles/bin/mysql` y `.../bin/php`.)*

### F.3 Verificación de objetos creados

```sql
USE jetlag_express_inn;

SHOW FULL TABLES;
SHOW INDEX FROM reservations;

SELECT TABLE_NAME, TABLE_TYPE
FROM information_schema.TABLES
WHERE TABLE_SCHEMA = 'jetlag_express_inn';

SELECT ROUTINE_NAME, ROUTINE_TYPE
FROM information_schema.ROUTINES
WHERE ROUTINE_SCHEMA = 'jetlag_express_inn';

SELECT TRIGGER_NAME, EVENT_MANIPULATION, EVENT_OBJECT_TABLE
FROM information_schema.TRIGGERS
WHERE TRIGGER_SCHEMA = 'jetlag_express_inn';
```

Deberías ver **6 tablas base** (`users`, `room_types`, `rooms`, `reservations`, `reservation_audit_log`, `login_attempts`), **4 vistas** (`v_rooms_catalog`, `v_reservations_detail`, `v_dashboard_summary`, `v_room_occupancy_today`), **1 función** (`fn_room_is_available`), **7 procedimientos** y **9 triggers**.

---

## G. Configuración de Correo (SMTP / Sendmail)

`src/Mailer.php` utiliza la función nativa `mail()` de PHP (sin Composer ni librerías externas). El remitente (`MAIL_FROM_ADDRESS`, `MAIL_FROM_NAME`) y el `Reply-To` (`MAIL_REPLY_TO`) se configuran en `config/config.php` o mediante `config/app.local.php` / variables de entorno, **separados** de las credenciales SMTP del servidor.

> **Seguridad:** Nunca guardes contraseñas SMTP en `config/config.php`, `config/app.local.example.php` ni en el repositorio Git. Las credenciales viven exclusivamente en `sendmail.ini`, `msmtprc` o variables de entorno locales.

### G.1 Parámetros de configuración en la aplicación

En `config/app.local.php` (opcional, ignorado por Git) puedes personalizar el remitente y `Reply-To` sin modificar `src/Mailer.php`:

```php
return [
    'mail_from_address' => 'contacto@jetlagexpressinn.com',
    'mail_from_name' => 'Jetlag Express Inn',
    'mail_reply_to' => 'reservas@jetlagexpressinn.com',
];
```

### G.2 Windows (`php.ini` + `sendmail.ini`)

1. Abre `C:\xampp\php\php.ini`, localiza la sección `[mail function]` y configura:
   ```ini
   [mail function]
   SMTP=smtp.tu-proveedor.com
   smtp_port=587
   sendmail_from=contacto@jetlagexpressinn.com
   sendmail_path="\"C:\xampp\sendmail\sendmail.exe\" -t"
   ```
   *(Si `sendmail_path` está activo, PHP delega todo el envío a `sendmail.exe`; si usas un servidor SMTP local sin autenticación en el puerto 25, puedes comentar `sendmail_path`.)*
2. Abre `C:\xampp\sendmail\sendmail.ini` y configura servidor, puerto, cifrado, autenticación y remitente:
   ```ini
   [sendmail]
   smtp_server=smtp.tu-proveedor.com
   smtp_port=587
   smtp_ssl=tls
   auth_username=TU_USUARIO_SMTP
   auth_password=TU_CONTRASENA_SMTP
   force_sender=contacto@jetlagexpressinn.com
   error_logfile=error.log
   debug_logfile=debug.log
   ```
   - **Puerto `587` (STARTTLS):** usa `smtp_ssl=tls`.
   - **Puerto `465` (SMTPS implícito):** usa `smtp_ssl=ssl`.
   - **Pruebas locales sin correo real (Mailpit / MailHog):**
     ```ini
     smtp_server=127.0.0.1
     smtp_port=1025
     smtp_ssl=none
     ; deja auth_username y auth_password comentados o vacíos
     ```
3. Reinicia **Apache** desde el Panel de Control de XAMPP para aplicar cambios en `php.ini`.

### G.3 Linux (`/opt/lampp/etc/php.ini` + `msmtp`)

XAMPP para Linux no incluye `sendmail.exe`, por lo que `mail()` invoca el binario `sendmail` del sistema (recomendado: `msmtp-mta` o `postfix`).

1. Instala `msmtp` y su enlace `sendmail`:
   ```bash
   sudo apt update && sudo apt install -y msmtp msmtp-mta ca-certificates
   ```
2. Crea `/etc/msmtprc` (permisos `600`, propietario `root:daemon` o legible solo por el usuario efectivo de Apache):
   ```ini
   defaults
   auth           on
   tls            on
   tls_trust_file /etc/ssl/certs/ca-certificates.crt
   logfile        /var/log/msmtp.log

   account        jetlag
   host           smtp.tu-proveedor.com
   port           587
   from           contacto@jetlagexpressinn.com
   user           TU_USUARIO_SMTP
   password       TU_CONTRASENA_SMTP

   account default : jetlag
   ```
   *(Para puerto `465` con TLS implícito, añade `tls_starttls off`.)*
3. En `/opt/lampp/etc/php.ini`:
   ```ini
   sendmail_path = "/usr/bin/msmtp -t -i"
   ```
4. Reinicia Apache (`sudo /opt/lampp/lampp restartapache`).

### G.4 macOS (`/Applications/XAMPP/xamppfiles/etc/php.ini` + `msmtp`)

1. Instala `msmtp` con Homebrew:
   ```bash
   brew install msmtp
   ```
2. Configura `~/.msmtprc` (o `/opt/homebrew/etc/msmtprc` / `/usr/local/etc/msmtprc` con permisos `600` legibles por el usuario que ejecuta Apache):
   ```ini
   defaults
   auth           on
   tls            on
   logfile        /tmp/msmtp.log

   account        jetlag
   host           smtp.tu-proveedor.com
   port           587
   from           contacto@jetlagexpressinn.com
   user           TU_USUARIO_SMTP
   password       TU_CONTRASENA_SMTP

   account default : jetlag
   ```
3. En `/Applications/XAMPP/xamppfiles/etc/php.ini` indica la ruta real de `msmtp` (`which msmtp`):
   ```ini
   sendmail_path = "/opt/homebrew/bin/msmtp -t -i"
   ```
   *(En Macs Intel suele ser `/usr/local/bin/msmtp`.)*
4. Reinicia Apache (`sudo /Applications/XAMPP/xamppfiles/xampp restartapache`).

### G.5 Prueba rápida y diagnóstico SMTP

1. **Verificar configuración cargada por PHP:**
   - Windows: `C:\xampp\php\php.exe -i | Select-String -Pattern "sendmail|SMTP|smtp_port"`
   - Linux / macOS: `php -i | grep -E "sendmail|SMTP|smtp_port"`
2. **Verificar conectividad TCP al servidor SMTP:**
   - Windows (PowerShell): `Test-NetConnection -ComputerName smtp.tu-proveedor.com -Port 587`
   - Linux / macOS: `nc -zv smtp.tu-proveedor.com 587`
3. **Prueba de envío desde CLI (UTF-8):**
   ```bash
   php -r "require 'includes/bootstrap.php'; var_dump(mail('pruebas@ejemplo.local', 'Prueba XAMPP', 'Mensaje UTF-8: áéíóú'));"
   ```
4. **Revisar registros en caso de fallo:**
   - **Windows:** `C:\xampp\sendmail\error.log`, `C:\xampp\sendmail\debug.log` y `C:\xampp\php\logs\php_error_log`.
   - **Linux:** `/var/log/msmtp.log`, `/var/log/mail.log` y `/opt/lampp/logs/php_error_log`.
   - **macOS:** `/tmp/msmtp.log` y `/Applications/XAMPP/xamppfiles/logs/php_error_log`.
   - **Aplicación:** `src/Mailer.php` registra cada fallo mediante `error_log()` sin exponer credenciales.

---

## H. Diagnóstico de Errores Frecuentes

### Ubicación de archivos de registro (logs)

| Sistema operativo | Log de errores de Apache | Log de errores de PHP | Log de MySQL / MariaDB |
| --- | --- | --- | --- |
| **Windows** | `C:\xampp\apache\logs\error.log` | `C:\xampp\php\logs\php_error_log` | `C:\xampp\mysql\data\mysql_error.log` |
| **Linux** | `/opt/lampp/logs/error_log` | `/opt/lampp/logs/php_error_log` | `/opt/lampp/var/mysql/<host>.err` |
| **macOS** | `/Applications/XAMPP/xamppfiles/logs/error_log` | `/Applications/XAMPP/xamppfiles/logs/php_error_log` | `/Applications/XAMPP/xamppfiles/var/mysql/<host>.err` |

### Tabla de soluciones

| Síntoma | Causa habitual | Diagnóstico / Solución |
| --- | --- | --- |
| **Apache no inicia / Puerto ocupado** | Otro proceso (IIS, Skype, otro Apache/Nginx) usa el puerto 80 o 443. | Windows: `netstat -ano \| findstr :80`<br>Linux/macOS: `sudo lsof -i :80`<br>Cambia el puerto en `httpd.conf` (`Listen 8080`) o detén el proceso en conflicto. |
| **MySQL no inicia** | Puerto 3306 ocupado o cierre abrupto previo. | Revisa `mysql_error.log`. Verifica puertos (`3306`). No borres `ibdata1`; usa respaldos si hay corrupción. |
| **`could not find driver` (PDO)** | Extensión `pdo_mysql` deshabilitada en `php.ini`. | Ejecuta `php -m` y descomenta `extension=pdo_mysql`. Reinicia Apache. |
| **Error de conexión PDO** | Credenciales incorrectas, falta `config/database.php` o uso de marcadores `CAMBIAR_*`. | Revisa `php_error_log` y verifica usuario/contraseña en `config/database.php` con `mysql -u jetlag_app -p`. |
| **Error `1267 Illegal mix of collations`** | La base de datos se creó con `utf8mb4_general_ci` por defecto en lugar de `utf8mb4_unicode_ci`. | Crea o convierte la base de datos con `CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci` antes de importar `database/schema.sql`. |
| **Error 403 Forbidden** | Acceso intencional bloqueado a `config/`, `src/`, `includes/`, `database/`, `.sql`; o falta `Require all granted` en `httpd.conf`. | Que `config/` o `database/schema.sql` devuelvan **403** es el comportamiento esperado. Si falla `/admin/`, revisa el `<Directory>` de `htdocs` y `AllowOverride All`. |
| **Error 404 Not Found** | `BASE_URL` incorrecto o archivo inexistente. | Revisa si `config/app.local.php` o `APP_BASE_URL` fuerzan una ruta distinta a la carpeta real en `htdocs`. |
| **Error 500 Internal Server Error** | Error de sintaxis en `.htaccess`, módulo Apache faltante o excepción PHP no capturada. | Consulta `error.log` de Apache y `php_error_log`. |
| **Sesiones no persisten** | `session.save_path` sin permisos de escritura o ruta de cookie (`BASE_URL`) errónea. | Verifica `php -i \| grep session.save_path` y comprueba en DevTools que la cookie `jetlag_sid` tenga el `Path` correcto. |
| **No se pueden subir imágenes** | Falta `fileinfo`, directorio `assets/images/rooms/` o `assets/uploads/avatars/` sin escritura o archivo > 2 MB. | Revisa permisos del directorio (sección D) y `upload_max_filesize` / `post_max_size` en `php.ini`. |
| **Correos no llegan** | `sendmail.ini` / `php.ini` sin SMTP válido o bloqueado por el proveedor. | Revisa `C:\xampp\sendmail\error.log` (Windows) o `/var/log/mail.log` (Linux). |
