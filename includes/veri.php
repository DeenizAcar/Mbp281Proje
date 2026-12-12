<?php
// =====================================================================
// veri.php — JSON dosyalarını okuma/yazma ve kayıt işlemleri (CRUD).
// Sayfalar dosyalara doğrudan dokunmaz; hep buradaki fonksiyonları çağırır.
// Akış:  form -> dogrulama.php -> buradaki fonksiyon -> data/*.json
// =====================================================================

// Veri dosyasıyla ilgili, kullanıcıya gösterilebilecek hatalar için kendi hata türümüz.
// RuntimeException'ın aynısı; sadece "bu bizim mesajımız, ekranda gösterebilirsin" demek için ayrı.
class VeriHatasi extends RuntimeException
{
}

// Bir JSON dosyasını okuyup kayıt listesi (dizi) olarak döndürür.
// Dosya hiç yoksa boş liste döner (ilk çalıştırma).
// Dosya okunamazsa veya JSON bozuksa VeriHatasi fırlatır: böylece işlem durur
// ve bozuk dosyanın üzerine ASLA boş liste yazılmaz.
function okuJson(string $dosya): array
{
    if (!file_exists($dosya)) {
        return [];
    }

    $icerik = @file_get_contents($dosya);
    if ($icerik === false) {
        throw new VeriHatasi(basename($dosya) . ' dosyası okunamadı. Dosyanın var olduğunu ve okuma izni olduğunu kontrol edin.');
    }

    $liste = json_decode($icerik, true);
    if (!is_array($liste)) {
        throw new VeriHatasi(basename($dosya) . ' dosyasındaki JSON bozuk (' . json_last_error_msg() . '). '
            . 'Verilerinizi korumak için hiçbir değişiklik yapılmadı. Dosyayı düzeltin veya yedekten geri yükleyin.');
    }

    // Her kaydın bir dizi olduğunu ve id'si bulunduğunu kontrol et
    foreach ($liste as $kayit) {
        if (!is_array($kayit) || !isset($kayit['id'])) {
            throw new VeriHatasi(basename($dosya) . ' dosyasında kimliği (id) olmayan bir kayıt var. Dosyayı kontrol edin; hiçbir değişiklik yapılmadı.');
        }
    }

    return $liste;
}

// Kayıt listesini JSON dosyasına güvenli şekilde yazar.
// 1) Kilit dosyasıyla (flock) aynı anda iki yazmanın çakışması engellenir.
// 2) Veri önce geçici dosyaya yazılır, sonra rename ile asıl dosyanın yerine konur.
//    Yazma yarıda kesilse bile asıl dosya ya eski ya yeni haliyle tam kalır, yarım kalmaz.
function yazJson(string $dosya, array $liste): void
{
    $json = json_encode(
        array_values($liste),
        JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES
    );
    if ($json === false) {
        throw new VeriHatasi('Veri JSON biçimine çevrilemedi; dosya değiştirilmedi.');
    }

    $kilit = @fopen($dosya . '.lock', 'c');
    if ($kilit === false || !flock($kilit, LOCK_EX)) {
        throw new VeriHatasi(basename($dosya) . ' için kilit alınamadı. Klasörün yazma iznini kontrol edin.');
    }

    try {
        $gecici = $dosya . '.' . bin2hex(random_bytes(4)) . '.tmp';
        if (@file_put_contents($gecici, $json) === false) {
            throw new VeriHatasi(basename($dosya) . ' yazılamadı. Klasörün yazma iznini kontrol edin.');
        }
        if (!@rename($gecici, $dosya)) {
            @unlink($gecici);
            throw new VeriHatasi(basename($dosya) . ' güncellenemedi; eski veri olduğu gibi korundu.');
        }
    } finally {
        // Hata olsa da olmasa da kilidi bırak
        flock($kilit, LOCK_UN);
        fclose($kilit);
    }
}

// ---------------------------------------------------------------------
// Kimlik (id) işlemleri
// ---------------------------------------------------------------------

// Her yeni kayda rastgele, 16 karakterlik bir kimlik verilir (ör. "9f2c41ab07d3e655").
// Liste sırası değil bu kimlik kullanılır: kayıt silinse/sıralansa bile id değişmez
// ve rastgele olduğu için silinen bir kaydın id'si yeni bir kayda tekrar verilmez.
function yeniId(): string
{
    return bin2hex(random_bytes(8));
}

// URL'den gelen id'nin biçimi doğru mu? (16 adet 0-9 / a-f karakteri)
function gecerliIdMi(string $id): bool
{
    return preg_match('/^[a-f0-9]{16}$/', $id) === 1;
}

// Listede verilen id'ye sahip kaydı bulur; yoksa null döner.
function idIleBul(array $liste, string $id): ?array
{
    foreach ($liste as $kayit) {
        if ($kayit['id'] === $id) {
            return $kayit;
        }
    }
    return null;
}

// ---------------------------------------------------------------------
// Genel kayıt işlemleri (üç JSON dosyası için de aynı şekilde çalışır)
// ---------------------------------------------------------------------

// Yeni kaydı listenin sonuna ekler, yeni id'yi döndürür.
function kayitEkle(string $dosya, array $kayit): string
{
    $liste = okuJson($dosya);
    $id = yeniId();
    $liste[] = ['id' => $id] + $kayit;   // id her kaydın ilk alanı olsun
    yazJson($dosya, $liste);
    return $id;
}

