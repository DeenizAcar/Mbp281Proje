// Harf Corbasi: karisik harflerden kelimeyi bul, 90 saniye.
Oyun({
    alt: '90 saniyede kaç kelime çözersin?',
    baslat: function (sahne, api) {
        var havuz = {
            'Hayvan': ['ZÜRAFA', 'KAPLUMBAĞA', 'YUNUS', 'KİRPİ', 'SİNCAP', 'TİMSAH', 'PENGUEN', 'KARINCA', 'BAYKUŞ', 'ASLAN'],
            'Yiyecek': ['KARPUZ', 'PATLICAN', 'MERCİMEK', 'PEKMEZ', 'ENGİNAR', 'ÇİLEK', 'FASULYE', 'LOKUM', 'SİMİT', 'DOMATES'],
            'Eşya': ['ANAHTAR', 'MAKAS', 'YASTIK', 'ŞEMSİYE', 'TERLİK', 'BARDAK', 'PERDE', 'KUMANDA', 'ÇEKİÇ', 'PUSULA'],
            'Doğa': ['ŞELALE', 'YILDIZ', 'ORMAN', 'VOLKAN', 'KASIRGA', 'GÖKKUŞAĞI', 'BUZUL', 'MAĞARA', 'DALGA', 'ÇAKIL'],
            'Meslek': ['İTFAİYECİ', 'TERZİ', 'BERBER', 'MİMAR', 'AŞÇI', 'PİLOT', 'ÇİFTÇİ', 'MARANGOZ', 'HEMŞİRE', 'KAPTAN']
        };
        var sorular = [];
        Object.keys(havuz).forEach(function (k) { havuz[k].forEach(function (s) { sorular.push([k, s]); }); });
        sorular = api.karistir(sorular);
        var no = -1, puan = 0, cozulen = 0, kalan = 90, kelime, secim = [], harfler = [], kilit = false;

        var ipucu = api.ekle('p', 'soluk');
        var cevap = api.ekle('p', 'buyuk-yazi');
        var kutu = api.ekle('div', 'cipler');
        var alt = api.ekle('div', 'dugme-grubu');
        api.ekle('button', 'dugme', '⌫ Sil', alt).addEventListener('click', geriAl);
        api.ekle('button', 'dugme', 'Pas (−50)', alt).addEventListener('click', function () {
            if (kilit) return;
            puan = Math.max(0, puan - 50);
            api.puan(puan);
            goster('Cevap: ' + kelime);
        });

        function yeni() {
            var s = sorular[++no % sorular.length];
            kelime = s[1];
            var karisik;
            do { karisik = api.karistir(kelime.split('')); } while (karisik.join('') === kelime);
            secim = [];
            kilit = false;
            ipucu.textContent = 'İpucu: ' + s[0] + ' · ' + kelime.length + ' harf';
            kutu.textContent = '';
            harfler = karisik.map(function (h) {
                var b = api.ekle('button', 'cip', h, kutu);
                b.style.fontSize = '1.4rem';
                b.addEventListener('click', function () { ekle(b); });
                return b;
            });
            yaz();
        }
        function yaz() {
            var m = secim.map(function (b) { return b.textContent; }).join(' ');
            cevap.textContent = m + ' _'.repeat(kelime.length - secim.length);
        }
        function goster(m) {
            kilit = true;
            cevap.textContent = m;
            api.bekle(yeni, 900);
        }
        function ekle(b) {
            if (kilit || b.disabled) return;
            b.disabled = true;
            secim.push(b);
            api.ses(400 + secim.length * 40, 0.05);
            yaz();
            if (secim.length < kelime.length) return;
            if (secim.map(function (x) { return x.textContent; }).join('') === kelime) {
                puan += kelime.length * 100;
                cozulen++;
                api.puan(puan);
                api.ses(880, 0.2);
                goster(kelime + ' ✔');
            } else {
                api.ses(150, 0.2, 'square');
                kilit = true;
                api.bekle(function () {
                    secim.forEach(function (x) { x.disabled = false; });
                    secim = [];
                    kilit = false;
                    yaz();
                }, 500);
            }
        }
        function geriAl() {
            if (kilit || !secim.length) return;
            secim.pop().disabled = false;
            yaz();
        }
        api.dinle(document, 'keydown', function (o) {
            if (o.key === 'Backspace') { o.preventDefault(); return geriAl(); }
            if (o.key.length !== 1) return;
            var h = o.key.toLocaleUpperCase('tr-TR');
            var b = harfler.filter(function (x) { return !x.disabled && x.textContent === h; })[0];
            if (b) ekle(b);
        });
        api.tekrar(function () {
            api.bilgi('⏱ ' + (--kalan) + ' sn');
            if (kalan <= 0) api.bitir(puan, cozulen + ' kelime çözdün');
        }, 1000);
        api.bilgi('⏱ 90 sn');
        yeni();
    }
});
