jQuery(document).ready(function($) {
    const $form = $('#aia-form');
    const $loading = $('#aia-loading'); // Ez a fő loading konténer
    const $resultsContainer = $('#aia-results-container');
    const $submitBtn = $form.find('button');

    // Létrehozunk egy dinamikus szövegdobozt a spinner alá, ha még nincs
    if ($('#aia-status-text').length === 0) {
        $loading.append('<p id="aia-status-text" style="margin-top:10px; font-style:italic; color:#6a1b9a;"></p>');
    }
    const $statusText = $('#aia-status-text');

    // Státusz üzenetek, amik egymás után jelennek meg
    const statusMessages = [
        "Kapcsolódás az asztrális adatbázishoz...",
        "A születési képlet kiszámítása...",
        "A Nap és a Hold állásának elemzése...",
        "Tranzitok és fényszögek vizsgálata...",
        "Karmikus összefüggések keresése...",
        "A jövőbeli tendenciák szintézise...",
        "A válasz megfogalmazása..."
    ];

    let statusInterval;

    $form.on('submit', function(e) {
        e.preventDefault();
            console.log('Button pressed');
    console.log('Button pressed');

        // UI Reset
        $submitBtn.prop('disabled', true).addClass('aia-disabled');
        $resultsContainer.slideUp();
        $loading.fadeIn();
        
        // Indul a státusz animáció
        let msgIndex = 0;
        $statusText.text(statusMessages[0]); // Első üzenet azonnal
        
        // 4 másodpercenként váltunk üzenetet
        statusInterval = setInterval(function() {
            msgIndex++;
            if (msgIndex < statusMessages.length) {
                $statusText.fadeOut(300, function() {
                    $(this).text(statusMessages[msgIndex]).fadeIn(300);
                });
            }
        }, 4000);

        let formData = new FormData(this);
        formData.append('action', 'aia_generate_prediction');
        formData.append('security', aia_ajax_obj.nonce);

        $.ajax({
            url: aia_ajax_obj.ajax_url,
            type: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            timeout: 120000, // <--- FONTOS: 120 másodperces AJAX timeout kliens oldalon is!
            success: function(response) {
                if (response.success && response.data.html) {
                    const data = response.data.html;

                    // Mezők feltöltése
                    $('#res-description').html(data.description);
                    $('#res-health').html(data.health);
                    $('#res-work_money').html(data.work_money);
                    $('#res-love').html(data.love);
                    $('#res-karma').html(data.karma);

                    $resultsContainer.slideDown();
                    
                    $('html, body').animate({
                        scrollTop: $resultsContainer.offset().top - 50
                    }, 500);

                } else {
                    // Ha a szerver 200 OK-t küld, de az JSON success: false
                    alert('Hiba történt: ' + (response.data || 'Ismeretlen hiba'));
                }
            },
            error: function(xhr, status, error) {
                if(status === "timeout") {
                    alert('A kérés időtúllépés miatt megszakadt. Az elemzés túl sokáig tartott. Kérlek próbáld újra később.');
                } else {
                    console.log(xhr.responseText); // Fejlesztői hibaüzenet a konzolra
                    alert('Kommunikációs hiba történt a szerverrel.');
                }
            },
            complete: function() {
                // Mindenképp leállítjuk az animációt
                clearInterval(statusInterval);
                $loading.hide();
                $submitBtn.prop('disabled', false).removeClass('aia-disabled');
                $statusText.text(''); // Töröljük a szöveget
            }
        });
    });
});