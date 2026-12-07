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

function idIleBulTest(array $liste, string $id): ?array
{
    foreach ($liste as $kayit) {
        if ($kayit["id"] === $id) {
            return $kayit;
        }
    }
    return null;
}

function veriOku(string $dosyaAdi): array
{
    global $calismaKlasoru;
    $yol = $calismaKlasoru . '/' . $dosyaAdi;
    return file_exists($yol) ? json_decode(file_get_contents($yol), true) : [];
}

// ===================================================================
veriyiHazirla();
sunucuyuBaslat();
register_shutdown_function('sunucuyuDurdur');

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

// ---------- 2. Kampanya CRUD ----------
bolum('2. Kampanya ekleme / listeleme / güncelleme / silme');

// Sayfa adresinden id'yi alır: "kampanya.php?id=abc" -> "abc"
function adrestenId(string $adres): string
{
    parse_str((string) parse_url($adres, PHP_URL_QUERY), $parametreler);
    return $parametreler['id'] ?? '';
}

function kampanyaGonder(array $alanlar, string $id = ''): array
{
    $yol = 'kampanya_form.php' . ($id !== '' ? '?id=' . $id : '');
    return istek('POST', $yol, $alanlar + ['csrf' => csrfAl($yol)]);
}

$ornekKampanya = [
    'ad' => 'Test Kampanyası', 'dunya' => 'Eberron', 'sistem' => 'D&D 5e',
    'durum' => 'Aktif', 'oyuncu_sayisi' => '5', 'ozet' => 'Deneme özeti', 'etiketler' => 'a, b, a',
];

girisYap();
$oncekiSayi = count(veriOku('kampanyalar.json'));

$c = kampanyaGonder($ornekKampanya);
$id1 = adrestenId($c['konum']);
kontrol($c['kod'] === 302 && strpos($c['konum'], 'kampanya.php?id=') === 0, 'Geçerli kampanya eklendi, detay sayfasına yönlendirildi (PRG)');
$kayit = idIleBulTest(veriOku('kampanyalar.json'), $id1);
kontrol($kayit !== null && $kayit['oyuncu_sayisi'] === 5 && $kayit['etiketler'] === ['a', 'b'], 'JSON\'a doğru yazıldı (oyuncu sayısı int, tekrar eden etiket atıldı)');
kontrol(strpos(istek('GET', 'kampanya.php?id=' . $id1)['govde'], 'kampanyası deftere eklendi') !== false, 'Başarı mesajı gösterildi');

$c = kampanyaGonder($ornekKampanya);
$id2 = adrestenId($c['konum']);
$liste = veriOku('kampanyalar.json');
kontrol(count($liste) === $oncekiSayi + 2 && $id1 !== $id2, 'Aynı adlı ikinci kampanya ayrı id ile eklendi');

$c = istek('GET', 'kampanyalar.php');
kontrol(substr_count($c['govde'], '>Test Kampanyası</a>') === 2, 'Listede iki kayıt da görünüyor');

$c = kampanyaGonder(['ad' => 'Test Kampanyası (düzenlendi)', 'oyuncu_sayisi' => '3'] + $ornekKampanya, $id1);
$liste = veriOku('kampanyalar.json');
$k1 = idIleBulTest($liste, $id1);
$k2 = idIleBulTest($liste, $id2);
kontrol($c['konum'] === 'kampanya.php?id=' . $id1, 'Güncelleme sonrası aynı kaydın sayfasına dönüldü');
kontrol(count($liste) === $oncekiSayi + 2, 'Güncellemede kopya kayıt oluşmadı');
kontrol($k1['ad'] === 'Test Kampanyası (düzenlendi)' && $k1['oyuncu_sayisi'] === 3, 'Doğru kayıt (id ile) güncellendi');
kontrol($k2['ad'] === 'Test Kampanyası' && $k2['oyuncu_sayisi'] === 5, 'Aynı adlı diğer kayıt değişmedi');
kontrol($k1['olusturma_tarihi'] === idIleBulTest(veriOku('kampanyalar.json'), $id1)['olusturma_tarihi'] && isset($k1['olusturma_tarihi']), 'Oluşturma tarihi korundu');

