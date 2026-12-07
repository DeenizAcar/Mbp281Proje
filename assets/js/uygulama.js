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

function tercihSil(anahtar) {
    try {
        localStorage.removeItem(anahtar);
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

// ---------- 4) Filtre / sıralama hafızası ----------
// <form data-hatirla="anahtar"> formunun seçimleri (arama, durum, tür, sıralama)
// gönderilince localStorage'a JSON olarak yazılır. Sayfa daha sonra filtresiz
// açılırsa (URL'de bu alanlar yoksa) kayıtlı seçimlerle yeniden yüklenir.
// Filtrelemeyi her zaman PHP yapar; JavaScript yalnızca seçimleri hatırlar.
function filtreHafizasiniHazirla() {
    var parametreler = new URLSearchParams(window.location.search);

    document.querySelectorAll('form[data-hatirla]').forEach(function (form) {
        var anahtar = form.getAttribute('data-hatirla');
        // Gizli alanlar (ör. kampanya id) hatırlanmaz, yalnızca kullanıcının seçtikleri
        var alanlar = form.querySelectorAll('input[name]:not([type="hidden"]), select[name]');

        // "Temizle" bağlantısı ?temizle=1 ile gelir: kayıtlı seçimleri unut
        if (parametreler.has('temizle')) {
            tercihSil(anahtar);
            return;
        }

        // Form gönderilirken seçimleri kaydet
        form.addEventListener('submit', function () {
            var secimler = {};
            alanlar.forEach(function (alan) {
                secimler[alan.name] = alan.value;
            });
            tercihYaz(anahtar, JSON.stringify(secimler));
        });

        // URL'de zaten bir seçim varsa ona dokunma
        var urldeSecimVar = Array.prototype.some.call(alanlar, function (alan) {
            return parametreler.has(alan.name);
        });
        if (urldeSecimVar) {
            return;
        }

        // Kayıtlı seçimleri oku ve forma yerleştir
        var kayitli;
        try {
            kayitli = JSON.parse(tercihOku(anahtar) || 'null');
        } catch (hata) {
            kayitli = null; // bozuk kayıt: yok say
        }
        if (!kayitli || typeof kayitli !== 'object') {
            return;
        }

        var degisti = false;
        alanlar.forEach(function (alan) {
            var deger = kayitli[alan.name];
            if (typeof deger === 'string' && deger !== alan.value) {
                alan.value = deger;
                // <select>'te olmayan bir değer verilirse tarayıcı kabul etmez; o zaman değişmiş sayma
                if (alan.value === deger) {
                    degisti = true;
                }
            }
        });

        // Varsayılandan farklı bir seçim varsa sayfayı o seçimle yeniden yükle.
        // location.replace geçmişe yeni kayıt eklemez; geri tuşu döngüye girmez.
        if (degisti) {
            var adres = new URL(form.action);
            adres.search = new URLSearchParams(new FormData(form)).toString();
            window.location.replace(adres.toString());
        }
    });

    // Açılır listeden seçim yapılınca formu hemen gönder (Uygula'ya basmaya gerek yok)
    document.querySelectorAll('select[data-otomatik-gonder]').forEach(function (liste) {
        liste.addEventListener('change', function () {
            if (liste.form.requestSubmit) {
                liste.form.requestSubmit(); // submit olayını da tetikler -> seçim kaydedilir
            } else {
                liste.form.submit();
            }
        });
    });
}

document.addEventListener('DOMContentLoaded', function () {
    temaDugmesiniHazirla();
    onayFormlariniHazirla();
    degisiklikIzlemeyiHazirla();
    filtreHafizasiniHazirla();
});
