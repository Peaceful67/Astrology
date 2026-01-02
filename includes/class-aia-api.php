<?php

if (!defined('ABSPATH')) {
    exit; // Biztonsági kilépés
}

class AIA_API {

    private $api_key;
    private $model_id = 'gemini-2.5-flash';
    private $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/';

    public function __construct() {
        $this->api_key = get_option( 'aia_api_key' );
    }

    public function get_gemini_prediction($data) {
// Ha nincs API kulcs, álljunk meg
        if ( empty( $this->api_key ) ) {
            return false; // Vagy logolhatsz hibát
        }

        // A KIVÁLASZTOTT MODELL LEKÉRÉSE AZ ADATBÁZISBÓL
        $model_id = get_option( 'aia_selected_model', 'gemini-1.5-flash' );

        $url = "https://generativelanguage.googleapis.com/v1beta/models/{$model_id}:generateContent?key=" . $this->api_key;
        // Dinamikus Prompt Építés
        $prompt_text = $this->construct_prompt($data);

        $body = [
            'contents' => [
                ['parts' => [
                        ['text' => $prompt_text],
                    ],
                ],
            ],
            'generationConfig' => array(
                'thinkingConfig' => array('includeThoughts' => false), // false = ne küldje vissza a gondolatmenetet, csak a választ
                'responseMimeType' => 'application/json', // Ez kényszeríti a JSON formátumot!
            ),
        ];

        // WP beépített HTTP kérés kezelője (jobb, mint a sima cURL)
        $response = wp_remote_post($url. ':generateContent' . '?key=' . $this->api_key, array(
            'headers' => array('Content-Type' => 'application/json'),
            'body' => json_encode($body),
            'timeout' => AIA_TIMEOUT // AI néha lassú, adjunk időt
        ));
        error_log('Response:'.print_r($response, true));
        $response_code = wp_remote_retrieve_response_code($response);

        // Speciális hibaüzenet a 429-es kódra (Kvóta túllépés)
        if ($response_code === 429) {
            error_log('AIA API QUOTA: Az ingyenes napi limit betelt.');
            return 'Sajnos a rendszer jelenleg túlterhelt (napi limit). Kérlek, próbáld meg holnap, vagy később.';
        }

        // Egyéb API hibák
        if ($response_code !== 200) {
            $body_content = wp_remote_retrieve_body($response);
            error_log('AIA API Error (' . $response_code . '): ' . $body_content);
            return 'Technikai hiba történt az elemzés során. Kód: ' . $response_code;
        }
        // Minden más hiba
        if (is_wp_error($response)) {
            error_log('AIA PLUGIN HIBA (Network): ' . $response->get_error_message());
            wp_mail(get_option('admin_email'), 'Sürgős: Leállt az AI Asztrológus!', $response->get_error_message());
            return false;
        }

        $body_content = wp_remote_retrieve_body($response);
        $result = json_decode($body_content, true);

        // Válasz kinyerése
        if (isset($result['candidates'][0]['content']['parts'][0]['text'])) {
            $raw_json = $result['candidates'][0]['content']['parts'][0]['text'];

            // 2. Tisztítás (néha markdown ```json blokkba teszi, ezt le kell vágni)
            $clean_json = str_replace(array('```json', '```'), '', $raw_json);

            // 3. Visszaküldés a JS-nek (Array formában)
            return json_decode($clean_json, true);
        } else {
            // Ha sikeres a hívás (200 OK), de üres vagy más a válasz
            wp_mail(get_option('admin_email'), 'AIA PLUGIN HIBA (Struktúra változás?)', print_r($result, true));
            error_log('AIA PLUGIN HIBA (Struktúra változás?): ' . print_r($result, true));
        }
        return false;
    }

