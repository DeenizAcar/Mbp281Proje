<?php
// oyun_sil.php?id=... - Oyunu, yorumlarini ve skorlarini siler (yonetici)
require __DIR__ . '/includes/baslat.php';
yoneticiGerekli();

$id = alanDegeri($_GET, 'id');
$oyun = kayitBulVeyaDon(OYUN_DOSYASI, $id, 'oyun', 'index.php');

if (postMu()) {
    csrfKontrol('index.php');
    if (oyunSil($id)) {
        mesajEkle('basari', '"' . $oyun['ad'] . '" silindi.');
    }
    yonlendir('index.php');
}

$yorum = count(oyunaAitKayitlar(YORUM_DOSYASI, $id));
$skor = count(oyunaAitKayitlar(SKOR_DOSYASI, $id));
$sayfaBasligi = 'Oyun sil';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1>Silinsin mi?</h1>
    <p><strong><?= e($oyun['ad']) ?></strong> oyunu, <strong><?= $yorum ?> yorum</strong> ve
       <strong><?= $skor ?> skor</strong> ile birlikte <strong>kalıcı olarak</strong> silinecek.</p>
    <form method="post" class="dugme-grubu">
        <?= csrfAlani() ?>
        <button type="submit" class="dugme dugme-tehlike">Sil</button>
        <a class="dugme" href="oyun.php?id=<?= e($id) ?>">Vazgeç</a>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
