<?php

declare(strict_types=1);

$pageScripts = $pageScripts ?? [];
?>
  <footer id="contact">
    <div class="container grid">
      <div class="box">
        <a href="<?= e(url('index.html#home')) ?>" class="logo footer-logo">
          <img src="<?= e(url('assets/images/logo-airplane.svg')) ?>" alt="Logotipo de Jetlag Express Inn">
          <span class="logo-text">Jetlag Express Inn</span>
        </a>
        <p>Tu refugio de descanso inmediato cerca del aeropuerto. Habitaciones confortables, atención continua y
          servicios pensados para que cada escala o estancia sea reparadora.</p>

        <div class="icon">
          <a href="<?= e(url('index.html#contact')) ?>" aria-label="Facebook">
            <img src="<?= e(url('assets/images/social/facebook-icon.svg')) ?>" alt="Facebook">
          </a>
          <a href="<?= e(url('index.html#contact')) ?>" aria-label="Instagram">
            <img src="<?= e(url('assets/images/social/instagram-icon.svg')) ?>" alt="Instagram">
          </a>
          <a href="<?= e(url('index.html#contact')) ?>" aria-label="Twitter">
            <img src="<?= e(url('assets/images/social/twitter.svg')) ?>" alt="Twitter">
          </a>
          <a href="<?= e(url('index.html#contact')) ?>" aria-label="YouTube">
            <img src="<?= e(url('assets/images/social/youtube.svg')) ?>" alt="YouTube">
          </a>
        </div>
      </div>

      <div class="box">
        <h2>Enlaces</h2>
        <ul>
          <li><a href="<?= e(url('index.html#home')) ?>">Inicio</a></li>
          <li><a href="<?= e(url('index.html#about')) ?>">Sobre Nosotros</a></li>
          <li><a href="<?= e(url('index.html#rooms')) ?>">Habitaciones</a></li>
          <li><a href="<?= e(url('index.html#services')) ?>">Servicios</a></li>
          <li><a href="<?= e(url('index.html#contact')) ?>">Contacto</a></li>
        </ul>
      </div>

      <div class="box">
        <h2>Contáctanos</h2>
        <p>Estamos disponibles las 24 horas para ayudarte con tu reserva o cualquier consulta.</p>
        <div class="contact-item">
          <span class="material-symbols-outlined" aria-hidden="true">location_on</span>
          <span>C. 15 410, Paseos de Chenkú, 97219 Mérida, Yucatán.</span>
        </div>
        <div class="contact-item">
          <span class="material-symbols-outlined" aria-hidden="true">call</span>
          <span>+52 (999) 657 5243</span>
        </div>
        <div class="contact-item">
          <span class="material-symbols-outlined" aria-hidden="true">mail</span>
          <span>contacto@jetlagexpressinn.com</span>
        </div>
      </div>
    </div>
  </footer>

  <div class="legal">
    <p class="container">Copyright (c) 2026 Jetlag Express Inn. Todos los derechos reservados.</p>
  </div>

  <script src="<?= e(url('assets/js/main.js')) ?>" defer></script>
<?php foreach ($pageScripts as $scriptPath) : ?>
  <script src="<?= e(url($scriptPath)) ?>" defer></script>
<?php endforeach; ?>
</body>

</html>
