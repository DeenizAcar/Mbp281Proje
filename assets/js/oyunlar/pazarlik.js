// Pazarlik Ustasi: saticinin gizli bir taban fiyati ve sinirli sabri var.
Oyun({
    alt: '5 ürün, 5 satıcı. Ucuza kapat ama adamı küstürme.',
    baslat: function (sahne, api) {
        var urunler = api.karistir([
            ['🪔', 'Sihirli (belki) lamba', 900], ['🧶', 'El dokuması kilim', 2400], ['📻', 'Dededen kalma radyo', 700], ['🚲', 'Az kullanılmış bisiklet', 3200],
            ['🎸', 'Teli eksik gitar', 1500], ['🕰️', 'Guguklu saat', 1800], ['🪑', 'Sallanan sandalye', 1100], ['📷', 'Körüklü fotoğraf makinesi', 2000],
            ['🫖', 'Bakır semaver', 1300], ['🦜', 'Papağan heykeli', 600]
        ]).slice(0, 5);
        // simge, ad, tabanin etikete orani, sabir
        var saticilar = api.karistir([['🧔', 'Hasan Usta', 0.62, 5], ['👵', 'Nermin Teyze', 0.55, 4], ['🧑‍💼', 'Hesapçı Kemal', 0.78, 6], ['🤠', 'Aceleci Rıza', 0.5, 3], ['🧙', 'Antikacı Selim', 0.7, 5]]);
        var no = 0, toplam = 0;

        function yeni() {
            if (no >= 5) return api.bitir(toplam, 'Pazar kapandı');
            var u = urunler[no], s = saticilar[no];
            no++;
            api.bilgi('Ürün ' + no + '/5');
            var etiket = u[2];
            var taban = Math.round(etiket * (s[2] + Math.random() * 0.1) / 10) * 10;
            var istenen = etiket, sabir = s[3], sonTeklif = 0;
            sahne.textContent = '';
            api.ekle('p', 'zar', u[0]);
            api.ekle('p', 'buyuk-yazi', u[1]);
            var soz = api.ekle('p', '', s[0] + ' ' + s[1] + ': “' + etiket + ' TL. Son fiyat… sayılır.”');
            var sabirYazi = api.ekle('p', 'soluk', '');
            var satir = api.ekle('div', 'dugme-grubu');
            var giris = api.ekle('input', '', undefined, satir);
            giris.type = 'number'; giris.min = 1; giris.placeholder = 'Teklifin (TL)'; giris.inputMode = 'numeric';
            var ver = api.ekle('button', 'dugme dugme-ana', 'Teklif ver', satir);
            var al = api.ekle('button', 'dugme', '', satir);

            function ciz() {
                al.textContent = istenen + ' TL’ye al';
                sabirYazi.textContent = 'Satıcının sabrı: ' + '😊'.repeat(Math.max(0, sabir));
            }
            function soyle(m) { soz.textContent = s[0] + ' ' + s[1] + ': “' + m + '”'; }
            function kapat(fiyat) {
                var puan = fiyat ? Math.max(50, Math.min(1000, Math.round((etiket - fiyat) / (etiket - taban) * 1000))) : 0;
                toplam += puan;
                api.puan(toplam);
                api.ses(fiyat ? 700 : 150, 0.25);
                satir.remove();
                sabirYazi.textContent = (fiyat ? fiyat + ' TL’ye aldın' : 'Ürün elinden kaçtı') + ' · satıcının tabanı ' + taban + ' TL · +' + puan;
                api.ekle('button', 'dugme dugme-ana', no < 5 ? 'Sıradaki tezgah' : 'Bitir').addEventListener('click', yeni);
            }
            function teklif() {
                var t = parseInt(giris.value, 10);
                if (!(t > 0)) return giris.focus();
                if (t <= sonTeklif) return soyle('Geri geri mi gidiyoruz? Artır bakalım.');
                sonTeklif = t;
                giris.value = '';
                if (t >= istenen) { soyle('Bunu kaçırmam, senindir!'); return kapat(istenen); }
                if (t >= taban && (istenen - t <= etiket * 0.07 || sabir <= 1)) { soyle('Hadi hayırlı olsun.'); return kapat(t); }
                sabir -= t < taban * 0.75 ? 2 : 1;
                if (sabir <= 0) { soyle('Yeter! Satmıyorum.'); return kapat(0); }
                istenen = Math.max(taban, Math.round((istenen - (istenen - Math.max(t, taban)) * (0.25 + Math.random() * 0.2)) / 10) * 10);
                soyle(t < taban * 0.75 ? 'Dalga mı geçiyorsun? ' + istenen + ' TL.' : 'Olmaz… ama sana ' + istenen + ' TL yaparım.');
                ciz();
            }
            ver.addEventListener('click', teklif);
            giris.addEventListener('keydown', function (o) { if (o.key === 'Enter') { o.preventDefault(); teklif(); } });
            al.addEventListener('click', function () { kapat(istenen); });
            ciz();
        }
        yeni();
    }
});
