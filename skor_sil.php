<?php
// skor_sil.php?id=... - GET: onay, POST: sil (sahibi veya yonetici)
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$skor = kayitBulVeyaDon(SKOR_DOSYASI, $id, 'skor', 'profil.php');
if (!sahibiVeyaYonetici($skor)) {
    mesajEkle('hata', 'Yalnızca kendi skorunuzu silebilirsiniz.');
    yonlendir('profil.php');
}
if (postMu()) {
    csrfKontrol('profil.php');
    if (kayitSil(SKOR_DOSYASI, $id)) {
        mesajEkle('basari', 'Skor silindi.');
    }
    yonlendir('profil.php');
}

$oyun = idIleBul(okuJson(OYUN_DOSYASI), $skor['oyun_id']);
$sayfaBasligi = 'Skor sil';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1>Silinsin mi?</h1>
    <p><strong><?= e($oyun['ad'] ?? 'Oyun') ?></strong> oyunundaki <strong><?= (int) $skor['puan'] ?></strong> puanlık skor <strong>kalıcı olarak</strong> silinecek.</p>
    <form method="post" class="dugme-grubu">
        <?= csrfAlani() ?>
        <button type="submit" class="dugme dugme-tehlike">Sil</button>
        <a class="dugme" href="profil.php">Vazgeç</a>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
