// =====================================================================
// inisiyatif.js — Savaş sırasında "kim önce oynar" listesi (bonus araç).
// Hiçbir veri KAYDETMEZ: liste yalnızca sayfa açıkken bellekte durur,
// sayfa yenilenince sıfırlanır. Sunucuya da localStorage'a da yazılmaz.
//
// Kullanım: katılımcının adını ve inisiyatif değerini yaz (veya d20 at),
// "Ekle"ye bas. Liste büyükten küçüğe dizilir. "Sıradaki" sırayı ilerletir;
// listenin sonuna gelince yeni tur başlar.
// =====================================================================

var katilimcilar = [];   // { ad: 'Tora', deger: 17 } nesneleri
var siradaki = null;     // sırası gelen katılımcı (nesnenin kendisi)
var turNumarasi = 1;

// Listeyi büyükten küçüğe sıralar. Eşit değerlerde önce eklenen önde kalır.
function katilimcilariSirala() {
    katilimcilar.sort(function (a, b) {
        return b.deger - a.deger;
    });
}

// Listeyi ekrana yeniden çizer. Metinler textContent ile yazılır,
// böylece bir isimdeki HTML kodu çalıştırılamaz.
function inisiyatifCiz(bolum) {
    var liste = bolum.querySelector('[data-inisiyatif-listesi]');
    liste.innerHTML = '';

    katilimcilar.forEach(function (katilimci) {
        var satir = document.createElement('li');
        if (katilimci === siradaki) {
            satir.className = 'siradaki';
        }

        var deger = document.createElement('span');
        deger.className = 'inisiyatif-degeri';
        deger.textContent = katilimci.deger;

        var ad = document.createElement('span');
        ad.className = 'inisiyatif-adi';
        ad.textContent = katilimci.ad;

        var cikar = document.createElement('button');
        cikar.type = 'button';
        cikar.className = 'dugme dugme-kucuk';
        cikar.textContent = '✕';
        cikar.title = katilimci.ad + ' sıradan çıkarılsın';
        cikar.addEventListener('click', function () {
            if (window.confirm('"' + katilimci.ad + '" inisiyatif sırasından çıkarılsın mı?')) {
                katilimciCikar(katilimci);
                inisiyatifCiz(bolum);
            }
        });

        satir.appendChild(deger);
        satir.appendChild(ad);
        satir.appendChild(cikar);
        liste.appendChild(satir);
    });

    bolum.querySelector('[data-inisiyatif-bos]').hidden = katilimcilar.length > 0;
    bolum.querySelector('[data-tur]').textContent = turNumarasi;
}

function katilimciCikar(katilimci) {
    var sira = katilimcilar.indexOf(katilimci);
    katilimcilar.splice(sira, 1);
    // Sırası gelen kişi çıkarıldıysa sıra bir sonrakine geçer
    if (katilimci === siradaki) {
        siradaki = katilimcilar.length ? katilimcilar[sira % katilimcilar.length] : null;
    }
}

function siradakineGec() {
    if (!katilimcilar.length) {
        return;
    }
    if (siradaki === null) {
        siradaki = katilimcilar[0];
        return;
    }
    var sira = katilimcilar.indexOf(siradaki) + 1;
    if (sira >= katilimcilar.length) {
        sira = 0;
        turNumarasi++;   // listenin sonu: yeni tur
    }
    siradaki = katilimcilar[sira];
}

function inisiyatifAraciniHazirla() {
    var bolum = document.querySelector('[data-inisiyatif]');
    if (!bolum) {
        return; // bu sayfada araç yok
    }
    var form = bolum.querySelector('[data-inisiyatif-formu]');
    var adAlani = form.elements.ad;
    var degerAlani = form.elements.deger;
    var hataKutusu = bolum.querySelector('[data-inisiyatif-hata]');

    function hataGoster(metin) {
        hataKutusu.textContent = metin;
        hataKutusu.hidden = metin === '';
    }

    // Yeni katılımcı ekle (girişler burada da kontrol edilir)
    form.addEventListener('submit', function (olay) {
        olay.preventDefault();
        var ad = adAlani.value.trim();
        var deger = Number(degerAlani.value);

        if (ad === '') {
            hataGoster('Ad boş bırakılamaz.');
            adAlani.focus();
            return;
        }
        if (degerAlani.value.trim() === '' || !Number.isInteger(deger) || deger < -10 || deger > 50) {
            hataGoster('İnisiyatif -10 ile 50 arasında bir tam sayı olmalı (veya "d20 at"a basın).');
            degerAlani.focus();
            return;
        }

        hataGoster('');
        katilimcilar.push({ ad: ad, deger: deger });
        katilimcilariSirala();
        inisiyatifCiz(bolum);
        form.reset();
        adAlani.focus();
    });

    // d20 at: 1-20 arası rastgele sayı
    bolum.querySelector('[data-zar-at]').addEventListener('click', function () {
        degerAlani.value = Math.floor(Math.random() * 20) + 1;
    });

    // Kampanyadaki karakter adına tıklayınca ad alanını doldur
    bolum.querySelectorAll('[data-hizli-ad]').forEach(function (dugme) {
        dugme.addEventListener('click', function () {
            adAlani.value = dugme.getAttribute('data-hizli-ad');
            degerAlani.focus();
        });
    });

    bolum.querySelector('[data-sonraki]').addEventListener('click', function () {
        siradakineGec();
        inisiyatifCiz(bolum);
    });

    bolum.querySelector('[data-sifirla]').addEventListener('click', function () {
        if (katilimcilar.length && window.confirm('İnisiyatif sırasındaki ' + katilimcilar.length + ' katılımcının tamamı silinsin mi?')) {
            katilimcilar = [];
            siradaki = null;
            turNumarasi = 1;
            inisiyatifCiz(bolum);
        }
    });

    inisiyatifCiz(bolum);
}

document.addEventListener('DOMContentLoaded', inisiyatifAraciniHazirla);
