<?php

class AIA_API {

    private $api_key;
    private $api_url = 'https://generativelanguage.googleapis.com/v1beta/models/gemini-1.5-flash:generateContent';

    public function __construct() {
        $this->api_key = AIA_GEMINI_API_KEY;
    }

    public function get_gemini_prediction( $data ) {
        
        // Dinamikus Prompt Építés
        $prompt_text = $this->construct_prompt($data);

        $body = array(
            'contents' => array(
                array(
                    'parts' => array(
                        array( 'text' => $prompt_text )
                    )
                )
            )
        );

        // WP beépített HTTP kérés kezelője (jobb, mint a sima cURL)
        $response = wp_remote_post( $this->api_url . '?key=' . $this->api_key, array(
            'headers'     => array( 'Content-Type' => 'application/json' ),
            'body'        => json_encode( $body ),
            'timeout'     => 45 // AI néha lassú, adjunk időt
        ) );

        if ( is_wp_error( $response ) ) {
            return false;
        }

        $body_content = wp_remote_retrieve_body( $response );
        $result = json_decode( $body_content, true );

        // Válasz kinyerése
        if ( isset( $result['candidates'][0]['content']['parts'][0]['text'] ) ) {
            // Markdown formázás átalakítása HTML-re (opcionális, itt nyersen adjuk vissza)
            return nl2br( $result['candidates'][0]['content']['parts'][0]['text'] );
        }

        return false;
    }

    private function construct_prompt( $data ) {
        // Itt dinamikusan állítjuk össze az utasítást a nyelv alapján
        $lang_instruction = "Please respond in English.";
        if ($data['language'] === 'hu') {
            $lang_instruction = "Kérlek, válaszolj magyar nyelven.";
        } elseif ($data['language'] === 'de') {
            $lang_instruction = "Bitte antworte auf Deutsch.";
        }

        return "Act as a professional astrologer. 
        Create a detailed birth chart analysis for:
        Name: {$data['name']}
        Born: {$data['date']} at {$data['time']}
        Location: {$data['place']}
        Life Context: {$data['events']}
        
        Task: Analyze the Sun, Moon, and Ascendant signs. Provide advice for the upcoming month.
        Format: Use HTML tags (<h3> for headings, <p> for paragraphs, <ul> for lists).
        Language: {$lang_instruction}";
    }
}


