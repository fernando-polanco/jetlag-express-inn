# Arquitectura del Proyecto — Jetlag Express Inn

## 1. Resumen y Etapa Actual

**Jetlag Express Inn** es una aplicación web para la gestión de reservas hoteleras cerca del aeropuerto (sin pagos en línea). Actualmente se encuentra en **Etapa 2 (en desarrollo)**:

- **Backend implementado (Fase 0 + Panel Admin + Autenticación + Disponibilidad + Reservas + Cuenta y Archivos):** PHP 8.x nativo (PSR-12) + MySQL/MariaDB mediante PDO, seguridad centralizada, guardia de rutas (`includes/auth_guard.php`), autenticación de huéspedes (`login.php`, `actions/auth-*`), catálogo público (`index.php`), buscador de disponibilidad (`availability.php`, `actions/availability-search.php`), flujo completo de reservas (`reservations.php`, `actions/reservation-*`), gestión de perfil y avatares (`account.php`, `actions/account-*`), carga de imágenes, exportación CSV y gestión de catálogo/reservas en `/admin/`.
- **Frontend público:** `index.php`, `rooms.php`, `about.php`, `availability.php`, `login.php`, `reservations.php`, `account.php` y `contact.php` operan íntegramente con PHP y MySQL mediante parciales reutilizables (`includes/public-header.php`, `includes/navbar.php`, `includes/public-footer.php`).

---

## 2. Estructura de Directorios

