<?php
/**
 * VM Legal — tema a la medida.
 *
 * El diseño (HTML, CSS y JS) es el mismo del sitio estático. Lo que cambia es de
 * dónde salen los contenidos: cada colección (equipo, circulares, clientes…) es un
 * tipo de contenido del panel, y /data/<colección>.json la entrega con la misma
 * forma que leía el sitio estático, así los scripts no cambian.
 */

defined( 'ABSPATH' ) || exit;

define( 'VM_URI', get_template_directory_uri() );

/* ------------------------------------------------------------------ Básicos */
add_action( 'after_setup_theme', function () {
	add_theme_support( 'title-tag' );
	add_theme_support( 'post-thumbnails' );
} );

add_action( 'wp_enqueue_scripts', function () {
	$v = wp_get_theme()->get( 'Version' );
	wp_enqueue_style( 'vm-fuentes', 'https://fonts.googleapis.com/css2?family=Oswald:wght@200;300;400;500&family=Open+Sans:wght@300;400;600;700&display=swap', array(), null );
	wp_enqueue_style( 'vm-marca', VM_URI . '/assets/css/brand.css', array(), $v );
	wp_enqueue_style( 'vm-sitio', VM_URI . '/assets/css/sitio.css', array( 'vm-marca' ), $v );
	wp_enqueue_style( 'vm-wp', VM_URI . '/assets/css/wordpress.css', array( 'vm-sitio' ), $v );
	foreach ( array( 'i18n', 'datos', 'sitio' ) as $js ) {
		wp_enqueue_script( 'vm-' . $js, VM_URI . "/assets/js/$js.js", array(), $v, array( 'strategy' => 'defer', 'in_footer' => true ) );
	}
	// Los scripts del sitio leen estas dos rutas para funcionar dentro de WordPress.
	wp_add_inline_script( 'vm-i18n', 'window.VM_HOME=' . wp_json_encode( home_url( '/' ) ) . ';window.VM_DATA=' . wp_json_encode( home_url( '/data/' ) ) . ';', 'before' );
} );

// El contenido de cada página es HTML del diseño: WordPress no debe agregarle <p> ni <br>.
remove_filter( 'the_content', 'wpautop' );
add_filter( 'wpcf7_autop_or_not', '__return_false' );

/* Título y metadatos propios de cada página (se guardan al importar). */
add_filter( 'pre_get_document_title', function ( $t ) {
	if ( is_singular() && ( $mt = get_post_meta( get_queried_object_id(), '_vm_titulo', true ) ) ) {
		return $mt;
	}
	return $t;
} );
add_action( 'wp_head', function () {
	echo '<meta name="theme-color" content="#12466F">' . "\n";
	echo '<link rel="icon" href="' . esc_url( VM_URI . '/assets/img/favicon.png' ) . '" sizes="192x192">' . "\n";
	if ( is_singular() && ( $h = get_post_meta( get_queried_object_id(), '_vm_head', true ) ) ) {
		echo $h . "\n"; // descripción, Open Graph y datos estructurados de la página
	}
}, 1 );

/* ------------------------------------------------------------------ Enlaces
 * Las plantillas usan los mismos enlaces del sitio estático ("equipo.html",
 * "assets/…"). Antes de enviar la página se convierten en direcciones de WordPress. */
function vm_reescribir( $html ) {
	$home = home_url( '/' );
	$html = preg_replace_callback( '#(href|src|action)="(?!https?:|mailto:|tel:|\#|/|data:|//)([^"]*)"#', function ( $m ) use ( $home ) {
		$u = $m[2];
		if ( strpos( $u, 'assets/' ) === 0 ) return $m[1] . '="' . VM_URI . '/' . $u . '"';
		if ( strpos( $u, 'admin/' ) === 0 ) return $m[1] . '="' . admin_url() . '"';
		if ( preg_match( '#^([a-z0-9-]+)\.html(.*)$#', $u, $p ) ) {
			return $m[1] . '="' . ( $p[1] === 'index' ? $home : $home . $p[1] . '/' ) . $p[2] . '"';
		}
		return $m[0];
	}, $html );
	return preg_replace( '#url\(/assets/#', 'url(' . VM_URI . '/assets/', $html );
}
add_action( 'template_redirect', function () {
	if ( ! is_admin() && ! wp_doing_ajax() ) ob_start( 'vm_reescribir' );
}, 0 );