// id'si verilen kaydın alanlarını günceller. Yeni kayıt EKLEMEZ, yerinde değiştirir.
// Kayıt bulunamazsa dosyaya hiç dokunmadan false döner.
function kayitGuncelle(string $dosya, string $id, array $yeniAlanlar): bool
{
    $liste = okuJson($dosya);
    foreach ($liste as $sira => $kayit) {
        if ($kayit['id'] === $id) {
            $liste[$sira] = array_merge($kayit, $yeniAlanlar);
            $liste[$sira]['id'] = $id;   // id asla değişmez
            yazJson($dosya, $liste);
            return true;
        }
    }
    return false;
}

// Yalnızca id'si verilen kaydı siler; diğer kayıtlar olduğu gibi kalır.
// Kayıt bulunamazsa dosyaya dokunmadan false döner.
function kayitSil(string $dosya, string $id): bool
{
    $liste = okuJson($dosya);
    $kalanlar = [];
    foreach ($liste as $kayit) {
        if ($kayit['id'] !== $id) {
            $kalanlar[] = $kayit;
        }
    }
    if (count($kalanlar) === count($liste)) {
        return false;
    }
    yazJson($dosya, $kalanlar);
    return true;
}

// ---------------------------------------------------------------------
// Oyun, yorum ve skor islemleri
// ---------------------------------------------------------------------

// Bir oyuna bagli kayitlar (yorum veya skor)
function oyunaAitKayitlar(string $dosya, string $oyunId): array
{
    return array_values(array_filter(okuJson($dosya), fn($k) => ($k['oyun_id'] ?? '') === $oyunId));
}

// Oyunu ve ona bagli yorum / skorlari siler
function oyunSil(string $id): bool
{
    if (!kayitSil(OYUN_DOSYASI, $id)) {
        return false;
    }
    foreach ([YORUM_DOSYASI, SKOR_DOSYASI] as $dosya) {
        $liste = okuJson($dosya);
        $kalanlar = array_filter($liste, fn($k) => ($k['oyun_id'] ?? '') !== $id);
        if (count($kalanlar) !== count($liste)) {
            yazJson($dosya, $kalanlar);
        }
    }
    return true;
}

// Her kullanicinin her oyunda tek (en iyi) skoru tutulur.
// Donen deger: true = yeni rekor kaydedildi.
function skorKaydet(string $oyunId, string $kullaniciId, string $kullaniciAdi, int $puan): bool
{
    foreach (okuJson(SKOR_DOSYASI) as $skor) {
        if ($skor['oyun_id'] === $oyunId && $skor['kullanici_id'] === $kullaniciId) {
            if ($puan <= $skor['puan']) {
                return false;
            }
            return kayitGuncelle(SKOR_DOSYASI, $skor['id'], ['puan' => $puan, 'tarih' => date('Y-m-d H:i')]);
        }
    }
    kayitEkle(SKOR_DOSYASI, [
        'oyun_id' => $oyunId, 'kullanici_id' => $kullaniciId, 'kullanici_adi' => $kullaniciAdi,
        'puan' => $puan, 'tarih' => date('Y-m-d H:i'),
    ]);
    return true;
}

function enIyiSkorlar(string $oyunId, int $adet = 10): array
{
    $skorlar = oyunaAitKayitlar(SKOR_DOSYASI, $oyunId);
    usort($skorlar, fn($a, $b) => [$b['puan'], $a['tarih']] <=> [$a['puan'], $b['tarih']]);
    return array_slice($skorlar, 0, $adet);
}

// Her oyun icin: oynayan sayisi, yorum sayisi, ortalama yildiz
function oyunIstatistikleri(): array
{
    $sonuc = [];
    $bos = ['oynayan' => 0, 'yorum' => 0, 'toplam' => 0, 'ortalama' => 0.0];
    foreach (okuJson(SKOR_DOSYASI) as $s) {
        $sonuc[$s['oyun_id']] ??= $bos;
        $sonuc[$s['oyun_id']]['oynayan']++;
    }
    foreach (okuJson(YORUM_DOSYASI) as $y) {
        $sonuc[$y['oyun_id']] ??= $bos;
        $sonuc[$y['oyun_id']]['yorum']++;
        $sonuc[$y['oyun_id']]['toplam'] += $y['yildiz'];
    }
    foreach ($sonuc as &$i) {
        $i['ortalama'] = $i['yorum'] ? $i['toplam'] / $i['yorum'] : 0.0;
    }
    return $sonuc;
}

// ---------------------------------------------------------------------
// Arama, filtre ve siralama (dosyaya yazmaz)
// ---------------------------------------------------------------------
function oyunlariFiltrele(array $oyunlar, string $arama, string $kategori): array
{
    $aranan = kucukHarf($arama);
    return array_values(array_filter($oyunlar, function ($o) use ($aranan, $kategori) {
        if ($kategori !== '' && $o['kategori'] !== $kategori) {
            return false;
        }
        $metin = kucukHarf($o['ad'] . ' ' . $o['aciklama'] . ' ' . $o['kategori']);
        return $aranan === '' || strpos($metin, $aranan) !== false;
    }));
}

function oyunlariSirala(array $oyunlar, string $siralama, array $istatistik): array
{
    if ($siralama === 'onerilen') {
        return $oyunlar;   // dosyadaki sira
    }
    usort($oyunlar, function ($a, $b) use ($siralama, $istatistik) {
        $alan = ['populer' => 'oynayan', 'puan' => 'ortalama'][$siralama] ?? null;
        if ($alan !== null) {
            $fark = ($istatistik[$b['id']][$alan] ?? 0) <=> ($istatistik[$a['id']][$alan] ?? 0);
            if ($fark !== 0) {
                return $fark;
            }
        }
        return strcmp(siralamaAnahtari($a['ad']), siralamaAnahtari($b['ad']));
    });
    return $oyunlar;
}
