// Sakin Basma: her basista dugme baska bir numara ceker.
Oyun({
    alt: 'Ciddiyiz. Basma.',
    baslik: '🔴 Uyarı',
    baslat: function (sahne, api) {
        var sozler = [
            'Bu düğmeye basma.', 'Sana basma demiştik.', 'Neyse, bir kere olur.', 'İki kere de… olmaz aslında.', 'Parmağın mı kaşınıyor?',
            'Ciddi söylüyorum, yapma.', 'Düğme küsüyor.', 'Bak küçüldü. Utandırdın.', 'Daha da küçüldü.', 'Tamam, büyüdü. Mutlu musun?',
            'Artık kaçmayı deniyor.', 'Yakaladın. Tebrikler(!)', 'Yine kaçtı.', 'Bu bir kovalamaca değil.', 'Peki, öyle olsun.',
            'Sahte düğmeler çağrıldı.', 'Doğru olanı buldun mu?', 'Şans bu seferlik senden yana.', 'Üçüncü kez mi? Vay.', 'Sahteler yoruldu.',
            'Düğme artık görünmez olmayı deniyor.', 'Onu hâlâ görüyor musun?', 'Gözlerin kartal gibi.', 'Renk değiştirdi: artık “yeşil düğme” sayılır. Basma.', 'Renk körü numarası yapma.',
            'Yazısı “BASMA” değil artık. Ama sen yine basma.', 'Dönmeye başladı. Başı döndü.', 'Senin de dönsün diye yaptık.', 'Müdürü aramaya gidiyoruz.', 'Müdür: “Ben de basardım.”',
            'Bunu bir iş görüşmesinde anlatma.', 'Annen biliyor mu burada olduğunu?', 'Son 8. Vazgeçmek hâlâ mümkün.', '7. Düğme ağlıyor.', '6. Ağlaması bitti, sinirlendi.',
            '5. Geri sayım seni heyecanlandırdı değil mi?', '4.', '3. Gerçekten mi?', '2. Son şans!', '1…'
        ];
        var n = 0;
        var soz = api.ekle('p', 'buyuk-yazi', sozler[0]);
        var meydan = api.ekle('div');
        meydan.style.cssText = 'position:relative;width:100%;height:300px';
        var d = api.ekle('button', 'kirmizi-dugme', 'BASMA', meydan);
        d.style.position = 'absolute';
        var sahteler = [];
        function yer(el, x, y) { el.style.left = 'calc((100% - ' + el.offsetWidth + 'px) * ' + x + ')'; el.style.top = 'calc((100% - ' + el.offsetHeight + 'px) * ' + y + ')'; }
        function uygula() {
            sahteler.forEach(function (s) { s.remove(); });
            sahteler = [];
            var boyut = 170, x = 0.5, y = 0.5;
            d.style.opacity = 1; d.style.background = ''; d.style.transform = ''; d.textContent = 'BASMA';
            if (n === 7) boyut = 110;
            if (n === 8) boyut = 62;
            if (n === 9) boyut = 260;
            if (n >= 10 && n <= 14) { x = Math.random(); y = Math.random(); boyut = 110; }
            if (n >= 15 && n <= 19) { boyut = 90; x = Math.random(); y = Math.random(); }
            if (n >= 20 && n <= 22) d.style.opacity = 0.12;
            if (n >= 23 && n <= 24) d.style.background = '#16a34a';
            if (n === 25) d.textContent = 'BAS';
            if (n >= 26 && n <= 28) d.style.transform = 'rotate(' + n * 130 + 'deg)';
            if (n >= 32) boyut = 170 + (n - 32) * 14;
            d.style.width = d.style.height = boyut + 'px';
            d.style.fontSize = boyut < 80 ? '0.8rem' : '';
            yer(d, x, y);
            if (n >= 15 && n <= 19) {
                for (var i = 0; i < 4 + (n - 15); i++) {
                    var s = api.ekle('button', 'kirmizi-dugme', 'BASMA', meydan);
                    s.style.cssText = 'position:absolute;width:90px;height:90px;font-size:.9rem;background:#e11d48';
                    yer(s, Math.random(), Math.random());
                    s.addEventListener('click', function (o) { soz.textContent = 'O sahteydi 😏'; api.ses(140, 0.3, 'square'); o.currentTarget.remove(); });
                    sahteler.push(s);
                }
                meydan.appendChild(d); // gercek dugme ustte kalsin
            }
        }
        d.addEventListener('click', function () {
            n++;
            api.puan(n * 100);
            api.ses(200 + n * 18, 0.15, 'square');
            if (n >= 40) return api.bitir(4000, '💥 …hiçbir şey olmadı. Sadece sen ve 40 basış.');
            soz.textContent = sozler[n];
            uygula();
        });
        api.bekle(uygula, 0);
    }
});
