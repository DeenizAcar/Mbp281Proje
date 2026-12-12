// Cay Ocagi: tiklayarak cay sat, yardimci al, buyu. Ilerleme saklanir.
Oyun({
    kalici: true,
    alt: 'Demliğe tıkla, çay sat, mahalleye yayıl.',
    baslat: function (sahne, api) {
        // ad, simge, taban fiyat, saniyelik kazanc, tiklama basina ek
        var urunler = [
            ['İnce belli bardak', '🥛', 15, 0, 1], ['Çırak', '🧒', 50, 1, 0], ['Semaver', '🫖', 300, 6, 0],
            ['Simit tezgahı', '🥯', 1500, 25, 0], ['Çay bahçesi', '🌳', 8000, 110, 0], ['Vapur büfesi', '⛴️', 40000, 500, 0]
        ];
        var k = api.kayitOku() || {};
        var para = k.para || 0, toplam = k.toplam || 0, adet = urunler.map(function (u, i) { return (k.adet || [])[i] || 0; });
        var carpan = 1, sayac = 0;

        var kasa = api.ekle('p', 'buyuk-yazi');
        var hiz = api.ekle('p', 'soluk');
        var demlik = api.ekle('button', 'hucre', '🫖');
        demlik.style.cssText = 'width:140px;font-size:5rem;border-radius:50%';
        demlik.setAttribute('aria-label', 'Çay demle');
        var olay = api.ekle('div');
        var market = api.ekle('div', 'cipler');
        api.sifirlaDugmesi('Çay ocağın (paran ve aldıkların)');

        function fiyat(i) { return Math.ceil(urunler[i][2] * Math.pow(1.17, adet[i])); }
        function saniyelik() { return urunler.reduce(function (t, u, i) { return t + u[3] * adet[i]; }, 0); }
        function tikDegeri() { return urunler.reduce(function (t, u, i) { return t + u[4] * adet[i]; }, 1); }
        function kazan(n) { para += n * carpan; toplam += n * carpan; }
        var dugmeler = urunler.map(function (u, i) {
            var b = api.ekle('button', 'cip', '', market);
            b.addEventListener('click', function () {
                if (para < fiyat(i)) return;
                para -= fiyat(i);
                adet[i]++;
                api.ses(520);
                ciz();
                kaydet();
            });
            return b;
        });
        function kaydet() { api.kayitYaz({ para: para, toplam: toplam, adet: adet }); }
        function ciz() {
            kasa.textContent = Math.floor(para).toLocaleString('tr-TR') + ' TL';
            hiz.textContent = 'Saniyede ' + saniyelik() * carpan + ' TL · tıklama ' + tikDegeri() * carpan + ' TL' + (carpan > 1 ? ' · ✨ BEREKET x3' : '');
            urunler.forEach(function (u, i) {
                dugmeler[i].textContent = u[1] + ' ' + u[0] + ' (' + adet[i] + ') · ' + fiyat(i).toLocaleString('tr-TR') + ' TL';
                dugmeler[i].disabled = para < fiyat(i);
            });
            api.puan(Math.min(10000000, Math.floor(toplam)));
        }
        function demle() {
            kazan(tikDegeri());
            demlik.classList.remove('zipla');
            void demlik.offsetWidth;
            demlik.classList.add('zipla');
            api.ses(300 + Math.random() * 100, 0.06);
            ciz();
        }
        demlik.addEventListener('click', demle);
        api.tekrar(function () {
            kazan(saniyelik() / 5);
            sayac++;
            if (sayac % 150 === 100 && !olay.firstChild) { // yaklasik 30 sn'de bir altin bardak
                var altin = api.ekle('button', 'dugme dugme-ana', '✨ Altın bardak! Yakala', olay);
                altin.addEventListener('click', function () {
                    olay.textContent = '';
                    carpan = 3;
                    api.ses(990, 0.3);
                    ciz();
                    api.bekle(function () { carpan = 1; ciz(); }, 10000);
                });
                api.bekle(function () { if (altin.isConnected) altin.remove(); }, 5000);
            }
            if (sayac % 25 === 0) kaydet();
            if (sayac % 150 === 0) api.skorGonder();
            ciz();
        }, 200);
        api.dinle(window, 'pagehide', kaydet);
        api.dinle(document, 'visibilitychange', kaydet);
        ciz();
    }
});
