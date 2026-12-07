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

// ---------- 3) Kaydedilmemiş değişiklik uyarısı ----------
// <form data-degisiklik-izle> içinde bir şey değiştirilip kaydedilmeden
// 'Vazgeç'e basılır veya sayfa kapatılırsa kullanıcıya sorulur.
function degisiklikIzlemeyiHazirla() {
    document.querySelectorAll('form[data-degisiklik-izle]').forEach(function (form) {
        var degisti = false;
        var gonderiliyor = false;

        form.addEventListener('input', function () { degisti = true; });
        form.addEventListener('submit', function () { gonderiliyor = true; });

        form.querySelectorAll('[data-vazgec]').forEach(function (baglanti) {
            baglanti.addEventListener('click', function (olay) {
                if (degisti && !window.confirm('Kaydetmeden çıkılsın mı? Yaptığınız değişiklikler kaybolacak.')) {
                    olay.preventDefault();
                } else {
                    degisti = false; // onaylandı, sayfa kapanırken tekrar sorma
                }
            });
        });

        // Sekme kapatma / geri tuşu / başka sayfaya gitme: tarayıcı kendi onay kutusunu gösterir
        window.addEventListener('beforeunload', function (olay) {
            if (degisti && !gonderiliyor) {
                olay.preventDefault();
                olay.returnValue = '';
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    temaDugmesiniHazirla();
    onayFormlariniHazirla();
    degisiklikIzlemeyiHazirla();
});
