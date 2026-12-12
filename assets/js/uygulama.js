// uygulama.js - Tema, onay penceresi, degisiklik uyarisi, filtre hafizasi, favoriler.

function tercihOku(a) { try { return localStorage.getItem(a); } catch (h) { return null; } }
function tercihYaz(a, d) { try { localStorage.setItem(a, d); } catch (h) {} }
function tercihSil(a) { try { localStorage.removeItem(a); } catch (h) {} }

// Sayfa icinde onay penceresi: [evet] / Vazgec. Promise<boolean> doner.
function onayla(metin, evetYazi) {
    return new Promise(function (coz) {
        var d = document.createElement('dialog');
        d.className = 'onay';
        d.innerHTML = '<p></p><div class="dugme-grubu"><button type="button" class="dugme dugme-tehlike" data-evet></button>' +
            '<button type="button" class="dugme" data-hayir>Vazgeç</button></div>';
        d.querySelector('p').textContent = metin;
        d.querySelector('[data-evet]').textContent = evetYazi || 'Evet';
        function kapat(sonuc) { d.close(); d.remove(); coz(sonuc); }
        d.querySelector('[data-evet]').addEventListener('click', function () { kapat(true); });
        d.querySelector('[data-hayir]').addEventListener('click', function () { kapat(false); });
        d.addEventListener('cancel', function (o) { o.preventDefault(); kapat(false); }); // Esc
        document.body.appendChild(d);
        d.showModal();
        d.querySelector('[data-hayir]').focus();
    });
}

// Onay verilmis gezinmelerde tarayicinin ikinci kez sormasini engeller
var cikisOnaylandi = false;

document.addEventListener('DOMContentLoaded', function () {
    // Tema
    document.querySelectorAll('[data-tema-degistir]').forEach(function (b) {
        b.addEventListener('click', function () {
            var kok = document.documentElement;
            var yeni = kok.getAttribute('data-tema') === 'acik' ? 'koyu' : 'acik';
            kok.setAttribute('data-tema', yeni);
            tercihYaz('sy_tema', yeni);
        });
    });

    // Onay isteyen formlar (cikis)
    document.querySelectorAll('form[data-onay]').forEach(function (form) {
        form.addEventListener('submit', function (o) {
            o.preventDefault();
            onayla(form.dataset.onay, form.dataset.onayEvet).then(function (evet) {
                if (evet) { cikisOnaylandi = true; form.submit(); }
            });
        });
    });

    // Kaydedilmemis degisiklik uyarisi
    var formlar = [];
    document.querySelectorAll('form[data-degisiklik-izle]').forEach(function (form) {
        var durum = { degisti: false };
        formlar.push(durum);
        form.addEventListener('input', function () { durum.degisti = true; });
        form.addEventListener('submit', function () { durum.degisti = false; });
    });
    function kirliMi() { return formlar.some(function (f) { return f.degisti; }); }

    document.addEventListener('click', function (o) {
        var a = o.target.closest('a[href]');
        if (!a || a.getAttribute('href').charAt(0) === '#' || o.ctrlKey || o.metaKey || !kirliMi()) return;
        o.preventDefault();
        onayla('Kaydetmeden çıkılsın mı?', 'Çık').then(function (evet) {
            if (evet) { cikisOnaylandi = true; window.location.href = a.href; }
        });
    });
    document.addEventListener('keydown', function (o) {
        if (o.key !== 'Escape' || !kirliMi() || document.querySelector('dialog[open]')) return;
        var v = document.querySelector('[data-vazgec]');
        if (v) v.click();
    });
    window.addEventListener('beforeunload', function (o) {
        if (kirliMi() && !cikisOnaylandi) { o.preventDefault(); o.returnValue = ''; }
    });

    filtreHafizasi();
    favoriler();

    var rastgele = document.querySelector('[data-rastgele-oyun]');
    if (rastgele) {
        rastgele.addEventListener('click', function () {
            var baglantilar = document.querySelectorAll('.kart:not([hidden]) a');
            if (baglantilar.length) baglantilar[Math.floor(Math.random() * baglantilar.length)].click();
        });
    }
});

// Filtreyi PHP yapar; JavaScript yalnizca secimleri hatirlar.
function filtreHafizasi() {
    var p = new URLSearchParams(window.location.search);
    document.querySelectorAll('form[data-hatirla]').forEach(function (form) {
        var anahtar = form.dataset.hatirla;
        var alanlar = form.querySelectorAll('input[name], select[name]');
        if (p.has('temizle')) { tercihSil(anahtar); return; }
        function kaydet() {
            var s = {};
            alanlar.forEach(function (a) { s[a.name] = a.value; });
            tercihYaz(anahtar, JSON.stringify(s));
        }
        form.addEventListener('submit', kaydet);
        form.querySelectorAll('select[data-otomatik-gonder]').forEach(function (l) {
            l.addEventListener('change', function () { kaydet(); form.submit(); });
        });
        if (Array.prototype.some.call(alanlar, function (a) { return p.has(a.name); })) return;
        var kayitli;
        try { kayitli = JSON.parse(tercihOku(anahtar) || 'null'); } catch (h) { kayitli = null; }
        if (!kayitli) return;
        var degisti = false;
        alanlar.forEach(function (a) {
            var d = kayitli[a.name];
            if (typeof d === 'string' && d !== a.value) { a.value = d; if (a.value === d) degisti = true; }
        });
        if (degisti) {
            window.location.replace('index.php?' + new URLSearchParams(new FormData(form)).toString());
        }
    });
}

// Favoriler localStorage'da; favori kartlar listenin basina alinir.
function favoriler() {
    var liste;
    try { liste = JSON.parse(tercihOku('sy_favori') || '[]'); } catch (h) { liste = []; }
    if (!Array.isArray(liste)) liste = [];
    var kutu = document.querySelector('.kartlar');
    function ciz(b) {
        var acik = liste.indexOf(b.dataset.favori) !== -1;
        b.textContent = acik ? '♥' : '♡';
        b.setAttribute('aria-pressed', acik);
        b.title = acik ? 'Favorilerden çıkar' : 'Favorilere ekle';
    }
    document.querySelectorAll('[data-favori]').forEach(function (b) {
        ciz(b);
        b.addEventListener('click', function () {
            var i = liste.indexOf(b.dataset.favori);
            if (i === -1) liste.push(b.dataset.favori); else liste.splice(i, 1);
            tercihYaz('sy_favori', JSON.stringify(liste));
            ciz(b);
        });
    });
    if (kutu) {
        Array.prototype.slice.call(kutu.children)
            .filter(function (k) { return liste.indexOf(k.dataset.oyun) !== -1; })
            .reverse()
            .forEach(function (k) { kutu.prepend(k); });
    }
}
