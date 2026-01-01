<?php

class AIA_I18n {
    public function detect_language_by_ip() {
        // Ez egy nagyon alap implementáció. Élesben érdemes GeoIP adatbázist
        // vagy Cloudflare headereket (CF-IPCountry) használni.
        
        // Teszt célból most visszaadunk 'en'-t, ha nincs más logika.
        // Itt használhatsz pl. egy ingyenes API-t, mint az ip-api.com, ha a szerver nem tudja.
        
        return 'hu'; // Alapértelmezett legyen magyar a teszteléshez
    }
}
