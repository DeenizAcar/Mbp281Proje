<?php
// =====================================================================
// index.php — Giriş sayfası.
// GET: giriş formunu gösterir.  POST: kullanıcı adı + parolayı kontrol eder,
// doğruysa oturumu açıp kampanya listesine yönlendirir.
// =====================================================================
require __DIR__ . '/includes/baslat.php';

// Zaten giriş yapılmışsa formu tekrar göstermeye gerek yok
if (girisYapildiMi()) {
    yonlendir('kampanyalar.php');
}

$hatalar = [];
$kullaniciAdi = '';

if (postMu()) {
    csrfKontrol('index.php');

    $kullaniciAdi = alanDegeri($_POST, 'kullanici_adi');
    // Parola trim edilmeden alınır: boşluk da parolanın parçası olabilir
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
            // Hangisinin yanlış olduğunu söylemiyoruz: saldırgana kullanıcı adının var olup olmadığını belli etmemek için
            $hatalar[] = 'Kullanıcı adı veya parola hatalı. Lütfen kontrol edip tekrar deneyin.';
        } else {
            girisYap($kullanici);
            mesajEkle('basari', 'Hoş geldin, ' . $kullanici['kullanici_adi'] . '. Defter açıldı.');
            yonlendir('kampanyalar.php');
        }
    }
}

$sayfaBasligi = 'Giriş';
require __DIR__ . '/includes/ust.php';
?>
<section class="giris-kutusu panel">
    <div class="giris-baslik">
        <p class="ust-yazi">Zindan Efendisinin</p>
        <h1>Kampanya Defteri</h1>
        <p class="soluk">Kampanyalar, karakterler ve seans notları — hepsi tek ciltte.</p>
    </div>

    <?php if ($hatalar): ?>
        <div class="mesaj mesaj-hata" role="alert">
            <?php foreach ($hatalar as $hata): ?>
                <div><?= e($hata) ?></div>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <form method="post" action="index.php" class="form">
        <?= csrfAlani() ?>
        <label class="alan">
            <span>Kullanıcı adı</span>
            <input type="text" name="kullanici_adi" value="<?= e($kullaniciAdi) ?>" required autocomplete="username" autofocus>
        </label>
        <label class="alan">
            <span>Parola</span>
            <input type="password" name="parola" required autocomplete="current-password">
        </label>
        <button type="submit" class="dugme dugme-ana dugme-genis">Defteri Aç</button>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