$c = istek('GET', 'kampanya_sil.php?id=' . $id2);
kontrol(strpos($c['govde'], 'Kampanya silinsin mi?') !== false && count(veriOku('kampanyalar.json')) === $oncekiSayi + 2, 'Silme bağlantısı (GET) yalnızca onay sayfası gösteriyor, silmiyor');

$c = istek('POST', 'kampanya_sil.php?id=' . $id2, ['csrf' => 'sahte']);
kontrol(count(veriOku('kampanyalar.json')) === $oncekiSayi + 2, 'CSRF anahtarı olmadan silme reddedildi');

$c = istek('POST', 'kampanya_sil.php?id=' . $id2, ['csrf' => csrfAl('kampanyalar.php')]);
$liste = veriOku('kampanyalar.json');
kontrol($c['konum'] === 'kampanyalar.php' && idIleBulTest($liste, $id2) === null, 'Onaylı POST ile kayıt silindi');
kontrol(count($liste) === $oncekiSayi + 1 && idIleBulTest($liste, $id1) !== null, 'Silmede diğer kayıtlar korundu');

// Olmayan / hatalı id
$once = veriOku('kampanyalar.json');
$c = istek('GET', 'kampanya_form.php?id=ffffffffffffffff');
kontrol($c['kod'] === 302 && $c['konum'] === 'kampanyalar.php', 'Olmayan id ile düzenleme -> listeye dönüldü');
kontrol(strpos(istek('GET', 'kampanyalar.php')['govde'], 'bulunamadı') !== false, 'Olmayan id için anlaşılır hata mesajı gösterildi');
kampanyaGonder($ornekKampanya, 'ffffffffffffffff');
istek('POST', 'kampanya_sil.php?id=ffffffffffffffff', ['csrf' => csrfAl('kampanyalar.php')]);
istek('GET', 'kampanya.php?id=../../etc/passwd');
kontrol(veriOku('kampanyalar.json') === $once, 'Olmayan/hatalı id ile güncelleme ve silme veriyi değiştirmedi');

// Giriş yapmadan veri değiştirme
$csrf = csrfAl('kampanyalar.php');
istek('POST', 'cikis.php', ['csrf' => $csrf]);
$c = istek('POST', 'kampanya_sil.php?id=' . $id1, ['csrf' => $csrf]);
kontrol($c['konum'] === 'index.php' && idIleBulTest(veriOku('kampanyalar.json'), $id1) !== null, 'Giriş yapmadan silme işlemi reddedildi');
$c = istek('POST', 'kampanya_form.php', $ornekKampanya + ['csrf' => $csrf]);
kontrol($c['konum'] === 'index.php' && count(veriOku('kampanyalar.json')) === count($once), 'Giriş yapmadan ekleme işlemi reddedildi');
girisYap();

// ---------- 3. Doğrulama ve mesajlar ----------
bolum('3. Doğrulama, hata mesajları, bozuk JSON, kalıcılık');

$once = veriOku('kampanyalar.json');

$c = kampanyaGonder(['ad' => '', 'dunya' => '', 'sistem' => '', 'oyuncu_sayisi' => ''] + $ornekKampanya);
kontrol($c['kod'] === 200 && strpos($c['govde'], 'Kampanya adı boş bırakılamaz') !== false
    && strpos($c['govde'], 'Dünya boş bırakılamaz') !== false
    && strpos($c['govde'], 'Oyuncu sayısı boş bırakılamaz') !== false, 'Boş alanlar -> her alan için ayrı mesaj');

$c = kampanyaGonder(['ad' => '   '] + $ornekKampanya);
kontrol(strpos($c['govde'], 'Kampanya adı boş bırakılamaz') !== false, 'Yalnızca boşluktan oluşan ad reddedildi');

$c = kampanyaGonder(['oyuncu_sayisi' => '-3'] + $ornekKampanya);
kontrol(strpos($c['govde'], 'Oyuncu sayısı 1 ile 12 arasında bir tam sayı olmalı') !== false, 'Negatif oyuncu sayısı reddedildi');

