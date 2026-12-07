<?php
// =====================================================================
// tests/test.php — Uçtan uca test betiği (komut satırından çalışır).
//
//   XAMPP (Windows):  C:\xampp\php\php.exe tests\test.php
//   MAMP / Linux:     php tests/test.php
//
// Ne yapar?
// 1) data/*.json dosyalarını tests/calisma/ klasörüne kopyalar (gerçek veri bozulmasın diye).
// 2) "php -S" ile uygulamayı bu kopya veriyle 127.0.0.1:8000'de başlatır (bu port boş olmalı).
// 3) Tarayıcı gibi istek gönderip (çerez + CSRF dahil) sonuçları kontrol eder.
// =====================================================================

const ADRES = '127.0.0.1:8000';
const PORT = 8000;

$kokKlasor = dirname(__DIR__);
$calismaKlasoru = __DIR__ . '/calisma';
$sunucu = null;     // php -S süreci
$cerez = '';        // oturum çerezi (tarayıcının yaptığı gibi saklanır)
$basarili = 0;
$basarisiz = 0;

// ---------- Yardımcılar ----------

function kontrol(bool $kosul, string $aciklama): void
{
    global $basarili, $basarisiz;
    if ($kosul) {
        $basarili++;
        echo "  [OK]   $aciklama\n";
    } else {
        $basarisiz++;
        echo "  [HATA] $aciklama\n";
    }
}

function bolum(string $baslik): void
{
    echo "\n== $baslik ==\n";
}

// Gerçek data/ klasöründeki JSON dosyalarını temiz bir çalışma klasörüne kopyalar
function veriyiHazirla(): void
{
    global $kokKlasor, $calismaKlasoru;
    if (!is_dir($calismaKlasoru)) {
        mkdir($calismaKlasoru);
    }
    foreach (glob($calismaKlasoru . '/*') as $eski) {
        unlink($eski);
    }
    foreach (glob($kokKlasor . '/data/*.json') as $dosya) {
        copy($dosya, $calismaKlasoru . '/' . basename($dosya));
    }
}

function sunucuyuBaslat(): void
{
    global $sunucu, $kokKlasor, $calismaKlasoru;
    $ortam = getenv();
    $ortam['KD_VERI_KLASORU'] = $calismaKlasoru;
    $sunucu = proc_open(
        [PHP_BINARY, '-S', ADRES, 'router.php'],
        [0 => ['pipe', 'r'], 1 => ['file', $calismaKlasoru . '/sunucu.log', 'a'], 2 => ['file', $calismaKlasoru . '/sunucu.log', 'a']],
        $borular,
        $kokKlasor,
        $ortam
    );
    // Sunucu bağlantı kabul edene kadar bekle (en fazla 5 sn)
    for ($i = 0; $i < 50; $i++) {
        if (!proc_get_status($sunucu)["running"]) {
            exit("Sunucu başlatılamadı, port dolu olabilir. Ayrıntı: tests/calisma/sunucu.log
");
        }
        $soket = @fsockopen('127.0.0.1', PORT, $no, $metin, 0.2);
        if ($soket) {
            fclose($soket);
            return;
        }
        usleep(100000);
    }
    exit("Sunucu başlatılamadı.\n");
}

function sunucuyuDurdur(): void
{
    global $sunucu;
    if ($sunucu) {
        proc_terminate($sunucu);
        proc_close($sunucu);
        $sunucu = null;
        usleep(300000);
    }
}

// Sunucuya HTTP isteği gönderir. Yönlendirmeleri takip ETMEZ (302'yi görmek istiyoruz).
// Dönen dizi: ['kod' => 200, 'konum' => 'index.php', 'govde' => '<html>...']
function istek(string $yontem, string $yol, array $alanlar = []): array
{
    global $cerez;
    $basliklar = $cerez !== '' ? "Cookie: $cerez\r\n" : '';
    $govde = '';
    if ($yontem === 'POST') {
        $basliklar .= "Content-Type: application/x-www-form-urlencoded\r\n";
        $govde = http_build_query($alanlar);
    }
    $baglam = stream_context_create(['http' => [
        'method' => $yontem,
        'header' => $basliklar,
        'content' => $govde,
        'ignore_errors' => true,
        'follow_location' => 0,
    ]]);
    $cevap = @file_get_contents('http://' . ADRES . '/' . $yol, false, $baglam);

    $kod = 0;
    $konum = '';
    foreach ($http_response_header ?? [] as $satir) {
        if (preg_match('#^HTTP/\S+ (\d+)#', $satir, $m)) {
            $kod = (int) $m[1];
        } elseif (stripos($satir, 'Location:') === 0) {
            $konum = trim(substr($satir, 9));
        } elseif (preg_match('/^Set-Cookie: (KAMPANYADEFTERI=([^;]*))/i', $satir, $m)) {
            $cerez = ($m[2] === '' || $m[2] === 'deleted') ? '' : $m[1];
        }
    }
    return ['kod' => $kod, 'konum' => $konum, 'govde' => (string) $cevap];
}

// Sayfadaki gizli CSRF alanının değerini okur
function csrfAl(string $yol): string
{
    $cevap = istek('GET', $yol);
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $cevap['govde'], $m);
    return $m[1] ?? '';
}

