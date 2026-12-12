// Sinek Avi: 30 saniyede sinekleri ez, arilara dokunma.
Oyun({
    alt: '🪰 = vur · 🐝 = dokunma · 30 saniye',
    baslat: function (sahne, api) {
        var bahce = api.ekle('div', 'bahce');
        var puan = 0, seri = 0, kalan = 30, bocekler = [];
        function carpan() { return 1 + Math.min(4, Math.floor(seri / 4)); }
        function goster() { api.puan(puan); api.bilgi('⏱ ' + kalan + ' sn · çarpan x' + carpan()); }
        function yeni() {
            var ari = Math.random() < 0.22;
            var b = { el: api.ekle('button', 'bocek', ari ? '🐝' : '🪰', bahce), ari: ari, x: Math.random() * 85, y: Math.random() * 82, omur: 2 + Math.random() * 2.5 };
            var hiz = 18 + (30 - kalan) * 1.4, a = Math.random() * 7;
            b.vx = Math.cos(a) * hiz;
            b.vy = Math.sin(a) * hiz;
            b.el.setAttribute('aria-label', ari ? 'arı' : 'sinek');
            b.el.addEventListener('pointerdown', function (o) {
                o.stopPropagation();
                if (b.olu) return;
                b.olu = true;
                if (b.ari) {
                    puan = Math.max(0, puan - 250);
                    seri = 0;
                    api.ses(120, 0.35, 'sawtooth');
                    b.el.textContent = '😡';
                } else {
                    seri++;
                    puan += 100 * carpan();
                    api.ses(500 + seri * 30, 0.08);
                    b.el.textContent = '💥';
                }
                b.omur = 0.25;
                b.vx = b.vy = 0;
                goster();
            });
            bocekler.push(b);
        }
        bahce.addEventListener('pointerdown', function () { seri = 0; goster(); }); // iskalama seriyi bozar
        api.kare(function (dt) {
            bocekler = bocekler.filter(function (b) {
                b.omur -= dt;
                b.x += b.vx * dt;
                b.y += b.vy * dt;
                if (b.x < 0 || b.x > 88) b.vx *= -1;
                if (b.y < 0 || b.y > 85) b.vy *= -1;
                if (Math.random() < dt * 2) { var t = b.vx; b.vx = -b.vy; b.vy = t; }
                b.el.style.left = b.x + '%';
                b.el.style.top = b.y + '%';
                if (b.omur <= 0) { b.el.remove(); return false; }
                return true;
            });
            if (bocekler.length < 3 || (bocekler.length < 7 && Math.random() < dt * 2.5)) yeni();
        });
        api.tekrar(function () {
            kalan--;
            goster();
            if (kalan <= 0) api.bitir(puan, 'Süre doldu');
        }, 1000);
        goster();
    }
});
