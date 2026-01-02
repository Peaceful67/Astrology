<?php
/**
 * Plugin Name: AI Astrologer
 * Description: Asztrológiai elemzések generálása Google Gemini segítségével.
 * Version: 1.0.0
 * Author: Peaceful Applications
 * Text Domain: ai-astrologer
 */

if ( ! defined( 'ABSPATH' ) ) {
    exit; // Biztonsági kilépés
}

// Konstansok definiálása
define( 'AIA_PATH', plugin_dir_path( __FILE__ ) );
define( 'AIA_URL', plugin_dir_url( __FILE__ ) );
define('AIA_TIMEOUT', 120);


// Fájlok betöltése
require_once AIA_PATH . 'includes/class-aia-core.php';
require_once AIA_PATH . 'includes/class-aia-api.php';
require_once AIA_PATH . 'includes/class-aia-i18n.php';
require_once AIA_PATH . 'includes/class-aia-admin.php';

// Indítás
function run_ai_astrologer() {
    $plugin = new AIA_Core();
    $plugin->run();
   
    if ( is_admin() ) {
        $admin = new AIA_Admin();
        $admin->run();
    }
}
run_ai_astrologer();
