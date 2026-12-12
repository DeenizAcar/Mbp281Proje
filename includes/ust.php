<?php
// ust.php - Ortak ust kisim. Sayfa once $sayfaBasligi tanimlar.
$mesajlar = mesajlariAl();
?>
<!DOCTYPE html>
<html lang="tr" data-tema="acik">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title><?= e($sayfaBasligi ?? 'Ana Sayfa') ?> · Sıkıntı Yok</title>
    <script>
        // Tema, sayfa cizilmeden once uygulanir
        try {
            var t = localStorage.getItem('sy_tema');
            if (t === 'acik' || t === 'koyu') document.documentElement.setAttribute('data-tema', t);
        } catch (h) {}
    </script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Baloo+2:wght@600;800&family=Nunito:wght@400;600;800&display=swap">
    <link rel="stylesheet" href="assets/css/stil.css">
    <script src="assets/js/uygulama.js" defer></script>
</head>
<body>
<header class="ust-serit">
    <a class="marka" href="index.php">🎈 Sıkıntı Yok</a>
    <nav class="menu" aria-label="Ana menü">
        <a href="index.php">Oyunlar</a>
        <?php if (yoneticiMi()): ?><a href="oyun_form.php">+ Oyun ekle</a><?php endif; ?>
        <button type="button" class="ikon-dugme" data-tema-degistir title="Temayı değiştir">🌓</button>
        <?php if (girisYapildiMi()): ?>
            <a href="profil.php">👤 <?= e($_SESSION['kullanici_adi']) ?></a>
            <form method="post" action="cikis.php" data-onay="Programdan çıkmak istiyor musunuz?" data-onay-evet="Çık">
                <?= csrfAlani() ?>
                <button type="submit" class="dugme dugme-kucuk">Çıkış</button>
            </form>
        <?php else: ?>
            <a href="giris.php">Giriş</a>
            <a class="dugme dugme-kucuk dugme-ana" href="kayit.php">Üye ol</a>
        <?php endif; ?>
    </nav>
</header>
<main class="icerik">
    <?php foreach ($mesajlar as $mesaj): ?>
        <div class="mesaj mesaj-<?= e($mesaj['tur']) ?>" role="<?= $mesaj['tur'] === 'hata' ? 'alert' : 'status' ?>">
            <?= e($mesaj['metin']) ?>
        </div>
    <?php endforeach; ?>
