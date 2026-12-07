<?php
// =====================================================================
// seans_sil.php?id=... — Seans notu silme (iki adımlı, onaylı).
// GET: onay sayfası.  POST + CSRF: seansSil() ile yalnızca bu notu siler.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$seans = kayitBulVeyaDon(SEANS_DOSYASI, $id, 'seans notu', 'kampanyalar.php');
$kampanyaAdresi = 'kampanya.php?id=' . urlencode($seans['kampanya_id']);

if (postMu()) {
    csrfKontrol($kampanyaAdresi);

    if (seansSil($id)) {
        mesajEkle('basari', '"' . $seans['baslik'] . '" notu silindi. Diğer notlar korundu.');
    } else {
        mesajEkle('hata', 'Bu not zaten silinmiş; hiçbir veri değiştirilmedi.');
    }
    yonlendir($kampanyaAdresi . '#seanslar');
}

$sayfaBasligi = 'Seans notunu sil';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel onay-kutusu">
    <h1>Not silinsin mi?</h1>
    <p>
        <strong><?= e($seans['baslik']) ?></strong> (<?= e(tarihGoster($seans['tarih'])) ?>) seans notu
        <strong>kalıcı olarak</strong> silinecek.
    </p>
    <p class="soluk">Bu işlem geri alınamaz. Diğer notlar etkilenmez.</p>

    <form method="post" class="dugme-grubu">
        <?= csrfAlani() ?>
        <button type="submit" class="dugme dugme-tehlike-dolu">Sil</button>
        <a class="dugme" href="<?= e($kampanyaAdresi) ?>#seanslar">Vazgeç</a>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
