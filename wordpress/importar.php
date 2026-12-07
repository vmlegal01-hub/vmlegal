<?php
/**
 * Importa el sitio estático de VM Legal al WordPress local.
 * Uso: php tools/wp-cli.phar --path=sitio eval-file importar.php
 * La lógica está en el tema (inc/importador.php), la misma que usa el botón del panel.
 */
if ( ! defined( 'WP_CLI' ) ) exit;
vm_importar( dirname( __DIR__ ), function ( $m ) { WP_CLI::log( $m ); } );
