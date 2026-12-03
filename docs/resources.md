# Recursos y Paleta de Diseño — Jetlag Express Inn

## 1. Paleta de Colores

Colores base definidos en `assets/css/variables.css`:

| Uso | Valor | Notas |
| --- | --- | --- |
| Primario (botones, acentos, hover) | `#7fc142` | Verde principal |
| Fondo oscuro (buscador y footer) | `#282834` | Gris azulado oscuro |
| Menú móvil | `#009f7f` | Verde azulado |
| Calificación (estrellas) | `#fbb234` | Amarillo/dorado |
| Texto secundario en footer | `#b6b7b9` | Gris claro |
| Texto / Fondo claro | `#fff` / `#000` | Contraste base |
| Bordes de formulario / divisor | `#d9dce1` | `--color-border` |
| Superficie sutil de sección | `#f7f8fa` | `--color-surface-subtle` |
| Texto secundario sobre fondo claro | `#5a5d66` | `--color-text-secondary` (ya usado en `auth.css`; ahora tokenizado; contraste WCAG AA) |
| Estado de error (texto / fondo) | `#c62828` / `#fdecea` | `--color-status-error` / `--color-status-error-bg` (contraste WCAG AA) |
| Estado de éxito (texto / fondo) | `#2e7d32` / `#edf7ed` | `--color-status-success` / `--color-status-success-bg` (contraste WCAG AA) |

## 2. Tipografías

- **Cuerpo:** `Poppins` (cargada desde Google Fonts).
- **Encabezados (`h1`, `h2`):** `serif` / `sans-serif` del sistema según sección.

## 3. Iconografía e Imágenes

- **Logotipo:** `assets/images/logo-airplane.svg`
- **Banners, habitaciones, galería y blog:** `assets/images/banners/`, `assets/images/rooms/`, `assets/images/gallery/`, `assets/images/`
- **Redes sociales (footer):** SVG locales en `assets/images/social/` (`facebook-icon.svg`, `instagram-icon.svg`, `twitter.svg`, `youtube.svg`).

## 4. Herramientas de Verificación (Sin integración en el código del proyecto)

- **PHP_CodeSniffer (`phpcs.phar`):** Herramienta temporal ejecutada fuera del repositorio (carpeta *scratch*, sin Composer ni archivos en el proyecto) para validar el cumplimiento de **PSR-12** en `src/`, `actions/`, `admin/`, `includes/`, `config/` y `database/`.
