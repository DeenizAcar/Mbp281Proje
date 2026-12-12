<?php
// =====================================================================
// tests/test.php — Uçtan uca test betiği (komut satırından çalışır).
//
//   XAMPP (Windows):  C:\xampp\php\php.exe tests\test.php
//   MAMP / Linux:     php tests/test.php
//
// Ne yapar?
// 1) data/*.json dosyalarını tests/calisma/ klasörüne kopyalar (gerçek veri bozulmasın diye).
// 2) "php -S" ile uygulamayı bu kopya veriyle 127.0.0.1:8010'da başlatır (bu port boş olmalı).
// 3) Tarayıcı gibi istek gönderip (çerez + CSRF dahil) sonuçları kontrol eder.
// =====================================================================

const ADRES = '127.0.0.1:8010';
const PORT = 8010;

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
        } elseif (preg_match('/^Set-Cookie: (SIKINTIYOK=([^;]*))/i', $satir, $m)) {
            $cerez = ($m[2] === '' || $m[2] === 'deleted') ? '' : $m[1];
        }
    }
    return ['kod' => $kod, 'konum' => $konum, 'govde' => (string) $cevap];
}

// Sayfadaki gizli CSRF alanının değerini okur
function csrfAl(string $yol): string
{
    $cevap = istek('GET', $yol);
    preg_match('/name="csrf" value="([a-f0-9]+)"/', $cevap['govde'], $m)
        || preg_match('/data-csrf="([a-f0-9]+)"/', $cevap['govde'], $m);
    return $m[1] ?? '';
}

function girisYap(string $kullanici = 'dm', string $parola = 'ejderha123'): array
{
    return istek('POST', 'giris.php', ['csrf' => csrfAl('giris.php'), 'kullanici_adi' => $kullanici, 'parola' => $parola]);
}

function veri(string $dosya): array
{
    global $calismaKlasoru;
    return json_decode(file_get_contents("$calismaKlasoru/$dosya"), true);
}

veriyiHazirla();
file_put_contents("$calismaKlasoru/skorlar.json", '[]');
file_put_contents("$calismaKlasoru/yorumlar.json", '[]');
sunucuyuBaslat();
register_shutdown_function('sunucuyuDurdur');

$oyunlar = veri('oyunlar.json');
$oyunId = $oyunlar[0]['id'];

bolum('Ana sayfa, arama, filtre, siralama');
$c = istek('GET', 'index.php');
kontrol($c['kod'] === 200 && substr_count($c['govde'], 'class="kart"') === count($oyunlar), 'Tum oyunlar listeleniyor (' . count($oyunlar) . ')');
$c = istek('GET', 'index.php?q=' . urlencode('YILAN'));
kontrol(str_contains($c['govde'], 'Uygun oyun bulunamadı'), 'Sonuc yoksa mesaj');
$c = istek('GET', 'index.php?q=' . urlencode('TIRTIL'));
kontrol(substr_count($c['govde'], 'class="kart"') === 1, 'Turkce buyuk/kucuk harf aramasi');
$c = istek('GET', 'index.php?kategori=Kelime');
kontrol(substr_count($c['govde'], 'class="kart"') === 2, 'Kategori filtresi');
$c = istek('GET', 'index.php?sirala=ad&kategori=uydurma');
kontrol(strpos($c['govde'], '>Aç Tırtıl<') < strpos($c['govde'], '>Zar Cesareti<'), 'Ada gore siralama, gecersiz kategori yok sayiliyor');

bolum('Oyun sayfalari ve motorlar');
$hepsi = true;
foreach ($oyunlar as $o) {
    $c = istek('GET', 'oyun.php?id=' . $o['id']);
    $hepsi = $hepsi && $c['kod'] === 200 && str_contains($c['govde'], 'assets/js/oyunlar/' . $o['motor'] . '.js')
        && is_file("$kokKlasor/assets/js/oyunlar/{$o['motor']}.js");
}
kontrol($hepsi, 'Her oyunun sayfasi aciliyor ve motor dosyasi var');
kontrol(istek('GET', 'oyun.php?id=yok')['konum'] === 'index.php', 'Olmayan oyun ana sayfaya doner');

