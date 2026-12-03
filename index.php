<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$guestUser = AuthGuard::currentActiveUser();
$isGuestLoggedIn = $guestUser !== null && ($guestUser['role'] ?? '') === 'guest';

$rooms = [];
$catalogUnavailable = false;
try {
    $rooms = Room::publicCatalog();
} catch (Throwable $e) {
    $catalogUnavailable = true;
    error_log('Public catalog error: ' . $e->getMessage());
}

$pageTitle = 'Inicio';
$pageStyles = ['assets/css/home.css'];
$pageScripts = ['assets/js/rooms-data.js', 'assets/js/quick-book.js'];

require __DIR__ . '/includes/public-header.php';
?>

  <main>
    <section id="home" class="home">
      <div class="content">
        <div class="carousel" data-carousel="hero" data-items-sm="1" data-items-md="1" data-items-lg="1">
          <div class="carousel-viewport">
            <div class="carousel-track">
              <div class="item">
                <img src="<?= e(url('assets/images/banners/banner-1.png')) ?>" alt="Vista exterior de Jetlag Express Inn">
                <div class="text">
                  <h1>Disfruta tu Estancia</h1>
                  <p>Descansa sin preocupaciones a pocos minutos del aeropuerto, con confort pensado para viajeros.</p>
                  <div class="flex">
                    <a href="#about" class="primary-btn">CONOCER MÁS</a>
                    <a href="#contact" class="secondary-btn">CONTÁCTANOS</a>
                  </div>
                </div>
              </div>
              <div class="item">
                <img src="<?= e(url('assets/images/banners/banner-2.png')) ?>" alt="Alberca y área lounge del hotel">
                <div class="text">
                  <h1>Descanso Inmediato</h1>
                  <p>Espacios tranquilos, atención 24 horas y todo lo necesario para recuperarte de tu vuelo.</p>
                  <div class="flex">
                    <a href="#about" class="primary-btn">CONOCER MÁS</a>
                    <a href="#contact" class="secondary-btn">CONTÁCTANOS</a>
                  </div>
                </div>
              </div>
              <div class="item">
                <img src="<?= e(url('assets/images/banners/banner-3.png')) ?>" alt="Suite confortable del hotel">
                <div class="text">
                  <h1>Tu Escala Ideal</h1>
                  <p>Habitaciones modernas, Wi-Fi de alta velocidad y un ambiente diseñado para tu bienestar.</p>
                  <div class="flex">
                    <a href="#about" class="primary-btn">CONOCER MÁS</a>
                    <a href="#contact" class="secondary-btn">CONTÁCTANOS</a>
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="carousel-nav">
            <button type="button" class="carousel-prev" aria-label="Banner anterior">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
            </button>
            <button type="button" class="carousel-next" aria-label="Siguientes banners">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </button>
          </div>
        </div>
      </div>
    </section>

    <section id="book" class="book">
      <div class="container flex_space">
        <div class="text">
          <h1><span>Reserva </span> tus Habitaciones</h1>
        </div>
        <div class="form">
          <div id="quick-book-feedback" class="quick-book-feedback" role="alert" aria-live="polite" hidden></div>
          <form class="grid" id="quick-book-form" method="get" action="<?= e(url('availability.php')) ?>" novalidate>
            <div class="quick-book-field">
              <label for="quick-check-in">Llegada</label>
              <input type="date" id="quick-check-in" name="checkin" required>
              <span id="quick-check-in-error" class="quick-book-error" aria-live="polite"></span>
            </div>
            <div class="quick-book-field">
              <label for="quick-check-out">Salida</label>
              <input type="date" id="quick-check-out" name="checkout" required>
              <span id="quick-check-out-error" class="quick-book-error" aria-live="polite"></span>
            </div>
            <div class="quick-book-field">
              <label for="quick-adults">Adultos</label>
              <input type="number" id="quick-adults" name="adults" min="1" max="10" step="1" inputmode="numeric"
                placeholder="Ej. 2" required>
              <span id="quick-adults-error" class="quick-book-error" aria-live="polite"></span>
            </div>
            <div class="quick-book-field">
              <label for="quick-children">Niños</label>
              <input type="number" id="quick-children" name="children" min="0" max="10" step="1" inputmode="numeric"
                placeholder="Ej. 0">
              <span id="quick-children-error" class="quick-book-error" aria-live="polite"></span>
            </div>
            <div class="quick-book-submit">
              <button type="submit" class="primary-btn quick-book-btn">CONSULTAR DISPONIBILIDAD</button>
            </div>
          </form>
        </div>
      </div>
    </section>

    <section id="about" class="about top">
      <div class="container flex">
        <div class="left">
          <div class="heading">
            <h1>BIENVENIDOS</h1>
            <h2>Jetlag Express Inn</h2>
          </div>
          <p>En Jetlag Express Inn combinamos practicidad y descanso para quienes viajan por negocios o placer.
            Ofrecemos habitaciones insonorizadas, registro ágil, servicio continuo y una ubicación estratégica para que
            aproveches cada hora de tu viaje sin estrés ni contratiempos.</p>
          <a href="#services" class="primary-btn">SOBRE NOSOTROS</a>
        </div>
        <div class="right">
          <img src="<?= e(url('assets/images/about.png')) ?>" alt="Instalaciones de Jetlag Express Inn">
        </div>
      </div>
    </section>

    <section class="counter top">
      <div class="container grid">
        <div class="box">
          <h1>2500</h1>
          <hr>
          <span>Huéspedes</span>
        </div>
        <div class="box">
          <h1>1250</h1>
          <hr>
          <span>Clientes Satisfechos</span>
        </div>
        <div class="box">
          <h1>150</h1>
          <hr>
          <span>Personal Especializado</span>
        </div>
        <div class="box">
          <h1>3550</h1>
          <hr>
          <span>Reservas Completadas</span>
        </div>
      </div>
    </section>

    <section id="rooms" class="rooms">
      <div class="container top">
        <div class="heading">
          <h1>EXPLORA</h1>
          <h2>Nuestras Habitaciones</h2>
          <p>Elige la opción que mejor se adapte a tu escala, viaje de negocios o estancia en familia.</p>
        </div>

        <div class="content mtop">
