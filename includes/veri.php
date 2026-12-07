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
