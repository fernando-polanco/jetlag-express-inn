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
│   │   ├── auth.css          # Estilos de formularios, validación y tarjetas de acceso
│   │   └── reservations.css  # Estilos de nueva reserva e historial de reservas
│   ├── js/
│   │   ├── main.js           # Sesión simulada (JetlagAuth), navbar, menú móvil, carruseles
│   │   ├── auth.js           # Lógica de pestañas login/registro y validación de usuarios
│   │   └── booking.js        # Protección de ruta, validación de reservas e historial dinámico
│   ├── images/               # Logotipo, banners, habitaciones, galería, blog e íconos sociales
│   └── team/                 # Fotografías del equipo
├── docs/
│   ├── architecture.md       # Arquitectura actual y flujos del sistema
│   ├── resources.md          # Paleta de colores, tipografías e iconografía
│   └── todo.md               # Seguimiento de requisitos del proyecto
├── index.html                # Landing page, catálogo resumido y buscador rápido
├── login.html                # Inicio de sesión y registro de huéspedes
├── reservations.html         # Formulario de solicitud de reserva e historial del usuario
├── AGENTS.md                 # Reglas operativas, arquitectura y guías de estilo
└── README.md                 # Presentación del proyecto e integrantes
```

---

## 3. Componentes y Responsabilidades

### 3.1 Capa de Presentación (Vistas HTML)
Todas las vistas comparten la misma estructura de `<header>`, `<nav>` y `<footer>` para facilitar su futura extracción a parciales PHP (`includes/`):
- **`index.html`**: Presenta el carrusel principal, buscador rápido de disponibilidad, sección informativa, catálogo de habitaciones, servicios, galería, noticias y contacto.
- **`login.html`**: Contiene las pestañas interactivas de **Iniciar sesión** y **Crear cuenta**.
- **`reservations.html`**: Vista protegida por sesión que ofrece las pestañas **Nueva reserva** y **Mis reservas**.

### 3.2 Capa de Estilos (CSS Modular)
- **`variables.css`**: Define la paleta cromática y fuentes en `:root`.
- **`style.css`**: Implementa la barra de navegación fija/responsiva, el menú desplegable del usuario autenticado (`#user-dropdown`), carruseles reutilizables y el pie de página.
- **`home.css`**, **`auth.css`**, **`reservations.css`**: Hojas de estilo específicas por vista siguiendo enfoque *mobile-first* (`min-width`).

### 3.3 Capa de Lógica Frontend (JavaScript ES6+)
- **`main.js`**:
  - Expone `window.JetlagAuth` (`saveSession`, `getActiveSession`, `clearSession`, `updateNavbarAuthState`).
  - Sincroniza la sesión entre `localStorage` (`jetlag_session`) y la cookie `jetlag_session` (`SameSite=Lax`).
  - Controla la visibilidad de `#nav-reserve-item`, `#nav-auth-item` y `#nav-user-item`.
- **`auth.js`**:
  - Valida nombre, correo electrónico, longitud de contraseña y confirmación de contraseña.
  - Almacena y consulta cuentas registradas en `localStorage` (`jetlag_users`).
- **`booking.js`**:
  - Verifica sesión activa al cargar `reservations.html`; si no existe, redirige a `login.html?redirect=...`.
  - Valida fechas (check-in/check-out, máximo 30 noches), capacidad de huéspedes por habitación y correo de contacto.
  - Genera códigos únicos de reserva (`JEX-XXXXXX`), persiste en `localStorage` (`jetlag_reservations`), simula la notificación por correo y renderiza dinámicamente las tarjetas de historial mediante `<template id="reservation-card-template">`.

---

## 4. Flujo de Navegación y Reservas (Etapa 1)

```mermaid
flowchart TD
  A["index.html (Público)"] -->|Clic en Iniciar sesión| B["login.html"]
  A -->|Clic en Reservar / Mis reservas| C{"¿Sesión activa?"}
  C -->|No| B
  C -->|Sí| D["reservations.html"]
  B -->|Login o Registro válido| E["Guardar sesión en localStorage + Cookie"]
  E --> D
  D -->|Enviar formulario válido| F["Guardar en localStorage (jetlag_reservations)"]
  F --> G["Mostrar confirmación visual y correo simulado"]
  G --> H["Actualizar historial en #mis-reservas"]
```