bolum('Giris yapmadan korunanlar');
foreach (['profil.php', 'oyun_form.php', 'oyun_sil.php?id=' . $oyunId, 'yorum_form.php?id=x', 'yorum_sil.php?id=x', 'skor_sil.php?id=x'] as $yol) {
    kontrol(istek('GET', $yol)['konum'] === 'giris.php', "$yol giris istiyor");
}
kontrol(istek('POST', 'skor_kaydet.php', ['oyun_id' => $oyunId, 'puan' => 5])['kod'] === 401, 'Misafir skor gonderemez');
foreach (['data/kullanicilar.json', 'includes/veri.php', '.git/config'] as $yol) {
    kontrol(istek('GET', $yol)['kod'] === 403, "$yol disariya kapali");
}

bolum('Uyelik');
$csrf = csrfAl('kayit.php');
$c = istek('POST', 'kayit.php', ['csrf' => $csrf, 'kullanici_adi' => 'DM', 'parola' => '123', 'tekrar' => '123']);
kontrol(str_contains($c['govde'], 'alınmış') && str_contains($c['govde'], 'en az 6'), 'Alinmis ad ve kisa parola reddediliyor');
$c = istek('POST', 'kayit.php', ['csrf' => $csrf, 'kullanici_adi' => 'ayse', 'parola' => 'gizli123', 'tekrar' => 'gizli124']);
kontrol(str_contains($c['govde'], 'aynı değil') && count(veri('kullanicilar.json')) === 1, 'Farkli parolalar reddediliyor');
$c = istek('POST', 'kayit.php', ['csrf' => $csrf, 'kullanici_adi' => 'ayse', 'parola' => 'gizli123', 'tekrar' => 'gizli123']);
$yeni = veri('kullanicilar.json')[1] ?? [];
kontrol($c['konum'] === 'index.php' && ($yeni['rol'] ?? '') === 'oyuncu' && password_verify('gizli123', $yeni['parola_hash'] ?? ''), 'Uye olunuyor, parola hash olarak saklaniyor');

bolum('Skor');
$csrf = csrfAl('oyun.php?id=' . $oyunId);
kontrol(istek('POST', 'skor_kaydet.php', ['oyun_id' => $oyunId, 'puan' => 500])['kod'] === 403, 'CSRF olmadan skor yok');
$gonder = fn($p) => istek('POST', 'skor_kaydet.php', ['csrf' => $csrf, 'oyun_id' => $oyunId, 'puan' => $p]);
kontrol(str_contains($gonder(500)['govde'], '"rekor":true'), 'Ilk skor kaydediliyor');
kontrol(str_contains($gonder(300)['govde'], '"rekor":false') && veri('skorlar.json')[0]['puan'] === 500, 'Dusuk skor rekoru ezmiyor');
$gonder(900);
kontrol(count(veri('skorlar.json')) === 1 && veri('skorlar.json')[0]['puan'] === 900, 'Yeni rekor ayni kaydi guncelliyor');
kontrol($gonder(-5)['kod'] === 422 && $gonder('abc')['kod'] === 422 && $gonder(99999999)['kod'] === 422, 'Gecersiz puan reddediliyor');
kontrol(istek('GET', 'oyun_form.php')['konum'] === 'index.php', 'Oyuncu oyun ekleyemez');

bolum('Yorum');
$adres = 'oyun.php?id=' . $oyunId;
$c = istek('POST', $adres, ['csrf' => $csrf, 'yildiz' => 9, 'metin' => '']);
kontrol(str_contains($c['govde'], 'Kayıt yapılmadı') && veri('yorumlar.json') === [], 'Hatali yorum kaydedilmiyor');
istek('POST', $adres, ['csrf' => $csrf, 'yildiz' => 4, 'metin' => '<script>alert(1)</script>']);
$yorumId = veri('yorumlar.json')[0]['id'] ?? '';
$c = istek('GET', $adres);
kontrol($yorumId !== '' && str_contains($c['govde'], '&lt;script&gt;') && !str_contains($c['govde'], '<script>alert'), 'Yorum eklendi, XSS etkisiz');
istek('POST', "yorum_form.php?id=$yorumId", ['csrf' => $csrf, 'yildiz' => 2, 'metin' => 'Degistirdim']);
kontrol(veri('yorumlar.json')[0]['metin'] === 'Degistirdim' && count(veri('yorumlar.json')) === 1, 'Yorum guncelleniyor');
istek('GET', "yorum_sil.php?id=$yorumId");
kontrol(count(veri('yorumlar.json')) === 1, 'GET ile silinmiyor (once onay)');

