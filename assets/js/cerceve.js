// cerceve.js - Tum oyunlarin ortak cercevesi.
// Her oyun dosyasi Oyun({ baslik?, alt?, kalici?, baslat(sahne, api) }) cagirir.
(function () {
    var kutu = document.getElementById('oyun');
    var sahne = kutu.querySelector('[data-sahne]');
    var puanYazi = kutu.querySelector('[data-puan]');
    var bilgiYazi = kutu.querySelector('[data-bilgi]');
    var rekorYazi = kutu.querySelector('[data-rekor-yazi]');
    var sesDugmesi = kutu.querySelector('[data-ses]');
    var motor = kutu.dataset.motor;

    var tanim = null, temizlik = [], calisiyor = false, puan = 0, sonKaydedilen = 0, sesBaglam = null;
    var rekor = Math.max(Number(kutu.dataset.rekor) || 0, Number(tercihOku('sy_rekor_' + motor)) || 0);
    var sesAcik = tercihOku('sy_ses') !== 'kapali';

    function yaz(n) { return Math.round(n).toLocaleString('tr-TR'); }

    var api = {
        el: function (etiket, sinif, metin) {
            var e = document.createElement(etiket);
            if (sinif) e.className = sinif;
            if (metin !== undefined) e.textContent = metin;
            if (etiket === 'button') e.type = 'button';
            return e;
        },
        ekle: function (etiket, sinif, metin, ust) {
            var e = api.el(etiket, sinif, metin);
            (ust || sahne).appendChild(e);
            return e;
        },
        rastgele: function (n) { return Math.floor(Math.random() * n); },
        sec: function (dizi) { return dizi[api.rastgele(dizi.length)]; },
        karistir: function (dizi) {
            var d = dizi.slice();
            for (var i = d.length - 1; i > 0; i--) { var j = api.rastgele(i + 1), t = d[i]; d[i] = d[j]; d[j] = t; }
            return d;
        },
        // Asagidakiler oyun bitince kendiliginden temizlenir
        bekle: function (fn, ms) { var z = setTimeout(fn, ms); temizlik.push(function () { clearTimeout(z); }); return z; },
        tekrar: function (fn, ms) { var z = setInterval(fn, ms); temizlik.push(function () { clearInterval(z); }); return z; },
        kare: function (fn) {
            var son = performance.now(), no, dur = false;
            function dongu(t) {
                if (dur) return;
                var fark = Math.min(0.05, Math.max(0, (t - son) / 1000));
                son = t;
                fn(fark);
                if (!dur) no = requestAnimationFrame(dongu);
            }
            no = requestAnimationFrame(dongu);
            temizlik.push(function () { dur = true; cancelAnimationFrame(no); });
        },
        dinle: function (hedef, olay, fn, secenek) {
            hedef.addEventListener(olay, fn, secenek);
            temizlik.push(function () { hedef.removeEventListener(olay, fn, secenek); });
        },
        // Sabit ic olculu, ekrana gore olceklenen tuval
        tuval: function (g, y) {
            var c = api.ekle('canvas', 'tuval');
            c.width = g; c.height = y;
            return c;
        },
        nokta: function (tuval, o) {
            var r = tuval.getBoundingClientRect();
            return { x: (o.clientX - r.left) * tuval.width / r.width, y: (o.clientY - r.top) * tuval.height / r.height };
        },
        // Ekrandaki yon dugmeleri (dokunmatik icin): yukari, sol, asagi, sag
        yonler: function (fn) {
            var k = api.ekle('div', 'yonler');
            [['▲', 0, -1], ['◀', -1, 0], ['▼', 0, 1], ['▶', 1, 0]].forEach(function (y) {
                api.ekle('button', 'dugme', y[0], k).addEventListener('click', function () { fn(y[1], y[2]); });
            });
            api.dinle(document, 'keydown', function (o) {
                var t = { ArrowUp: [0, -1], w: [0, -1], ArrowDown: [0, 1], s: [0, 1], ArrowLeft: [-1, 0], a: [-1, 0], ArrowRight: [1, 0], d: [1, 0] }[o.key];
                if (t) fn(t[0], t[1]);
            });
        },
        ses: function (frekans, sure, tip) {
            if (!sesAcik) return;
            try {
                sesBaglam = sesBaglam || new (window.AudioContext || window.webkitAudioContext)();
                var o = sesBaglam.createOscillator(), g = sesBaglam.createGain(), t = sesBaglam.currentTime;
                o.type = tip || 'sine'; o.frequency.value = frekans;
                g.gain.setValueAtTime(0.12, t);
                g.gain.exponentialRampToValueAtTime(0.001, t + (sure || 0.12));
                o.connect(g); g.connect(sesBaglam.destination);
                o.start(t); o.stop(t + (sure || 0.12));
            } catch (h) {}
        },
        puan: function (n) { puan = Math.max(0, Math.round(n)); puanYazi.textContent = yaz(puan); },
        puanAl: function () { return puan; },
        bilgi: function (metin) { bilgiYazi.textContent = metin; },
        kayitOku: function () { try { return JSON.parse(tercihOku('sy_kayit_' + motor) || 'null'); } catch (h) { return null; } },
        kayitYaz: function (v) { tercihYaz('sy_kayit_' + motor, JSON.stringify(v)); },
        // "Sifirla": kayitli ilerlemeyi onayla siler
        sifirlaDugmesi: function (neSilinecek) {
            var b = api.ekle('button', 'dugme dugme-kucuk', 'İlerlemeyi sil');
            b.addEventListener('click', function () {
                onayla(neSilinecek + ' silinecek. Skor tablosundaki rekorun kalır.', 'Sil').then(function (evet) {
                    if (evet) { tercihSil('sy_kayit_' + motor); basla(); }
                });
            });
        },
        skorGonder: skorGonder,
        bitir: bitir
    };

    // Puani sunucuya yollar (yalnizca giris yapildiysa). Sonsuz oyunlar arada da cagirir.
    function skorGonder() {
        var p = puan;
        if (p > rekor) { rekor = p; tercihYaz('sy_rekor_' + motor, String(p)); rekorYazi.textContent = yaz(p); }
        if (!kutu.dataset.csrf || p < 1 || p === sonKaydedilen) return Promise.resolve(null);
        sonKaydedilen = p;
        var v = new FormData();
        v.append('csrf', kutu.dataset.csrf);
        v.append('oyun_id', kutu.dataset.oyunId);
        v.append('puan', p);
        return fetch('skor_kaydet.php', { method: 'POST', body: v, keepalive: true })
            .then(function (c) { return c.json(); })
            .catch(function () { sonKaydedilen = 0; return { hata: 'Skor kaydedilemedi (bağlantı).' }; });
    }

    function temizle() { temizlik.forEach(function (f) { f(); }); temizlik = []; }

    function perde(baslik, aciklama, dugmeYazi) {
        var p = api.ekle('div', 'perde');
        api.ekle('h2', '', baslik, p);
        if (aciklama) api.ekle('p', '', aciklama, p);
        api.ekle('button', 'dugme dugme-ana dugme-buyuk', dugmeYazi, p).addEventListener('click', basla);
        return p;
    }

    function basla() {
        temizle();
        sahne.textContent = '';
        calisiyor = true;
        sonKaydedilen = 0;
        api.puan(0);
        api.bilgi('');
        tanim.baslat(sahne, api);
    }

    function bitir(sonPuan, mesaj) {
        if (!calisiyor) return;
        calisiyor = false;
        temizle();
        api.puan(sonPuan);
        var yeniRekor = puan > rekor;
        // Arkadaki oyun dugmeleri kilitlenir, sonuc ustte gosterilir
        Array.prototype.forEach.call(sahne.children, function (c) { c.inert = true; });
        var p = perde(mesaj || 'Oyun bitti', yaz(puan) + ' puan' + (yeniRekor ? ' · YENİ REKOR! 🎉' : ''), 'Tekrar oyna');
        p.classList.add('perde-son');
        var not = api.ekle('p', 'soluk', kutu.dataset.csrf ? '' : kutu.dataset.statik ? 'Rekorun bu tarayıcıda saklanır.' : 'Skor tablosuna girmek için giriş yap.', p);
        skorGonder().then(function (c) {
            if (c) not.textContent = c.hata || (c.rekor ? 'Skor tablosuna kaydedildi (sayfayı yenileyince görünür).' : 'En iyi skorun daha yüksek.');
        });
    }

    sesDugmesi.textContent = sesAcik ? '🔊' : '🔇';
    sesDugmesi.addEventListener('click', function () {
        sesAcik = !sesAcik;
        tercihYaz('sy_ses', sesAcik ? 'acik' : 'kapali');
        sesDugmesi.textContent = sesAcik ? '🔊' : '🔇';
    });
    rekorYazi.textContent = yaz(rekor);

    // Oyun surerken sayfadan ayrilirken sor. Otomatik kaydedilen (kalici) oyunlarda kayip yoktur.
    function kaybolurMu() { return calisiyor && tanim && !tanim.kalici; }
    document.addEventListener('click', function (o) {
        var a = o.target.closest('a[href]');
        if (!a || a.getAttribute('href').charAt(0) === '#' || o.ctrlKey || o.metaKey) return;
        if (calisiyor && tanim.kalici) {
            o.preventDefault();
            var git = function () { window.location.href = a.href; };
            skorGonder().then(git, git);
            return;
        }
        if (!kaybolurMu()) return;
        o.preventDefault();
        onayla('Oyundan çıkılsın mı? Bu turdaki ilerlemen kaybolacak.', 'Çık').then(function (evet) {
            if (evet) { cikisOnaylandi = true; window.location.href = a.href; }
        });
    });
    window.addEventListener('beforeunload', function (o) {
        if (kaybolurMu() && !cikisOnaylandi) { o.preventDefault(); o.returnValue = ''; }
    });
    window.addEventListener('pagehide', function () { if (calisiyor && tanim.kalici) skorGonder(); });
    // Bosluk ve ok tuslari oyun surerken sayfayi kaydirmasin
    document.addEventListener('keydown', function (o) {
        var yaziAlani = /INPUT|TEXTAREA|SELECT/.test(o.target.tagName);
        if (calisiyor && !yaziAlani && [' ', 'ArrowUp', 'ArrowDown', 'ArrowLeft', 'ArrowRight'].indexOf(o.key) !== -1) o.preventDefault();
    });

    window.Oyun = function (t) {
        tanim = t;
        sahne.textContent = '';
        perde(t.baslik || 'Hazır mısın?', t.alt || '', 'Başla');
    };
})();