    private function construct_prompt($data) {
        $lang_instruction = $this->get_lang_instruction($data['language'] ?? 'HU');

        // PROMPTOK BETÖLTÉSE AZ ADATBÁZISBÓL
        $p_desc = get_option('aia_prompt_desc', 'Analyze Sun, Moon, Ascendant personality synthesis.');
        $p_health = get_option('aia_prompt_health', 'Medical astrology analysis (6th house).');
        $p_work = get_option('aia_prompt_work', 'Career analysis (10th & 2nd house).');
        $p_love = get_option('aia_prompt_love', 'Relationship patterns (7th & 5th house).');
        $p_karma = get_option('aia_prompt_karma', 'Spiritual lesson (Nodes & Saturn).');

        return "Role: You are an expert psychological astrologer.
        Input Data: Name: {$data['name']}, Born: {$data['date']} {$data['time']}, Place: {$data['place']}. Context: {$data['events']}.
        
        Task: Analyze the chart and return a Valid JSON object with exactly these 5 keys.
        
        Required JSON Structure & Instructions:
        {
            \"description\": \"{$p_desc}\",
            \"health\": \"{$p_health}\",
            \"work_money\": \"{$p_work}\",
            \"love\": \"{$p_love}\",
            \"karma\": \"{$p_karma}\"
        }
        
        Tone: Empathetic, mystical yet practical.
        Language: Response must be strictly in {$lang_instruction}.";
    
    }

    public function debug_list_models() {
        // Fontos: Itt GET kérést használunk, nem POST-ot, és a /models végpontot
        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . $this->api_key;

        $response = wp_remote_get($url);

        if (is_wp_error($response)) {
            return 'Hiba a kapcsolatban: ' . $response->get_error_message();
        }

        $body = wp_remote_retrieve_body($response);
        $data = json_decode($body, true);

        // Ellenőrizzük, kaptunk-e hibát
        if (isset($data['error'])) {
            return 'API Hiba: ' . $data['error']['message'];
        }

        if (empty($data['models'])) {
            return 'Sikeres kapcsolat, de a lista ÜRES. Ellenőrizd a Google Cloud konzolon, hogy a "Generative Language API" engedélyezve van-e!';
        }

        // Formázzuk meg a kimenetet, hogy lásd a képernyőn
        $output = '<div style="background:#fff; color:#000; padding:15px; border:2px solid red;">';
        $output .= '<h3>🔍 Google API Diagnosztika</h3>';
        $output .= '<p>Ezeket a modelleket látja a kulcsod:</p><ul>';

        foreach ($data['models'] as $model) {
            // Csak azokat mutassuk, amik szöveget generálnak (generateContent)
            if (isset($model['supportedGenerationMethods']) && in_array('generateContent', $model['supportedGenerationMethods'])) {
                $clean_name = str_replace('models/', '', $model['name']);
                $output .= "<li><strong>{$clean_name}</strong><br><small>{$model['description']}</small></li>";
            }
        }

        $output .= '</ul></div>';
        return $output;
    }
/**
     * ÚJ: Lekéri az elérhető modellek listáját a Google-től
     * @return array|string Hibalista vagy modellek tömbje
     */
    public function get_live_models_list() {
        if ( empty( $this->api_key ) ) {
            return array( 'error' => 'Kérlek, először mentsd el az API kulcsot!' );
        }

        $url = 'https://generativelanguage.googleapis.com/v1beta/models?key=' . $this->api_key;
        
        $response = wp_remote_get( $url );
        
        if ( is_wp_error( $response ) ) {
            return array( 'error' => 'Kapcsolódási hiba: ' . $response->get_error_message() );
        }
        
        $body = wp_remote_retrieve_body( $response );
        $data = json_decode( $body, true );
        
        if ( isset( $data['error'] ) ) {
            return array( 'error' => 'Google API Hiba: ' . $data['error']['message'] );
        }

        if ( empty( $data['models'] ) ) {
            return array( 'error' => 'A lista üres. Ellenőrizd a jogosultságokat!' );
        }

        // Szűrés: Csak a szöveggeneráló modellek kellenek
        $filtered_models = array();
        foreach ( $data['models'] as $model ) {
            if ( isset($model['supportedGenerationMethods']) && in_array( 'generateContent', $model['supportedGenerationMethods'] ) ) {
                // Levágjuk a "models/" előtagot a névből
                $clean_name = str_replace( 'models/', '', $model['name'] );
                
                $filtered_models[] = array(
                    'id'          => $clean_name,
                    'name'        => $model['displayName'] ?? $clean_name,
                    'description' => $model['description'] ?? ''
                );
            }
        }

        // Fordított sorrend, hogy a legújabbak (pl. Gemini 3, 2.5) legyenek elöl
        return array_reverse( $filtered_models );
    }
    private function get_lang_instruction($code = 'HU') {
        switch ($code) {
            case 'hu':
            case 'HU':
                return "Kérlek, válaszolj magyar nyelven.";
            case 'de':
            case 'DE':
                return "Bitte antworte auf Deutsch.";
        }
        return "Please respond in English.";
    }
}
