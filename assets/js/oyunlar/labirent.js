// Fener Labirenti: karanlikta anahtari al, kapidan cik.
Oyun({
    alt: 'Önce 🔑, sonra 🚪. Ok tuşları veya düğmeler.',
    baslat: function (sahne, api) {
        var W = 450, c = api.tuval(W, W), x = c.getContext('2d');
        var kat = 0, puan = 0, kalan = 60, N, K, duvar, ben, anahtar, kapi, bende;
        var komsu = [[0, -1], [1, 0], [0, 1], [-1, 0]];

        function uret() {
            N = Math.min(15, 7 + kat * 2);
            K = W / N;
            duvar = Array.from({ length: N * N }, function () { return [true, true, true, true]; });
            var gezildi = { 0: true }, yigin = [0];
            while (yigin.length) {
                var i = yigin[yigin.length - 1], a = i % N, b = Math.floor(i / N);
                var secenek = [0, 1, 2, 3].filter(function (d) {
                    var nx = a + komsu[d][0], ny = b + komsu[d][1];
                    return nx >= 0 && ny >= 0 && nx < N && ny < N && !gezildi[ny * N + nx];
                });
                if (!secenek.length) { yigin.pop(); continue; }
                var d = api.sec(secenek), j = (b + komsu[d][1]) * N + a + komsu[d][0];
                duvar[i][d] = false;
                duvar[j][(d + 2) % 4] = false;
                gezildi[j] = true;
                yigin.push(j);
            }
            ben = { x: 0, y: 0 };
            kapi = { x: N - 1, y: N - 1 };
            anahtar = Math.random() < 0.5 ? { x: N - 1, y: 0 } : { x: 0, y: N - 1 };
            bende = false;
        }
        function yazi(e, p) { x.font = K * 0.65 + 'px sans-serif'; x.textAlign = 'center'; x.textBaseline = 'middle'; x.fillText(e, (p.x + 0.5) * K, (p.y + 0.55) * K); }
        function ciz() {
            x.fillStyle = '#334155'; x.fillRect(0, 0, W, W);
            x.strokeStyle = '#f8fafc'; x.lineWidth = 3;
            x.beginPath();
            duvar.forEach(function (d, i) {
                var a = (i % N) * K, b = Math.floor(i / N) * K;
                if (d[0]) { x.moveTo(a, b); x.lineTo(a + K, b); }
                if (d[1]) { x.moveTo(a + K, b); x.lineTo(a + K, b + K); }
                if (d[2]) { x.moveTo(a, b + K); x.lineTo(a + K, b + K); }
                if (d[3]) { x.moveTo(a, b); x.lineTo(a, b + K); }
            });
            x.stroke();
            if (!bende) yazi('🔑', anahtar);
            yazi('🚪', kapi);
            yazi('🔦', ben);
            var px = (ben.x + 0.5) * K, py = (ben.y + 0.5) * K;
            var g = x.createRadialGradient(px, py, K * 0.8, px, py, 110);
            g.addColorStop(0, 'rgba(2,6,23,0)');
            g.addColorStop(1, 'rgba(2,6,23,1)');
            x.fillStyle = g; x.fillRect(0, 0, W, W);
        }
        function git(dx, dy) {
            var d = dy === -1 ? 0 : dx === 1 ? 1 : dy === 1 ? 2 : 3;
            if (duvar[ben.y * N + ben.x][d]) return api.ses(120, 0.05, 'square');
            ben.x += dx; ben.y += dy;
            if (!bende && ben.x === anahtar.x && ben.y === anahtar.y) { bende = true; puan += 200; api.puan(puan); api.ses(880, 0.2); }
            if (ben.x === kapi.x && ben.y === kapi.y) {
                if (bende) {
                    kat++;
                    puan += 500 + kat * 100;
                    kalan += 20 + kat * 5;
                    api.puan(puan); api.ses(660, 0.3);
                    uret();
                } else api.ses(200, 0.2, 'triangle');
            }
            bilgi();
            ciz();
        }
        function bilgi() { api.bilgi('Kat ' + (kat + 1) + ' · ⏱ ' + kalan + ' sn' + (bende ? ' · 🔑' : '')); }
        api.yonler(git);
        api.tekrar(function () {
            kalan--;
            bilgi();
            if (kalan <= 0) api.bitir(puan, 'Fenerin pili bitti (' + kat + ' kat)');
        }, 1000);
        uret(); bilgi(); ciz();
    }
});
