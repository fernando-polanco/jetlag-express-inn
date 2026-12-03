# Arquitectura del Proyecto — Jetlag Express Inn

## 1. Resumen y Etapa Actual

**Jetlag Express Inn** es una aplicación web para la gestión de reservas hoteleras cerca del aeropuerto, estructurada en dos etapas:

- **Etapa 1 (Actual):** Prototipo frontend estático e interactivo con HTML5, CSS3 y JavaScript Vanilla (ES6+), sin frameworks ni herramientas de build, utilizando `localStorage` y cookies como persistencia temporal simulada.
- **Etapa 2 (Objetivo):** Migración a backend funcional en PHP 8.x puro + MySQL/MariaDB (PDO) + notificaciones reales por correo electrónico.

---

## 2. Estructura Actual (Etapa 1)

```text
jetlag-express-inn/
├── assets/
│   ├── css/
│   │   ├── reset.css         # Normalización base de elementos HTML
│   │   ├── variables.css     # Tokens de diseño (colores, tipografías)
│   │   ├── style.css         # Estilos globales (header, navbar, menú usuario, footer, botones)
│   │   ├── home.css          # Estilos específicos de la página principal (index.html)
│   │   ├── availability.css  # Estilos de la vista independiente de disponibilidad
│   │   ├── auth.css          # Estilos de formularios, validación y tarjetas de acceso
│   │   └── reservations.css  # Estilos de nueva reserva e historial de reservas
│   ├── js/
│   │   ├── main.js           # Sesión simulada (JetlagAuth), navbar, menú móvil, carruseles
│   │   ├── rooms-data.js     # Catálogo ROOMS, fechas, disponibilidad, validaciones y URLs (JetlagRooms)
│   │   ├── quick-book.js     # Validación, precarga y redirección de #quick-book-form en index.html
│   │   ├── availability.js   # Consulta de disponibilidad, estados y tarjetas en availability.html
│   │   ├── auth.js           # Lógica de pestañas login/registro y validación de usuarios
│   │   └── booking.js        # Protección de ruta, formulario de reserva e historial dinámico
│   ├── images/               # Logotipo, banners, habitaciones, galería, blog e íconos sociales
│   └── team/                 # Fotografías del equipo
├── docs/
│   ├── architecture.md       # Arquitectura actual y flujos del sistema
│   ├── resources.md          # Paleta de colores, tipografías e iconografía
│   └── todo.md               # Seguimiento de requisitos del proyecto
├── index.html                # Landing page, catálogo resumido y buscador rápido
├── availability.html         # Vista independiente de resultados de disponibilidad
├── login.html                # Inicio de sesión y registro de huéspedes
├── reservations.html         # Formulario de solicitud de reserva e historial del usuario
├── AGENTS.md                 # Reglas operativas, arquitectura y guías de estilo
└── README.md                 # Presentación del proyecto e integrantes
```

---

## 3. Componentes y Responsabilidades

### 3.1 Capa de Presentación (Vistas HTML)
Todas las vistas comparten la misma estructura de `<header>`, `<nav>` y `<footer>` para facilitar su futura extracción a parciales PHP (`includes/`):
- **`index.html`**: Presenta el carrusel principal, el buscador rápido de disponibilidad (`#quick-book-form`), sección informativa, catálogo de habitaciones, servicios, galería, noticias y contacto.
- **`availability.html`**: Vista pública independiente que recibe los criterios por URL, muestra el resumen de búsqueda y las habitaciones disponibles, maneja estados de error/ausencia de parámetros/sin disponibilidad y enlaza a reservación o inicio de sesión.
- **`login.html`**: Contiene las pestañas interactivas de **Iniciar sesión** y **Crear cuenta**.
- **`reservations.html`**: Vista protegida por sesión que ofrece las pestañas **Nueva reserva** y **Mis reservas**.

### 3.2 Capa de Estilos (CSS Modular)
- **`variables.css`**: Define la paleta cromática y fuentes en `:root`.
- **`style.css`**: Implementa la barra de navegación fija/responsiva, el menú desplegable del usuario autenticado (`#user-dropdown`), carruseles reutilizables y el pie de página.
- **`home.css`**, **`auth.css`**, **`reservations.css`**: Hojas de estilo específicas por vista siguiendo enfoque *mobile-first* (`min-width`). `reservations.css` incluye además reglas `@page` y `@media print` para optimizar la impresión de confirmaciones e historial.

