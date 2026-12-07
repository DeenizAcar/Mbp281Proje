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

// Değer, gerçekten var olan bir YYYY-AA-GG tarihi mi? (2026-02-30 reddedilir)
function tarihHatasi(string $etiket, string $deger): ?string
{
    if ($deger === '') {
        return "$etiket boş bırakılamaz.";
    }
    $tarih = DateTime::createFromFormat('!Y-m-d', $deger);
    if ($tarih === false || $tarih->format('Y-m-d') !== $deger) {
        return "$etiket geçerli bir tarih olmalı (ör. 2026-12-21).";
    }
    return null;
}

// "korku, siyaset ,  ejderha" -> ['korku', 'siyaset', 'ejderha']  (boşları ve tekrarları atar)
function etiketleriAyir(string $metin): array
{
    $etiketler = [];
    foreach (explode(',', $metin) as $parca) {
        $etiket = trim($parca);
        if ($etiket !== '' && !in_array($etiket, $etiketler, true)) {
            $etiketler[] = $etiket;
        }
    }
    return $etiketler;
}

function etiketHatasi(array $etiketler): ?string
{
    if (count($etiketler) > 10) {
        return 'En fazla 10 etiket ekleyebilirsiniz (şu an ' . count($etiketler) . ').';
    }
    foreach ($etiketler as $etiket) {
        if (mb_strlen($etiket) > 30) {
            return "\"" . kisalt($etiket, 30) . "\" etiketi çok uzun; her etiket en fazla 30 karakter olabilir.";
        }
    }
    return null;
}

// ---------- Kampanya ----------

function kampanyaDogrula(array $girdi): array
{
    $veri = [
        'ad'            => alanDegeri($girdi, 'ad'),
        'dunya'         => alanDegeri($girdi, 'dunya'),
        'sistem'        => alanDegeri($girdi, 'sistem'),
        'durum'         => alanDegeri($girdi, 'durum'),
        'oyuncu_sayisi' => alanDegeri($girdi, 'oyuncu_sayisi'),
        'ozet'          => alanDegeri($girdi, 'ozet'),
        'etiketler'     => etiketleriAyir(alanDegeri($girdi, 'etiketler')),
    ];

    $hatalar = [
        'ad'            => uzunlukHatasi('Kampanya adı', $veri['ad'], 2, 80),
        'dunya'         => uzunlukHatasi('Dünya', $veri['dunya'], 2, 60),
        'sistem'        => uzunlukHatasi('Oyun sistemi', $veri['sistem'], 2, 40),
        'durum'         => secenekHatasi('Durum', $veri['durum'], KAMPANYA_DURUMLARI),
        'oyuncu_sayisi' => tamSayiHatasi('Oyuncu sayısı', $veri['oyuncu_sayisi'], 1, 12),
        'ozet'          => uzunlukHatasi('Özet', $veri['ozet'], 0, 1000),
        'etiketler'     => etiketHatasi($veri['etiketler']),
    ];
    $hatalar = array_filter($hatalar);   // null olanları (hatasız alanları) çıkar

    $veri['oyuncu_sayisi'] = (int) $veri['oyuncu_sayisi'];
    return [$veri, $hatalar];
}

// ---------- NPC / karakter ----------

function npcDogrula(array $girdi): array
{
    $veri = [
        'ad'       => alanDegeri($girdi, 'ad'),
        'tur'      => alanDegeri($girdi, 'tur'),
        'aciklama' => alanDegeri($girdi, 'aciklama'),
        'onem'     => alanDegeri($girdi, 'onem'),
    ];

    $hatalar = array_filter([
        'ad'       => uzunlukHatasi('Ad', $veri['ad'], 2, 60),
        'tur'      => secenekHatasi('Tür', $veri['tur'], NPC_TURLERI),
        'aciklama' => uzunlukHatasi('Açıklama', $veri['aciklama'], 0, 1000),
        'onem'     => tamSayiHatasi('Önem', $veri['onem'], 1, 5),
    ]);

    $veri['onem'] = (int) $veri['onem'];
    return [$veri, $hatalar];
}

// ---------- Seans notu ----------

function seansDogrula(array $girdi): array
{
    $veri = [
        'tarih'  => alanDegeri($girdi, 'tarih'),
        'baslik' => alanDegeri($girdi, 'baslik'),
        'not'    => alanDegeri($girdi, 'not'),
    ];

    $hatalar = array_filter([
        'tarih'  => tarihHatasi('Seans tarihi', $veri['tarih']),
        'baslik' => uzunlukHatasi('Başlık', $veri['baslik'], 2, 100),
        'not'    => uzunlukHatasi('Not', $veri['not'], 1, 5000),
    ]);

    return [$veri, $hatalar];
}
