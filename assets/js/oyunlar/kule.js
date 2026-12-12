// Kule Dik: kayan blogu dogru anda birak.
Oyun({
    alt: 'Tıkla veya boşluk tuşuna bas.',
    baslat: function (sahne, api) {
        var W = 360, H = 460, Y = 26;
        var c = api.tuval(W, H), x = c.getContext('2d');
        var bloklar = [{ x: 90, w: 180 }], hareket = { x: 0, w: 180 }, yon = 1, puan = 0, seri = 0, bitti = false;
        function ciz() {
            x.fillStyle = '#0f172a'; x.fillRect(0, 0, W, H);
            var kay = Math.max(0, (bloklar.length + 1) * Y - H * 0.65);
            bloklar.forEach(function (b, i) {
                x.fillStyle = 'hsl(' + (i * 17 % 360) + ',75%,58%)';
                x.fillRect(b.x, H - (i + 1) * Y + kay, b.w, Y - 2);
            });
            if (!bitti) {
                x.fillStyle = '#fff';
                x.fillRect(hareket.x, H - (bloklar.length + 1) * Y + kay, hareket.w, Y - 2);
            }
        }
        function birak() {
            if (bitti) return;
            var alt = bloklar[bloklar.length - 1], fark = hareket.x - alt.x;
            if (Math.abs(fark) < 5) { // tam isabet
                seri++;
                hareket.x = alt.x;
                fark = 0;
                puan += 100 + seri * 50;
                api.ses(500 + seri * 80, 0.15);
                api.bilgi('TAM İSABET x' + seri);
            } else {
                seri = 0;
                puan += 100;
                api.ses(330, 0.08);
                api.bilgi('Kat ' + bloklar.length);
            }
            var sol = Math.max(hareket.x, alt.x), gen = hareket.w - Math.abs(fark);
            if (gen <= 0) {
                bitti = true;
                puan -= 100;
                api.ses(100, 0.5, 'sawtooth');
                ciz();
                return api.bekle(function () { api.bitir(puan, (bloklar.length - 1) + ' kat çıktın'); }, 500);
            }
            bloklar.push({ x: sol, w: gen });
            api.puan(puan);
            yon = bloklar.length % 2 ? 1 : -1;
            hareket = { x: yon > 0 ? 0 : W - gen, w: gen };
        }
        c.addEventListener('pointerdown', birak);
        api.dinle(document, 'keydown', function (o) { if (o.key === ' ' && !o.repeat) birak(); });
        api.kare(function (dt) {
            if (!bitti) {
                hareket.x += yon * (150 + bloklar.length * 7) * dt;
                if (hareket.x + hareket.w >= W) { hareket.x = W - hareket.w; yon = -1; }
                if (hareket.x <= 0) { hareket.x = 0; yon = 1; }
            }
            ciz();
        });
    }
});
