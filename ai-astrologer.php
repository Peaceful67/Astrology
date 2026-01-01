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
define( 'AIA_GEMINI_API_KEY', 'IDE_ILLESD_A_GEMINI_KULCSODAT' ); // Később ezt admin felületre rakjuk

// Fájlok betöltése
require_once AIA_PATH . 'includes/class-aia-core.php';
require_once AIA_PATH . 'includes/class-aia-api.php';
require_once AIA_PATH . 'includes/class-aia-i18n.php';

// Indítás
function run_ai_astrologer() {
    $plugin = new AIA_Core();
    $plugin->run();
}
run_ai_astrologer();
