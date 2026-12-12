// Refleks Tuzagi: yalnizca yesilde bas. Diger renkler tuzak.
Oyun({
    alt: '10 tur. Yalnızca YEŞİL olunca bas!',
    baslat: function (sahne, api) {
        var alan = api.ekle('button', 'alan-tikla');
        var tur = 0, puan = 0, yesilMi = false, acik = false, an = 0, zaman = null;
        var tuzaklar = [['#a16207', 'SARI… bekle!'], ['#2563eb', 'MAVİ… bekle!'], ['#dc2626', 'BASMA!'], ['#0f766e', 'Neredeyse yeşil…'], ['#7c3aed', 'YEŞİL yazıyor ama mor']];

        function goster(renk, yazi) { alan.style.background = renk; alan.textContent = yazi; }
        function yeniTur() {
            if (++tur > 10) return api.bitir(puan, 'Refleksler test edildi');
            api.bilgi('Tur ' + tur + '/10');
            acik = true;
            yesilMi = false;
            goster('#475569', 'Bekle…');
            zaman = api.bekle(renkDegistir, 700 + api.rastgele(1500));
        }
        function renkDegistir() {
            if (Math.random() < 0.4) {
                var t = api.sec(tuzaklar);
                goster(t[0], t[1]);
                zaman = api.bekle(renkDegistir, 650 + api.rastgele(600));
                return;
            }
            yesilMi = true;
            an = performance.now();
            goster('#15803d', 'BAS!');
        }
        function bas() {
            if (!acik) return;
            acik = false;
            clearTimeout(zaman);
            if (yesilMi) {
                var ms = Math.round(performance.now() - an), kazanc = Math.max(50, 1000 - ms);
                puan += kazanc;
                goster('#1e293b', ms + ' ms  +' + kazanc);
                api.ses(880);
            } else {
                puan = Math.max(0, puan - 300);
                goster('#1e293b', 'Tuzağa düştün! −300');
                api.ses(140, 0.3, 'square');
            }
            api.puan(puan);
            api.bekle(yeniTur, 900);
        }
        alan.addEventListener('pointerdown', bas);
        api.dinle(document, 'keydown', function (o) { if (o.key === ' ' && !o.repeat) bas(); });
        yeniTur();
    }
});
