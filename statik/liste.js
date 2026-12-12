// liste.js - Statik surumde arama / kategori / siralama (PHP surumunde bunu sunucu yapar).
document.addEventListener('DOMContentLoaded', function () {
    var form = document.querySelector('[data-statik-filtre]');
    var kutu = document.querySelector('.kartlar');
    var bos = document.querySelector('[data-bos]');
    var kartlar = Array.prototype.slice.call(kutu.children);
    function kucuk(m) { return m.toLocaleLowerCase('tr-TR'); }

    function uygula() {
        var q = kucuk(form.q.value.trim()), kategori = form.kategori.value, gorunen = 0, favoriler;
        try { favoriler = JSON.parse(tercihOku('sy_favori') || '[]'); } catch (h) { favoriler = []; }
        kartlar.slice().sort(function (a, b) {
            var fark = favoriler.indexOf(b.dataset.oyun) !== -1 ? 1 : 0;
            fark -= favoriler.indexOf(a.dataset.oyun) !== -1 ? 1 : 0;
            if (fark) return fark;
            return form.sirala.value === 'ad' ? a.dataset.ad.localeCompare(b.dataset.ad, 'tr') : a.dataset.sira - b.dataset.sira;
        }).forEach(function (k) {
            var uyar = (!kategori || k.dataset.kategori === kategori) && kucuk(k.textContent).indexOf(q) !== -1;
            k.hidden = !uyar;
            if (uyar) gorunen++;
            kutu.appendChild(k);
        });
        bos.hidden = gorunen > 0;
        tercihYaz('sy_filtre', JSON.stringify({ q: form.q.value, kategori: kategori, sirala: form.sirala.value }));
    }

    try {
        var kayitli = JSON.parse(tercihOku('sy_filtre') || 'null');
        if (kayitli) ['q', 'kategori', 'sirala'].forEach(function (a) { if (typeof kayitli[a] === 'string') form[a].value = kayitli[a]; });
    } catch (h) {}
    form.addEventListener('input', uygula);
    form.addEventListener('submit', function (o) { o.preventDefault(); });
    form.addEventListener('reset', function () { setTimeout(uygula, 0); });
    uygula();

});