<?php if ($catalogUnavailable) : ?>
          <p role="alert">No fue posible cargar el catálogo de habitaciones en este momento.</p>
<?php elseif ($rooms === []) : ?>
          <p>No hay habitaciones disponibles en el catálogo en este momento.</p>
<?php else : ?>
          <div class="carousel rooms-carousel" data-carousel="rooms" data-items-sm="1" data-items-md="2"
            data-items-lg="3" data-gap-md="10" data-gap-lg="40">
            <div class="carousel-viewport">
              <div class="carousel-track">
<?php foreach ($rooms as $room) : ?>
<?php
    $imageFile = trim((string) ($room['image_path'] ?? ''));
    if ($imageFile === '') {
        $imageFile = 'room-1.png';
    }
    $capacity = (int) $room['capacity'];
    $capacityLabel = $capacity === 1 ? 'Huésped máx.' : 'Huéspedes máx.';
    $reserveTarget = '/reservations.html?room=' . rawurlencode((string) $room['slug']) . '#nueva-reserva';
    $reserveHref = $isGuestLoggedIn
        ? url(ltrim($reserveTarget, '/'))
        : url('login.php?redirect=' . rawurlencode($reserveTarget));
?>
                <div class="items">
                  <div class="image">
                    <img src="<?= e(url('assets/images/rooms/' . $imageFile)) ?>"
                      alt="<?= e((string) $room['name']) ?>">
                  </div>
                  <div class="text">
                    <h2><?= e((string) $room['name']) ?></h2>
                    <div class="rate flex" aria-label="Tipo <?= e((string) $room['room_type_name']) ?>">
                      <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                      <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                      <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                      <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                      <span class="material-symbols-outlined icon-filled" aria-hidden="true">star</span>
                    </div>
                    <p><?= e((string) ($room['description'] ?? '')) ?></p>
                    <div class="button flex">
                      <a href="<?= e($reserveHref) ?>" class="primary-btn">RESERVAR</a>
                      <h3><?= e((string) $capacity) ?> <span><br><?= e($capacityLabel) ?></span></h3>
                    </div>
                  </div>
                </div>
