<?php
// =====================================================================
// ust.php — Her sayfanın ortak üst kısmı: <head>, menü ve mesaj kutuları.
// Sayfa bu dosyayı çağırmadan önce $sayfaBasligi değişkenini tanımlar.
// =====================================================================
$mesajlar = mesajlariAl();
?>
<!DOCTYPE html>
<html lang="tr" data-tema="koyu">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sayfaBasligi ?? 'Kampanya Defteri') ?> · Kampanya Defteri</title>
    <script>
        // Tema tercihi, sayfa çizilmeden ÖNCE localStorage'dan okunur; böylece ekran bir an yanlış renkte görünmez.
        try {
            var kayitliTema = localStorage.getItem('kd_tema');
            if (kayitliTema === 'acik' || kayitliTema === 'koyu') {
                document.documentElement.setAttribute('data-tema', kayitliTema);
            }
        } catch (hata) { /* localStorage kapalıysa varsayılan tema kalır */ }
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Cinzel:wght@500;700&family=EB+Garamond:ital,wght@0,400;0,600;1,400&display=swap">
    <link rel="stylesheet" href="assets/css/stil.css">
    <script src="assets/js/uygulama.js" defer></script>
</head>
<body>
<header class="ust-serit">
    <a class="marka" href="<?= girisYapildiMi() ? 'kampanyalar.php' : 'index.php' ?>">
        <svg class="marka-isaret" viewBox="0 0 40 40" aria-hidden="true">
            <circle cx="20" cy="20" r="17" fill="none" stroke="currentColor" stroke-width="1.5"/>
            <path d="M20 5 L24 16 L35 20 L24 24 L20 35 L16 24 L5 20 L16 16 Z" fill="currentColor" opacity=".85"/>
            <circle cx="20" cy="20" r="3" fill="var(--zemin)"/>
        </svg>
        <span>Kampanya Defteri</span>
    </a>

    <nav class="menu" aria-label="Ana menü">
        <?php if (girisYapildiMi()): ?>
            <a href="kampanyalar.php">Kampanyalar</a>
            <a href="kampanya_form.php">+ Yeni Kampanya</a>
        <?php endif; ?>
        <button type="button" class="tema-dugmesi" data-tema-degistir title="Temayı değiştir">
            <span class="tema-koyu-yazi">☾ Koyu</span><span class="tema-acik-yazi">☀ Açık</span>
        </button>
        <?php if (girisYapildiMi()): ?>
            <form method="post" action="cikis.php" class="cikis-formu" data-onay="Oturumu kapatıp çıkmak istiyor musunuz?">
                <?= csrfAlani() ?>
                <button type="submit" class="baglanti-dugme" title="Çıkış yap">
                    <?= e($_SESSION['kullanici_adi']) ?> · Çıkış
                </button>
            </form>
        <?php endif; ?>
    </nav>
</header>

<main class="icerik">
    <?php foreach ($mesajlar as $mesaj): ?>
        <div class="mesaj mesaj-<?= e($mesaj['tur']) ?>" role="<?= $mesaj['tur'] === 'hata' ? 'alert' : 'status' ?>">
            <?= e($mesaj['metin']) ?>
        </div>
    <?php endforeach; ?>
