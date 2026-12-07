// =====================================================================
// uygulama.js — Tarayıcı tarafı küçük yardımcılar.
// Burada veri KAYDEDİLMEZ; veri her zaman PHP üzerinden JSON'a gider.
// localStorage'da yalnızca arayüz tercihleri tutulur (tema, filtre/sıralama).
// Parola, hash veya giriş bilgisi localStorage'a asla yazılmaz.
// =====================================================================

// localStorage bazı tarayıcı ayarlarında kapalı olabilir; hata verirse sessizce geç.
function tercihOku(anahtar) {
    try {
        return localStorage.getItem(anahtar);
    } catch (hata) {
        return null;
    }
}

function tercihYaz(anahtar, deger) {
    try {
        localStorage.setItem(anahtar, deger);
    } catch (hata) { /* yok say */ }
}

// ---------- 1) Tema (koyu parşömen / açık) ----------
// Sayfa açılırken tema zaten ust.php'deki küçük betikle uygulanır.
// Burada sadece düğmeye basınca tema değişir ve tercih kaydedilir.
function temaDugmesiniHazirla() {
    document.querySelectorAll('[data-tema-degistir]').forEach(function (dugme) {
        dugme.addEventListener('click', function () {
            var kok = document.documentElement;
            var yeniTema = kok.getAttribute('data-tema') === 'acik' ? 'koyu' : 'acik';
            kok.setAttribute('data-tema', yeniTema);
            tercihYaz('kd_tema', yeniTema);
        });
    });
}

// ---------- 2) Onay isteyen formlar (ör. çıkış) ----------
// <form data-onay="Soru metni"> gönderilmeden önce kullanıcıya sorulur.
function onayFormlariniHazirla() {
    document.querySelectorAll('form[data-onay]').forEach(function (form) {
        form.addEventListener('submit', function (olay) {
            if (!window.confirm(form.getAttribute('data-onay'))) {
                olay.preventDefault();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    temaDugmesiniHazirla();
    onayFormlariniHazirla();
});