<?php endforeach; ?>
              </div>
            </div>
            <div class="carousel-nav">
              <button type="button" class="carousel-prev" aria-label="Habitaciones anteriores">
                <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
              </button>
              <button type="button" class="carousel-next" aria-label="Siguientes habitaciones">
                <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
              </button>
            </div>
          </div>
<?php endif; ?>
        </div>
      </div>
    </section>

    <section id="gallery" class="gallery">
      <div class="container top">
        <div class="heading">
          <h1>FOTOS</h1>
          <h2>Nuestra Galería</h2>
          <p>Recorre nuestros espacios diseñados para tu comodidad antes y después de cada vuelo.</p>
        </div>
      </div>

      <div class="content mtop">
        <div class="carousel gallery-carousel" data-carousel="gallery" data-items-sm="1" data-items-md="4"
          data-items-lg="6" data-autoplay="true">
          <div class="carousel-viewport">
            <div class="carousel-track">
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-1.png')) ?>" alt="Recepción y lobby del hotel">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Lobby Principal</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-2.png')) ?>" alt="Área de alberca y descanso">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Zona de Alberca</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-3.png')) ?>" alt="Restaurante del hotel">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Restaurante</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-4.png')) ?>" alt="Suite iluminada">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Suites</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-5.png')) ?>" alt="Área de spa y relajación">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Spa y Bienestar</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-6.png')) ?>" alt="Terraza al atardecer">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Terraza Lounge</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-4.png')) ?>" alt="Detalles de habitación">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Confort Interior</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-3.png')) ?>" alt="Gastronomía local e internacional">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Gastronomía</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-1.png')) ?>" alt="Salas de espera ejecutivas">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Salas Lounge</h3>
                </div>
              </div>
              <div class="items">
                <div class="img">
                  <img src="<?= e(url('assets/images/gallery/gallery-6.png')) ?>" alt="Vista nocturna de la terraza">
                </div>
                <div class="overlay">
                  <span class="material-symbols-outlined gallery-plus" aria-hidden="true">add</span>
                  <h3>Vista Nocturna</h3>
                </div>
              </div>
            </div>
          </div>
          <div class="carousel-nav">
            <button type="button" class="carousel-prev" aria-label="Fotos anteriores de la galería">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_left</span>
            </button>
            <button type="button" class="carousel-next" aria-label="Siguientes fotos de la galería">
              <span class="material-symbols-outlined" aria-hidden="true">chevron_right</span>
            </button>
          </div>
        </div>
      </div>
    </section>

    <section id="services" class="services top">
      <div class="container">
        <div class="heading">
          <h1>SERVICIOS</h1>
          <h2>Nuestros Servicios</h2>
          <p>Comodidades pensadas para hacer tu estancia más práctica y placentera.</p>
        </div>

        <div class="content flex_space">
          <div class="left grid2">
            <div class="box">
              <div class="text">
                <span class="material-symbols-outlined" aria-hidden="true">local_bar</span>
                <h3>Bar y Bebidas</h3>
              </div>
            </div>
            <div class="box">
              <div class="text">
                <span class="material-symbols-outlined" aria-hidden="true">fitness_center</span>
                <h3>Gimnasio 24h</h3>
              </div>
            </div>
            <div class="box">
              <div class="text">
                <span class="material-symbols-outlined" aria-hidden="true">restaurant</span>
                <h3>Restaurante</h3>
              </div>
            </div>
            <div class="box">
              <div class="text">
                <span class="material-symbols-outlined" aria-hidden="true">spa</span>
                <h3>Spa y Relajación</h3>
              </div>
            </div>
          </div>
          <div class="right">
            <img src="<?= e(url('assets/images/service.png')) ?>" alt="Servicios de Jetlag Express Inn">
          </div>
        </div>
      </div>
    </section>

    <section class="Customer top">
      <div class="container">
        <div class="carousel testimonials-carousel" data-carousel="testimonials" data-items-sm="1" data-items-md="1"
          data-items-lg="1" data-dots="true">
          <div class="carousel-viewport">
            <div class="carousel-track">
              <div class="item">
                <span class="material-symbols-outlined quote-icon" aria-hidden="true">format_quote</span>
                <p>Excelente ubicación tras un vuelo largo. El registro fue rapidísimo, la habitación completamente
                  silenciosa y el desayuno estuvo listo desde muy temprano para mi siguiente conexión.</p>
                <h3>Julia Robertson</h3>
                <span>Huésped frecuente</span>
              </div>
              <div class="item">
                <span class="material-symbols-outlined quote-icon" aria-hidden="true">format_quote</span>
                <p>Me hospedé en la Suite Junior por un viaje de trabajo y el internet funcionó sin fallas para mis
                  videollamadas. El personal siempre fue atento y amable.</p>
                <h3>Carlos Mendoza</h3>
                <span>Viajero de negocios</span>
              </div>
              <div class="item">
                <span class="material-symbols-outlined quote-icon" aria-hidden="true">format_quote</span>
                <p>Viajamos en familia y la Suite Familiar nos dio todo el espacio que necesitábamos. Muy limpio,
                  cómodo y con una alberca ideal para relajarse.</p>
                <h3>Sofía Navarro</h3>
                <span>Estancia familiar</span>
              </div>
            </div>
          </div>
          <div class="carousel-dots" aria-label="Paginación de testimonios"></div>
        </div>
      </div>
    </section>

    <section id="news" class="news top rooms">
      <div class="container">
        <div class="heading">
          <h1>NOTICIAS</h1>
          <h2>Últimas Novedades</h2>
          <p>Entérate de nuestras renovaciones, consejos de viaje y novedades del hotel.</p>
        </div>

        <div class="content flex">
          <div class="left grid2">
            <article class="items">
              <div class="image">
                <img src="<?= e(url('assets/images/blog-1.png')) ?>" alt="Artículo de noticias del hotel 1">
              </div>
              <div class="text">
                <h2>Cómo superar el jetlag en 24 horas</h2>
                <div class="admin flex">
                  <span class="material-symbols-outlined" aria-hidden="true">person</span>
                  <span>Admin</span>
                  <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
                  <span>500</span>
                  <span class="material-symbols-outlined" aria-hidden="true">chat_bubble</span>
                </div>
                <p>Consejos prácticos de hidratación, iluminación y descanso para adaptarte rápido a un nuevo huso
                  horario.</p>
              </div>
            </article>
            <article class="items">
              <div class="image">
                <img src="<?= e(url('assets/images/blog-2.png')) ?>" alt="Artículo de noticias del hotel 2">
              </div>
              <div class="text">
                <h2>Nueva carta de temporada en restaurante</h2>
                <div class="admin flex">
                  <span class="material-symbols-outlined" aria-hidden="true">person</span>
                  <span>Admin</span>
                  <span class="material-symbols-outlined" aria-hidden="true">favorite</span>
                  <span>500</span>
                  <span class="material-symbols-outlined" aria-hidden="true">chat_bubble</span>
                </div>
                <p>Platillos frescos disponibles las 24 horas para viajeros que llegan en horarios nocturnos.</p>
              </div>
            </article>
          </div>

          <div class="right">
            <div class="box flex">
              <div class="img">
                <img src="<?= e(url('assets/images/blog-s1.png')) ?>" alt="Publicación reciente 1">
              </div>
              <div class="stext">
                <h2>Check-in exprés disponible</h2>
                <p>Agiliza tu llegada confirmando tu reserva en línea antes de abordar.</p>
              </div>
            </div>
            <div class="box flex">
              <div class="img">
                <img src="<?= e(url('assets/images/blog-s2.png')) ?>" alt="Publicación reciente 2">
              </div>
              <div class="stext">
                <h2>Renovación en área de spa</h2>
                <p>Nuevos tratamientos relajantes pensados para aliviar la tensión de vuelo.</p>
              </div>
            </div>
            <div class="box flex">
              <div class="img">
                <img src="<?= e(url('assets/images/blog-s3.png')) ?>" alt="Publicación reciente 3">
              </div>
              <div class="stext">
                <h2>Espacios coworking 24/7</h2>
                <p>Salas silenciosas con conexión de fibra óptica para trabajar entre vuelos.</p>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <section class="newsletter mtop">
      <form class="container flex_space" id="newsletter-form">
        <h1>Suscríbete a Nuestro Boletín</h1>
        <input type="email" aria-label="Tu correo electrónico" placeholder="Tu correo electrónico" required>
        <input type="submit" value="Suscribirse">
      </form>
    </section>
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
