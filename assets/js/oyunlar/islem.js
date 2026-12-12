// Hesap Makinesi Yok: 60 saniye, dort secenek.
Oyun({
    alt: '60 saniye. Yanlış cevap 3 saniye götürür.',
    baslat: function (sahne, api) {
        var puan = 0, seri = 0, dogru = 0, kalan = 60, cevap;
        var soru = api.ekle('p', 'buyuk-yazi');
        var izgara = api.ekle('div', 'izgara');
        izgara.style.cssText = 'grid-template-columns:1fr 1fr;max-width:340px';
        var secenekler = [0, 1, 2, 3].map(function () {
            var b = api.ekle('button', 'hucre', '', izgara);
            b.style.aspectRatio = '2';
            b.addEventListener('click', function () { sec(Number(b.textContent)); });
            return b;
        });
        var mesaj = api.ekle('p', 'soluk', ' ');
        function r(a, b) { return a + api.rastgele(b - a + 1); }
        function yeni() {
            var seviye = Math.min(3, Math.floor(dogru / 5)), a, b, c;
            var tur = api.rastgele(seviye + 1);
            if (tur === 0) { a = r(5, 30 + seviye * 30); b = r(5, 30 + seviye * 30); soru.textContent = a + ' + ' + b; cevap = a + b; }
            else if (tur === 1) { a = r(20, 90 + seviye * 40); b = r(3, a); soru.textContent = a + ' − ' + b; cevap = a - b; }
            else if (tur === 2) { a = r(3, 9 + seviye); b = r(3, 12); soru.textContent = a + ' × ' + b; cevap = a * b; }
            else { a = r(2, 9); b = r(2, 9); c = r(2, 30); soru.textContent = a + ' × ' + b + ' + ' + c; cevap = a * b + c; }
            var set = [cevap];
            while (set.length < 4) {
                var y = cevap + api.sec([-10, -3, -2, -1, 1, 2, 3, 10]);
                if (y >= 0 && set.indexOf(y) === -1) set.push(y);
            }
            api.karistir(set).forEach(function (v, i) { secenekler[i].textContent = v; });
        }
        function goster() { api.puan(puan); api.bilgi('⏱ ' + Math.max(0, kalan) + ' sn · seri ' + seri); }
        function sec(v) {
            if (v === cevap) {
                seri++; dogru++;
                puan += 100 + Math.min(seri, 20) * 10;
                mesaj.textContent = 'Doğru ✔';
                api.ses(500 + seri * 25, 0.08);
            } else {
                seri = 0;
                kalan -= 3;
                mesaj.textContent = 'Yanlış: doğrusu ' + cevap;
                api.ses(150, 0.2, 'square');
            }
            goster();
            if (kalan <= 0) return api.bitir(puan, dogru + ' doğru cevap');
            yeni();
        }
        api.dinle(document, 'keydown', function (o) { if (/^[1-4]$/.test(o.key)) secenekler[o.key - 1].click(); });
        api.tekrar(function () {
            kalan--;
            goster();
            if (kalan <= 0) api.bitir(puan, dogru + ' doğru cevap');
        }, 1000);
        goster();
        yeni();
    }
});
