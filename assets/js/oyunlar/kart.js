// Kacak Kartlar: her 3 yanlista kapali iki kart yer degistirir.
Oyun({
    alt: '8 çifti bul. Dikkat: kartlar kaçıyor!',
    baslat: function (sahne, api) {
        var simgeler = api.karistir(['🐙', '🦊', '🐸', '🦉', '🐳', '🦄', '🐝', '🐢', '🦀', '🐧', '🦒', '🐞']).slice(0, 8);
        var kartlar = api.karistir(simgeler.concat(simgeler)).map(function (s) { return { s: s, acik: false, bitti: false }; });
        var secilen = [], hamle = 0, yanlis = 0, sure = 0, cift = 0, kilit = false;
        var mesaj = api.ekle('p', '', 'Bir kart aç');
        var izgara = api.ekle('div', 'izgara');
        izgara.style.gridTemplateColumns = 'repeat(4,1fr)';
        var dugmeler = kartlar.map(function (_, i) {
            var b = api.ekle('button', 'hucre', '', izgara);
            b.addEventListener('click', function () { ac(i); });
            return b;
        });
        function skor() { return Math.max(100, 6000 - Math.max(0, hamle - 8) * 150 - sure * 15); }
        function ciz() {
            kartlar.forEach(function (k, i) {
                dugmeler[i].textContent = k.acik || k.bitti ? k.s : '❓';
                dugmeler[i].style.opacity = k.bitti ? 0.35 : 1;
            });
        }
        function ac(i) {
            var k = kartlar[i];
            if (kilit || k.acik || k.bitti) return;
            k.acik = true;
            secilen.push(i);
            api.ses(440 + i * 20, 0.06);
            ciz();
            if (secilen.length < 2) return;
            hamle++;
            var a = kartlar[secilen[0]], b = k;
            if (a.s === b.s) {
                a.bitti = b.bitti = true;
                secilen = [];
                mesaj.textContent = 'Eşleşti! 👏';
                api.ses(880, 0.15);
                api.puan(++cift * 300);
                ciz();
                if (cift === 8) api.bekle(function () { api.bitir(skor(), hamle + ' hamlede bitti'); }, 600);
                return;
            }
            kilit = true;
            api.bekle(function () {
                a.acik = b.acik = false;
                secilen = [];
                kilit = false;
                if (++yanlis % 3 === 0) kacir();
                ciz();
            }, 800);
        }
        function kacir() {
            var kapali = [];
            kartlar.forEach(function (k, i) { if (!k.bitti) kapali.push(i); });
            if (kapali.length < 3) return;
            var sec = api.karistir(kapali).slice(0, 2), t = kartlar[sec[0]];
            kartlar[sec[0]] = kartlar[sec[1]];
            kartlar[sec[1]] = t;
            mesaj.textContent = '🌀 İki kart yer değiştirdi!';
            sec.forEach(function (i) {
                dugmeler[i].classList.remove('kacan'); void dugmeler[i].offsetWidth; dugmeler[i].classList.add('kacan');
            });
            api.ses(200, 0.3, 'triangle');
        }
        api.tekrar(function () { sure++; api.bilgi('⏱ ' + sure + ' sn · hamle ' + hamle); }, 1000);
        ciz();
    }
});
