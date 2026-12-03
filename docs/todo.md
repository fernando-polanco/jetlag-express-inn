# Lista de Verificación de Requisitos (To Do) — Jetlag Express Inn

Este documento da seguimiento al cumplimiento de los requisitos técnicos del proyecto, clasificando cada uno como **Implementado**, **Parcial** o **Pendiente**, junto con los componentes reales que lo respaldan.

> **Estado actual:** **Etapa 2 en desarrollo** (línea base XAMPP/BD y panel de administración implementados; vistas públicas de Etapa 1 pendientes de migración a PHP).

## Requisitos del Proyecto

- [ ] **Manejo de sesiones de usuario** — *Parcial*
  - **Implementado (Admin):** Sesiones PHP seguras en `src/Security.php` (`startSession`, `login`, `logout`, `requireAdmin`) con cookies `HttpOnly`, `SameSite=Lax`, expiración por inactividad y regeneración de ID.
  - **Implementado (Huéspedes):** `login.php`, `reservations.php`, `includes/auth_guard.php` (`AuthGuard`), `includes/public-header.php`, `actions/auth-*.php` y `actions/reservation-*.php` con sesión PHP real y validación de propiedad en servidor.
  - **Implementado (Prototipo público restante):** Simulación en `assets/js/main.js` (`window.JetlagAuth`) para `account.html` aún no migrada.
  - **Pendiente:** Integrar sesiones PHP y `AuthGuard::requireGuest()` al migrar `account.php`.

- [ ] **Protección contra ataques básicos** — *Parcial*
  - **Implementado (Backend):** Sentencias preparadas PDO (`src/Database.php`), `password_hash()` / `password_verify()` y bloqueo de fuerza bruta (`src/User.php`, `login_attempts`), escape HTML (`Security::escape()` / `e()`), tokens CSRF (`Security::csrfToken()`, `Security::requirePost()`), encabezados HTTP (`CSP`, `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`, `Permissions-Policy`, `COOP`), prevención de *open redirect* (`Security::redirect()`, `Security::safeGuestRedirect()`), guardia de roles (`includes/auth_guard.php`), protección de directorios internos (`.htaccess`) y neutralización de fórmulas CSV (`actions/admin-reservations-export.php`).
  - **Implementado (Frontend):** Validación y consumo con CSRF/JSON en `assets/js/auth.js`, `assets/js/booking.js`, validación y escape en `availability.js`.
  - **Pendiente:** Conectar el formulario de perfil (`account.html`) a endpoints PHP al migrar la vista.

- [ ] **Administrar un catálogo de una base de datos (incluir búsqueda), con un campo vinculado a otro catálogo de la misma base de datos** — *Parcial*
  - **Implementado:** Catálogo `rooms` vinculado a `room_types` en `database/schema.sql`, lógica en `src/Room.php` (`publicCatalog`, `availableRooms`, `search`) y `src/RoomType.php`, CRUD administrativo completo en `admin/`, catálogo público en `index.php` y consulta de disponibilidad en `availability.php` (`actions/availability-search.php`).
  - **Pendiente:** Creación y gestión de reservas desde `reservations.php` en Fase 3.

- [x] **Uso de vistas (snapshot), procedimientos almacenados (stored procedure) y disparadores (trigger)** — *Implementado*
  - **Componente:** `database/schema.sql` — 4 vistas (`v_rooms_catalog`, `v_reservations_detail`, `v_dashboard_summary`, `v_room_occupancy_today`), 1 función (`fn_room_is_available`), 7 procedimientos (`sp_search_rooms`, `sp_available_rooms`, `sp_create_reservation`, `sp_cancel_reservation`, `sp_set_reservation_status`, `sp_search_reservations`, `sp_occupancy_report`) y 9 triggers (`trg_*`).

- [x] **Manejo de cookies y local storage** — *Implementado*
  - **Componente:** Cookies de sesión PHP en `src/Security.php` (`jetlag_sid`), además del prototipo frontend en `assets/js/main.js` (`jetlag_session`), `assets/js/auth.js` (`jetlag_users`) y `assets/js/booking.js` (`jetlag_reservations`).

- [ ] **Subir y descargar archivos** — *Parcial*
  - **Implementado (Backend):** Carga validada y segura de imágenes de habitaciones (`src/ImageUploader.php`, `actions/admin-room-save.php`, `actions/admin-room-delete.php`), descarga de reporte CSV de reservas (`actions/admin-reservations-export.php`) y descarga de comprobantes HTML reales de reservas del huésped (`actions/reservation-voucher.php`).
  - **Implementado (Frontend):** Carga simulada de foto de perfil ya integrada en `dev` (`account.html`, `assets/js/account.js` y `assets/css/account.css`).
  - **Pendiente:** Persistencia real en servidor para la foto de perfil de `account.html` al migrar a PHP.

- [x] **Estructura y claridad en el código** — *Implementado*
  - **Componente:** Separación en capas (`config/`, `includes/`, `src/`, `actions/`, `admin/`, `database/`, `assets/`), estándares PSR-12 / MySQL / Google Style Guides documentados en `AGENTS.md`.

- [x] **Usar AJAX + JSON con un servicio Web** — *Implementado*
  - **Implementado:** Búsqueda asíncrona de habitaciones en el panel de administración (`assets/js/admin.js` → `actions/admin-room-search.php`), autenticación de huéspedes (`assets/js/auth.js` → `actions/auth-login.php`, `actions/auth-register.php`), consulta pública de disponibilidad (`assets/js/availability.js` → `actions/availability-search.php`) y flujo de reservas de huéspedes (`assets/js/booking.js` → `actions/reservation-create.php`, `actions/reservation-list.php`, `actions/reservation-cancel.php`) con estado real de notificaciones por correo (`src/Mailer.php`, `Reservation::markNotified()`, `actions/admin-reservation-resend.php`, `actions/admin-reservation-status.php`).

- [x] **Uso de JavaScript para validación y generación dinámica de contenido** — *Implementado*
  - **Componente:** Validación y renderizado dinámico en `assets/js/admin.js`, `assets/js/availability.js`, `assets/js/booking.js`, `assets/js/auth.js`, `assets/js/quick-book.js`, `assets/js/account.js` y `assets/js/main.js`.

- [x] **Diseño de interfaz con media-query-print** — *Implementado*
  - **Componente:** `assets/css/reservations.css` (`@page` y `@media print`) y comprobante HTML autónomo generado desde MySQL en `actions/reservation-voucher.php`.
