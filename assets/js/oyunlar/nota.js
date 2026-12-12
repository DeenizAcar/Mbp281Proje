// Nota Tekrari: ezgiyi tekrarla; bazi turlarda TERSTEN.
Oyun({
    alt: 'Dinle, izle, tekrarla. TERSTEN yazarsa sondan başa!',
    baslat: function (sahne, api) {
        var tonlar = [262, 294, 330, 392, 440, 523, 587, 659, 784];
        var renkler = ['#ef4444', '#f97316', '#eab308', '#22c55e', '#14b8a6', '#3b82f6', '#6366f1', '#a855f7', '#ec4899'];
        var dizi = [], beklenen = [], tur = 0, puan = 0, dinliyor = true;
        var mesaj = api.ekle('p', 'buyuk-yazi', 'Dinle…');
        var izgara = api.ekle('div', 'izgara');
        izgara.style.cssText = 'grid-template-columns:repeat(3,1fr);max-width:320px';
        var tuslar = tonlar.map(function (_, i) {
            var b = api.ekle('button', 'hucre', String(i + 1), izgara);
            b.addEventListener('click', function () { bas(i); });
            return b;
        });
        function yak(i) {
            api.ses(tonlar[i], 0.3, 'triangle');
            tuslar[i].style.background = renkler[i];
            api.bekle(function () { tuslar[i].style.background = ''; }, 280);
        }
        function yeni() {
            tur++;
            dinliyor = true;
            dizi.push(api.rastgele(9));
            if (tur === 1) dizi.push(api.rastgele(9), api.rastgele(9));
            var ters = tur > 2 && Math.random() < 0.3;
            beklenen = ters ? dizi.slice().reverse() : dizi.slice();
            api.bilgi('Tur ' + tur);
            mesaj.textContent = 'Dinle…';
            dizi.forEach(function (n, i) { api.bekle(function () { yak(n); }, 600 + i * 450); });
            api.bekle(function () {
                dinliyor = false;
                mesaj.textContent = ters ? '🔄 TERSTEN çal!' : 'Sıra sende';
            }, 600 + dizi.length * 450);
        }
        function bas(i) {
            if (dinliyor) return;
            yak(i);
            if (beklenen.shift() !== i) {
                dinliyor = true;
                api.ses(110, 0.5, 'sawtooth');
                return api.bekle(function () { api.bitir(puan, (tur - 1) + ' tur geçtin'); }, 500);
            }
            puan += 50;
            api.puan(puan);
            if (!beklenen.length) {
                dinliyor = true;
                puan += tur * 100;
                api.puan(puan);
                mesaj.textContent = 'Harika! 🎶';
                api.bekle(yeni, 700);
            }
        }
        api.dinle(document, 'keydown', function (o) { if (/^[1-9]$/.test(o.key)) bas(Number(o.key) - 1); });
        yeni();
    }
});
