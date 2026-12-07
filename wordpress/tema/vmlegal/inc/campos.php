<?php
/**
 * Campos de cada colección (plugin ACF). Los nombres son los mismos del JSON del
 * sitio estático, así /data/<colección>.json sale con la forma que leen los scripts.
 * "vm_lista" = una entrada por línea; se entrega como lista.
 */
defined( 'ABSPATH' ) || exit;

function vm_f( $name, $label, $type = 'text', $extra = array() ) {
	return array_merge( array( 'key' => 'vm_' . $name, 'name' => $name, 'label' => $label, 'type' => $type ), $extra );
}

function vm_campos( $col ) {
	$orden   = vm_f( 'orden', 'Orden en la página', 'number', array( 'default_value' => 100, 'instructions' => 'Número menor = aparece primero.' ) );
	$areas   = array( 'tributario' => 'Tributario', 'societario' => 'Societario', 'comercial' => 'Comercial', 'cambiario' => 'Cambiario', 'aduanero' => 'Aduanero' );
	$pract   = array( 'tributario' => 'Derecho tributario', 'corporativo' => 'Corporativo y societario', 'comercial' => 'Derecho comercial', 'cambiario' => 'Derecho cambiario', 'fusiones' => 'Fusiones y adquisiciones', 'litigio' => 'Litigio' );
	$equipos = array( 'consultoria' => 'Consultoría tributaria', 'litigio' => 'Litigio', 'corporativo' => 'Corporativo y societario', 'cambiario' => 'Derecho cambiario', 'administrativo' => 'Área administrativa' );
	$img     = array( 'return_format' => 'url', 'preview_size' => 'medium', 'library' => 'all' );
	$lista   = array( 'vm_lista' => true, 'rows' => 4, 'instructions' => 'Una por línea.' );

	switch ( $col ) {
		case 'portada': return array(
			vm_f( 'titulo', 'Título' ),
			vm_f( 'activo', 'Mostrar', 'true_false', array( 'default_value' => 1, 'ui' => 1 ) ),
			vm_f( 'antetitulo', 'Antetítulo (texto pequeño arriba)' ),
			vm_f( 'texto', 'Texto', 'textarea', array( 'rows' => 3 ) ),
			vm_f( 'boton', 'Texto del botón' ),
			vm_f( 'enlace', 'Enlace del botón', 'text', array( 'instructions' => 'Ej.: contacto.html o una dirección completa.' ) ),
			vm_f( 'imagen', 'Imagen de fondo (opcional)', 'image', $img ),
			$orden,
		);
		case 'equipo': return array(
			vm_f( 'nombre', 'Nombre completo' ),
			vm_f( 'cargo', 'Cargo', 'text', array( 'instructions' => 'Ej.: Socia, Abogada, Área administrativa.' ) ),
			vm_f( 'socio', 'Socio(a) fundador(a)', 'true_false', array( 'ui' => 1 ) ),
			vm_f( 'foto', 'Foto (retrato vertical)', 'image', $img ),
			vm_f( 'foto_perfil', 'Foto para la página de perfil (opcional)', 'image', $img ),
			vm_f( 'area', 'Área de trabajo (texto)' ),
			vm_f( 'equipos', 'Equipos internos (menú Equipo)', 'checkbox', array( 'choices' => $equipos, 'layout' => 'horizontal' ) ),
			vm_f( 'practicas', 'Áreas de práctica (etiquetas del perfil)', 'checkbox', array( 'choices' => $pract, 'layout' => 'horizontal', 'instructions' => 'La persona aparece en la página de cada área marcada.' ) ),
			vm_f( 'pregrado', 'Pregrado' ),
			vm_f( 'posgrado', 'Posgrado', 'textarea', array( 'rows' => 2 ) ),
			vm_f( 'perfil', 'Perfil', 'textarea', array( 'rows' => 5 ) ),
			vm_f( 'experiencia', 'Experiencia profesional', 'textarea', array( 'rows' => 4 ) ),
			vm_f( 'idiomas', 'Idiomas', 'textarea', $lista ),
			vm_f( 'docencia', 'Experiencia docente', 'textarea', $lista ),
			vm_f( 'publicaciones', 'Publicaciones', 'textarea', $lista ),
			vm_f( 'membresias', 'Membresías', 'textarea', $lista ),
			vm_f( 'reconocimientos', 'Reconocimientos y rankings', 'textarea', $lista ),
			vm_f( 'linkedin', 'Enlace de LinkedIn', 'url' ),
			vm_f( 'en', 'En inglés (opcional)', 'group', array( 'layout' => 'block', 'sub_fields' => array(
				vm_f( 'en_cargo', 'Cargo (inglés)', 'text', array( 'name' => 'cargo' ) ),
				vm_f( 'en_area', 'Área de trabajo (inglés)', 'text', array( 'name' => 'area' ) ),
				vm_f( 'en_pregrado', 'Pregrado (inglés)', 'text', array( 'name' => 'pregrado' ) ),
				vm_f( 'en_posgrado', 'Posgrado (inglés)', 'textarea', array( 'name' => 'posgrado', 'rows' => 2 ) ),
				vm_f( 'en_perfil', 'Perfil (inglés)', 'textarea', array( 'name' => 'perfil', 'rows' => 4 ) ),
			) ) ),
			$orden,
		);
		case 'documentos': return array(
			vm_f( 'titulo', 'Título' ),
			vm_f( 'fecha', 'Fecha', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d', 'first_day' => 1 ) ),
			vm_f( 'area', 'Área', 'select', array( 'choices' => $areas, 'default_value' => 'tributario' ) ),
			vm_f( 'archivo', 'Documento (PDF)', 'file', array( 'return_format' => 'url', 'mime_types' => 'pdf' ) ),
			vm_f( 'descripcion', 'Descripción corta', 'textarea', array( 'rows' => 3 ) ),
			vm_f( 'palabras_clave', 'Palabras clave para el buscador', 'textarea', $lista ),
			vm_f( 'destacado', 'Destacar en Publicaciones', 'true_false', array( 'ui' => 1 ) ),
		);
		case 'casos': return array(
			vm_f( 'titulo', 'Tema' ),
			vm_f( 'subtitulo', 'Subtítulo' ),
			vm_f( 'resumen', 'Resumen de la controversia', 'textarea', array( 'rows' => 8 ) ),
			vm_f( 'impacto', 'Importancia e impacto', 'textarea', $lista ),
			vm_f( 'area', 'Área', 'select', array( 'choices' => array( 'tributario' => 'Tributario', 'corporativo' => 'Corporativo', 'comercial' => 'Comercial', 'cambiario' => 'Cambiario', 'fusiones' => 'Fusiones y adquisiciones' ) ) ),
			$orden,
		);
		case 'operaciones': return array(
			vm_f( 'descripcion', 'Descripción' ),
			vm_f( 'tipo', 'Tipo', 'select', array( 'choices' => array( 'venta' => 'Acompañamiento en venta', 'adquisicion' => 'Acompañamiento en adquisición', 'litigio' => 'Demanda promovida' ) ) ),
			vm_f( 'anio', 'Año', 'text' ),
			$orden,
		);
		case 'clientes': return array(
			vm_f( 'nombre', 'Nombre' ),
			vm_f( 'logo', 'Logo (PNG transparente)', 'image', $img ),
			vm_f( 'destacado', 'Mostrar en el carrusel', 'true_false', array( 'ui' => 1, 'instructions' => 'Solo los clientes marcados aparecen en la línea de logos.' ) ),
			$orden,
		);
		case 'resenas': return array(
			vm_f( 'autor', 'Quién lo dice' ),
			vm_f( 'texto', 'Testimonio', 'textarea', array( 'rows' => 5 ) ),
			vm_f( 'empresa', 'Cargo y empresa' ),
			$orden,
		);
		case 'sostenibilidad': return array(
			vm_f( 'titulo', 'Entidad o actividad' ),
			vm_f( 'anio', 'Año', 'number' ),
			vm_f( 'descripcion', 'Descripción', 'textarea', array( 'rows' => 3 ) ),
			vm_f( 'foto', 'Foto', 'image', $img ),
		);
		case 'reconocimientos': return array(
			vm_f( 'nombre', 'Nombre' ),
			vm_f( 'logo', 'Logo', 'image', $img ),
			vm_f( 'anio', 'Año o edición' ),
			vm_f( 'distincion', 'Distinción o tipo' ),
			vm_f( 'enlace', 'Enlace', 'url' ),
			$orden,
		);
		case 'conferencias': return array(
			vm_f( 'titulo', 'Título' ),
			vm_f( 'fecha', 'Fecha', 'date_picker', array( 'display_format' => 'd/m/Y', 'return_format' => 'Y-m-d' ) ),
			vm_f( 'video', 'Enlace del video (YouTube)', 'url' ),
			vm_f( 'descripcion', 'Descripción corta', 'textarea', array( 'rows' => 3 ) ),
		);
	}
	return array();
}

/* Registra los grupos. El campo del título se omite: lo cubre el título de WordPress. */
add_action( 'acf/init', function () {
	foreach ( vm_colecciones() as $col => $c ) {
		$campos = array_values( array_filter( vm_campos( $col ), function ( $f ) use ( $c ) { return $f['name'] !== $c[4]; } ) );
		// Las claves deben ser únicas en todo el sitio: se les antepone la colección.
		$clave = function ( $fs, $pre ) use ( &$clave ) {
			foreach ( $fs as &$f ) {
				$f['key'] = $pre . $f['name'];
				if ( ! empty( $f['sub_fields'] ) ) $f['sub_fields'] = $clave( $f['sub_fields'], $f['key'] . '_' );
			}
			return $fs;
		};
		$campos = $clave( $campos, 'vm_' . $col . '_' );
		acf_add_local_field_group( array(
			'key'      => 'grupo_' . $col,
			'title'    => 'Datos',
			'fields'   => $campos,
			'location' => array( array( array( 'param' => 'post_type', 'operator' => '==', 'value' => $c[0] ) ) ),
			'position' => 'acf_after_title',
			'style'    => 'seamless',
		) );
	}
} );

/* El título de WordPress se llama como el campo que reemplaza. */
add_filter( 'enter_title_here', function ( $t, $post ) {
	foreach ( vm_colecciones() as $c ) {
		if ( $post->post_type === $c[0] ) return ucfirst( $c[4] === 'nombre' ? 'nombre' : ( $c[4] === 'autor' ? 'cliente o empresa' : ( $c[4] === 'descripcion' ? 'descripción de la operación' : 'título' ) ) );
	}
	return $t;
}, 10, 2 );
