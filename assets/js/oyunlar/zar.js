// Zar Cesareti: sansini zorla ya da puani kasaya koy. 100'e ilk ulasan kazanir.
Oyun({
    alt: 'Rakibin Kurnaz Robot. 100’e ilk ulaşan kazanır.',
    baslat: function (sahne, api) {
        var sen = 0, robot = 0, tur = 0, turSayisi = 1, sira = 'sen';
        var yuzler = ['⚀', '⚁', '⚂', '⚃', '⚄', '⚅'];
        var durum = api.ekle('p', 'buyuk-yazi');
        var zar = api.ekle('p', 'zar', '🎲');
        var mesaj = api.ekle('p', '', 'Senin sıran. At bakalım.');
        var alt = api.ekle('div', 'dugme-grubu');
        var at = api.ekle('button', 'dugme dugme-ana dugme-buyuk', '🎲 At', alt);
        var sakla = api.ekle('button', 'dugme dugme-buyuk', '🏦 Sakla', alt);

        function ciz() {
            durum.textContent = 'Sen ' + sen + ' — ' + robot + ' 🤖';
            api.bilgi('Bu turda: ' + tur);
            at.disabled = sira !== 'sen';
            sakla.disabled = sira !== 'sen' || tur === 0;
        }
        // Kazanirsa: fark ve hiz puani; kaybederse topladigi kadar
        function son() {
            if (sen >= 100) api.bitir(2000 + (sen - robot) * 20 + Math.max(0, 20 - turSayisi) * 100, 'Kazandın! 🎉');
            else api.bitir(sen * 10, 'Robot kazandı 🤖');
        }
        function salla(sonra) {
            var z = 1 + api.rastgele(6);
            zar.textContent = yuzler[z - 1];
            zar.classList.remove('zipla'); void zar.offsetWidth; zar.classList.add('zipla');
            api.ses(250 + z * 60, 0.08, 'triangle');
            sonra(z);
        }
        function sakla_() {
            if (sira === 'sen') sen += tur; else robot += tur;
            tur = 0;
            api.puan(sen * 10);
            api.ses(700, 0.2);
            if (sen >= 100 || robot >= 100) { ciz(); at.disabled = sakla.disabled = true; return api.bekle(son, 900); }
            degistir();
        }
        function degistir() {
            tur = 0;
            sira = sira === 'sen' ? 'robot' : 'sen';
            if (sira === 'sen') { turSayisi++; }
            ciz();
            if (sira === 'robot') api.bekle(robotOyna, 1100);
        }
        function robotOyna() {
            salla(function (z) {
                if (z === 1) { mesaj.textContent = 'Robot 1 attı, turu yandı! Sıra sende.'; return degistir(); }
                tur += z;
                // Gerideyse daha cesur
                var sinir = sen - robot > 25 ? 26 : sen >= 80 ? 30 : 18;
                ciz();
                if (robot + tur >= 100 || tur >= sinir) { mesaj.textContent = 'Robot ' + tur + ' puan sakladı. Sıra sende.'; sakla_(); }
                else { mesaj.textContent = 'Robot devam ediyor… (' + tur + ')'; api.bekle(robotOyna, 800); }
            });
        }
        at.addEventListener('click', function () {
            salla(function (z) {
                if (z === 1) { mesaj.textContent = '1 geldi! Tur yandı 💥'; api.ses(120, 0.4, 'sawtooth'); return degistir(); }
                tur += z;
                mesaj.textContent = '+' + z + '. Devam mı, sakla mı?';
                ciz();
            });
        });
        sakla.addEventListener('click', function () {
            mesaj.textContent = tur + ' puan kasada. Robot oynuyor…';
            sakla_();
        });
        ciz();
    }
});
