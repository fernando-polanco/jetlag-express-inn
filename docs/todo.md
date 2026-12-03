# Lista de Verificación de Requisitos (To Do) — Jetlag Express Inn

Este documento da seguimiento al cumplimiento de los requisitos técnicos del proyecto, clasificando cada uno como **Implementado**, **Parcial** o **Pendiente**, junto con los componentes reales que lo respaldan.

> **Estado actual:** **Etapa 2 (Fase 7 de integración y QA)**: todas las vistas públicas migradas a PHP (`index.php`, `rooms.php`, `about.php`, `availability.php`, `login.php`, `reservations.php`, `account.php`, `contact.php`), parciales centralizados, simulaciones `localStorage` eliminadas y panel administrativo endurecido. Pendiente validación manual de envío SMTP en entorno configurado.

## Requisitos del Proyecto

- [x] **Manejo de sesiones de usuario** — *Implementado*
  - **Implementado (Admin):** Sesiones PHP seguras en `src/Security.php` (`startSession`, `login`, `logout`, `requireAdmin`) con cookies `HttpOnly`, `SameSite=Lax`, expiración por inactividad y regeneración de ID.
  - **Implementado (Huéspedes):** `login.php`, `reservations.php`, `account.php`, `includes/auth_guard.php` (`AuthGuard`), `includes/public-header.php`, `actions/auth-*.php`, `actions/reservation-*.php` y `actions/account-*.php` con sesión PHP real, sincronización en caliente (`Security::syncUserSession()`) y validación de propiedad en servidor.

- [x] **Protección contra ataques básicos** — *Implementado*
  - **Implementado (Backend):** Sentencias preparadas PDO (`src/Database.php`), `password_hash()` / `password_verify()` y bloqueo de fuerza bruta (`src/User.php`, `login_attempts`), escape HTML (`Security::escape()` / `e()`), tokens CSRF (`Security::csrfToken()`, `Security::requirePost()`), encabezados HTTP (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP`), prevención de *open redirect* (`Security::redirect()`, `Security::safeGuestRedirect()`), guardia de roles (`includes/auth_guard.php`), protección de directorios internos y de carga (`.htaccess` en `assets/images/rooms/` y `assets/uploads/avatars/`) y neutralización de fórmulas CSV (`actions/admin-reservations-export.php`).
  - **Implementado (Frontend):** Validación y consumo con CSRF/JSON en `assets/js/auth.js`, `assets/js/booking.js`, `assets/js/account.js` y validación/escape en `availability.js`.

- [x] **Administrar un catálogo de una base de datos (incluir búsqueda), con un campo vinculado a otro catálogo de la misma base de datos** — *Implementado*
  - **Implementado:** Catálogo `rooms` vinculado a `room_types` en `database/schema.sql`, lógica en `src/Room.php` (`publicCatalog`, `availableRooms`, `search`) y `src/RoomType.php`, CRUD administrativo completo en `admin/` con búsqueda asíncrona (`actions/admin-room-search.php`, `assets/js/admin.js`), catálogo público en `index.php`, disponibilidad en `availability.php` (`actions/availability-search.php`) y reservas en `reservations.php`.

- [x] **Uso de vistas (snapshot), procedimientos almacenados (stored procedure) y disparadores (trigger)** — *Implementado*
  - **Componente:** `database/schema.sql` — 4 vistas (`v_rooms_catalog`, `v_reservations_detail`, `v_dashboard_summary`, `v_room_occupancy_today`), 1 función (`fn_room_is_available`), 7 procedimientos (`sp_search_rooms`, `sp_available_rooms`, `sp_create_reservation`, `sp_cancel_reservation`, `sp_set_reservation_status`, `sp_search_reservations`, `sp_occupancy_report`) y 9 triggers (`trg_*`).

- [x] **Manejo de cookies y almacenamiento de sesión** — *Implementado*
  - **Componente:** Cookies de sesión PHP seguras (`jetlag_sid`, `HttpOnly`, `SameSite=Lax`, expiración por inactividad y regeneración de ID) en `src/Security.php`, persistencia al cerrar el navegador para huéspedes mediante cookie `HttpOnly` rotativa (`jetlag_remember`, `src/RememberToken.php`, tabla `user_remember_tokens` y casilla *"Mantener sesión iniciada"* en `login.php`), más sincronización cliente en `localStorage` (`jetlag_session` en `assets/js/main.js`, `assets/js/auth.js` y `actions/auth-session.php`) para mantener estado y sincronizar pestañas. La fuente de verdad de autenticación sigue siendo PHP + MySQL.

- [x] **Subir y descargar archivos** — *Implementado*
  - **Implementado (Backend):** Carga validada y segura de imágenes de habitaciones (`src/ImageUploader.php`, `actions/admin-room-save.php`, `actions/admin-room-delete.php`), carga/sustitución/eliminación segura de fotografías de perfil en `assets/uploads/avatars/` (`actions/account-avatar-upload.php`, `actions/account-avatar-delete.php`, `User::updateAvatarPath()`), descarga de reporte CSV de reservas (`actions/admin-reservations-export.php`) y descarga de comprobantes HTML reales de reservas del huésped (`actions/reservation-voucher.php`).
  - **Implementado (Frontend):** Carga Drag & Drop y vista previa temporal con `URL.createObjectURL()` + `URL.revokeObjectURL()` y persistencia real vía `fetch()` en `account.php` y `assets/js/account.js`.

- [x] **Estructura y claridad en el código** — *Implementado*
  - **Componente:** Separación en capas (`config/`, `includes/`, `src/`, `actions/`, `admin/`, `database/`, `assets/`), estándares PSR-12 / MySQL / Google Style Guides documentados en `AGENTS.md`.

- [x] **Usar AJAX + JSON con un servicio Web** — *Implementado*
  - **Implementado:** Búsqueda asíncrona de habitaciones en el panel de administración (`assets/js/admin.js` → `actions/admin-room-search.php`), autenticación de huéspedes (`assets/js/auth.js` → `actions/auth-login.php`, `actions/auth-register.php`), consulta pública de disponibilidad (`assets/js/availability.js` → `actions/availability-search.php`) y flujo de reservas de huéspedes (`assets/js/booking.js` → `actions/reservation-create.php`, `actions/reservation-list.php`, `actions/reservation-cancel.php`) con estado real de notificaciones por correo (`src/Mailer.php`, `Reservation::markNotified()`, `actions/admin-reservation-resend.php`, `actions/admin-reservation-status.php`).

- [x] **Uso de JavaScript para validación y generación dinámica de contenido** — *Implementado*
  - **Componente:** Validación y renderizado dinámico en `assets/js/admin.js`, `assets/js/availability.js`, `assets/js/booking.js`, `assets/js/auth.js`, `assets/js/quick-book.js`, `assets/js/account.js` y `assets/js/main.js`.

- [x] **Diseño de interfaz con media-query-print** — *Implementado*
  - **Componente:** `assets/css/reservations.css` (`@page` y `@media print`) y comprobante HTML autónomo generado desde MySQL en `actions/reservation-voucher.php`.
