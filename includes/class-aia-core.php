<?php
if (!defined('ABSPATH')) {
    exit; // Biztonsági kilépés
}

class AIA_Core {

    protected $api;
    protected $i18n;

    public function __construct() {
        $this->api = new AIA_API();
        $this->i18n = new AIA_I18n();
    }

    public function run() {
        // Shortcode regisztrálása: [ai_astrologer_form]
        add_shortcode('aia_form', array($this, 'render_form'));
        add_shortcode('aia_description', array($this, 'show_description'));
        add_shortcode('aia_work_money', array($this, 'show_work_money'));
        add_shortcode('aia_health', array($this, 'show_health'));
        add_shortcode('aia_partner', array($this, 'show_partner'));
        add_shortcode('aia_karma', array($this, 'show_karma'));
        // AJAX Hook-ok (bejelentkezett és vendég felhasználóknak is)
        add_action('wp_ajax_aia_generate_prediction', array($this, 'handle_ajax_request'));
        add_action('wp_ajax_nopriv_aia_generate_prediction', array($this, 'handle_ajax_request'));

        // Scriptek betöltése
        add_action('wp_enqueue_scripts', array($this, 'enqueue_assets'));
    }

    public function enqueue_assets() {
        wp_enqueue_style('aia-bootstrap-style', plugins_url('../assets/bootstrap.css', __FILE__));
        wp_enqueue_style('aia-jquery-style', plugins_url('../assets/jquery-ui/jquery-ui.css', __FILE__));
        wp_enqueue_style('aia-style', plugins_url('../assets/style.css', __FILE__), [], '1.0.1', false);

        wp_enqueue_script('aia-script', AIA_URL . 'assets/script.js', array('jquery'), '1.0.2', true);
        wp_localize_script('aia-script', 'aia_ajax_obj', array(
            'ajax_url' => admin_url('admin-ajax.php'),
            'nonce' => wp_create_nonce('aia_nonce_action')
        ));
    }

    public function render_form() {
        $default_lang = $this->i18n->detect_language_by_ip();

        ob_start();
        ?>
        <div id="aia-wrapper">
            <form id="aia-form">
                <label>Név: <input type="text" name="b_name" required></label>
                <div class="aia-row">
                    <label>Dátum: <input type="date" name="b_date" required></label>
                    <label>Idő: <input type="time" name="b_time" required></label>
                </div>
                <label>Hely: <input type="text" name="b_place" placeholder="Budapest" required></label>
                <label>Életesemények (opcionális): <textarea name="life_events"></textarea></label>
                <input type="hidden" name="response_language" value="<?php echo esc_attr($default_lang); ?>">

                <button type="submit">Részletes Elemzés Kérése</button>
            </form>

            <div id="aia-loading" style="display:none;">
                <div class="aia-spinner"></div>
                <p>A bolygók állásának számítása...</p>
            </div>

            <div id="aia-results-container" style="display:none;">

                <div class="aia-card">
                    <h3>🌟 Általános Elemzés</h3>
                    <div id="res-description"></div>
                </div>

                <div class="aia-card">
                    <h3>💪 Egészség & Vitalitás</h3>
                    <div id="res-health"></div>
                </div>

                <div class="aia-card">
                    <h3>💼 Karrier & Pénz</h3>
                    <div id="res-work_money"></div>
                </div>

                <div class="aia-card">
                    <h3>❤️ Párkapcsolat</h3>
                    <div id="res-love"></div>
                </div>

                <div class="aia-card">
                    <h3>dna Karmikus Feladat</h3>
                    <div id="res-karma"></div>
                </div>

            </div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function render_form_modified() {
        // Nyelv detektálása (alapértelmezett)
        $default_lang = $this->i18n->detect_language_by_ip();

        ob_start();
        //    echo $this->api->debug_list_models();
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
            <div id="aia-loading" style="display:none;">
                <div class="aia-spinner"></div>
                <p>A bolygók állásának számítása...</p>
            </div>
            <div id="aia-result"></div>
        </div>
        <?php
        return ob_get_clean();
    }

    public function handle_ajax_request() {
        set_time_limit(AIA_TIMEOUT);
        // 1. Biztonsági ellenőrzés
        check_ajax_referer('aia_nonce_action', 'security');

        // 2. Adatok tisztítása
        $data = array(
            'name' => sanitize_text_field($_POST['b_name']),
            'date' => sanitize_text_field($_POST['b_date']),
            'time' => sanitize_text_field($_POST['b_time']),
            'place' => sanitize_text_field($_POST['b_place']),
            'events' => sanitize_textarea_field($_POST['life_events']),
            'language' => sanitize_text_field($_POST['response_language'])
        );

        // 3. Jövőbeli bővítés helye: Fizetés ellenőrzése
        // if ( ! user_has_credits() ) { wp_send_json_error('Nincs kredit!'); }
        // 4. API Hívás
        $prediction = $this->api->get_gemini_prediction($data);

        if ($prediction) {
            wp_send_json_success(array('html' => $prediction));
        } else {
            wp_send_json_error('Hiba történt az elemzés generálása közben.');
        }
    }

    public function show_description() {
        return '<H3>Személyiség leírása<H3><div id="aia-show-description" class="aia-show""></div>';
    }

    public function show_health() {
        return '<H3>Egészségügy<H3><div id="aia-show-health" class="aia-show""></div>';
    }

    public function show_work_money() {
        return '<H3>Karier és pénz<H3><div id="aia-show-work-money" class="aia-show""></div>';
    }

    public function show_partner() {
        return '<H3>Párkapcsolat<H3><div id="aia-show-partner" class="aia-show""></div>';
    }

    public function show_karma() {
        return '<H3>Karmikus feladat<H3><div id="aia-show-karma" class="aia-show""></div>';
    }
}
