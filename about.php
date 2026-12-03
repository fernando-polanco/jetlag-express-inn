<?php

declare(strict_types=1);

require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/auth_guard.php';

$pageTitle = 'Sobre Nosotros';
$pageStyles = ['assets/css/home.css'];
require __DIR__ . '/includes/public-header.php';
?>

  <main>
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
          <a href="<?= e(url('rooms.php')) ?>" class="primary-btn">VER HABITACIONES</a>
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
  </main>

<?php require __DIR__ . '/includes/public-footer.php'; ?>
