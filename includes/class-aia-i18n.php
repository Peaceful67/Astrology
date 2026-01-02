<?php

if (!defined('ABSPATH')) {
    exit; // Biztonsági kilépés
}

class AIA_I18n {

    public function detect_language_by_ip() {
        $userIp = $_SERVER['REMOTE_ADDR'];

        $userIp = '195.228.240.10';

        $info = $this->getGeoInfo($userIp);

        // Ez egy nagyon alap implementáció. Élesben érdemes GeoIP adatbázist
        // vagy Cloudflare headereket (CF-IPCountry) használni.
        // Teszt célból most visszaadunk 'en'-t, ha nincs más logika.
        // Itt használhatsz pl. egy ingyenes API-t, mint az ip-api.com, ha a szerver nem tudja.

        return $info['kod'] ?? 'en'; // Alapértelmezett legyen magyar a teszteléshez
    }

    private function getGeoInfo($ip) {
        // 1. Lekérdezzük az adatokat az API-tól JSON formátumban
        // Megjegyzés: Éles környezetben használj cURL-t a file_get_contents helyett a hibakezelés miatt
        $apiUrl = "https://ip-api.com/json/{$ip}?fields=status,message,country,countryCode,city";

        $response = @file_get_contents($apiUrl);

        if ($response === FALSE) {
            return null; // Hiba a kapcsolódáskor
        }

        $data = json_decode($response, true);

        if ($data['status'] !== 'success') {
            return null; // Érvénytelen IP vagy egyéb API hiba
        }



        return [
            'orszag' => $data['country'],
            'varos' => $data['city'],
            'kod' => $data['countryCode'],
            'nyelv' => getLanguageByCountryCode($data['countryCode']),
        ];
    }

    private function getLanguageByCountryCode($code) {
        $languages = [
            'HU' => 'Magyar',
            'US' => 'Angol',
            'GB' => 'Angol',
            'DE' => 'Német',
            'AT' => 'Német',
            'FR' => 'Francia',
            'ES' => 'Spanyol',
            'IT' => 'Olasz',
            'RO' => 'Román',
                // ... további országok ...
        ];

        return isset($languages[$code]) ? $languages[$code] : 'Ismeretlen/Egyéb';
    }
}