```text
jetlag-express-inn/
├── .htaccess                # -Indexes y bloqueo de .sql, .md, .log, .ini, .bak, .example.php
├── actions/                 # Endpoints POST/GET de procesamiento (admin-*, auth-*)
├── admin/                   # Vistas protegidas del panel administrativo
├── assets/                  # CSS, JS Vanilla, imágenes y uploads/avatars/ con .htaccess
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
│   ├── auth_guard.php       # Guardia centralizada de sesión, estado activo y rol
│   ├── navbar.php           # Barra de navegación principal compartida
│   ├── public-header.php    # Encabezado público y carga de navbar.php
│   ├── public-footer.php    # Pie de página público compartido
│   ├── admin-header.php
│   └── admin-footer.php
├── src/
│   ├── .htaccess            # Require all denied
│   ├── App.php              # Resolución portable de BASE_URL y construcción de URLs
│   ├── Database.php         # Validación de config, conexión PDO y traducción de errores
│   ├── Security.php         # Sesión, CSRF, headers, redirecciones seguras y flash/form state
│   ├── TooManyAttemptsException.php
│   ├── User.php             # Validación, creación, unicidad, autenticación y bloqueo por intentos
│   ├── RoomType.php         # CRUD y validación de tipos de habitación
│   ├── Room.php             # CRUD, slugs únicos y búsqueda de habitaciones
│   ├── Reservation.php      # Consulta, cambio de estado, cancelación y reportes
│   ├── ImageUploader.php    # Carga segura (MIME/tamaño/dimensiones) y limpieza
│   └── Mailer.php           # Envío de correos de confirmación/cancelación
├── index.php                # Página principal con catálogo real y buscador rápido
├── rooms.php                # Catálogo completo de habitaciones desde MySQL
├── about.php                # Vista informativa del hotel y contadores
├── availability.php         # Vista independiente de resultados de disponibilidad
├── login.php                # Acceso y registro de huéspedes (migrado a PHP)
├── reservations.php         # Creación, historial, cancelación y comprobantes (migrado a PHP)
├── account.php              # Gestión de perfil y fotografía del huésped (migrado a PHP)
└── contact.php              # Información de contacto y formulario protegido con CSRF/Mailer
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

### 4.1 Administración (Implementado y Endurecido)
- **Autenticación y Guardia (`admin/login.php`, `actions/admin-login.php`, `Security::requireAdmin()`):** `admin/login.php` valida en MySQL la sesión activa mediante `AuthGuard::currentActiveUser()` antes de redirigir; `actions/admin-login.php` autentica con `User::authenticate()` (protegido contra fuerza bruta con `login_attempts` y `TooManyAttemptsException`) y exige `role === 'admin'`. Todas las vistas `admin/*` y `actions/admin-*.php` invocan `Security::requireAdmin()`, devolviendo HTTP `401` (`ok: false`) si no hay sesión o HTTP `403` (`ok: false`) en peticiones JSON si un huésped intenta acceder (sin destruir su sesión de huésped). Toda operación de modificación exige `POST` y token CSRF válido (`Security::requirePost()`).
- **Habitaciones, Tipos e Imágenes (`admin/rooms.php`, `admin/room-form.php`, `admin/room-types.php`):** `actions/admin-room-save.php` valida tipo activo y sube imagen temporalmente con `ImageUploader::store()`; si `Room::create/update` falla en MySQL, elimina la nueva imagen; si `Room::update` tiene éxito tras `COMMIT`, elimina la imagen anterior. La eliminación física (`Room::delete()`, `RoomType::delete()`) está bloqueada por integridad referencial (`ON DELETE RESTRICT`) cuando existen reservas o habitaciones asociadas, guiando al administrador hacia la desactivación.
- **Búsqueda Asíncrona AJAX + JSON (`actions/admin-room-search.php`, `assets/js/admin.js`):** Endpoint `GET` protegido con `Security::requireAdmin(true)`. Valida `type` (entero ≥ 0) y `status` (`''`, `'active'`, `'inactive'`) devolviendo `422` ante parámetros inválidos, `405` con `Allow: GET` en otros métodos, `500` genérico ante fallos internos y `200` con `{ ok: true, count, rooms }`. En frontend, `assets/js/admin.js` cancela peticiones previas con `AbortController`, descarta respuestas obsoletas (`requestId`), muestra estado accesible (`aria-busy`) y construye filas de forma segura mediante `<template>` y `textContent`.
- **Reservas, Correo y Exportación CSV (`admin/reservations.php`, `admin/reservation-detail.php`):** Permiten filtrar, consultar el historial de auditoría (`reservation_audit_log`), exportar CSV (`actions/admin-reservations-export.php` con BOM UTF-8, filtros aplicados y neutralización ampliada contra *CSV Formula Injection* incluyendo espacios iniciales), cambiar estado (`Reservation::setStatus()` → `sp_set_reservation_status`, bloqueando finalizar reservas con `check_in > hoy` y transiciones desde `cancelled`/`completed`), cancelar con notificación por correo y reenviar confirmaciones mediante `Mailer`.

### 4.2 Autenticación de Huéspedes (Implementado)
- **Vista y parciales:** `login.php` (con `includes/public-header.php` y `includes/public-footer.php`) renderiza el estado real de la sesión desde PHP (`AuthGuard::currentActiveUser()`), protege los formularios con `Security::csrfField()` y admite tanto envío asíncrono (`assets/js/auth.js` vía `fetch()` + JSON) como envío HTML convencional.
- **Registro (`actions/auth-register.php`):** Valida CSRF, nombre (2–100 caracteres sin control chars), correo único (`User::emailExists()` + `uq_users_email`), contraseña (8–72 bytes con letra y número) y confirmación vía `User::validate()`; crea el huésped con `User::create(..., 'guest')` (`password_hash(..., PASSWORD_DEFAULT)`), inicia sesión segura con `Security::login()` y emite cookie persistente `jetlag_remember` (`Security::issueRememberCookie()`).
- **Inicio de sesión (`actions/auth-login.php`):** Valida CSRF, autentica mediante `User::authenticate()` (comparación en tiempo constante, `password_verify()`, verificación de `is_active = 1` y bloqueo por fuerza bruta en `login_attempts`), exige `role === 'guest'` y regenera el ID de sesión (`Security::login()`). Si el usuario mantiene activa la casilla *"Mantener sesión iniciada"*, emite la cookie persistente `HttpOnly` `jetlag_remember` (30 días) respaldada por `RememberToken` en `user_remember_tokens`.
- **Persistencia al cerrar el navegador y sincronización (`src/RememberToken.php`, `actions/auth-session.php`, `assets/js/main.js`):** Si el navegador se cierra y vuelve a abrir, `AuthGuard::currentActiveUser()` invoca `Security::restoreFromRememberCookie()`, valida el par `selector:validator` con `hash_equals()`, rota el validador en transacción (`FOR UPDATE`) y restaura `$_SESSION['user']`. En paralelo, `JetlagSession` (`assets/js/main.js` + `assets/js/auth.js`) mantiene un espejo no sensible en `localStorage` (`jetlag_session`), sincroniza pestañas mediante el evento `storage` y reconcilia pestañas restauradas desde caché consultando `actions/auth-session.php`.
- **Cierre de sesión (`actions/auth-logout.php`):** Exige método `POST` y token CSRF válido (`Security::requirePost()`), revoca el token persistente en MySQL, expira `jetlag_sid` y `jetlag_remember` (`Security::logout()`), limpia `localStorage` y redirige a `login.php`.
- **Guardia de rutas y redirecciones (`includes/auth_guard.php`, `Security::safeGuestRedirect()`):** `AuthGuard` centraliza `requireGuest()`, `requireAdmin()`, `requireRole()` y `currentActiveUser()` revalidando en MySQL que el usuario siga activo y tenga el rol correcto. Las redirecciones posteriores al acceso solo aceptan rutas internas de una lista blanca explícita, bloqueando *open redirects*.

### 4.3 Catálogo Público y Disponibilidad Real (Implementado)
- **Catálogo en `index.php`:** Consulta `Room::publicCatalog()` sobre `v_rooms_catalog` (`is_active = 1` y `room_type_active = 1`) para renderizar el carrusel de habitaciones con nombre, descripción, capacidad, imagen y enlace de reserva.
- **Buscador rápido (`quick-book-form`):** `assets/js/quick-book.js` valida visualmente fechas y huéspedes y redirige a `availability.php?checkin=...&checkout=...&adults=...&children=...`. Al volver con "Modificar búsqueda", prellena los parámetros en `index.php#book`.
- **Endpoint JSON (`actions/availability-search.php`):** Acepta `GET` con `checkin`, `checkout`, `adults` y `children` (opcional, `0` por defecto). Valida en servidor formato ISO (`Y-m-d`), llegada `>= hoy`, salida `> llegada`, máximo `30` noches, adultos `1..10`, niños `0..10` y total de huéspedes `1..10`; invoca `Room::availableRooms()` (`sp_available_rooms`) y responde JSON sin caché (`Cache-Control: no-store`, `Pragma: no-cache`) con HTTP `200` (resultados o vacío), `405` (método no permitido), `422` (parámetros inválidos) o `500` (error genérico sin exponer SQL, trazas ni credenciales).
- **Resultados y navegación (`availability.php` + `assets/js/availability.js`):** Gestiona estados de carga, parámetros faltantes, inválidos (`422`), error de red/servidor (`500`), sin resultados (`count = 0`) y tarjetas disponibles. Si el huésped tiene sesión PHP activa (`data-authenticated="1"`), enlaza al flujo de reserva con `room=<slug>` y criterios; si no tiene sesión, redirige a `login.php?redirect=...` preservando la ruta interna segura (`Security::safeGuestRedirect()`).

### 4.4 Flujo de Reservas de Huéspedes (Implementado)
- **Vista protegida (`reservations.php`):** Exige sesión de huésped activa mediante `AuthGuard::requireGuest()`, pobla el selector de habitaciones activas con `Room::publicCatalog()`, prellena el correo del titular y protege el formulario con `Security::csrfField()`.
- **Creación atómica y notificación (`actions/reservation-create.php`):** Valida POST + CSRF + huésped activo, obtiene `user_id` exclusivamente de la sesión PHP y valida `room_id`, fechas, estancia máxima (30 noches), huéspedes (`1..10`) y correo. Invoca `Reservation::create()` → `sp_create_reservation()`, que bloquea la habitación (`FOR UPDATE`), verifica disponibilidad (`fn_room_is_available`) y genera código único `JEX-XXXXXX`. Tras confirmar la reserva en MySQL, recupera el detalle e invoca `Mailer::sendReservationConfirmation()`; únicamente si el envío tiene éxito actualiza `confirmation_sent_at` mediante `Reservation::markNotified()`. Si el correo falla, la reserva **no** se revierte ni cancela, se registra el error vía `error_log()` y la respuesta JSON (`email_sent: false`) informa con precisión al huésped.
- **Consulta e historial (`actions/reservation-list.php`):** Exige sesión de huésped, consulta `Reservation::listByUser()` filtrado por `user_id` y devuelve estado (`confirmed`, `completed`, `cancelled`), fecha de registro, `confirmation_sent_at` y bandera `can_cancel`.
- **Cancelación segura y notificación (`actions/reservation-cancel.php`):** Valida POST + CSRF + huésped activo y ejecuta `Reservation::cancel($code, $userId)` → `sp_cancel_reservation()`, verificando propiedad (`user_id`), estado `confirmed` y `check_in > CURDATE()`, liberando disponibilidad y registrando auditoría en `reservation_audit_log`. Posteriormente envía la notificación de cancelación con `Mailer::sendReservationCancellation()` sin revertir la cancelación ante fallos SMTP.
- **Notificaciones administrativas (`actions/admin-reservation-resend.php`, `actions/admin-reservation-status.php`):** Únicamente administradores autenticados (POST + CSRF) pueden reenviar confirmaciones desde `admin/reservation-detail.php`; `Mailer` y el endpoint rechazan enviar confirmaciones para reservas con estado distinto a `confirmed`. `admin/reservations.php` muestra el indicador de envío (`Enviada` / `Pendiente`) para facilitar reintentos manuales.
- **Comprobantes reales (`actions/reservation-voucher.php`):** Verifica sesión de huésped y propiedad mediante `Reservation::findOwnedByCode($code, $userId)` antes de generar y descargar el comprobante HTML5 imprimible desde MySQL (retorna `404` ante códigos ajenos o inexistentes).

### 4.5 Gestión de Cuenta, Perfil y Archivos (Implementado)
- **Vista protegida (`account.php`):** Exige sesión activa de huésped mediante `AuthGuard::requireGuest()`. Carga los datos reales del usuario (`name`, `email`, `birth_date`, `phone`, `gender`, `avatar_path`) desde MySQL (`User::findById()`), protege el formulario con `Security::csrfField()` y conserva el diseño y Drag & Drop de `assets/css/account.css`.
- **Actualización de perfil (`actions/account-profile-update.php`):** Exige sesión de huésped, método `POST` y token CSRF válido. Valida entradas con `User::validateProfile()`, comprueba unicidad de correo excluyendo al usuario actual (`User::emailExists($email, $userId)`), actualiza `users` vía `User::updateProfile()` y sincroniza la sesión activa con `Security::syncUserSession()` sin invalidar el token CSRF.
- **Gestión segura de fotografías (`actions/account-avatar-upload.php`, `actions/account-avatar-delete.php`):**
  - Almacenamiento aislado en `assets/uploads/avatars/` (desacoplado de `assets/images/rooms/`), protegido con `.htaccess` (`Options -Indexes -ExecCGI` y bloqueo de `.php`/`.phtml`/`.phar`).
  - `ImageUploader::store()` valida código de subida, `is_uploaded_file()`, límite de 2 MB (`AVATAR_IMAGE_MAX_BYTES`), MIME real con `finfo(FILEINFO_MIME_TYPE)` y dimensiones/tipo real con `getimagesize()` (`IMAGETYPE_JPEG`, `IMAGETYPE_PNG`, `IMAGETYPE_WEBP`), generando nombres aleatorios (`avatar-<16hex>.<ext>`).
  - `User::updateAvatarPath()` actualiza `users.avatar_path` dentro de una transacción con `FOR UPDATE` y devuelve la ruta anterior para que `ImageUploader::deleteByRelativePath()` elimine el archivo previo de forma segura (previniendo *path traversal*).
- **Frontend (`assets/js/account.js`):** Consume los endpoints mediante `fetch()` con `FormData` y `csrf_token`, sin `localStorage`. Utiliza `URL.createObjectURL()` únicamente para vista previa temporal durante la carga y libera memoria con `URL.revokeObjectURL()`, actualizando textos dinámicos con `textContent`.
