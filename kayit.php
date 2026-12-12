<?php
// kayit.php - Yeni uye (rol: oyuncu)
require __DIR__ . '/includes/baslat.php';

if (girisYapildiMi()) {
    yonlendir('index.php');
}

$hatalar = [];
$ad = '';
if (postMu()) {
    csrfKontrol('kayit.php');
    $ad = alanDegeri($_POST, 'kullanici_adi');
    $parola = is_string($_POST['parola'] ?? null) ? $_POST['parola'] : '';
    $tekrar = is_string($_POST['tekrar'] ?? null) ? $_POST['tekrar'] : '';
    $hatalar = uyeDogrula($ad, $parola, $tekrar);
    if (!$hatalar) {
        $kullanici = ['kullanici_adi' => $ad, 'rol' => 'oyuncu', 'parola_hash' => password_hash($parola, PASSWORD_DEFAULT)];
        $kullanici['id'] = kayitEkle(KULLANICI_DOSYASI, $kullanici);
        girisYap($kullanici);
        mesajEkle('basari', 'Üyelik tamam. Hoş geldin, ' . $ad . '!');
        yonlendir('index.php');
    }
}

$sayfaBasligi = 'Üye ol';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1>Üye ol</h1>
    <?= hataOzeti($hatalar) ?>
    <form method="post" action="kayit.php" class="form" data-degisiklik-izle novalidate>
        <?= csrfAlani() ?>
        <label class="alan<?= hataSinifi($hatalar, 'kullanici_adi') ?>"><span>Kullanıcı adı</span>
            <input type="text" name="kullanici_adi" value="<?= e($ad) ?>" autocomplete="username"><?= alanHatasi($hatalar, 'kullanici_adi') ?></label>
        <label class="alan<?= hataSinifi($hatalar, 'parola') ?>"><span>Parola (en az 6)</span>
            <input type="password" name="parola" autocomplete="new-password"><?= alanHatasi($hatalar, 'parola') ?></label>
        <label class="alan<?= hataSinifi($hatalar, 'tekrar') ?>"><span>Parola tekrar</span>
            <input type="password" name="tekrar" autocomplete="new-password"><?= alanHatasi($hatalar, 'tekrar') ?></label>
        <div class="dugme-grubu">
            <button type="submit" class="dugme dugme-ana">Üye ol</button>
            <a class="dugme" href="index.php" data-vazgec>Vazgeç</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
