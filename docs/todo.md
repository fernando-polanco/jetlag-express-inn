# Lista de Verificación de Requisitos (To Do) — Jetlag Express Inn

Este documento da seguimiento al cumplimiento de los requisitos técnicos del proyecto, indicando el estado actual y el componente exacto que lo implementa.

> **Nota:** El proyecto se encuentra en **Etapa 1 (Frontend estático)**. Los requisitos que requieren PHP, MySQL o servicios web permanecen pendientes para la **Etapa 2**.

## Requisitos del Proyecto

- [x] **Manejo de sesiones de usuario** *(simulado en Etapa 1)*
  - **Componente:** `assets/js/main.js` (`window.JetlagAuth`: `saveSession`, `getActiveSession`, `clearSession`, `updateNavbarAuthState`) y guardia de ruta en `assets/js/booking.js` (`DOMContentLoaded` redirige a `login.html` si no hay sesión activa).
  - **Pendiente (Etapa 2):** Sesiones del lado del servidor con PHP (`$_SESSION`) e `includes/auth_guard.php`.

- [ ] **Protección contra ataques básicos**
  - **Avance actual:** Validación de entradas en frontend en `assets/js/auth.js` y `assets/js/booking.js`, y prevención de inyección de HTML al renderizar datos mediante `textContent` en `assets/js/booking.js`.
  - **Pendiente (Etapa 2):** Sentencias preparadas con PDO, `password_hash()` / `password_verify()`, escapado `htmlspecialchars()`, tokens CSRF y validación estricta en endpoints PHP (`src/`, `actions/`).

- [ ] **Administrar un catálogo de una base de datos (incluir búsqueda), con un campo vinculado a otro catálogo de la misma base de datos**
  - **Pendiente (Etapa 2):** Tablas relacionadas en MySQL (`database/schema.sql`) y CRUD con búsqueda en `src/` y `actions/`.

- [ ] **Uso de vistas (snapshot), procedimientos almacenados (stored procedure) y disparadores (trigger)**
  - **Pendiente (Etapa 2):** Definición de vistas SQL, procedimientos almacenados y triggers en `database/schema.sql`.

- [x] **Manejo de cookies y local storage**
  - **Componente:** `assets/js/main.js` (sincronización de `jetlag_session` entre `localStorage` y `document.cookie` con `SameSite=Lax` y `max-age`), `assets/js/auth.js` (`localStorage` con clave `jetlag_users`) y `assets/js/booking.js` (`localStorage` con clave `jetlag_reservations`).

- [ ] **Subir y descargar archivos**
  - **Avance actual:** La carga de foto de perfil (PNG/JPG, selector de archivos y Drag & Drop) fue desarrollada en la rama `feat/my-account` (`account.html`, `assets/js/account.js`), pendiente de integración a `dev`.
  - **Pendiente:** Integrar la carga de archivos en `dev` e implementar la funcionalidad de descarga de archivos (por ejemplo, comprobante de reserva).

- [x] **Estructura y claridad en el código**
  - **Componente:** Separación modular de vistas (`index.html`, `login.html`, `reservations.html`), estilos (`assets/css/variables.css`, `reset.css`, `style.css`, `home.css`, `auth.css`, `reservations.css`) y lógica (`assets/js/main.js`, `auth.js`, `booking.js`), siguiendo las convenciones de `AGENTS.md` (Google HTML/CSS/JS Style Guides y JSDoc).

- [ ] **Usar AJAX + JSON con un servicio Web**
  - **Pendiente (Etapa 2):** Peticiones asíncronas (`fetch`) consumiendo y enviando JSON hacia endpoints PHP en `actions/`.

- [x] **Uso de JavaScript para validación y generación dinámica de contenido**
  - **Componente:**
    - Validación: `assets/js/auth.js` (`validateName`, `validateEmail`, `validatePassword`, `validateConfirmPassword`) y `assets/js/booking.js` (validación de fechas, noches máximas, capacidad de habitación y correo).
    - Generación dinámica: `assets/js/booking.js` (`renderReservationsHistory` usando `<template id="reservation-card-template">`), `assets/js/main.js` (carruseles dinámicos, puntos de paginación y menú de usuario).

- [ ] **Diseño de interfaz con media-query-print**
  - **Pendiente:** Agregar reglas `@media print` en las hojas de estilo (`assets/css/`) para optimizar la impresión de vistas (como el comprobante o historial de reservas).