### 3.3 Capa de Lógica Frontend (JavaScript ES6+)
- **`main.js`**:
  - Expone `window.JetlagAuth` (`saveSession`, `getActiveSession`, `clearSession`, `updateNavbarAuthState`).
  - Sincroniza la sesión entre `localStorage` (`jetlag_session`) y la cookie `jetlag_session` (`SameSite=Lax`).
  - Controla la visibilidad de `#nav-reserve-item`, `#nav-auth-item` y `#nav-user-item`.
- **`rooms-data.js`**:
  - Expone `window.JetlagRooms` con el catálogo oficial de 8 habitaciones (`ROOMS`), utilidades de fechas ISO, acceso a `localStorage` (`jetlag_reservations`), cálculo de disponibilidad (`isRoomAvailable`, `getAvailableRooms`), validadores compartidos y construcción de URLs con `URLSearchParams` (`buildAvailabilityUrl`, `buildModifySearchUrl`, `buildReservationUrl`).
- **`quick-book.js`**:
  - Controla `#quick-book-form` en `index.html`, aplica restricciones dinámicas de fechas (`min`), precarga criterios al regresar con "Modificar búsqueda", valida entradas con `JetlagRooms` y redirige a `availability.html?checkin=...&checkout=...&adults=...&children=...`.
- **`availability.js`**:
  - Lee y valida los parámetros URL en `availability.html`, consulta `JetlagRooms.getAvailableRooms()`, gestiona los estados (carga, parámetros ausentes, parámetros inválidos, error de datos, sin disponibilidad y resultados con `<template id="availability-card-template">`), actualiza los enlaces de "Modificar búsqueda" y resuelve la navegación hacia `reservations.html` o `login.html?redirect=...`.
- **`auth.js`**:
  - Valida nombre, correo electrónico, longitud de contraseña y confirmación de contraseña.
  - Almacena y consulta cuentas registradas en `localStorage` (`jetlag_users`) y valida que `redirect` apunte únicamente a rutas internas permitidas (`reservations.html` o `account.html`).
- **`booking.js`**:
  - Verifica sesión activa al cargar `reservations.html`; si no existe, redirige a `login.html?redirect=...`.
  - Consume `window.JetlagRooms` para validar fechas, capacidad y disponibilidad, precarga parámetros URL (`room`, `checkin`, `checkout`, `adults`, `children`) mediante `applyQueryPrefill()`, genera códigos únicos (`JEX-XXXXXX`), persiste en `localStorage` y renderiza el historial con `<template id="reservation-card-template">`.
  - Genera y descarga comprobantes HTML5 autónomos (`comprobante-JEX-XXXXXX.html`) mediante `Blob` y `URL.createObjectURL` verificando propiedad de la reserva (`findOwnedReservationByCode`) y escapando datos dinámicos (`escapeHtml`).

---

## 4. Flujo de Navegación y Reservas (Etapa 1)

```mermaid
flowchart TD
  A["index.html (Público)"] -->|Enviar #quick-book-form válido| AV["availability.html?checkin=...&checkout=...&adults=...&children=..."]
  AV -->|Modificar búsqueda| A
  AV -->|Seleccionar habitación| C{"¿Sesión activa?"}
  A -->|Clic en Iniciar sesión| B["login.html"]
  A -->|Clic en Reservar / Catálogo| C
  C -->|No| B2["login.html?redirect=reservations.html?..."]
  B2 -->|Login o Registro válido| E["Guardar sesión en localStorage + Cookie"]
  B -->|Login o Registro válido| E
  C -->|Sí| D["reservations.html (precarga URL)"]
  E --> D
  D -->|Enviar formulario válido| F["Guardar en localStorage (jetlag_reservations)"]
  F --> G["Mostrar confirmación visual y correo simulado"]
  G --> H["Actualizar historial en #mis-reservas"]
  G --> I["Descargar comprobante (.html) o imprimir (@media print)"]
  H --> I
```
