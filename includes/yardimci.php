<?php
// =====================================================================
// yardimci.php — Her sayfada işe yarayan küçük fonksiyonlar:
// güvenli çıktı, yönlendirme, tek seferlik mesajlar, form değerleri.
// =====================================================================

// Ekrana yazılan HER kullanıcı verisi buradan geçer.
// <, >, " gibi karakterler zararsız hale gelir (XSS koruması).
function e($metin): string
{
    return htmlspecialchars((string) $metin, ENT_QUOTES, 'UTF-8');
}

// Başka bir sayfaya yönlendirir ve bu sayfanın çalışmasını bitirir.
// POST işlemlerinden sonra kullanılır (PRG: Post -> Redirect -> Get).
function yonlendir(string $adres): void
{
    header('Location: ' . $adres);
    exit;
}

// Bir sonraki sayfada bir kez gösterilecek mesajı oturuma koyar.
// $tur: 'basari' veya 'hata'
function mesajEkle(string $tur, string $metin): void
{
    $_SESSION['mesajlar'][] = ['tur' => $tur, 'metin' => $metin];
}

// Bekleyen mesajları verir ve oturumdan siler (yenilemede tekrar görünmesin).
function mesajlariAl(): array
{
    $mesajlar = $_SESSION['mesajlar'] ?? [];
    unset($_SESSION['mesajlar']);
    return $mesajlar;
}

// $_POST veya $_GET içinden bir alanı güvenle okur.
// Alan yoksa ya da metin değilse (ör. ad[]=... ile dizi gönderilmişse) boş metin döner.
function alanDegeri(array $kaynak, string $alan): string
{
    $deger = $kaynak[$alan] ?? '';
    if (!is_string($deger)) {
        return '';
    }
    // Windows satır sonlarını tekleştir, baştaki/sondaki boşlukları at
    return trim(str_replace("\r\n", "\n", $deger));
}

// Türkçe kurallara uygun küçük harf: "I" -> "ı", "İ" -> "i".
// Aramada büyük/küçük harf farkını yok saymak için kullanılır.
function kucukHarf(string $metin): string
{
    return mb_strtolower(strtr($metin, ['I' => 'ı', 'İ' => 'i']), 'UTF-8');
}

// Alfabetik sıralama için anahtar üretir. Türkçe harfleri kendi harfinin
// hemen arkasına yerleştirir (c < ç < d). "~" işareti z'den büyük olduğu için
// "c~" bütün c'li kelimelerden sonra, d'den önce gelir.
function siralamaAnahtari(string $metin): string
{
    return strtr(kucukHarf($metin), [
        'ç' => 'c~', 'ğ' => 'g~', 'ı' => 'h~', 'ö' => 'o~', 'ş' => 's~', 'ü' => 'u~',
    ]);
}

// '2026-11-03' -> '03.11.2026'  ('2026-11-03 14:20' -> '03.11.2026 14:20')
function tarihGoster(string $tarih): string
{
    $parca = explode(' ', $tarih);
    $gun = explode('-', $parca[0]);
    if (count($gun) !== 3) {
        return $tarih;
    }
    return $gun[2] . '.' . $gun[1] . '.' . $gun[0] . (isset($parca[1]) ? ' ' . $parca[1] : '');
}

// Uzun metni kelime ortasında kesmeden kısaltır (kart önizlemeleri için).
function kisalt(string $metin, int $uzunluk): string
{
    if (mb_strlen($metin) <= $uzunluk) {
        return $metin;
    }
    return rtrim(mb_substr($metin, 0, $uzunluk)) . '…';
}

// Beklenmeyen bir hata olduğunda (baslat.php'de bağlanır) hata sayfası basar.
function hataSayfasiGoster(Throwable $hata): void
{
    // Kendi fırlattığımız VeriHatasi'nin mesajı kullanıcıya gösterilmek için yazıldı.
    // Diğer hataların ayrıntısı (dosya yolu vb.) kullanıcıya gösterilmez, log'a yazılır.
    if ($hata instanceof VeriHatasi) {
        $hataMesaji = $hata->getMessage();
    } else {
        error_log((string) $hata);
        $hataMesaji = 'Beklenmeyen bir hata oluştu. Lütfen tekrar deneyin.';
    }

    // Not: değişken adı $mesaj OLMAMALI; ust.php mesaj kutuları için $mesaj adını kullanıyor
    http_response_code(500);
    $sayfaBasligi = 'Bir sorun var';
    require __DIR__ . '/ust.php';
    ?>
    <section class="panel panel-hata">
        <h1>Mürekkep dağıldı…</h1>
        <p><?= e($hataMesaji) ?></p>
        <p><a class="dugme" href="kampanyalar.php">Kampanyalara dön</a></p>
    </section>
    <?php
    require __DIR__ . '/alt.php';
}

// ---------------------------------------------------------------------
// Sayfa yardımcıları
// ---------------------------------------------------------------------

// URL'den gelen id ile kaydı bulur. id hatalıysa veya kayıt yoksa HİÇBİR veriyi
// değiştirmeden anlaşılır bir mesajla $geriAdres'e yönlendirir.
function kayitBulVeyaDon(string $dosya, string $id, string $kayitAdi, string $geriAdres): array
{
    $kayit = gecerliIdMi($id) ? idIleBul(okuJson($dosya), $id) : null;
    if ($kayit === null) {
        mesajEkle('hata', "İstenen $kayitAdi bulunamadı (silinmiş olabilir ya da bağlantı hatalı). Hiçbir veri değiştirilmedi.");
        yonlendir($geriAdres);
    }
    return $kayit;
}

// "Tamamlandı" -> "rozet-tamamlandi"  (CSS sınıf adında Türkçe harf olmasın)
function rozetSinifi(string $deger): string
{
    return 'rozet-' . strtr(kucukHarf($deger), ['ı' => 'i', 'ş' => 's', 'ç' => 'c', 'ğ' => 'g', 'ö' => 'o', 'ü' => 'u', ' ' => '-']);
}

// Hatalı alanın etiketine eklenecek CSS sınıfı (kırmızı çerçeve)
function hataSinifi(array $hatalar, string $alan): string
{
    return isset($hatalar[$alan]) ? ' alan-hatali' : '';
}

// Hatalı alanın altına yazılacak mesaj
function alanHatasi(array $hatalar, string $alan): string
{
    return isset($hatalar[$alan]) ? '<small class="alan-hata">' . e($hatalar[$alan]) . '</small>' : '';
}

// Formun üstünde gösterilen hata özeti: hangi alanların düzeltilmesi gerektiğini listeler.
function hataOzeti(array $hatalar): string
{
    if (!$hatalar) {
        return '';
    }
    $html = '<div class="mesaj mesaj-hata" role="alert">Kayıt yapılmadı, lütfen şu alanları düzeltin:<ul>';
    foreach ($hatalar as $hata) {
        $html .= '<li>' . e($hata) . '</li>';
    }
    return $html . '</ul></div>';
}

// Önem derecesini yıldızla gösterir: 3 -> ★★★☆☆
function onemYildizlari(int $onem): string
{
    $onem = max(0, min(5, $onem));   // dosya elle bozulsa bile 0-5 arasında kalsın
    return '<span class="onem" title="Önem: ' . $onem . '/5">'
        . str_repeat('★', $onem)
        . '<span class="bos">' . str_repeat('★', 5 - $onem) . '</span></span>';
}
