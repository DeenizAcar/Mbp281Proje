<?php
// =====================================================================
// npc_sil.php?id=... — NPC / karakter silme (iki adımlı, onaylı).
// GET: onay sayfası.  POST + CSRF: npcSil() ile yalnızca bu kaydı siler.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$npc = kayitBulVeyaDon(NPC_DOSYASI, $id, 'NPC / karakter', 'kampanyalar.php');
$kampanyaAdresi = 'kampanya.php?id=' . urlencode($npc['kampanya_id']);

if (postMu()) {
    csrfKontrol($kampanyaAdresi);

    if (npcSil($id)) {
        mesajEkle('basari', '"' . $npc['ad'] . '" silindi. Diğer NPC ve karakterler korundu.');
    } else {
        mesajEkle('hata', 'Bu kayıt zaten silinmiş; hiçbir veri değiştirilmedi.');
    }
    yonlendir($kampanyaAdresi . '#npcler');
}

$sayfaBasligi = 'NPC sil';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel onay-kutusu">
    <h1>Silinsin mi?</h1>
    <p>
        <strong><?= e($npc['ad']) ?></strong>
        (<?= e($npc['tur']) ?>, önem <?= (int) $npc['onem'] ?>/5) <strong>kalıcı olarak</strong> silinecek.
    </p>
    <p class="soluk">Bu işlem geri alınamaz. Kampanyanın diğer kayıtları etkilenmez.</p>

    <form method="post" class="dugme-grubu">
        <?= csrfAlani() ?>
        <button type="submit" class="dugme dugme-tehlike-dolu">Sil</button>
        <a class="dugme" href="<?= e($kampanyaAdresi) ?>#npcler">Vazgeç</a>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
