// Goz Karari: 8 tur, her turda farkli bir tahmin. Her tur 0-1000 puan.
Oyun({
    alt: 'Cetvel yok, saat yok. 8 turda ne kadar yaklaşabilirsin?',
    baslat: function (sahne, api) {
        var tur = 0, toplam = 0;
        var tipler = ['sure', 'orta', 'say', 'aci', 'doldur'];
        var sira = api.karistir(tipler).concat(api.karistir(tipler)).slice(0, 8);

        function sonuc(hata, enFazla, aciklama) {
            var p = Math.max(0, Math.round(1000 * (1 - hata / enFazla)));
            toplam += p;
            api.puan(toplam);
            api.ses(p > 700 ? 880 : 330);
            sahne.textContent = '';
            api.ekle('p', 'buyuk-yazi', '+' + p);
            api.ekle('p', '', aciklama);
            api.ekle('button', 'dugme dugme-ana', tur < 8 ? 'Sonraki' : 'Bitir').addEventListener('click', yeni);
        }
        function yeni() {
            if (tur >= 8) return api.bitir(toplam, 'Gözün sınandı');
            var tip = sira[tur++];
            api.bilgi('Tur ' + tur + '/8');
            sahne.textContent = '';
            turler[tip]();
        }
        function baslik(m) { api.ekle('p', 'buyuk-yazi', m); }

        var turler = {
            sure: function () {
                var hedef = 3 + api.rastgele(6);
                baslik('Tam ' + hedef + ' saniyede durdur');
                var sayac = api.ekle('p', 'buyuk-yazi', '0.0');
                var b = api.ekle('button', 'dugme dugme-ana dugme-buyuk', 'Saati başlat'), bas = 0;
                b.addEventListener('click', function () {
                    if (!bas) {
                        bas = performance.now();
                        b.textContent = 'DUR';
                        api.kare(function () {
                            if (!sayac.isConnected) return;
                            var s = (performance.now() - bas) / 1000;
                            sayac.textContent = s < 1.5 ? s.toFixed(1) : '??';
                        });
                    } else {
                        var s = (performance.now() - bas) / 1000;
                        sonuc(Math.abs(s - hedef), 2, 'Sen ' + s.toFixed(2) + ' sn dedin, hedef ' + hedef + ' sn.');
                    }
                });
            },
            orta: function () {
                baslik('Çizginin tam ortasına dokun');
                var c = api.tuval(600, 240), x = c.getContext('2d');
                var sol = 30 + api.rastgele(120), sag = 420 + api.rastgele(150), y = 120, bitti = false;
                function ciz(sec) {
                    x.clearRect(0, 0, 600, 240);
                    x.strokeStyle = '#fff'; x.lineWidth = 8;
                    x.beginPath(); x.moveTo(sol, y); x.lineTo(sag, y); x.stroke();
                    if (sec !== undefined) {
                        x.fillStyle = '#22c55e'; x.fillRect((sol + sag) / 2 - 2, y - 30, 4, 60);
                        x.fillStyle = '#f97316'; x.fillRect(sec - 2, y - 30, 4, 60);
                    }
                }
                ciz();
                c.addEventListener('pointerdown', function (o) {
                    if (bitti) return;
                    bitti = true;
                    var p = api.nokta(c, o).x, fark = Math.abs(p - (sol + sag) / 2);
                    ciz(p);
                    api.bekle(function () { sonuc(fark, (sag - sol) / 6, 'Ortadan %' + (fark / (sag - sol) * 100).toFixed(1) + ' şaştın.'); }, 900);
                });
            },
            say: function () {
                baslik('Kaç nokta var?');
                var n = 12 + api.rastgele(35), c = api.tuval(600, 340), x = c.getContext('2d'), noktalar = [];
                while (noktalar.length < n) {
                    var a = 20 + api.rastgele(560), b = 20 + api.rastgele(300);
                    if (noktalar.every(function (q) { return Math.hypot(q[0] - a, q[1] - b) > 30; })) noktalar.push([a, b]);
                }
                x.fillStyle = '#facc15';
                noktalar.forEach(function (q) { x.beginPath(); x.arc(q[0], q[1], 11, 0, 7); x.fill(); });
                api.bekle(function () {
                    c.remove();
                    var i = api.ekle('input');
                    i.type = 'number'; i.min = 1; i.placeholder = 'Tahminin'; i.inputMode = 'numeric';
                    function gonder() {
                        var t = parseInt(i.value, 10);
                        if (!(t >= 0)) return i.focus();
                        sonuc(Math.abs(t - n), n * 0.4, n + ' nokta vardı, sen ' + t + ' dedin.');
                    }
                    api.ekle('button', 'dugme dugme-ana', 'Tahmin et').addEventListener('click', gonder);
                    i.addEventListener('keydown', function (o) { if (o.key === 'Enter') { o.preventDefault(); gonder(); } });
                    i.focus();
                }, 2000);
            },
            aci: function () {
                var hedef = 15 + api.rastgele(331);
                baslik(hedef + '° açıyı ayarla');
                var c = api.tuval(360, 260), x = c.getContext('2d'), r = api.ekle('input');
                r.type = 'range'; r.min = 0; r.max = 360; r.value = 0; r.style.width = '100%';
                function ciz() {
                    var a = -r.value * Math.PI / 180;
                    x.clearRect(0, 0, 360, 260);
                    x.fillStyle = '#f97316';
                    x.beginPath(); x.moveTo(180, 130); x.arc(180, 130, 110, 0, a, true); x.fill();
                    x.strokeStyle = '#fff'; x.lineWidth = 4;
                    x.beginPath(); x.moveTo(290, 130); x.lineTo(180, 130); x.lineTo(180 + 110 * Math.cos(a), 130 + 110 * Math.sin(a)); x.stroke();
                }
                r.addEventListener('input', ciz);
                ciz();
                api.ekle('button', 'dugme dugme-ana', 'Tamam').addEventListener('click', function () {
                    sonuc(Math.abs(r.value - hedef), 45, 'Sen ' + r.value + '° yaptın, hedef ' + hedef + '°.');
                });
            },
            doldur: function () {
                var hedef = 8 + api.rastgele(85);
                baslik('%' + hedef + ' dolunca bırak');
                var c = api.tuval(200, 300), x = c.getContext('2d'), dolu = 0, akiyor = false, bitti = false;
                var b = api.ekle('button', 'dugme dugme-ana dugme-buyuk', 'Basılı tut');
                api.kare(function (dt) {
                    if (!c.isConnected) return;
                    if (akiyor) dolu = Math.min(100, dolu + 38 * dt);
                    x.clearRect(0, 0, 200, 300);
                    x.fillStyle = '#38bdf8';
                    x.fillRect(0, 300 - dolu * 3, 200, dolu * 3);
                });
                b.addEventListener('pointerdown', function (o) { b.setPointerCapture(o.pointerId); akiyor = true; });
                function birak() {
                    if (!akiyor || bitti) return;
                    akiyor = false;
                    bitti = true;
                    sonuc(Math.abs(dolu - hedef), 20, 'Bardak %' + Math.round(dolu) + ' doldu, hedef %' + hedef + '.');
                }
                b.addEventListener('pointerup', birak);
                b.addEventListener('pointercancel', birak);
            }
        };
        yeni();
    }
});