function girisYap(string $kullanici = 'dm', string $parola = 'ejderha123'): array
{
    return istek('POST', 'index.php', ['csrf' => csrfAl('index.php'), 'kullanici_adi' => $kullanici, 'parola' => $parola]);
}

function veriOku(string $dosyaAdi): array
{
    global $calismaKlasoru;
    return json_decode(file_get_contents($calismaKlasoru . '/' . $dosyaAdi), true);
}

// ===================================================================
veriyiHazirla();
sunucuyuBaslat();

// ---------- 1. Oturum ve giriş ----------
bolum('1. Oturum ve giriş');

$c = istek('GET', 'kampanyalar.php');
kontrol($c['kod'] === 302 && $c['konum'] === 'index.php', 'Giriş yapmadan korunan sayfa -> giriş sayfasına yönlendirildi');

$c = istek('GET', 'data/users.json');
kontrol($c['kod'] === 403 && strpos($c['govde'], 'parola_hash') === false, 'data/users.json tarayıcıdan indirilemiyor (403)');

$c = istek('GET', 'includes/veri.php');
kontrol($c['kod'] === 403, 'includes/ klasörü tarayıcıdan açılamıyor (403)');

$c = istek('POST', 'index.php', ['csrf' => csrfAl('index.php'), 'kullanici_adi' => '', 'parola' => '']);
kontrol(strpos($c['govde'], 'Kullanıcı adı boş bırakılamaz') !== false, 'Boş kullanıcı adı/parola -> alan adıyla hata mesajı');

$c = girisYap('dm', 'yanlis-parola');
kontrol($c['kod'] === 200 && strpos($c['govde'], 'Kullanıcı adı veya parola hatalı') !== false, 'Yanlış parola -> giriş reddedildi');

$c = girisYap('olmayan', 'ejderha123');
kontrol(strpos($c['govde'], 'Kullanıcı adı veya parola hatalı') !== false, 'Olmayan kullanıcı -> giriş reddedildi');

$c = istek('POST', 'index.php', ['csrf' => 'sahte', 'kullanici_adi' => 'dm', 'parola' => 'ejderha123']);
kontrol($c['konum'] === 'index.php' && istek('GET', 'kampanyalar.php')['kod'] === 302, 'Geçersiz CSRF anahtarıyla giriş reddedildi');

$oncekiCerez = $cerez;
$c = girisYap();
kontrol($c['kod'] === 302 && $c['konum'] === 'kampanyalar.php', 'Doğru parola -> kampanyalara yönlendirildi');
kontrol($cerez !== '' && $cerez !== $oncekiCerez, 'Girişte oturum kimliği yenilendi (session_regenerate_id)');

$c = istek('GET', 'kampanyalar.php');
kontrol($c['kod'] === 200 && strpos($c['govde'], 'Kampanyalar') !== false, 'Giriş sonrası korunan sayfa açılıyor');

$c = istek('POST', 'cikis.php', ['csrf' => 'sahte']);
kontrol(istek('GET', 'kampanyalar.php')['kod'] === 200, 'CSRF anahtarı olmadan çıkış yapılamıyor');

$c = istek('POST', 'cikis.php', ['csrf' => csrfAl('kampanyalar.php')]);
kontrol($c['kod'] === 302 && $c['konum'] === 'index.php', 'Çıkış yapıldı');
$c = istek('GET', 'kampanyalar.php');
kontrol($c['kod'] === 302 && $c['konum'] === 'index.php', 'Çıkıştan sonra korunan sayfa tekrar kapalı');

// ===================================================================
sunucuyuDurdur();
echo "\nSonuç: $basarili başarılı, $basarisiz başarısız.\n";
exit($basarisiz > 0 ? 1 : 0);
