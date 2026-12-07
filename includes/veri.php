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

// Bir kampanyaya bağlı kayıtları (NPC'ler veya seans notları) döndürür.
function kampanyayaAitKayitlar(string $dosya, string $kampanyaId): array
{
    $sonuc = [];
    foreach (okuJson($dosya) as $kayit) {
        if (($kayit['kampanya_id'] ?? '') === $kampanyaId) {
            $sonuc[] = $kayit;
        }
    }
    return $sonuc;
}

// ---------------------------------------------------------------------
// Kampanyaya özel işlemler
// ---------------------------------------------------------------------

// $veri doğrulamadan geçmiş alanlardır; oluşturma tarihini sunucu ekler.
function kampanyaEkle(array $veri): string
{
    $veri['olusturma_tarihi'] = date('Y-m-d H:i');
    return kayitEkle(KAMPANYA_DOSYASI, $veri);
}

// Oluşturma tarihi $veri'de olmadığı için eski değeri korunur (array_merge).
function kampanyaGuncelle(string $id, array $veri): bool
{
    return kayitGuncelle(KAMPANYA_DOSYASI, $id, $veri);
}

// Kampanyayı ve ona bağlı NPC'leri / seans notlarını siler.
// Önce kampanya silinir; sonraki adımda bir sorun çıksa bile geride kalan
// NPC/not hiçbir yerde görünmez (sahipsiz kalır) ama başka veri bozulmaz.
function kampanyaSil(string $id): bool
{
    if (!kayitSil(KAMPANYA_DOSYASI, $id)) {
        return false;
    }
    kampanyayaAitleriSil(NPC_DOSYASI, $id);
    kampanyayaAitleriSil(SEANS_DOSYASI, $id);
    return true;
}

// Bir dosyadan belirli kampanyaya ait tüm kayıtları siler (yalnızca bir şey silinecekse yazar).
function kampanyayaAitleriSil(string $dosya, string $kampanyaId): void
{
    $liste = okuJson($dosya);
    $kalanlar = [];
    foreach ($liste as $kayit) {
        if (($kayit['kampanya_id'] ?? '') !== $kampanyaId) {
            $kalanlar[] = $kayit;
        }
    }
    if (count($kalanlar) !== count($liste)) {
        yazJson($dosya, $kalanlar);
    }
}

// ---------------------------------------------------------------------
// NPC / karakter ve seans notu işlemleri
// Her kayıt kampanya_id alanıyla bir kampanyaya bağlanır.
// Güncellemede $veri içinde kampanya_id yoktur; bu yüzden kayıt başka
// bir kampanyaya taşınamaz, eski kampanya_id korunur.
// ---------------------------------------------------------------------

function npcEkle(string $kampanyaId, array $veri): string
{
    return kayitEkle(NPC_DOSYASI, ['kampanya_id' => $kampanyaId] + $veri);
}

function npcGuncelle(string $id, array $veri): bool
{
    return kayitGuncelle(NPC_DOSYASI, $id, $veri);
}

function npcSil(string $id): bool
{
    return kayitSil(NPC_DOSYASI, $id);
}

function seansEkle(string $kampanyaId, array $veri): string
{
    return kayitEkle(SEANS_DOSYASI, ['kampanya_id' => $kampanyaId] + $veri);
}

function seansGuncelle(string $id, array $veri): bool
{
    return kayitGuncelle(SEANS_DOSYASI, $id, $veri);
}

function seansSil(string $id): bool
{
    return kayitSil(SEANS_DOSYASI, $id);
}

// ---------------------------------------------------------------------
// Arama, filtre ve sıralama
// Liste sayfaları önce JSON'dan tüm kayıtları okur, sonra bu fonksiyonlarla
// süzer ve sıralar. Dosyaya hiçbir şey yazılmaz.
// ---------------------------------------------------------------------

// $arama: ad, dünya, sistem, özet veya etiketlerde geçen metin (büyük/küçük harf fark etmez)
// $durum: '' ise hepsi, değilse yalnızca o durumdaki kampanyalar
function kampanyalariFiltrele(array $kampanyalar, string $arama, string $durum): array
{
    $aranan = kucukHarf($arama);
    $sonuc = [];
    foreach ($kampanyalar as $kampanya) {
        if ($durum !== '' && $kampanya['durum'] !== $durum) {
            continue;
        }
        $aranacakMetin = kucukHarf(implode(' ', [
            $kampanya['ad'], $kampanya['dunya'], $kampanya['sistem'], $kampanya['ozet'], implode(' ', $kampanya['etiketler']),
        ]));
        if ($aranan !== '' && strpos($aranacakMetin, $aranan) === false) {
            continue;
        }
        $sonuc[] = $kampanya;
    }
    return $sonuc;
}

// $siralama: KAMPANYA_SIRALAMALARI anahtarlarından biri (yeni, eski, ad, oyuncu)
function kampanyalariSirala(array $kampanyalar, string $siralama): array
{
    usort($kampanyalar, function ($a, $b) use ($siralama) {
        if ($siralama === 'eski') {
            return strcmp($a['olusturma_tarihi'], $b['olusturma_tarihi']);
        }
        if ($siralama === 'ad') {
            return strcmp(siralamaAnahtari($a['ad']), siralamaAnahtari($b['ad']));
        }
        if ($siralama === 'oyuncu') {
            return $b['oyuncu_sayisi'] <=> $a['oyuncu_sayisi'];
        }
        // 'yeni' (varsayılan): en son eklenen üstte
        return strcmp($b['olusturma_tarihi'], $a['olusturma_tarihi']);
    });
    return $kampanyalar;
}

// $tur: '' ise hepsi, değilse yalnızca o türdeki (NPC / Oyuncu / Canavar) kayıtlar
function npcleriFiltrele(array $npcler, string $tur): array
{
    if ($tur === '') {
        return $npcler;
    }
    $sonuc = [];
    foreach ($npcler as $npc) {
        if ($npc['tur'] === $tur) {
            $sonuc[] = $npc;
        }
    }
    return $sonuc;
}

// $siralama: 'onem' (yüksekten düşüğe, eşitse ada göre) veya 'ad'
function npcleriSirala(array $npcler, string $siralama): array
{
    usort($npcler, function ($a, $b) use ($siralama) {
        if ($siralama === 'onem' && $a['onem'] !== $b['onem']) {
            return $b['onem'] <=> $a['onem'];
        }
        return strcmp(siralamaAnahtari($a['ad']), siralamaAnahtari($b['ad']));
    });
    return $npcler;
}
