<?php
/**
 * Deinstalacija. Podaci registra ostaju u bazi osim ako je u Postavkama uključeno
 * "Pri brisanju dodatka obriši i sve podatke registra" (opcija rud_obrisi_pri_deinstalaciji).
 */
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}
require_once __DIR__ . '/includes/uninstall-helper.php';
if ( get_option( RUD_Uninstall::OPTION ) ) {
	RUD_Uninstall::run( false );
}