/* Direcciones viejas "pagina.html" → "/pagina/" (Google y enlaces guardados). */
add_action( 'template_redirect', function () {
	$path = wp_parse_url( $_SERVER['REQUEST_URI'] ?? '', PHP_URL_PATH );
	if ( $path && preg_match( '#/([a-z0-9-]+)\.html$#', $path, $m ) ) {
		$dest = $m[1] === 'index' ? home_url( '/' ) : home_url( '/' . $m[1] . '/' );
		$q    = $_SERVER['QUERY_STRING'] ?? '';
		wp_redirect( $dest . ( $q ? '?' . $q : '' ), 301 );
		exit;
	}
}, -1 );

/* ------------------------------------------------------------------ Contenidos del panel */
function vm_colecciones() {
	// slug del JSON => [tipo, nombre, singular, ícono, clave del título]
	return array(
		'portada'         => array( 'vm_portada', 'Portada', 'Elemento de portada', 'dashicons-slides', 'titulo' ),
		'equipo'          => array( 'vm_miembro', 'Equipo', 'Miembro', 'dashicons-groups', 'nombre' ),
		'documentos'      => array( 'vm_circular', 'Circulares', 'Circular', 'dashicons-media-document', 'titulo' ),
		'casos'           => array( 'vm_caso', 'Demandas de nulidad', 'Caso', 'dashicons-awards', 'titulo' ),
		'operaciones'     => array( 'vm_operacion', 'Operaciones (M&A)', 'Operación', 'dashicons-chart-line', 'descripcion' ),
		'clientes'        => array( 'vm_cliente', 'Clientes', 'Cliente', 'dashicons-building', 'nombre' ),
		'resenas'         => array( 'vm_resena', 'Testimonios', 'Testimonio', 'dashicons-format-quote', 'autor' ),
		'sostenibilidad'  => array( 'vm_rse', 'Responsabilidad social', 'Actividad', 'dashicons-heart', 'titulo' ),
		'reconocimientos' => array( 'vm_afiliacion', 'Afiliaciones', 'Afiliación', 'dashicons-star-filled', 'nombre' ),
		'conferencias'    => array( 'vm_video', 'Videocolumna', 'Video', 'dashicons-video-alt3', 'titulo' ),
	);
}

add_action( 'init', function () {
	$pos = 21;
	foreach ( vm_colecciones() as $col => $c ) {
		register_post_type( $c[0], array(
			'labels'        => array(
				'name' => $c[1], 'singular_name' => $c[2], 'menu_name' => $c[1],
				'add_new' => 'Agregar', 'add_new_item' => 'Agregar ' . strtolower( $c[2] ), 'edit_item' => 'Editar ' . strtolower( $c[2] ),
				'all_items' => 'Todos', 'search_items' => 'Buscar', 'not_found' => 'No hay elementos', 'not_found_in_trash' => 'La papelera está vacía',
			),
			'public'        => false,
			'show_ui'       => true,
			'show_in_rest'  => false,          // editor clásico de campos: más simple para el cliente
			'menu_icon'     => $c[3],
			'menu_position' => $pos++,
			'supports'      => array( 'title' ),
		) );
	}
	add_rewrite_rule( '^data/([a-z]+)\.json$', 'index.php?vm_data=$matches[1]', 'top' );
} );
add_filter( 'query_vars', function ( $v ) { $v[] = 'vm_data'; return $v; } );

require __DIR__ . '/inc/campos.php';
require __DIR__ . '/inc/importador.php';

