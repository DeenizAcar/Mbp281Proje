// Define Avi: her kazi en yakin sandiga uzakligi (adim) soyler.
Oyun({
    alt: 'Sayılar en yakın sandığa kaç adım olduğunu söyler.',
    baslat: function (sahne, api) {
        var N = 8, kat = 0, puan = 0, hak, sandiklar, hucreler;
        var mesaj = api.ekle('p', '', '');
        var izgara = api.ekle('div', 'izgara');
        izgara.style.cssText = 'grid-template-columns:repeat(8,1fr);gap:5px';

        function yeniAda() {
            kat++;
            hak = Math.max(12, 22 - kat * 2);
            sandiklar = api.karistir(Array.from({ length: N * N }, function (_, i) { return i; })).slice(0, 3)
                .map(function (i) { return { x: i % N, y: Math.floor(i / N), bulundu: false }; });
            izgara.textContent = '';
            hucreler = [];
            for (var i = 0; i < N * N; i++) (function (i) {
                var b = api.ekle('button', 'hucre', '', izgara);
                b.style.background = '#fde68a';
                b.style.color = '#1f2033';
                b.addEventListener('click', function () { kaz(i); });
                hucreler.push(b);
            })(i);
            mesaj.textContent = 'Ada ' + kat + ': 3 sandık gömülü.';
            bilgi();
        }
        function bilgi() {
            api.bilgi('⛏ ' + hak + ' · 📦 ' + sandiklar.filter(function (s) { return s.bulundu; }).length + '/3');
        }
        function kaz(i) {
            var b = hucreler[i];
            if (b.disabled || hak <= 0) return;
            b.disabled = true;
            var x = i % N, y = Math.floor(i / N);
            var s = sandiklar.filter(function (s) { return s.x === x && s.y === y; })[0];
            if (s) {
                s.bulundu = true;
                b.textContent = '💰';
                puan += 500 * kat;
                mesaj.textContent = 'Sandık! 💰 (diğer sayılar artık kalan sandıkları gösterir)';
                api.ses(880, 0.25);
            } else {
                hak--;
                var uzak = Math.min.apply(null, sandiklar.filter(function (s) { return !s.bulundu; })
                    .map(function (s) { return Math.abs(s.x - x) + Math.abs(s.y - y); }));
                b.textContent = uzak;
                b.style.background = uzak <= 1 ? '#f87171' : uzak <= 3 ? '#fdba74' : '#bae6fd';
                mesaj.textContent = uzak <= 1 ? 'Çok sıcak! 🔥' : uzak <= 3 ? 'Ilık…' : 'Soğuk ❄️';
                api.ses(600 - uzak * 35, 0.1);
            }
            api.puan(puan);
            bilgi();
            if (sandiklar.every(function (s) { return s.bulundu; })) {
                puan += hak * 100;
                api.puan(puan);
                mesaj.textContent = 'Ada temizlendi! Sıradakine…';
                hak = 0;
                api.bekle(yeniAda, 1400);
            } else if (hak <= 0) {
                sandiklar.forEach(function (s) { if (!s.bulundu) hucreler[s.y * N + s.x].textContent = '📦'; });
                mesaj.textContent = 'Kazma kırıldı. Sandıklar buradaydı.';
                api.bekle(function () { api.bitir(puan, kat + '. adada kaldın'); }, 2200);
            }
        }
        yeniAda();
    }
});
