// Mutfak Simyasi: iki malzemeyi birlestir, yeni yiyecek kesfet. Ilerleme tarayicida saklanir.
Oyun({
    kalici: true,
    alt: 'Un, su, süt, ateş… Bakalım mutfaktan neler çıkacak.',
    baslat: function (sahne, api) {
        var ana = { 'Un': '🌾', 'Su': '💧', 'Süt': '🥛', 'Ateş': '🔥', 'Tuz': '🧂', 'Et': '🥩', 'Sebze': '🥬', 'Meyve': '🍎', 'Yumurta': '🥚' };
        // [malzeme, malzeme, sonuc, simge]
        var tarifler = [
            ['Un', 'Su', 'Hamur', '🫓'], ['Hamur', 'Ateş', 'Ekmek', '🍞'], ['Süt', 'Ateş', 'Sıcak Süt', '♨️'], ['Sıcak Süt', 'Süt', 'Yoğurt', '🥣'],
            ['Yoğurt', 'Su', 'Ayran', '🥤'], ['Süt', 'Tuz', 'Peynir', '🧀'], ['Süt', 'Süt', 'Kaymak', '🍦'], ['Kaymak', 'Tuz', 'Tereyağı', '🧈'],
            ['Et', 'Ateş', 'Köfte', '🍖'], ['Köfte', 'Ekmek', 'Köfte Ekmek', '🍔'], ['Su', 'Ateş', 'Kaynar Su', '🫧'], ['Kaynar Su', 'Meyve', 'Komposto', '🍹'],
            ['Kaynar Su', 'Sebze', 'Çorba', '🍲'], ['Meyve', 'Ateş', 'Reçel', '🍯'], ['Reçel', 'Ekmek', 'Kahvaltı', '🍽️'], ['Yumurta', 'Ateş', 'Sahanda Yumurta', '🍳'],
            ['Sebze', 'Yumurta', 'Menemen Harcı', '🥗'], ['Menemen Harcı', 'Ateş', 'Menemen', '🥘'], ['Hamur', 'Peynir', 'Peynirli Hamur', '🥟'], ['Peynirli Hamur', 'Ateş', 'Börek', '🥐'],
            ['Hamur', 'Et', 'Kıymalı Hamur', '🥮'], ['Kıymalı Hamur', 'Ateş', 'Lahmacun', '🍕'], ['Kıymalı Hamur', 'Kaynar Su', 'Mantı', '🥟'], ['Mantı', 'Yoğurt', 'Yoğurtlu Mantı', '😋'],
            ['Hamur', 'Kaynar Su', 'Erişte', '🍜'], ['Hamur', 'Yumurta', 'Kek Hamuru', '🧁'], ['Kek Hamuru', 'Ateş', 'Kek', '🍰'], ['Kek', 'Kaymak', 'Pasta', '🎂'],
            ['Hamur', 'Tereyağı', 'Yufka', '📜'], ['Yufka', 'Reçel', 'Tatlı Yufka', '🍮'], ['Tatlı Yufka', 'Ateş', 'Baklava', '💎'], ['Et', 'Sebze', 'Güveç Harcı', '🫕'],
            ['Güveç Harcı', 'Ateş', 'Güveç', '🏺'], ['Sebze', 'Tuz', 'Turşu', '🥒'], ['Yoğurt', 'Sebze', 'Cacık', '🥗'], ['Köfte', 'Yoğurt', 'İskender', '👑'],
            ['Erişte', 'Peynir', 'Peynirli Erişte', '🍝'], ['Sıcak Süt', 'Meyve', 'Sütlaç', '🍨'], ['Köfte Ekmek', 'Ayran', 'Efsane Menü', '🏆']
        ];
        var simge = Object.assign({}, ana);
        tarifler.forEach(function (t) { simge[t[2]] = t[3]; });

        var bulunan = (api.kayitOku() || []).filter(function (m) { return simge[m] && !ana[m]; });
        var secili = null;
        var mesaj = api.ekle('p', 'buyuk-yazi', 'İki malzeme seç');
        var liste = api.ekle('div', 'cipler');
        var alt = api.ekle('div', 'dugme-grubu');
        api.ekle('button', 'dugme dugme-kucuk', '💡 İpucu', alt).addEventListener('click', function () {
            var olur = tarifler.filter(function (t) { return !biliniyor(t[2]) && biliniyor(t[0]) && biliniyor(t[1]); });
            mesaj.textContent = olur.length ? olur[0][0] + ' + bir şey dene…' : 'Her şeyi buldun! 🎉';
        });
        api.sifirlaDugmesi('Tüm keşiflerin');

        function biliniyor(m) { return !!ana[m] || bulunan.indexOf(m) !== -1; }
        function skor() {
            api.puan(bulunan.length * 100);
            api.bilgi('Keşif ' + bulunan.length + '/' + tarifler.length);
        }
        function ciz() {
            liste.textContent = '';
            Object.keys(ana).concat(bulunan).forEach(function (m) {
                var b = api.ekle('button', 'cip' + (m === secili ? ' secili' : ''), simge[m] + ' ' + m, liste);
                b.addEventListener('click', function () { sec(m); });
            });
        }
        function sec(m) {
            if (secili === null) {
                secili = m;
                mesaj.textContent = simge[m] + ' ' + m + ' + ?';
                return ciz();
            }
            var a = secili;
            secili = null;
            var t = tarifler.filter(function (t) { return (t[0] === a && t[1] === m) || (t[0] === m && t[1] === a); })[0];
            if (!t) {
                mesaj.textContent = a + ' + ' + m + ' = olmadı 🤷';
                api.ses(160, 0.2, 'square');
            } else if (biliniyor(t[2])) {
                mesaj.textContent = t[3] + ' ' + t[2] + ' (zaten biliyorsun)';
            } else {
                bulunan.push(t[2]);
                api.kayitYaz(bulunan);
                mesaj.textContent = 'YENİ: ' + t[3] + ' ' + t[2] + '!';
                api.ses(660);
                api.bekle(function () { api.ses(990); }, 100);
                skor();
                api.skorGonder();
            }
            ciz();
        }
        skor();
        ciz();
    }
});
