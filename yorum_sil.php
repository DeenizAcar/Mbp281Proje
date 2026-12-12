<?php
// yorum_sil.php?id=... - GET: onay, POST: sil
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$yorum = kayitBulVeyaDon(YORUM_DOSYASI, $id, 'yorum', 'index.php');
$geri = 'oyun.php?id=' . urlencode($yorum['oyun_id']) . '#yorumlar';
if (!sahibiVeyaYonetici($yorum)) {
    mesajEkle('hata', 'Yalnızca kendi yorumunuzu silebilirsiniz.');
    yonlendir($geri);
}

if (postMu()) {
    csrfKontrol($geri);
    if (kayitSil(YORUM_DOSYASI, $id)) {
        mesajEkle('basari', 'Yorum silindi.');
    }
    yonlendir($geri);
}

$sayfaBasligi = 'Yorum sil';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1>Silinsin mi?</h1>
    <p><strong><?= e($yorum['kullanici_adi']) ?></strong> kullanıcısının
       “<?= e(kisalt($yorum['metin'], 80)) ?>” yorumu <strong>kalıcı olarak</strong> silinecek.</p>
    <form method="post" class="dugme-grubu">
        <?= csrfAlani() ?>
        <button type="submit" class="dugme dugme-tehlike">Sil</button>
        <a class="dugme" href="<?= e($geri) ?>">Vazgeç</a>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
