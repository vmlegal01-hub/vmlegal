<!DOCTYPE html>
<html <?php language_attributes(); ?>>
<head>
<meta charset="<?php bloginfo( 'charset' ); ?>">
<meta name="viewport" content="width=device-width, initial-scale=1">
<?php wp_head(); ?>
</head>

<body <?php body_class( 'sitio' ); ?>>
<?php wp_body_open(); ?>
<a class="skip-link" href="#contenido">Saltar al contenido</a>

<!-- ======================  CABECERA  ====================== -->
<header class="site-header" id="siteHeader">
  <div class="wrap site-header__inner">

    <a class="logo" href="index.html" aria-label="VM Legal — inicio">
      <img alt="VM Legal · Villegas Melo Legal" width="400" height="328" src="assets/img/logo-claro.svg">
    </a>

    <nav class="nav" id="nav" aria-label="Navegación principal">
      <ul class="nav__list">
        <li><a href="index.html" class="nav__link">Inicio</a></li>
        <li class="nav__item"><a href="valor-agregado.html" class="nav__link">Sobre VM Legal</a><ul class="nav__sub"><li><a href="valor-agregado.html#diferencia">Qué nos diferencia</a></li><li><a href="valor-agregado.html#valor">Nuestro valor agregado</a></li><li><a href="valor-agregado.html#valores">Nuestros valores</a></li><li><a href="valor-agregado.html#dealsSection">Experiencia destacada</a></li><li><a href="valor-agregado.html#casos">Demandas de nulidad</a></li><li><a href="valor-agregado.html#clientes">Clientes y testimonios</a></li><li><a href="valor-agregado.html#csrSection">Responsabilidad social</a></li></ul></li>
        <li class="nav__item"><a href="derecho-tributario.html" class="nav__link">Áreas de práctica</a><ul class="nav__sub"><li><a href="derecho-tributario.html">Derecho tributario</a></li><li><a href="derecho-corporativo.html">Corporativo y societario</a></li><li><a href="derecho-comercial.html">Derecho comercial</a></li><li><a href="derecho-cambiario.html">Derecho cambiario</a></li><li><a href="fusiones-y-adquisiciones.html">Fusiones y adquisiciones</a></li></ul></li>
        <li class="nav__item"><a href="equipo.html" class="nav__link">Equipo</a><ul class="nav__sub"><li><a href="equipo.html#socias">Socias fundadoras</a></li><li><a href="equipo.html#consultoria">Consultoría tributaria</a></li><li><a href="equipo.html#litigio">Litigio</a></li><li><a href="equipo.html#corporativo">Corporativo y societario</a></li><li><a href="equipo.html#cambiario">Derecho cambiario</a></li><li><a href="equipo.html#administrativo">Área administrativa</a></li></ul></li>
        <li class="nav__item"><a href="novedades.html" class="nav__link">Publicaciones</a><ul class="nav__sub"><li><a href="novedades.html#circulares">Circulares</a></li></ul></li>
        <li><a href="contacto.html" class="nav__link">Contacto</a></li>
      </ul>
      <div class="nav__foot">
        <a class="btn btn--primary btn--block" href="contacto.html">Agendar asesoría</a>
        <p><a href="tel:+576044442346">+57 604 444 2346</a></p>
        <p><a href="mailto:info@vmlegal.com.co">info@vmlegal.com.co</a></p>
      </div>
    </nav>

    <div class="lang" role="group" aria-label="Idioma del sitio">
      <button type="button" class="is-active" aria-pressed="true" lang="es">ESP</button>
      <span aria-hidden="true">|</span>
      <button type="button" aria-pressed="false" lang="en">ENG</button>
    </div>

    <a class="btn btn--primary site-header__cta" href="contacto.html">Agendar asesoría</a>

    <button class="burger" id="burger" type="button"
            aria-label="Abrir menú" aria-expanded="false" aria-controls="nav">
      <span aria-hidden="true"></span><span aria-hidden="true"></span><span aria-hidden="true"></span>
    </button>

  </div>
  <div class="nav-scrim" id="navScrim" hidden></div>
</header>


<main id="contenido">