$c = kampanyaGonder(['oyuncu_sayisi' => 'dört'] + $ornekKampanya);
kontrol(strpos($c['govde'], 'tam sayı olmalı (girilen: &quot;dört&quot;)') !== false, 'Sayı yerine metin reddedildi (girilen değer mesajda)');

$c = kampanyaGonder(['oyuncu_sayisi' => '3.5'] + $ornekKampanya);
kontrol(strpos($c['govde'], 'tam sayı olmalı') !== false, 'Ondalıklı sayı reddedildi');

$c = kampanyaGonder(['durum' => 'Silindi'] + $ornekKampanya);
kontrol(strpos($c['govde'], 'Durum için listeden geçerli bir değer seçin') !== false, 'İzin verilmeyen durum değeri reddedildi');

$c = kampanyaGonder(['ad' => str_repeat('ş', 81)] + $ornekKampanya);
kontrol(strpos($c['govde'], 'en fazla 80 karakter olabilir (şu an 81 karakter)') !== false, 'Çok uzun ad reddedildi (Türkçe harfler doğru sayıldı)');

$c = kampanyaGonder(['ad' => ['dizi', 'gönderildi']] + $ornekKampanya);
kontrol($c['kod'] === 200 && strpos($c['govde'], 'Kampanya adı boş bırakılamaz') !== false, 'Metin yerine dizi gönderilince hata vermeden reddedildi');

$c = kampanyaGonder(['ad' => 'Geçersiz örnek', 'oyuncu_sayisi' => 'x'] + $ornekKampanya);
kontrol(strpos($c['govde'], 'value="Geçersiz örnek"') !== false, 'Hatalı formda kullanıcının yazdıkları korunuyor');

kontrol(veriOku('kampanyalar.json') === $once, 'Hatalı formların hiçbiri JSON\'a yazılmadı');

$c = kampanyaGonder(['ad' => '<script>alert(1)</script>'] + $ornekKampanya);
$xssId = adrestenId($c['konum']);
$c = istek('GET', 'kampanya.php?id=' . $xssId);
kontrol(strpos($c['govde'], '<script>alert(1)</script>') === false && strpos($c['govde'], '&lt;script&gt;') !== false, 'HTML içeren ad htmlspecialchars ile zararsız yazıldı');
istek('POST', 'kampanya_sil.php?id=' . $xssId, ['csrf' => csrfAl('kampanyalar.php')]);

