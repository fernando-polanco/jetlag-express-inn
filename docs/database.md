# Base de Datos — Jetlag Express Inn

Documentación técnica del modelo de datos en MySQL/MariaDB (`InnoDB`, `utf8mb4_unicode_ci`), definido en [database/schema.sql](file:///c:/xampp/htdocs/daw/jetlag-express-inn/database/schema.sql).

## 1. Modelo Entidad-Relación

```mermaid
erDiagram
  USERS ||--o{ RESERVATIONS : "realiza"
  ROOM_TYPES ||--o{ ROOMS : "clasifica"
  ROOMS ||--o{ RESERVATIONS : "ocupa"
  RESERVATIONS ||--o{ RESERVATION_AUDIT_LOG : "registra"

  USERS {
    int id PK
    varchar name
    varchar email UK
    varchar password_hash
    enum role
    varchar avatar_path
    date birth_date
    varchar phone
    enum gender
    tinyint is_active
    timestamp created_at
    timestamp updated_at
  }

  ROOM_TYPES {
    int id PK
    varchar name UK
    varchar description
    tinyint is_active
    timestamp created_at
    timestamp updated_at
  }

  ROOMS {
    int id PK
    varchar slug UK
    varchar name UK
    int room_type_id FK
    tinyint capacity
    varchar description
    varchar image_path
    tinyint is_active
    timestamp created_at
    timestamp updated_at
  }

  RESERVATIONS {
    int id PK
    varchar code UK
    int user_id FK
    int room_id FK
    date check_in
    date check_out
    tinyint adults
    tinyint children
    varchar contact_email
    enum status
    datetime confirmation_sent_at
    timestamp created_at
    timestamp updated_at
  }

  RESERVATION_AUDIT_LOG {
    bigint id PK
    int reservation_id FK
    enum action
    enum old_status
    enum new_status
    varchar details
    timestamp changed_at
  }

  LOGIN_ATTEMPTS {
    bigint id PK
    varchar email
    varchar ip_address
    timestamp attempted_at
  }
```

## 2. Diccionario de Datos e Índices

| Tabla | Claves e Índices | Restricciones `CHECK` / `FK` | Propósito |
| --- | --- | --- | --- |
| `users` | `PK(id)`, `UQ(email)` | `role IN ('guest','admin')` | Cuentas de huéspedes y administradores. |
| `room_types` | `PK(id)`, `UQ(name)` | — | Catálogo de categorías de habitación. |
| `rooms` | `PK(id)`, `UQ(slug)`, `UQ(name)`, `IDX(room_type_id)` | `chk_rooms_capacity (1..10)`, `FK -> room_types(id)` (`ON UPDATE CASCADE ON DELETE RESTRICT`) | Catálogo de habitaciones del hotel. |
| `reservations` | `PK(id)`, `UQ(code)`, `IDX(room_id, check_in, check_out)`, `IDX(user_id)`, `IDX(status)` | `chk_reservations_dates (check_out > check_in)`, `chk_reservations_adults (>= 1)`, `FK -> users(id)`, `FK -> rooms(id)` (`RESTRICT`) | Solicitudes de reserva (sin pagos). |
| `reservation_audit_log` | `PK(id)`, `IDX(reservation_id, changed_at)` | `FK -> reservations(id)` (`ON DELETE CASCADE`) | Bitácora automática de creación, cambios de estado y ediciones. |
| `login_attempts` | `PK(id)`, `IDX(email, attempted_at)`, `IDX(ip_address, attempted_at)` | — | Control de intentos fallidos de inicio de sesión. |
| `user_remember_tokens` | `PK(id)`, `UQ(selector)`, `IDX(user_id)`, `IDX(expires_at)` | `FK -> users(id)` (`ON UPDATE CASCADE ON DELETE CASCADE`) | Tokens persistentes rotativos (`selector` + `token_hash`) para mantener la sesión de huéspedes al cerrar el navegador. |

## 3. Vistas (`VIEW`)

- `v_rooms_catalog`: Habitaciones unidas con el nombre y estado activo de su `room_types`.
- `v_reservations_detail`: Reservas con datos del huésped, habitación, tipo, noches calculadas (`DATEDIFF`) y total de huéspedes.
- `v_dashboard_summary`: Contadores agregados para el panel administrativo (habitaciones activas, tipos activos, huéspedes, reservas confirmadas/canceladas, llegadas/salidas/ocupación del día).
- `v_room_occupancy_today`: Estado diario por habitación (`inactive`, `occupied`, `free`).

## 4. Funciones y Procedimientos Almacenados

| Objeto | Tipo | Responsabilidad y Reglas |
| --- | --- | --- |
| `fn_room_is_available(room_id, check_in, check_out, exclude_id)` | `FUNCTION` | Devuelve `1` si no hay reservas `confirmed` o `completed` solapadas (`check_in < p_check_out AND check_out > p_check_in`); devuelve `0` ante fechas nulas o invertidas. |
| `sp_search_rooms(term, type_id, status)` | `PROCEDURE` | Búsqueda filtrada sobre `v_rooms_catalog` para el panel administrativo. |
| `sp_available_rooms(check_in, check_out, guests)` | `PROCEDURE` | Valida llegada ≥ hoy, salida > llegada, ≤ 30 noches y huéspedes `1..10`; devuelve habitaciones activas de tipos activos disponibles. |
| `sp_create_reservation(...)` | `PROCEDURE` | Valida fechas, huéspedes y correo; inicia transacción, bloquea la fila de `rooms` con `FOR UPDATE` para evitar reservas concurrentes sobre la misma habitación, verifica disponibilidad y genera el código `JEX-XXXXXX`. |
| `sp_set_reservation_status(code, status)` | `PROCEDURE` | Transacción con `FOR UPDATE`; permite transiciones únicamente desde `confirmed` hacia `completed` o `cancelled` (rechaza estados repetidos). `Reservation::setStatus()` valida adicionalmente en PHP que `check_in <= hoy` antes de permitir `completed`. |
| `sp_cancel_reservation(code, user_id)` | `PROCEDURE` | Transacción con `FOR UPDATE`; rechaza reservas ya canceladas o finalizadas; si `user_id` no es nulo (huésped), exige `check_in > CURDATE()`. |
| `sp_search_reservations(term, status, from, to)` | `PROCEDURE` | Consulta filtrada sobre `v_reservations_detail` para administración y exportación CSV. |
| `sp_occupancy_report(from, to)` | `PROCEDURE` | Totales de reservas no canceladas, noches y huéspedes agrupados por tipo de habitación. |

## 5. Triggers

- `trg_users_before_insert` / `trg_users_before_update`: Normalizan `email` (`LOWER(TRIM(...))`) y `name` (`TRIM(...)`).
- `trg_room_types_before_update`: Impiden desactivar un tipo si tiene habitaciones activas o reservas confirmadas vigentes.
- `trg_rooms_before_insert` / `trg_rooms_before_update`: Validan capacidad `1..10`, impiden activar una habitación con tipo inactivo y protegen reservas vigentes ante desactivación o reducción de capacidad.
- `trg_reservations_before_insert`: Exige `status = 'confirmed'`, habitación y tipo activos, llegada ≥ hoy, salida > llegada, ≤ 30 noches, adultos ≥ 1, capacidad suficiente, correo válido (normalizado antes de validar) y disponibilidad.
- `trg_reservations_before_update`: Protege inmutabilidad de `code` y `user_id`; bloquea edición de datos o cambios de estado en reservas `cancelled`/`completed`; valida habitación/tipo activos, fechas, capacidad, correo y disponibilidad si se modifican datos en reservas activas.
- `trg_reservations_after_insert` / `trg_reservations_after_update`: Insertan automáticamente el historial en `reservation_audit_log`.

## 6. Concurrencia, Zona Horaria y Migraciones

- **Concurrencia:** `sp_create_reservation` inicia transacción y bloquea la fila de `rooms` (`FOR UPDATE`) antes de evaluar `fn_room_is_available`, serializando peticiones simultáneas sobre una misma habitación y revirtiendo ante cualquier `SQLEXCEPTION` (`ROLLBACK; RESIGNAL`). `sp_cancel_reservation` bloquea la fila de `reservations` (`FOR UPDATE`) verificando `user_id`, estado y fecha de llegada. No deben invocarse dentro de una transacción ya abierta en PHP.
- **Integridad y auditoría:** `trg_reservations_before_insert` / `trg_reservations_before_update` garantizan habitación/tipo activos, fechas válidas, capacidad, inmutabilidad de `code`/`user_id` y bloqueo de edición en reservas `cancelled`/`completed`; `trg_reservations_after_insert` / `trg_reservations_after_update` registran cada creación y cambio de estado en `reservation_audit_log`.
- **Seguimiento de notificaciones (`confirmation_sent_at`):** `Reservation::markNotified()` actualiza `confirmation_sent_at = NOW()` únicamente sobre filas con `status = 'confirmed'` y solo después de que `Mailer::sendReservationConfirmation()` devuelva `true`. `v_reservations_detail` y `sp_search_reservations` exponen esta columna para el panel administrativo.
- **Propiedad de datos en consultas:** `Reservation::listByUser()` y `Reservation::findOwnedByCode()` filtran explícitamente por `user_id` sobre `v_reservations_detail` unido a `rooms` (`room_image_path`), asegurando que cada huésped acceda únicamente a sus propias reservas y comprobantes.
- **Zona horaria:** `Database::connection()` ejecuta `SET time_zone = '<offset>'` al abrir la conexión PDO para alinear `CURDATE()` y `NOW()` con `APP_TIMEZONE` (`America/Merida`).
- **Migraciones controladas:** Ubicadas en `database/migrations/` (`001-phase-0-check-constraints.sql` para restricciones `CHECK` y `002-user-profile-columns.sql` para añadir `birth_date`, `phone` y `gender` en `users`).

## 7. Respaldo de Autenticación y Perfil de Huéspedes

- **`users`:** Los registros desde `actions/auth-register.php` insertan cuentas con `role = 'guest'`, `password_hash` generado con `PASSWORD_DEFAULT` y correo único (`uq_users_email`) normalizado a minúsculas mediante `trg_users_before_insert`. `includes/auth_guard.php` consulta `users.is_active` y `users.role` en cada solicitud protegida mediante `User::findById()`.
- **Perfil y avatares (`birth_date`, `phone`, `gender`, `avatar_path`):** `User::updateProfile()` actualiza los datos del huésped autenticado validando formato de fecha (`DATE`), teléfono (`VARCHAR(20)`), género (`ENUM('femenino', 'masculino', 'otro')`) y unicidad de `email`. `User::updateAvatarPath()` actualiza `avatar_path` de forma atómica (`FOR UPDATE`) almacenando la ruta relativa en `assets/uploads/avatars/`.
- **`login_attempts`:** `User::authenticate()` consulta y registra intentos fallidos por `email` o `ip_address` dentro de la ventana `LOGIN_WINDOW_MINUTES` (15 min) con límite `LOGIN_MAX_ATTEMPTS` (5), limpiando los intentos del correo al autenticar con éxito.

## 8. Consulta Pública y Reglas de Disponibilidad

- **Catálogo público (`Room::publicCatalog()`):** Consulta `v_rooms_catalog` filtrando `is_active = 1 AND room_type_active = 1` para exponer en `index.php` únicamente habitaciones y tipos activos con su `id`, `slug`, `name`, `room_type_id`, `room_type_name`, `capacity`, `description` e `image_path`.
- **Disponibilidad real (`Room::availableRooms()` → `sp_available_rooms`):** El endpoint `GET actions/availability-search.php` valida los parámetros en PHP y delega en `sp_available_rooms(check_in, check_out, total_guests)`, el cual filtra habitaciones activas de tipos activos con `capacity >= total_guests` y evalúa `fn_room_is_available(room_id, check_in, check_out, NULL) = 1`.
- **Regla de superposición y reservas:** Una habitación se considera ocupada cuando existe una reserva en `reservations` con `status IN ('confirmed', 'completed')` tal que `check_in < fecha_salida_solicitada AND check_out > fecha_llegada_solicitada`. Las reservas con `status = 'cancelled'` no bloquean la disponibilidad.
