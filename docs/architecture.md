# Arquitectura del Proyecto — Jetlag Express Inn

## 1. Resumen y Etapa Actual

**Jetlag Express Inn** es una aplicación web para la gestión de reservas hoteleras cerca del aeropuerto (sin pagos en línea). Actualmente se encuentra en **Etapa 2 (en desarrollo)**:

- **Backend implementado (Fase 0 + Panel Admin):** PHP 8.x nativo (PSR-12) + MySQL/MariaDB mediante PDO, seguridad centralizada, carga de imágenes, exportación CSV y gestión de catálogo/reservas en `/admin/`.
- **Frontend público (Etapa 1):** Las vistas `index.html`, `availability.html`, `login.html`, `reservations.html` y `account.html` conservan el prototipo estático con JS Vanilla mientras se migran gradualmente a PHP en las siguientes fases.

---

## 2. Estructura de Directorios

```text
jetlag-express-inn/
├── .htaccess                # -Indexes y bloqueo de .sql, .md, .log, .ini, .bak, .example.php
├── actions/                 # Endpoints POST/GET de procesamiento (admin-*)
├── admin/                   # Vistas protegidas del panel administrativo
├── assets/                  # CSS, JS Vanilla, imágenes y .htaccess en rooms/
├── config/
│   ├── .htaccess            # Require all denied
│   ├── config.php           # Constantes globales, zona horaria y BASE_URL dinámico
│   ├── app.local.example.php
│   ├── database.example.php # Plantilla sin credenciales
│   └── database.php         # Credenciales locales (gitignored)
├── database/
│   ├── .htaccess            # Require all denied
│   ├── migrations/          # Scripts SQL incrementales
│   ├── schema.sql           # Tablas, vistas, función, procedimientos y triggers
│   ├── seed.sql             # Datos iniciales idempotentes
│   └── create-admin.php     # Utilidad CLI para crear administrador
├── docs/                    # architecture.md, database.md, xampp-setup.md, resources.md, todo.md
├── includes/
│   ├── .htaccess            # Require all denied
│   ├── bootstrap.php        # Autoloader, manejo de errores, sesión y headers
│   ├── admin-header.php
│   └── admin-footer.php
├── src/
│   ├── .htaccess            # Require all denied
│   ├── App.php              # Resolución portable de BASE_URL y construcción de URLs
│   ├── Database.php         # Validación de config, conexión PDO y traducción de errores
│   ├── Security.php         # Sesión, CSRF, headers, autenticación y flash/form state
│   ├── TooManyAttemptsException.php
│   ├── User.php             # Autenticación, hash de contraseñas y bloqueo por intentos
│   ├── RoomType.php         # CRUD y validación de tipos de habitación
│   ├── Room.php             # CRUD, slugs únicos y búsqueda de habitaciones
│   ├── Reservation.php      # Consulta, cambio de estado, cancelación y reportes
│   ├── ImageUploader.php    # Carga segura (MIME/tamaño/dimensiones) y limpieza
│   └── Mailer.php           # Envío de correos de confirmación/cancelación
└── *.html                   # Vistas públicas de Etapa 1
```

---

## 3. Responsabilidades y Dependencias entre Módulos

```mermaid
flowchart TD
  REQ["Petición HTTP (admin/* o actions/*)"] --> BOOT["includes/bootstrap.php"]
  BOOT --> APP["src/App.php + config/config.php"]
  BOOT --> SEC["src/Security.php (Sesión + Headers)"]
  REQ --> GUARD["Security::requireAdmin() / requirePost()"]
  GUARD --> DOMAIN["src/ (User, Room, RoomType, Reservation, ImageUploader, Mailer)"]
  DOMAIN --> DB["src/Database.php (PDO + Timezone + Translate)"]
  DB --> MYSQL["MySQL / MariaDB (Vistas, SPs, Triggers)"]
```

- **`config/`**: Centraliza constantes y configuración local (`BASE_URL` resuelto por `App::resolveBaseUrl()` con prioridad: `APP_BASE_URL` → `app.local.php` → autodetección Apache → `''` en CLI).
- **`includes/`**: `bootstrap.php` inicializa el autoloader PSR-like de `src/`, configura `display_errors`/`log_errors`, registra el manejador global de excepciones (ocultando detalles cuando `APP_DEBUG` es `false`), inicia la sesión y envía encabezados de seguridad.
- **`src/`**: Encapsula toda la lógica de negocio y consultas SQL parametrizadas sin emitir HTML.
  - `Database`: valida `config/database.php`, fuerza `ERRMODE_EXCEPTION`, `FETCH_ASSOC`, `EMULATE_PREPARES=false`, `utf8mb4` y sincroniza `time_zone` con PHP; traduce `SQLSTATE 45000` y códigos `1062`/`1451`/`1452` a `DomainException`.
  - `Security`: gestiona cookies de sesión con `Path` ligado a `BASE_URL`, regeneración de ID, tokens CSRF con `hash_equals`, encabezados (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP`, `HSTS` bajo HTTPS) y redirecciones internas validadas.
- **`actions/`**: Reciben peticiones `POST` (con CSRF) o `GET` autenticadas (`admin-room-search.php`, `admin-reservations-export.php`), delegan en `src/` y responden con redirección (`flash`/`rememberForm`) o JSON/CSV.
- **`admin/`**: Vistas PHP que verifican sesión administrativa, consultan modelos de `src/` y renderizan HTML escapado con `e()`.

---

## 4. Flujos Actuales

### 4.1 Administración (Implementado)
- **Autenticación:** `admin/login.php` → `actions/admin-login.php` → `User::authenticate()` (protegido contra fuerza bruta con `login_attempts` y `TooManyAttemptsException`) → `Security::login()`.
- **Habitaciones e Imágenes:** `admin/room-form.php` → `actions/admin-room-save.php` valida tipo activo y sube imagen temporalmente con `ImageUploader::store()`; si `Room::create/update` falla en MySQL, elimina la nueva imagen; si `Room::update` tiene éxito tras `COMMIT`, elimina la imagen anterior.
- **Reservas y Correo:** `admin/reservations.php` / `reservation-detail.php` permiten filtrar, exportar CSV (protegido contra inyección de fórmulas), cambiar estado (`sp_set_reservation_status`), cancelar y reenviar confirmación por `Mailer`.

### 4.2 Sitio Público (Etapa 1, pendiente de migración)
- `index.html` → `availability.html` → `login.html` / `reservations.html` / `account.html` siguen operando con `localStorage` y `cookies` en `assets/js/` hasta las siguientes fases de Etapa 2.
