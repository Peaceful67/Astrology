<?php

class AIA_Admin {

    public function run() {
        add_action( 'admin_menu', array( $this, 'add_admin_menu' ) );
        add_action( 'admin_init', array( $this, 'register_settings' ) );
    }

    public function add_admin_menu() {
        add_menu_page( 'AI Asztrológus', 'AI Asztrológus', 'manage_options', 'ai-astrologer', array( $this, 'render_settings_page' ), 'dashicons-stars', 60 );
    }

    public function register_settings() {
        register_setting( 'aia_options_group', 'aia_api_key' );
        register_setting( 'aia_options_group', 'aia_selected_model' );
        // Promptok
        register_setting( 'aia_prompts_group', 'aia_prompt_desc' );
        register_setting( 'aia_prompts_group', 'aia_prompt_health' );
        register_setting( 'aia_prompts_group', 'aia_prompt_work' );
        register_setting( 'aia_prompts_group', 'aia_prompt_love' );
        register_setting( 'aia_prompts_group', 'aia_prompt_karma' );
    }

    public function render_settings_page() {
        $active_tab = isset( $_GET['tab'] ) ? $_GET['tab'] : 'general';
        ?>
        <div class="wrap">
            <h1>✨ AI Asztrológus Beállítások</h1>
            <h2 class="nav-tab-wrapper">
                <a href="?page=ai-astrologer&tab=general" class="nav-tab <?php echo $active_tab == 'general' ? 'nav-tab-active' : ''; ?>">⚙️ Általános</a>
                <a href="?page=ai-astrologer&tab=prompts" class="nav-tab <?php echo $active_tab == 'prompts' ? 'nav-tab-active' : ''; ?>">📝 Promptok</a>
                <a href="?page=ai-astrologer&tab=users" class="nav-tab <?php echo $active_tab == 'users' ? 'nav-tab-active' : ''; ?>">👥 Felhasználók</a>
            </h2>
            <form method="post" action="options.php">
                <?php
                if ( $active_tab == 'general' ) {
                    settings_fields( 'aia_options_group' );
                    do_settings_sections( 'aia_options_group' );
                    $this->render_general_tab();
                    submit_button();
                } elseif ( $active_tab == 'prompts' ) {
                    settings_fields( 'aia_prompts_group' );
                    do_settings_sections( 'aia_prompts_group' );
                    $this->render_prompts_tab();
                    submit_button();
                } elseif ( $active_tab == 'users' ) {
                    $this->render_users_tab();
                }
                ?>
            </form>
        </div>
        <?php
    }

    private function render_general_tab() {
        $api_key = get_option( 'aia_api_key' );
        $saved_model = get_option( 'aia_selected_model' );

        // API osztály példányosítása a listázáshoz
        // Feltételezzük, hogy az API fájl már be van töltve a fő plugin fájlban
        $api = new AIA_API();

        // LOGIKA: Cache kezelés vagy Frissítés kényszerítése
        $models = get_transient( 'aia_available_models_cache' );
        $cache_status = 'Betöltve a gyorsítótárból (24h)';

        // Ha a felhasználó rákattintott a "Lista frissítése" linkre, vagy nincs cache
        if ( isset($_GET['refresh_models']) || false === $models ) {
            if ( ! empty( $api_key ) ) {
                $models = $api->get_live_models_list();
                if ( ! isset( $models['error'] ) ) {
                    set_transient( 'aia_available_models_cache', $models, DAY_IN_SECONDS ); // Cache mentése 1 napra
                    $cache_status = 'Frissen letöltve a Google-től';
                }
            } else {
                $models = array('error' => 'Nincs API kulcs megadva.');
            }
        }
        ?>
        <table class="form-table">
            <tr valign="top">
                <th scope="row">Google Gemini API Kulcs</th>
                <td>
                    <input type="password" name="aia_api_key" value="<?php echo esc_attr( $api_key ); ?>" class="regular-text" />
                    <p class="description">API kulcs nélkül a modellek listája nem tölthető be.</p>
                </td>
            </tr>
            <tr valign="top">
                <th scope="row">Használt AI Modell</th>
                <td>
                    <?php if ( isset( $models['error'] ) ) : ?>
                        <div style="color:red; font-weight:bold; margin-bottom:10px;">
                            ⚠️ <?php echo $models['error']; ?>
                        </div>
                        <p>Kérlek mentsd el a helyes API kulcsot, majd frissítsd a listát.</p>
                    <?php else : ?>
                        <div style="background:#f9f9f9; border:1px solid #ccc; padding:15px; max-height:300px; overflow-y:auto;">
                            <?php foreach ( $models as $model ) : ?>
                                <div style="margin-bottom: 10px; border-bottom:1px solid #eee; padding-bottom:5px;">
                                    <label>
                                        <input type="radio" name="aia_selected_model" value="<?php echo esc_attr( $model['id'] ); ?>" <?php checked( $saved_model, $model['id'] ); ?>>
                                        <strong><?php echo esc_html( $model['id'] ); ?></strong>
                                    </label>
                                    <br>
                                    <small style="color:#666; margin-left: 25px;"><?php echo esc_html( $model['description'] ); ?></small>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        <p class="description">
                            Állapot: <?php echo $cache_status; ?> | 
                            <a href="?page=ai-astrologer&tab=general&refresh_models=true" class="button button-secondary button-small">🔄 Lista frissítése most</a>
                        </p>
                    <?php endif; ?>
                </td>
            </tr>
        </table>
        <?php
    }

    // ... (A render_prompts_tab és render_users_tab függvények változatlanok maradnak) ...
    private function render_prompts_tab() {
        $p_desc = get_option('aia_prompt_desc', 'Analyze Sun, Moon, Ascendant personality synthesis.');
        $p_health = get_option('aia_prompt_health', 'Medical astrology analysis (6th house).');
        $p_work = get_option('aia_prompt_work', 'Career analysis (10th & 2nd house).');
        $p_love = get_option('aia_prompt_love', 'Relationship patterns (7th & 5th house).');
        $p_karma = get_option('aia_prompt_karma', 'Spiritual lesson (Nodes & Saturn).');
        ?>
        <table class="form-table">
            <tr><th>Általános Leírás</th><td><textarea name="aia_prompt_desc" rows="3" class="large-text"><?php echo esc_textarea($p_desc); ?></textarea></td></tr>
            <tr><th>Egészség</th><td><textarea name="aia_prompt_health" rows="3" class="large-text"><?php echo esc_textarea($p_health); ?></textarea></td></tr>
            <tr><th>Karrier & Pénz</th><td><textarea name="aia_prompt_work" rows="3" class="large-text"><?php echo esc_textarea($p_work); ?></textarea></td></tr>
            <tr><th>Párkapcsolat</th><td><textarea name="aia_prompt_love" rows="3" class="large-text"><?php echo esc_textarea($p_love); ?></textarea></td></tr>
            <tr><th>Karmikus Feladat</th><td><textarea name="aia_prompt_karma" rows="3" class="large-text"><?php echo esc_textarea($p_karma); ?></textarea></td></tr>
        </table>
        <?php
    }

    private function render_users_tab() {
         echo '<h3>Regisztrált Felhasználók</h3><p>Fejlesztés alatt...</p>';
    }
}