<?php
// =====================================================================
// olustur.php - GitHub Pages icin statik surum uretir (Pages PHP calistirmaz).
// Kullanim: php statik/olustur.php _site
// Yalnizca oyunlar.json okunur; kullanici, skor ve yorum dosyalari KOPYALANMAZ.
// =====================================================================
require __DIR__ . '/../includes/ayarlar.php';
require __DIR__ . '/../includes/yardimci.php';
require __DIR__ . '/../includes/veri.php';

$kok = dirname(__DIR__);
$hedef = $argv[1] ?? "$kok/_site";
$oyunlar = okuJson("$kok/data/oyunlar.json");

foreach (['', '/assets', '/assets/css', '/assets/js', '/assets/js/oyunlar'] as $k) {
    is_dir($hedef . $k) || mkdir($hedef . $k, 0777, true);
}
foreach (['assets/css/*.css', 'assets/js/*.js', 'assets/js/oyunlar/*.js'] as $desen) {
    foreach (glob("$kok/$desen") as $dosya) {
        copy($dosya, $hedef . substr($dosya, strlen($kok)));
    }
}
copy(__DIR__ . '/liste.js', "$hedef/assets/js/liste.js");

function sayfa(string $baslik, string $icerik): string
{
    $b = e($baslik);
    return <<<HTML
<!DOCTYPE html>
<html lang="tr" data-tema="acik">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>$b · Sıkıntı Yok</title>
    <script>try { var t = localStorage.getItem('sy_tema'); if (t === 'acik' || t === 'koyu') document.documentElement.setAttribute('data-tema', t); } catch (h) {}</script>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;800&family=Nunito:wght@400;600;800&display=swap">
    <link rel="stylesheet" href="assets/css/stil.css">
    <script src="assets/js/uygulama.js" defer></script>
</head>
<body>
<header class="ust-serit">
    <a class="marka" href="index.html">🎈 Sıkıntı Yok</a>
    <nav class="menu" aria-label="Ana menü">
        <a href="index.html">Oyunlar</a>
        <button type="button" class="ikon-dugme" data-tema-degistir title="Temayı değiştir">🌓</button>
    </nav>
</header>
<main class="icerik">
$icerik
</main>
<footer class="alt-serit">Sıkıntı Yok · 🎈 canı sıkılanlar için yapıldı</footer>
</body>
</html>

HTML;
}

// ---------- Ana sayfa ----------
$secenekler = '';
foreach (KATEGORILER as $k) {
    $secenekler .= '<option>' . e($k) . '</option>';
}
$kartlar = '';
foreach ($oyunlar as $sira => $o) {
    $kartlar .= '<article class="kart" style="--renk: ' . e($o['renk']) . '" data-oyun="' . e($o['id']) . '" data-sira="' . $sira . '"'
        . ' data-ad="' . e($o['ad']) . '" data-kategori="' . e($o['kategori']) . '">'
        . '<button type="button" class="favori" data-favori="' . e($o['id']) . '" aria-pressed="false" title="Favorilere ekle">♡</button>'
        . '<a href="oyun-' . e($o['id']) . '.html"><span class="kart-emoji">' . e($o['emoji']) . '</span>'
        . '<h2>' . e($o['ad']) . '</h2><p>' . e($o['aciklama']) . '</p>'
        . '<span class="kart-alt"><span class="rozet">' . e($o['kategori']) . '</span></span></a></article>' . "\n";
}
$adet = count($oyunlar);
file_put_contents("$hedef/index.html", sayfa('Ana Sayfa', <<<HTML
<section class="kahraman">
    <h1>Canın mı sıkıldı?</h1>
    <p>$adet küçük oyun. İndirme yok, bekleme yok.</p>
    <button type="button" class="dugme dugme-ana dugme-buyuk" data-rastgele-oyun>🎲 Bana bir oyun seç</button>
</section>
<form class="filtre" data-statik-filtre>
    <input type="search" name="q" placeholder="Oyun ara…" aria-label="Oyun ara">
    <select name="kategori" aria-label="Kategori"><option value="">Tüm kategoriler</option>$secenekler</select>
    <select name="sirala" aria-label="Sıralama"><option value="onerilen">Önerilen sıra</option><option value="ad">Ada göre (A–Z)</option></select>
    <button type="reset" class="dugme">Temizle</button>
</form>
<p class="bos-durum" data-bos hidden>Uygun oyun bulunamadı. Aramayı veya kategoriyi değiştirin.</p>
<div class="kartlar">
$kartlar</div>
<script src="assets/js/liste.js" defer></script>
HTML));

// ---------- Oyun sayfalari ----------
foreach ($oyunlar as $o) {
    $ad = e($o['ad']);
    $aciklama = e($o['aciklama']);
    $nasil = e($o['nasil']);
    $emoji = e($o['emoji']);
    $renk = e($o['renk']);
    $motor = e($o['motor']);
    $id = e($o['id']);
    file_put_contents("$hedef/oyun-{$o['id']}.html", sayfa($o['ad'], <<<HTML
<div class="oyun-baslik">
    <span class="kart-emoji">$emoji</span>
    <div><h1>$ad</h1><p class="soluk">$aciklama</p></div>
</div>
<section class="oyun-kutu panel" id="oyun" style="--renk: $renk" data-oyun-id="$id" data-motor="$motor" data-csrf="" data-rekor="0" data-statik="1">
    <div class="hud">
        <span>Puan <strong data-puan>0</strong></span>
        <span data-bilgi></span>
        <span>Rekorun <strong data-rekor-yazi>0</strong></span>
        <button type="button" class="ikon-dugme" data-ses title="Sesi aç/kapat">🔊</button>
    </div>
    <div class="sahne" data-sahne></div>
    <noscript><p>Oyunlar için JavaScript açık olmalı.</p></noscript>
</section>
<script src="assets/js/cerceve.js" defer></script>
<script src="assets/js/oyunlar/$motor.js" defer></script>
<p class="nasil"><strong>Nasıl oynanır?</strong> $nasil</p>
HTML));
}
echo "$adet oyun -> $hedef\n";
