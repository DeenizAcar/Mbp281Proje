// Ac Tirtil: kenarlardan gecilir, her 5 yaprakta bir tas eklenir.
Oyun({
    alt: 'Ok tuşları, WASD, kaydırma veya düğmeler.',
    baslat: function (sahne, api) {
        var N = 17, K = 28;
        var c = api.tuval(N * K, N * K), x = c.getContext('2d');
        var govde = [[8, 8], [7, 8], [6, 8]], yon = [1, 0], kuyruk = [], taslar = [], yem, sayi = 0, sure = 0, bitti = false;
        function dolu(a, b) {
            return govde.concat(taslar).some(function (p) { return p[0] === a && p[1] === b; });
        }
        function bosYer() {
            var a, b;
            do { a = api.rastgele(N); b = api.rastgele(N); } while (dolu(a, b));
            return [a, b];
        }
        function dondur(dx, dy) {
            var son = kuyruk.length ? kuyruk[kuyruk.length - 1] : yon;
            if (son[0] + dx === 0 && son[1] + dy === 0) return;
            if (son[0] === dx && son[1] === dy) return;
            if (kuyruk.length < 2) kuyruk.push([dx, dy]);
        }
        function yazi(e, p) { x.font = (K - 6) + 'px sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(e, p[0] * K + K / 2, p[1] * K + K / 2 + 2); }
        function ciz() {
            x.fillStyle = '#1a2e1a'; x.fillRect(0, 0, c.width, c.height);
            govde.forEach(function (p, i) {
                x.fillStyle = i ? (i % 2 ? '#4ade80' : '#22c55e') : '#facc15';
                x.beginPath(); x.arc(p[0] * K + K / 2, p[1] * K + K / 2, K / 2 - 1, 0, 7); x.fill();
            });
            yazi('🍃', yem);
            taslar.forEach(function (t) { yazi('🪨', t); });
        }
        function adim() {
            if (kuyruk.length) yon = kuyruk.shift();
            var bas = [(govde[0][0] + yon[0] + N) % N, (govde[0][1] + yon[1] + N) % N];
            var yedi = bas[0] === yem[0] && bas[1] === yem[1];
            if (!yedi) govde.pop();
            if (dolu(bas[0], bas[1])) { bitti = true; api.ses(120, 0.4, 'sawtooth'); return api.bitir(sayi * 100, 'Güm!'); }
            govde.unshift(bas);
            if (yedi) {
                sayi++;
                api.puan(sayi * 100); api.ses(600 + sayi * 10, 0.08);
                if (sayi % 5 === 0) {
                    var t;
                    do { t = bosYer(); } while (Math.abs(t[0] - bas[0]) + Math.abs(t[1] - bas[1]) < 5);
                    taslar.push(t);
                }
                yem = bosYer();
            }
            ciz();
        }
        yem = bosYer();
        api.yonler(dondur);
        var bx = null, by = null;
        c.addEventListener('pointerdown', function (o) { bx = o.clientX; by = o.clientY; });
        c.addEventListener('pointerup', function (o) {
            if (bx === null) return;
            var dx = o.clientX - bx, dy = o.clientY - by;
            if (Math.max(Math.abs(dx), Math.abs(dy)) > 20) {
                if (Math.abs(dx) > Math.abs(dy)) dondur(Math.sign(dx), 0); else dondur(0, Math.sign(dy));
            }
            bx = null;
        });
        api.kare(function (dt) {
            sure += dt;
            var aralik = Math.max(0.07, 0.16 - sayi * 0.003);
            if (sure >= aralik && !bitti) { sure = 0; adim(); }
        });
        ciz();
    }
});