/* ------------------------------------------------------------------ /data/<colección>.json */
add_action( 'template_redirect', function () {
	$col = get_query_var( 'vm_data' );
	if ( ! $col ) return;
	nocache_headers();
	header( 'Content-Type: application/json; charset=utf-8' );
	if ( $col === 'sitio' ) {
		echo wp_json_encode( vm_sitio(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
		exit;
	}
	$cols = vm_colecciones();
	if ( ! isset( $cols[ $col ] ) ) { status_header( 404 ); echo '{"items":[]}'; exit; }
	echo wp_json_encode( array( 'items' => vm_items( $col ) ), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES );
	exit;
}, 1 );   // antes de la redirección canónica de WordPress (que le agregaría una barra)

function vm_items( $col ) {
	$c     = vm_colecciones()[ $col ];
	$posts = get_posts( array( 'post_type' => $c[0], 'numberposts' => -1, 'post_status' => 'publish', 'orderby' => 'menu_order title', 'order' => 'ASC' ) );
	$out   = array();
	foreach ( $posts as $p ) {
		$item = array( 'slug' => $p->post_name, $c[4] => get_the_title( $p ) );
		foreach ( vm_campos( $col ) as $f ) {
			if ( $f['name'] === $c[4] ) continue;
			$item[ $f['name'] ] = vm_valor( $f, get_field( $f['name'], $p->ID ) );
		}
		$out[] = $item;
	}
	return $out;
}

/* Convierte el valor del panel al formato que esperan los scripts. */
function vm_valor( $f, $v ) {
	switch ( $f['type'] ) {
		case 'true_false': return (bool) $v;
		case 'number':     return $v === '' || $v === null ? null : (int) $v;
		case 'checkbox':   return $v ? array_values( (array) $v ) : array();
		case 'group':
			$g = array();
			foreach ( $f['sub_fields'] as $sf ) $g[ $sf['name'] ] = vm_valor( $sf, $v[ $sf['name'] ] ?? '' );
			return $g;
		case 'textarea':
			if ( ! empty( $f['vm_lista'] ) ) {   // una entrada por línea
				return array_values( array_filter( array_map( 'trim', preg_split( '/\R/', (string) $v ) ) ) );
			}
			return (string) $v;
		default: return $v === null || $v === false ? '' : $v;
	}
}

/* ------------------------------------------------------------------ Ajustes generales (Apariencia → Personalizar) */
function vm_sitio() {
	return array(
		'clientes'     => '',
		'videocolumna' => get_theme_mod( 'vm_videocolumna', '' ),
		'aviso'        => array(
			'activo' => (bool) get_theme_mod( 'vm_aviso_activo', false ),
			'titulo' => get_theme_mod( 'vm_aviso_titulo', '' ),
			'texto'  => get_theme_mod( 'vm_aviso_texto', '' ),
			'enlace' => get_theme_mod( 'vm_aviso_enlace', '' ),
			'boton'  => get_theme_mod( 'vm_aviso_boton', 'Leer más' ),
			'hasta'  => get_theme_mod( 'vm_aviso_hasta', '' ),
		),
	);
}
add_action( 'customize_register', function ( $wp ) {
	$wp->add_section( 'vm_aviso', array( 'title' => 'Aviso emergente', 'priority' => 30, 'description' => 'Ventana que aparece una vez por visita, para novedades urgentes.' ) );
	$campos = array(
		'vm_aviso_activo' => array( 'Mostrar el aviso', 'checkbox' ),
		'vm_aviso_titulo' => array( 'Título', 'text' ),
		'vm_aviso_texto'  => array( 'Texto', 'textarea' ),
		'vm_aviso_enlace' => array( 'Enlace (PDF o página)', 'url' ),
		'vm_aviso_boton'  => array( 'Texto del botón', 'text' ),
		'vm_aviso_hasta'  => array( 'Mostrar hasta (AAAA-MM-DD)', 'date' ),
		'vm_videocolumna' => array( 'Enlace "Ver todas las videocolumnas"', 'url' ),
	);
	foreach ( $campos as $id => $c ) {
		$wp->add_setting( $id, array( 'default' => $id === 'vm_aviso_boton' ? 'Leer más' : '', 'sanitize_callback' => $c[1] === 'checkbox' ? 'rest_sanitize_boolean' : ( $c[1] === 'textarea' ? 'sanitize_textarea_field' : ( $c[1] === 'url' ? 'esc_url_raw' : 'sanitize_text_field' ) ) ) );
		$wp->add_control( $id, array( 'label' => $c[0], 'section' => 'vm_aviso', 'type' => $c[1] ) );
	}
} );

/* ------------------------------------------------------------------ Panel ordenado para el cliente */
add_action( 'admin_menu', function () {
	remove_menu_page( 'edit.php' );           // Entradas: el sitio no tiene blog
	remove_menu_page( 'edit-comments.php' );  // Comentarios: desactivados
} );
add_filter( 'comments_open', '__return_false' );
add_action( 'wp_before_admin_bar_render', function () {
	global $wp_admin_bar;
	$wp_admin_bar->remove_menu( 'comments' );
	$wp_admin_bar->remove_menu( 'new-post' );
} );

add_action( 'wp_dashboard_setup', function () {
	wp_add_dashboard_widget( 'vm_guia', 'Cómo actualizar el sitio de VM Legal', function () {
		$l = function ( $t, $u ) { return '<a href="' . esc_url( admin_url( $u ) ) . '">' . esc_html( $t ) . '</a>'; };
		echo '<ol style="margin-left:1.2em;line-height:1.9">';
		echo '<li><b>Circulares:</b> ' . $l( 'agregar una circular', 'post-new.php?post_type=vm_circular' ) . ' (título, fecha, área y PDF).</li>';
		echo '<li><b>Equipo:</b> ' . $l( 'editar perfiles', 'edit.php?post_type=vm_miembro' ) . ' — foto, cargo, estudios, áreas de práctica.</li>';
		echo '<li><b>Clientes y testimonios:</b> ' . $l( 'clientes', 'edit.php?post_type=vm_cliente' ) . ' · ' . $l( 'testimonios', 'edit.php?post_type=vm_resena' ) . '.</li>';
		echo '<li><b>Portada:</b> ' . $l( 'texto principal y tarjetas del inicio', 'edit.php?post_type=vm_portada' ) . '.</li>';
		echo '<li><b>Mensajes de los formularios:</b> ' . $l( 'bandeja de entrada', 'admin.php?page=flamingo_inbound' ) . ' (también llegan a info@vmlegal.com.co).</li>';
		echo '<li><b>Aviso emergente:</b> ' . $l( 'Apariencia → Personalizar → Aviso emergente', 'customize.php?autofocus[section]=vm_aviso' ) . '.</li>';
		echo '<li><b>Textos de las páginas:</b> ' . $l( 'Páginas', 'edit.php?post_type=page' ) . ' (bloque HTML; cambie solo el texto entre etiquetas).</li>';
		echo '</ol>';
	} );
	// Lo primero que se ve al entrar es la guía.
	global $wp_meta_boxes;
	$guia = $wp_meta_boxes['dashboard']['normal']['core']['vm_guia'];
	unset( $wp_meta_boxes['dashboard']['normal']['core']['vm_guia'] );
	$wp_meta_boxes['dashboard']['normal']['high']['vm_guia'] = $guia;
	remove_meta_box( 'dashboard_primary', 'dashboard', 'side' );
	remove_action( 'welcome_panel', 'wp_welcome_panel' );
	remove_meta_box( 'dashboard_quick_press', 'dashboard', 'side' );
} );

add_filter( 'admin_footer_text', function () { return 'VM Legal · sitio administrado por RevUp Agency Group'; } );

/* Ordena las listas del panel por el campo "orden" o por fecha, como en el sitio. */
add_action( 'pre_get_posts', function ( $q ) {
	if ( ! is_admin() || ! $q->is_main_query() ) return;
	$t = $q->get( 'post_type' );
	if ( $t === 'vm_circular' ) { $q->set( 'meta_key', 'fecha' ); $q->set( 'orderby', 'meta_value' ); $q->set( 'order', 'DESC' ); }
} );

/* El cliente entra como Editor: además de contenidos, puede usar el aviso emergente. */
add_action( 'admin_init', function () {
	$r = get_role( 'editor' );
	if ( $r && ! $r->has_cap( 'edit_theme_options' ) ) $r->add_cap( 'edit_theme_options' );
} );