bolum('Cikis ve baska kullanici');
istek('POST', 'cikis.php', ['csrf' => $csrf]);
kontrol(istek('GET', 'profil.php')['konum'] === 'giris.php', 'Cikistan sonra profil kapali');
$c = istek('POST', 'giris.php', ['csrf' => csrfAl('giris.php'), 'kullanici_adi' => 'ayse', 'parola' => 'yanlis1']);
kontrol(str_contains($c['govde'], 'hatalı'), 'Yanlis parola reddediliyor');
$cerez = '';
$csrf = csrfAl('kayit.php');
istek('POST', 'kayit.php', ['csrf' => $csrf, 'kullanici_adi' => 'mehmet', 'parola' => 'gizli123', 'tekrar' => 'gizli123']);
$csrf = csrfAl($adres);
istek('POST', "yorum_sil.php?id=$yorumId", ['csrf' => $csrf]);
istek('POST', 'skor_sil.php?id=' . veri('skorlar.json')[0]['id'], ['csrf' => $csrf]);
kontrol(count(veri('yorumlar.json')) === 1 && count(veri('skorlar.json')) === 1, 'Baskasinin yorumu / skoru silinemiyor');

bolum('Yonetici: oyun ekle, duzenle, sil');
$cerez = '';
girisYap();
$csrf = csrfAl('oyun_form.php');
$alanlar = ['csrf' => $csrf, 'ad' => 'Hizli Zar', 'aciklama' => 'Deneme oyunu', 'nasil' => 'Zar at ve kazan.', 'kategori' => 'Macera', 'emoji' => '🎲', 'renk' => '#112233', 'motor' => 'zar'];
istek('POST', 'oyun_form.php', ['motor' => '../../x', 'renk' => 'red'] + $alanlar);
kontrol(count(veri('oyunlar.json')) === count($oyunlar), 'Gecersiz motor / renk reddediliyor');
istek('POST', 'oyun_form.php', $alanlar);
$son = veri('oyunlar.json');
$yeniOyun = end($son);
kontrol(count($son) === count($oyunlar) + 1 && $yeniOyun['ad'] === 'Hizli Zar', 'Oyun ekleniyor');
istek('POST', 'oyun_form.php?id=' . $yeniOyun['id'], ['ad' => 'Yavas Zar'] + $alanlar);
$son = veri('oyunlar.json');
kontrol(end($son)['ad'] === 'Yavas Zar' && count($son) === count($oyunlar) + 1, 'Oyun duzenleniyor');
$c = istek('GET', "oyun_sil.php?id=$oyunId");
kontrol(str_contains($c['govde'], '1 yorum') && str_contains($c['govde'], '1 skor'), 'Silme onayinda bagli kayit sayilari');
istek('POST', "oyun_sil.php?id=$oyunId", ['csrf' => $csrf]);
kontrol(count(veri('oyunlar.json')) === count($oyunlar) && veri('yorumlar.json') === [] && veri('skorlar.json') === [], 'Oyun, yorumlari ve skorlari siliniyor');

bolum('Bozuk dosya korunuyor');
file_put_contents("$calismaKlasoru/oyunlar.json", '{bozuk');
$c = istek('GET', 'index.php');
kontrol($c['kod'] === 500 && str_contains($c['govde'], 'JSON bozuk'), 'Anlasilir hata sayfasi');
istek('POST', 'oyun_form.php', $alanlar);
kontrol(file_get_contents("$calismaKlasoru/oyunlar.json") === '{bozuk', 'Bozuk dosyanin uzerine yazilmiyor');

sunucuyuDurdur();
$log = file_get_contents("$calismaKlasoru/sunucu.log");
kontrol(!preg_match('/PHP (Warning|Notice|Fatal|Deprecated|Parse)/', $log), 'Sunucu gunlugunde PHP uyarisi yok');

echo "\nSonuc: $basarili basarili, $basarisiz basarisiz\n";
exit($basarisiz ? 1 : 0);
