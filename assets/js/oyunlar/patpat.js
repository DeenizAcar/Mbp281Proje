// Patpat Naylon: patlat ve rahatla. Toplam puan saklanir.
Oyun({
    kalici: true,
    alt: 'Dokun veya basılı tutup gezdir. Altın kabarcık 10 puan.',
    baslat: function (sahne, api) {
        var k = api.kayitOku() || {};
        var puan = k.puan || 0, sayfa = k.sayfa || 1, kalan, basili = false;
        var mesaj = api.ekle('p', 'soluk');
        var naylon = api.ekle('div', 'naylon');
        api.sifirlaDugmesi('Patlattığın kabarcık sayısı');

        function ciz() { api.puan(puan); mesaj.textContent = sayfa + '. sayfa'; api.bilgi('Kalan ' + kalan); }
        function patlat(b) {
            if (!b || !b.classList.contains('kabarcik') || b.classList.contains('patladi')) return;
            b.classList.add('patladi');
            puan += b.classList.contains('altin') ? 10 : 1;
            kalan--;
            api.ses(180 + Math.random() * 500, 0.04, 'square');
            if (navigator.vibrate) navigator.vibrate(8);
            api.kayitYaz({ puan: puan, sayfa: sayfa });
            ciz();
            if (kalan === 0) {
                sayfa++;
                api.skorGonder();
                api.bekle(yeniSayfa, 500);
            }
        }
        function yeniSayfa() {
            naylon.textContent = '';
            kalan = 80;
            for (var i = 0; i < 80; i++) {
                var b = api.ekle('button', 'kabarcik' + (Math.random() < 0.04 ? ' altin' : ''), '', naylon);
                b.setAttribute('aria-label', 'kabarcık');
                b.addEventListener('click', function (o) { patlat(o.currentTarget); }); // klavye icin
            }
            ciz();
        }
        naylon.addEventListener('pointerdown', function (o) { basili = true; patlat(o.target); if (o.target.hasPointerCapture && o.target.hasPointerCapture(o.pointerId)) o.target.releasePointerCapture(o.pointerId); });
        api.dinle(document, 'pointerup', function () { basili = false; api.skorGonder(); });
        naylon.addEventListener('pointermove', function (o) { if (basili) patlat(document.elementFromPoint(o.clientX, o.clientY)); });
        yeniSayfa();
    }
});
