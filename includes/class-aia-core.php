<?php


class AIA_Core {

    protected $api;
    protected $i18n;

    public function __construct() {
        $this->api = new AIA_API();
        $this->i18n = new AIA_I18n();
    }

    public function run() {
        // Shortcode regisztrálása: [ai_astrologer_form]
        add_shortcode( 'ai_astrologer_form', array( $this, 'render_form' ) );

        // AJAX Hook-ok (bejelentkezett és vendég felhasználóknak is)
        add_action( 'wp_ajax_aia_generate_prediction', array( $this, 'handle_ajax_request' ) );
        add_action( 'wp_ajax_nopriv_aia_generate_prediction', array( $this, 'handle_ajax_request' ) );

        // Scriptek betöltése
        add_action( 'wp_enqueue_scripts', array( $this, 'enqueue_assets' ) );
    }

    public function enqueue_assets() {
        wp_enqueue_script( 'aia-script', AIA_URL . 'assets/script.js', array('jquery'), '1.0', true );
        
        // Adatok átadása a JS-nek (AJAX URL + Nonce)
        wp_localize_script( 'aia-script', 'aia_ajax_obj', array(
            'ajax_url' => admin_url( 'admin-ajax.php' ),
            'nonce'    => wp_create_nonce( 'aia_nonce_action' )
        ));
    }

    public function render_form() {
        // Nyelv detektálása (alapértelmezett)
        $default_lang = $this->i18n->detect_language_by_ip();
        
        ob_start();
        ?>
        <div id="aia-wrapper">
            <form id="aia-form">
                <label>Név: <input type="text" name="b_name" required></label>
                <label>Születési dátum: <input type="date" name="b_date" required></label>
                <label>Születési idő: <input type="time" name="b_time" required></label>
                <label>Születési hely: <input type="text" name="b_place" placeholder="Budapest, Hungary" required></label>
                
                <label>Életesemények (opcionális, a pontossághoz): 
                    <textarea name="life_events" placeholder="Pl.: Tavaly költöztem külföldre..."></textarea>
                </label>

                <label>Nyelv:
                    <select name="response_language">
                        <option value="hu" <?php selected($default_lang, 'hu'); ?>>Magyar</option>
                        <option value="en" <?php selected($default_lang, 'en'); ?>>English</option>
                        <option value="de" <?php selected($default_lang, 'de'); ?>>Deutsch</option>
                    </select>
                </label>

                <button type="submit">Elemzés Kérése</button>
            </form>
            <div id="aia-result"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_ajax_request() {
        // 1. Biztonsági ellenőrzés
        check_ajax_referer( 'aia_nonce_action', 'security' );

        // 2. Adatok tisztítása
        $data = array(
            'name'     => sanitize_text_field( $_POST['b_name'] ),
            'date'     => sanitize_text_field( $_POST['b_date'] ),
            'time'     => sanitize_text_field( $_POST['b_time'] ),
            'place'    => sanitize_text_field( $_POST['b_place'] ),
            'events'   => sanitize_textarea_field( $_POST['life_events'] ),
            'language' => sanitize_text_field( $_POST['response_language'] )
        );

        // 3. Jövőbeli bővítés helye: Fizetés ellenőrzése
        // if ( ! user_has_credits() ) { wp_send_json_error('Nincs kredit!'); }

        // 4. API Hívás
        $prediction = $this->api->get_gemini_prediction( $data );

        if ( $prediction ) {
            wp_send_json_success( array( 'html' => $prediction ) );
        } else {
            wp_send_json_error( 'Hiba történt az elemzés generálása közben.' );
        }
    }
}

