<?php
// Cada página guarda su diseño como HTML en el contenido (bloque "HTML personalizado").
get_header();
while ( have_posts() ) { the_post(); the_content(); }
get_footer();
