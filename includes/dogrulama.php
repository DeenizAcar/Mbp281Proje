<?php
// =====================================================================
// dogrulama.php — Formdan gelen verinin sunucu tarafında kontrolü.
// HTML'deki required/maxlength yalnızca kolaylıktır; tarayıcıda kapatılabilir.
// Asıl kontrol buradadır.
// =====================================================================
//
// Her doğrulama fonksiyonu [temizVeri, hatalar] döndürür.
//   temizVeri: JSON'a yazılmaya hazır alanlar (boşlukları atılmış, sayılar int)
//   hatalar:   ['alan_adi' => 'Kullanıcıya gösterilecek mesaj', ...]  (boşsa veri geçerli)
// =====================================================================

// ---------- Küçük kontrol fonksiyonları ----------
// Hepsi sorun varsa mesaj (string), yoksa null döndürür.

// Metin uzunluğu kontrolü. $min = 0 ise alan isteğe bağlıdır.
function uzunlukHatasi(string $etiket, string $deger, int $min, int $max): ?string
{
    $uzunluk = mb_strlen($deger);
    if ($uzunluk === 0 && $min > 0) {
        return "$etiket boş bırakılamaz.";
    }
    if ($uzunluk < $min) {
        return "$etiket en az $min karakter olmalı (şu an $uzunluk karakter).";
    }
    if ($uzunluk > $max) {
        return "$etiket en fazla $max karakter olabilir (şu an $uzunluk karakter). Lütfen kısaltın.";
    }
    return null;
}

// Değer, izin verilen listeden biri mi? (ör. durum: Hazırlıkta / Aktif / Tamamlandı)
function secenekHatasi(string $etiket, string $deger, array $izinliDegerler): ?string
{
    if (in_array($deger, $izinliDegerler, true)) {
        return null;
    }
    return "$etiket için listeden geçerli bir değer seçin: " . implode(', ', $izinliDegerler) . '.';
}

// Değer, $min ile $max arasında bir tam sayı mı? ("3.5", "-2", "abc" reddedilir)
function tamSayiHatasi(string $etiket, string $deger, int $min, int $max): ?string
{
    if ($deger === '') {
        return "$etiket boş bırakılamaz.";
    }
    $sayi = filter_var($deger, FILTER_VALIDATE_INT, ['options' => ['min_range' => $min, 'max_range' => $max]]);
    if ($sayi === false) {
        return "$etiket $min ile $max arasında bir tam sayı olmalı (girilen: \"$deger\").";
    }
    return null;
}

// ---------- Oyun kaydi ----------
function oyunDogrula(array $girdi): array
{
    $veri = [];
    foreach (['ad', 'aciklama', 'nasil', 'kategori', 'emoji', 'renk', 'motor'] as $alan) {
        $veri[$alan] = alanDegeri($girdi, $alan);
    }
    $hatalar = array_filter([
        'ad'       => uzunlukHatasi('Oyun adı', $veri['ad'], 2, 50),
        'aciklama' => uzunlukHatasi('Açıklama', $veri['aciklama'], 5, 160),
        'nasil'    => uzunlukHatasi('Nasıl oynanır', $veri['nasil'], 5, 600),
        'kategori' => secenekHatasi('Kategori', $veri['kategori'], KATEGORILER),
        'emoji'    => uzunlukHatasi('Simge', $veri['emoji'], 1, 8),
        'renk'     => preg_match('/^#[0-9a-fA-F]{6}$/', $veri['renk']) ? null : 'Renk #RRGGBB biçiminde olmalı.',
        'motor'    => secenekHatasi('Oyun motoru', $veri['motor'], motorListesi()),
    ]);
    return [$veri, $hatalar];
}

// ---------- Yorum ----------
function yorumDogrula(array $girdi): array
{
    $veri = ['yildiz' => alanDegeri($girdi, 'yildiz'), 'metin' => alanDegeri($girdi, 'metin')];
    $hatalar = array_filter([
        'yildiz' => tamSayiHatasi('Yıldız', $veri['yildiz'], 1, 5),
        'metin'  => uzunlukHatasi('Yorum', $veri['metin'], 2, 300),
    ]);
    $veri['yildiz'] = (int) $veri['yildiz'];
    return [$veri, $hatalar];
}

// ---------- Uye kaydi ----------
function uyeDogrula(string $ad, string $parola, string $tekrar): array
{
    $hatalar = [];
    if (!preg_match('/^[a-zA-Z0-9_çğıöşüÇĞİÖŞÜ]{2,20}$/u', $ad)) {
        $hatalar['kullanici_adi'] = 'Kullanıcı adı 2–20 karakter olmalı; harf, rakam ve alt çizgi kullanın.';
    } else {
        foreach (okuJson(KULLANICI_DOSYASI) as $k) {
            if (kucukHarf($k['kullanici_adi']) === kucukHarf($ad)) {
                $hatalar['kullanici_adi'] = 'Bu kullanıcı adı alınmış, başka bir ad seçin.';
            }
        }
    }
    if (mb_strlen($parola) < 6 || strlen($parola) > 72) {
        $hatalar['parola'] = 'Parola en az 6, en fazla 72 karakter olmalı.';
    } elseif ($parola !== $tekrar) {
        $hatalar['tekrar'] = 'İki parola aynı değil.';
    }
    return $hatalar;
}
