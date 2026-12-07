<?php
/**
 * Importador del contenido inicial de VM Legal (páginas, colecciones, formularios).
 * Lo usa la página Herramientas → Importar VM Legal y el comando local importar.php.
 * Borra lo importado antes de volver a crear todo: correrlo dos veces no duplica.
 */
defined( 'ABSPATH' ) || exit;

function vm_aviso_import( $m ) { if ( defined( 'WP_CLI' ) ) WP_CLI::warning( $m ); else echo '<p>⚠ ' . esc_html( $m ) . '</p>'; }

function vm_importar( $REPO, $log ) {
	require_once ABSPATH . 'wp-admin/includes/media.php';
	require_once ABSPATH . 'wp-admin/includes/file.php';
	require_once ABSPATH . 'wp-admin/includes/image.php';
	if ( function_exists( 'set_time_limit' ) ) set_time_limit( 600 );


/* ------------------------------------------------------------- Limpieza */
foreach ( array_merge( array_column( vm_colecciones(), 0 ), array( 'page', 'wpcf7_contact_form', 'attachment' ) ) as $t ) {
	foreach ( get_posts( array( 'post_type' => $t, 'numberposts' => -1, 'post_status' => 'any', 'fields' => 'ids' ) ) as $id ) {
		wp_delete_post( $id, true );
	}
}

/* ------------------------------------------------------------- Archivos a la biblioteca de medios */
$medios = array();
$medio  = function ( $ruta ) use ( $REPO, &$medios ) {
	$ruta = ltrim( rawurldecode( (string) $ruta ), '/' );
	if ( ! $ruta || preg_match( '#^https?:#', $ruta ) ) return 0;
	if ( isset( $medios[ $ruta ] ) ) return $medios[ $ruta ];
	$abs = $REPO . '/' . $ruta;
	if ( ! is_file( $abs ) ) { vm_aviso_import( "No existe: $ruta" ); return 0; }
	$tmp = wp_tempnam( basename( $abs ) );
	copy( $abs, $tmp );
	$id = media_handle_sideload( array( 'name' => basename( $abs ), 'tmp_name' => $tmp ), 0 );
	if ( is_wp_error( $id ) ) { vm_aviso_import( $ruta . ': ' . $id->get_error_message() ); return 0; }
	return $medios[ $ruta ] = $id;
};

/* ------------------------------------------------------------- Colecciones */
foreach ( vm_colecciones() as $col => $c ) {
	$json = $REPO . "/data/$col.json";
	if ( ! is_file( $json ) ) continue;
	$items  = json_decode( file_get_contents( $json ), true )['items'] ?? array();
	$campos = vm_campos( $col );
	foreach ( $items as $it ) {
		$id = wp_insert_post( array(
			'post_type'   => $c[0],
			'post_status' => 'publish',
			'post_title'  => $it[ $c[4] ] ?? '',
			'post_name'   => $it['slug'] ?? '',
			'menu_order'  => (int) ( $it['orden'] ?? 0 ),
		) );
		foreach ( $campos as $f ) {
			if ( $f['name'] === $c[4] || ! array_key_exists( $f['name'], $it ) ) continue;
			$v   = $it[ $f['name'] ];
			$key = 'vm_' . $col . '_' . $f['name'];
			switch ( $f['type'] ) {
				case 'image': case 'file': $v = $medio( $v ); break;
				case 'date_picker':        $v = $v ? str_replace( '-', '', substr( $v, 0, 10 ) ) : ''; break;
				case 'true_false':         $v = $v ? 1 : 0; break;
				case 'textarea':           if ( is_array( $v ) ) $v = implode( "\n", $v ); break;
				case 'group':
					$g = array();
					foreach ( $f['sub_fields'] as $sf ) $g[ $key . '_' . $sf['name'] ] = $v[ $sf['name'] ] ?? '';
					$v = $g;
					break;
			}
			update_field( $key, $v, $id );
		}
	}
	$log( "$col: " . count( $items ) );
}

/* ------------------------------------------------------------- Formularios (Contact Form 7) */
$habeas = '<label class="check">[acceptance habeas] <span>Autorizo el tratamiento de mis datos conforme a la <a href="' . home_url( '/politica-de-datos/' ) . '" target="_blank" rel="noopener">Política de Tratamiento de Datos</a>.</span>[/acceptance]</label>';
$areas  = '"Derecho tributario" "Derecho corporativo y societario" "Derecho comercial" "Derecho cambiario" "Fusiones y adquisiciones"';
$forms  = array(
	'contacto' => array( 'Contacto — Solicitar una asesoría', 'Nueva solicitud de asesoría desde el sitio web',
		"<h3 class=\"s-form__title\">Solicitar una asesoría</h3>
<div class=\"field\"><label for=\"f-nombre\">Nombre completo *</label>[text* nombre id:f-nombre autocomplete:name]</div>
<div class=\"field\"><label for=\"f-empresa\">Empresa</label>[text empresa id:f-empresa autocomplete:organization]</div>
<div class=\"field-row\"><div class=\"field\"><label for=\"f-email\">Correo electrónico *</label>[email* email id:f-email autocomplete:email]</div>
<div class=\"field\"><label for=\"f-tel\">Teléfono</label>[tel telefono id:f-tel autocomplete:tel]</div></div>
<div class=\"field\"><label for=\"f-area\">Área de consulta</label>[select area id:f-area first_as_label \"Seleccione un área…\" $areas \"Otro / No estoy seguro\"]</div>
<div class=\"field\"><label for=\"f-msg\">Cuéntenos su caso *</label>[textarea* mensaje id:f-msg x4]</div>
$habeas
[submit class:btn class:btn--primary class:btn--block \"Enviar solicitud\"]",
		"Nombre: [nombre]\nEmpresa: [empresa]\nCorreo: [email]\nTeléfono: [telefono]\nÁrea: [area]\n\nMensaje:\n[mensaje]\n\nAutoriza tratamiento de datos: [habeas]\n\n— Enviado desde [_url]", '' ),
	'hoja_vida' => array( 'Trabaje con nosotros — Hoja de vida', 'Nueva hoja de vida desde el sitio web',
		"<h3 class=\"s-form__title\">Envíe su hoja de vida</h3>
<div class=\"field\"><label for=\"f-nombre\">Nombre completo *</label>[text* nombre id:f-nombre autocomplete:name]</div>
<div class=\"field-row\"><div class=\"field\"><label for=\"f-email\">Correo electrónico *</label>[email* email id:f-email autocomplete:email]</div>
<div class=\"field\"><label for=\"f-tel\">Teléfono</label>[tel telefono id:f-tel autocomplete:tel]</div></div>
<div class=\"field-row\"><div class=\"field\"><label for=\"f-semestre\">Semestre</label>[text semestre id:f-semestre]</div>
<div class=\"field\"><label for=\"f-uni\">Universidad *</label>[text* universidad id:f-uni]</div></div>
<div class=\"field\"><label for=\"f-area\">Área de interés</label>[select area id:f-area first_as_label \"Seleccione un área…\" $areas \"Procedimiento y litigio\"]</div>
<div class=\"field\"><label for=\"f-cv\">Hoja de vida (PDF o Word, máx. 5 MB) *</label>[file* cv id:f-cv limit:5mb filetypes:pdf|doc|docx]</div>
<div class=\"field\"><label for=\"f-msg\">Mensaje</label>[textarea mensaje id:f-msg x3]</div>
$habeas
[submit class:btn class:btn--primary class:btn--block \"Enviar hoja de vida\"]",
		"Nombre: [nombre]\nCorreo: [email]\nTeléfono: [telefono]\nSemestre: [semestre]\nUniversidad: [universidad]\nÁrea de interés: [area]\n\nMensaje:\n[mensaje]\n\nAutoriza tratamiento de datos: [habeas]\n\n— Enviado desde [_url]", '[cv]' ),
);
$shortcodes = array();
foreach ( $forms as $k => $f ) {
	$cf = WPCF7_ContactForm::get_template();
	$cf->set_title( $f[0] );
	$mail = $cf->prop( 'mail' );
	$mail['recipient']   = 'info@vmlegal.com.co';
	$mail['subject']     = $f[1] . ' — [nombre]';
	$mail['body']        = $f[3];
	$mail['additional_headers'] = 'Reply-To: [email]';
	$mail['attachments'] = $f[4];
	$mail['use_html']    = false;
	$cf->set_properties( array( 'form' => $f[2], 'mail' => $mail,
		// Así se ven los mensajes guardados en el panel (Flamingo → Mensajes recibidos).
		'additional_settings' => "flamingo_email: \"[email]\"\nflamingo_name: \"[nombre]\"\nflamingo_subject: \"" . $f[1] . " — [nombre]\"", 'mail_2' => array_merge( $cf->prop( 'mail_2' ), array( 'active' => false ) ),
		'messages' => array_merge( $cf->prop( 'messages' ), array(
			'mail_sent_ok'     => $k === 'contacto' ? 'Gracias. Recibimos su solicitud y le responderemos dentro del siguiente día hábil.' : 'Gracias. Recibimos su hoja de vida.',
			'mail_sent_ng'     => 'No pudimos enviar el mensaje. Escríbanos a info@vmlegal.com.co.',
			'validation_error' => 'Revise los campos marcados.',
			'accept_terms'     => 'Debe autorizar el tratamiento de sus datos.',
			'invalid_required' => 'Este campo es obligatorio.',
			'invalid_email'    => 'Escriba un correo válido.',
		) ) ) );
	$id = $cf->save();
	$shortcodes[ $k ] = '[contact-form-7 id="' . $id . '" title="' . esc_attr( $f[0] ) . '" html_class="s-form"]';
}
$log( 'Formularios: ' . count( $shortcodes ) );

/* ------------------------------------------------------------- Páginas */
$nombres = array( 'index' => 'Inicio' );
foreach ( glob( $REPO . '/*.html' ) as $html ) {
	$base = basename( $html, '.html' );
	if ( in_array( $base, array( '404' ), true ) || strpos( $base, '_' ) === 0 ) continue;
	$s = file_get_contents( $html );
	preg_match( '#<title>(.*?)</title>#s', $s, $t );
	preg_match( '#<main id="contenido">(.*)</main>#s', $s, $m );
	preg_match( '#<head>(.*)</head>#s', $s, $h );
	$head = $h[1];
	// Solo lo propio de la página: descripción, Open Graph, Twitter y datos estructurados.
	preg_match_all( '#<meta (?:name="description"|property="og:[^"]+"|name="twitter:[^"]+"|name="robots")[^>]*>|<link rel="canonical"[^>]*>|<script type="application/ld\+json">.*?</script>#s', $head, $mm );
	$head = implode( "\n", $mm[0] );
	$head = preg_replace( '#https://www\.vmlegal\.com\.co/([a-z0-9-]+)\.html#', 'https://www.vmlegal.com.co/$1/', $head );
	$cont = trim( $m[1] );
	// Formularios: el diseño queda, el formulario lo maneja Contact Form 7.
	$cont = preg_replace_callback( '#<form class="s-form reveal" id="\w+" data-form="(\w+)"[^>]*>.*?</form>#s', function ( $x ) use ( $shortcodes ) {
		return '<div class="s-form-wrap reveal">' . $shortcodes[ $x[1] ] . '</div>';
	}, $cont );
	$titulo = $nombres[ $base ] ?? trim( preg_replace( '#\s*[|·].*$#', '', html_entity_decode( $t[1] ) ) );
	$id = wp_insert_post( array(
		'post_type'    => 'page',
		'post_status'  => 'publish',
		'post_title'   => $titulo,
		'post_name'    => $base === 'index' ? 'inicio' : $base,
		'post_content' => "<!-- wp:html -->\n" . $cont . "\n<!-- /wp:html -->",
	) );
	update_post_meta( $id, '_vm_titulo', html_entity_decode( $t[1] ) );
	update_post_meta( $id, '_vm_head', $head );
	if ( $base === 'index' ) { update_option( 'show_on_front', 'page' ); update_option( 'page_on_front', $id ); }
}
$log( 'Páginas: ' . count( get_pages() ) );

/* ------------------------------------------------------------- Ajustes */
$sitio = json_decode( file_get_contents( $REPO . '/data/sitio.json' ), true );
foreach ( array( 'activo', 'titulo', 'texto', 'enlace', 'boton', 'hasta' ) as $k ) set_theme_mod( 'vm_aviso_' . $k, $sitio['aviso'][ $k ] ?? '' );
set_theme_mod( 'vm_videocolumna', $sitio['videocolumna'] ?? '' );
update_option( 'blogdescription', 'Firma de abogados en Medellín' );
update_option( 'default_comment_status', 'closed' );
flush_rewrite_rules();
$log( 'Listo.' );
}

/* Herramientas → Importar VM Legal (solo administradores). */
add_action( 'admin_menu', function () {
	add_management_page( 'Importar VM Legal', 'Importar VM Legal', 'manage_options', 'vm-importar', function () {
		echo '<div class="wrap"><h1>Importar el contenido de VM Legal</h1>';
		$dir = get_template_directory() . '/contenido-inicial';
		if ( ! is_dir( $dir ) ) { echo '<p>Este tema no trae contenido inicial.</p></div>'; return; }
		foreach ( array( 'advanced-custom-fields/acf.php' => 'ACF', 'contact-form-7/wp-contact-form-7.php' => 'Contact Form 7' ) as $pl => $n ) {
			if ( ! is_plugin_active( $pl ) ) { echo '<p><b>Falta activar el plugin ' . esc_html( $n ) . '.</b></p></div>'; return; }
		}
		if ( isset( $_POST['vm_importar'] ) && check_admin_referer( 'vm_importar' ) ) {
			echo '<div class="notice notice-info"><p>Importando…</p></div>';
			vm_importar( $dir, function ( $m ) { echo '<p>' . esc_html( $m ) . '</p>'; } );
			echo '<div class="notice notice-success"><p>Listo. <a href="' . esc_url( home_url( '/' ) ) . '">Ver el sitio</a></p></div></div>';
			return;
		}
		echo '<p>Crea las páginas, el equipo, las circulares, los clientes y los formularios. <b>Reemplaza</b> lo que se haya importado antes.</p>';
		echo '<form method="post">';
		wp_nonce_field( 'vm_importar' );
		submit_button( 'Importar contenido', 'primary', 'vm_importar' );
		echo '</form></div>';
	} );
} );
