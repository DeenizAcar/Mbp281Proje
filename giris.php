<?php
// giris.php - Uye girisi
require __DIR__ . '/includes/baslat.php';

if (girisYapildiMi()) {
    yonlendir('index.php');
}

$hatalar = [];
$kullaniciAdi = '';
if (postMu()) {
    csrfKontrol('giris.php');
    $kullaniciAdi = alanDegeri($_POST, 'kullanici_adi');
    // Parola trim edilmez: bosluk da parolanin parcasi olabilir
    $parola = is_string($_POST['parola'] ?? null) ? $_POST['parola'] : '';

    if ($kullaniciAdi === '') {
        $hatalar[] = 'Kullanıcı adı boş bırakılamaz.';
    }
    if ($parola === '') {
        $hatalar[] = 'Parola boş bırakılamaz.';
    }
    if (!$hatalar) {
        $kullanici = kullaniciDogrula($kullaniciAdi, $parola);
        if ($kullanici === null) {
            $hatalar[] = 'Kullanıcı adı veya parola hatalı. Lütfen kontrol edip tekrar deneyin.';
        } else {
            girisYap($kullanici);
            mesajEkle('basari', 'Hoş geldin, ' . $kullanici['kullanici_adi'] . '!');
            yonlendir('index.php');
        }
    }
}

$sayfaBasligi = 'Giriş';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1>Giriş yap</h1>
    <?php if ($hatalar): ?>
        <div class="mesaj mesaj-hata" role="alert"><?php foreach ($hatalar as $h): ?><div><?= e($h) ?></div><?php endforeach; ?></div>
    <?php endif; ?>
    <form method="post" action="giris.php" class="form">
        <?= csrfAlani() ?>
        <label class="alan"><span>Kullanıcı adı</span>
            <input type="text" name="kullanici_adi" value="<?= e($kullaniciAdi) ?>" required autocomplete="username" autofocus></label>
        <label class="alan"><span>Parola</span>
            <input type="password" name="parola" required autocomplete="current-password"></label>
        <button type="submit" class="dugme dugme-ana">Giriş</button>
    </form>
    <p class="soluk">Hesabın yok mu? <a href="kayit.php">Üye ol</a></p>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