// Bozuk JSON: veri ezilmemeli
$bozukIcerik = '[{"id": "abc", "ad": "yarım kal';
file_put_contents($calismaKlasoru . '/kampanyalar.json', $bozukIcerik);
$c = istek('GET', 'kampanyalar.php');
kontrol($c['kod'] === 500 && strpos($c['govde'], 'JSON bozuk') !== false, 'Bozuk JSON -> anlaşılır hata sayfası');
kampanyaGonder($ornekKampanya);
istek('POST', 'kampanya_sil.php?id=' . $id1, ['csrf' => csrfAl('index.php')]);
kontrol(file_get_contents($calismaKlasoru . '/kampanyalar.json') === $bozukIcerik, 'Bozuk JSON varken ekleme/silme dosyayı ezmedi');
file_put_contents($calismaKlasoru . '/kampanyalar.json', json_encode($once, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

file_put_contents($calismaKlasoru . '/kampanyalar.json', '{"id": "tek nesne"}');
$c = istek('GET', 'kampanyalar.php');
kontrol($c['kod'] === 500, 'Liste yerine tek nesne içeren JSON da reddedildi');
file_put_contents($calismaKlasoru . '/kampanyalar.json', json_encode($once, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));

// Kalıcılık: sunucuyu kapatıp açınca veri durmalı
sunucuyuDurdur();
sunucuyuBaslat();
$cerez = '';
girisYap();
$c = istek('GET', 'kampanya.php?id=' . $id1);
kontrol($c['kod'] === 200 && strpos($c['govde'], 'Test Kampanyası (düzenlendi)') !== false, 'Sunucu yeniden başlatılınca veri kalıcı');
kontrol(glob($calismaKlasoru . '/*.tmp') === [], 'Geride geçici (.tmp) dosya kalmadı');

// ---------- 4. NPC ve seans notları ----------
bolum('4. NPC / karakter ve seans notları');

$kId = 'c1a0e5f2b7d94a31';   // örnek veri: "Kül Tacının Laneti"
$npcOnce = veriOku('npc_ve_karakterler.json');

function npcGonder(array $alanlar, string $sorgu): array
{
    $yol = 'npc_form.php?' . $sorgu;
    return istek('POST', $yol, $alanlar + ['csrf' => csrfAl($yol)]);
}

$ornekNpc = ['ad' => 'Test Büyücüsü', 'tur' => 'NPC', 'aciklama' => 'Deneme', 'onem' => '4'];

$c = npcGonder($ornekNpc, 'kampanya_id=' . $kId);
$npcListe = veriOku('npc_ve_karakterler.json');
$yeniNpc = end($npcListe);
kontrol($c['konum'] === 'kampanya.php?id=' . $kId . '#npcler' && count($npcListe) === count($npcOnce) + 1, 'NPC eklendi, kampanya sayfasına dönüldü');
kontrol($yeniNpc['kampanya_id'] === $kId && $yeniNpc['onem'] === 4, 'NPC doğru kampanyaya bağlandı, önem int');
kontrol(strpos(istek('GET', 'kampanya.php?id=' . $kId)['govde'], 'Test Büyücüsü') !== false, 'NPC kampanya sayfasında listelendi');

$c = npcGonder(['onem' => '6'] + $ornekNpc, 'kampanya_id=' . $kId);
kontrol(strpos($c['govde'], 'Önem 1 ile 5 arasında bir tam sayı olmalı') !== false, 'Önem 6 reddedildi');
$c = npcGonder(['onem' => '0'] + $ornekNpc, 'kampanya_id=' . $kId);
kontrol(strpos($c['govde'], 'Önem 1 ile 5 arasında') !== false, 'Önem 0 reddedildi');
$c = npcGonder(['tur' => 'Ejderha'] + $ornekNpc, 'kampanya_id=' . $kId);
kontrol(strpos($c['govde'], 'Tür için listeden geçerli bir değer seçin: NPC, Oyuncu, Canavar') !== false, 'İzin verilmeyen tür reddedildi');
$c = npcGonder($ornekNpc, 'kampanya_id=ffffffffffffffff');
kontrol($c['konum'] === 'kampanyalar.php', 'Olmayan kampanyaya NPC eklenemedi');
kontrol(count(veriOku('npc_ve_karakterler.json')) === count($npcOnce) + 1, 'Hatalı NPC formları JSON\'a yazılmadı');

// Güncelleme: kampanya_id formdan değiştirilemez
$c = npcGonder(['ad' => 'Test Büyücüsü II', 'kampanya_id' => '9d2c7a5e3b1f8046'] + $ornekNpc, 'id=' . $yeniNpc['id']);
$npcListe = veriOku('npc_ve_karakterler.json');
$guncel = idIleBulTest($npcListe, $yeniNpc['id']);
kontrol($guncel['ad'] === 'Test Büyücüsü II' && $guncel['kampanya_id'] === $kId && count($npcListe) === count($npcOnce) + 1, 'NPC güncellendi, kopya oluşmadı, kampanyası değişmedi');

$c = istek('POST', 'npc_sil.php?id=' . $yeniNpc['id'], ['csrf' => csrfAl('kampanyalar.php')]);
kontrol(veriOku('npc_ve_karakterler.json') === $npcOnce, 'NPC silindi, diğer NPC\'ler aynen korundu');

// Seans notları
$seansOnce = veriOku('seans_notlari.json');
function seansGonder(array $alanlar, string $sorgu): array
{
    $yol = 'seans_form.php?' . $sorgu;
    return istek('POST', $yol, $alanlar + ['csrf' => csrfAl($yol)]);
}
$c = seansGonder(['tarih' => '2026-02-30', 'baslik' => 'X', 'not' => ''], 'kampanya_id=' . $kId);
kontrol(strpos($c['govde'], 'Seans tarihi geçerli bir tarih olmalı') !== false
    && strpos($c['govde'], 'Başlık en az 2 karakter') !== false
    && strpos($c['govde'], 'Not boş bırakılamaz') !== false, 'Geçersiz tarih (30 Şubat), kısa başlık, boş not reddedildi');
$c = seansGonder(['tarih' => '2026-12-01', 'baslik' => 'Test Seansı', 'not' => "Satır 1\nSatır 2"], 'kampanya_id=' . $kId);
$seansListe = veriOku('seans_notlari.json');
$yeniSeans = end($seansListe);
kontrol(count($seansListe) === count($seansOnce) + 1 && $yeniSeans['kampanya_id'] === $kId, 'Seans notu eklendi');
seansGonder(['tarih' => '2026-12-02', 'baslik' => 'Test Seansı (düzeltildi)', 'not' => 'x'], 'id=' . $yeniSeans['id']);
$seansListe = veriOku('seans_notlari.json');
kontrol(count($seansListe) === count($seansOnce) + 1 && idIleBulTest($seansListe, $yeniSeans['id'])['tarih'] === '2026-12-02', 'Seans notu güncellendi, kopya oluşmadı');
istek('POST', 'seans_sil.php?id=' . $yeniSeans['id'], ['csrf' => csrfAl('kampanyalar.php')]);
kontrol(veriOku('seans_notlari.json') === $seansOnce, 'Seans notu silindi, diğerleri korundu');

// Kampanya silinince bağlı kayıtlar da silinmeli, başka kampanyanınkiler kalmalı
$silinecek = '9d2c7a5e3b1f8046';   // örnek veri: "Ejderhanın Borcu" (2 NPC, 2 not)
$c = istek('GET', 'kampanya_sil.php?id=' . $silinecek);
kontrol(strpos($c['govde'], '2 NPC / karakter') !== false && strpos($c['govde'], '2 seans notu') !== false, 'Kampanya silme onayında bağlı kayıt sayıları yazıyor');
istek('POST', 'kampanya_sil.php?id=' . $silinecek, ['csrf' => csrfAl('kampanyalar.php')]);
$kalanNpc = veriOku('npc_ve_karakterler.json');
kontrol(count(array_filter($kalanNpc, function ($n) use ($silinecek) { return $n['kampanya_id'] === $silinecek; })) === 0
    && count($kalanNpc) === count($npcOnce) - 2, 'Kampanyanın NPC\'leri silindi, diğer kampanyalarınkiler korundu');
kontrol(count(veriOku('seans_notlari.json')) === count($seansOnce) - 2, 'Kampanyanın seans notları silindi, diğerleri korundu');

// Giriş yapmadan NPC silme
$csrf = csrfAl('kampanyalar.php');
istek('POST', 'cikis.php', ['csrf' => $csrf]);
istek('POST', 'npc_sil.php?id=5a1e9c3d7b2f4860', ['csrf' => $csrf]);
kontrol(idIleBulTest(veriOku('npc_ve_karakterler.json'), '5a1e9c3d7b2f4860') !== null, 'Giriş yapmadan NPC silinemedi');
girisYap();

// ---------- 5. Arama, filtre, sıralama ----------
bolum('5. Arama, filtre, sıralama, boş liste mesajları');

// Kart başlıklarını sayfadaki sırasıyla döndürür
function kartBasliklari(string $html): array
{
    preg_match_all('#<h2><a href="kampanya\.php\?id=[a-f0-9]+">([^<]+)</a></h2>#', $html, $m);
    return array_map('html_entity_decode', $m[1]);
}

$c = istek('GET', 'kampanyalar.php?q=' . urlencode('KÜL'));
kontrol(kartBasliklari($c['govde']) === ['Kül Tacının Laneti'], 'Arama büyük/küçük harf duyarsız ("KÜL" -> "Kül Tacının Laneti")');
$c = istek('GET', 'kampanyalar.php?q=' . urlencode('ŞEHİR'));
kontrol(kartBasliklari($c['govde']) === ['Sisli Liman Entrikaları'], 'Etiketlerde de aranıyor, Türkçe İ/Ş doğru ("ŞEHİR" -> şehir etiketi)');
$c = istek('GET', 'kampanyalar.php?durum=' . urlencode('Tamamlandı'));
kontrol(kartBasliklari($c['govde']) === ['Yedi Fener Yolu'], 'Durum filtresi çalışıyor');
$c = istek('GET', 'kampanyalar.php?q=' . urlencode('ejderhasız-kelime'));
kontrol(strpos($c['govde'], 'Uygun kayıt bulunamadı') !== false && kartBasliklari($c['govde']) === [], 'Sonuç yoksa "Uygun kayıt bulunamadı"');
$c = istek('GET', 'kampanyalar.php?durum=Bilinmeyen&sirala=hack');
kontrol($c['kod'] === 200 && count(kartBasliklari($c['govde'])) === count(veriOku('kampanyalar.json')), 'Geçersiz filtre/sıralama değeri yok sayıldı');

$c = istek('GET', 'kampanyalar.php?sirala=ad');
$basliklar = kartBasliklari($c['govde']);
$beklenen = $basliklar;
usort($beklenen, function ($a, $b) {
    $anahtar = function ($s) { return strtr(mb_strtolower(strtr($s, ['I' => 'ı', 'İ' => 'i'])), ['ç' => 'c~', 'ğ' => 'g~', 'ı' => 'h~', 'ö' => 'o~', 'ş' => 's~', 'ü' => 'u~']); };
    return strcmp($anahtar($a), $anahtar($b));
});
kontrol($basliklar === $beklenen && count($basliklar) > 1, 'Ada göre sıralama (A-Z): ' . implode(' | ', $basliklar));
$c = istek('GET', 'kampanyalar.php?sirala=oyuncu');
$oyuncular = array_map(function ($b) { return (int) $b; }, (preg_match_all('#⚔ (\d+) oyuncu#', $c['govde'], $m) ? $m[1] : []));
$sirali = $oyuncular;
rsort($sirali);
kontrol($oyuncular === $sirali, 'Oyuncu sayısına göre sıralama (çoktan aza)');

// NPC tür filtresi
$c = istek('GET', 'kampanya.php?id=' . $kId . '&tur=Canavar');
// Yalnızca NPC kartlarındaki başlıklara bak (inisiyatif aracındaki "hızlı ekle" düğmeleri tüm adları içerir)
preg_match_all('#<h3>([^<]+)</h3>#', explode('id="seanslar"', $c['govde'])[0], $m);
kontrol($m[1] === ['Kül Kral Vardrun'], 'NPC tür filtresi çalışıyor (yalnızca Canavar türü listelendi)');
$c = istek('GET', 'kampanya.php?id=4e8f2a6c0d1b9375');
kontrol(strpos($c['govde'], 'Henüz kayıt eklenmedi') !== false, 'NPC\'si olmayan kampanyada "Henüz kayıt eklenmedi"');
$c = istek('GET', 'kampanya.php?id=7b3d9e1c4f8a2065&tur=Canavar');
kontrol(strpos($c['govde'], 'Uygun kayıt bulunamadı') !== false, 'NPC filtresinde sonuç yoksa "Uygun kayıt bulunamadı"');

// Boş liste
$kampanyaYedek = file_get_contents($calismaKlasoru . '/kampanyalar.json');
file_put_contents($calismaKlasoru . '/kampanyalar.json', '[]');
$c = istek('GET', 'kampanyalar.php');
kontrol(strpos($c['govde'], 'Henüz kayıt eklenmedi') !== false, 'Kampanya yokken "Henüz kayıt eklenmedi"');
file_put_contents($calismaKlasoru . '/kampanyalar.json', $kampanyaYedek);

// ---------- Son kontrol ----------
bolum('Sunucu günlüğü');
$gunluk = (string) @file_get_contents($calismaKlasoru . '/sunucu.log');
kontrol(!preg_match('/PHP (Warning|Notice|Fatal|Deprecated|Parse)/', $gunluk), 'Testler boyunca hiçbir PHP uyarısı/hatası oluşmadı');

// ===================================================================
sunucuyuDurdur();
echo "\nSonuç: $basarili başarılı, $basarisiz başarısız.\n";
exit($basarisiz > 0 ? 1 : 0);
