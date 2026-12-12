// Yagan Kelimeler: yere degmeden yaz.
Oyun({
    alt: '3 canın var. Kelimeyi yazıp Enter’a veya boşluğa bas.',
    baslat: function (sahne, api) {
        var kelimeler = ('elma kitap deniz bulut yıldız kalem masa güneş rüzgar köprü çiçek orman nehir dağ yaprak kedi köpek balık kuş ağaç ' +
            'pencere kapı sandalye defter silgi çanta şapka ayakkabı bisiklet vapur tren uçak roket gezegen ejderha kahve simit peynir zeytin bal ' +
            'limon karpuz üzüm incir nar kiraz şeftali ayva fındık ceviz badem yağmur kar dolu sis şimşek ada liman fener martı yelken ' +
            'klavye ekran robot lamba ayna tarak düğme iğne iplik kumaş boya fırça resim müzik davul keman flüt masal bilmece oyun').split(' ');
        var gok = api.ekle('div', 'gok');
        var giris = api.ekle('input');
        giris.type = 'text'; giris.placeholder = 'Buraya yaz…'; giris.autocomplete = 'off'; giris.spellcheck = false; giris.setAttribute('autocapitalize', 'off');
        var dusenler = [], can = 3, puan = 0, sayi = 0, sira = 0.3;
        function bilgi() { api.bilgi('❤️'.repeat(can) + ' · ' + sayi + ' kelime'); }
        function kucuk(m) { return m.trim().toLocaleLowerCase('tr-TR'); }
        function dene() {
            var yazilan = kucuk(giris.value);
            if (!yazilan) return;
            var i = dusenler.findIndex(function (d) { return d.k === yazilan; });
            if (i >= 0) {
                puan += dusenler[i].k.length * 20;
                sayi++;
                dusenler[i].el.remove();
                dusenler.splice(i, 1);
                api.puan(puan); api.ses(700, 0.08);
            } else api.ses(160, 0.12, 'square');
            giris.value = '';
            bilgi();
        }
        giris.addEventListener('keydown', function (o) {
            if (o.key === 'Enter' || o.key === ' ') { o.preventDefault(); dene(); }
        });
        giris.addEventListener('input', function () { if (/\s$/.test(giris.value)) dene(); });
        api.kare(function (dt) {
            sira -= dt;
            if (sira <= 0) {
                sira = Math.max(0.8, 2.2 - sayi * 0.04);
                var k = api.sec(kelimeler);
                var el = api.ekle('span', 'dusen', k, gok);
                el.style.left = (12 + Math.random() * 76) + '%';
                dusenler.push({ k: k, el: el, y: -30 });
            }
            var hiz = 36 + sayi * 1.8, taban = gok.clientHeight - 30;
            dusenler = dusenler.filter(function (d) {
                d.y += hiz * dt;
                d.el.style.top = d.y + 'px';
                if (d.y < taban) return true;
                d.el.remove();
                can--;
                api.ses(110, 0.3, 'sawtooth');
                bilgi();
                return false;
            });
            if (can <= 0) api.bitir(puan, sayi + ' kelime yakaladın');
        });
        bilgi();
        giris.focus();
    }
});
