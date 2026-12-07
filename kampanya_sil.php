<?php
// =====================================================================
// kampanya_sil.php — Kampanya silme (iki adımlı, onaylı).
// GET:  neyin silineceğini gösteren onay sayfası ("Sil" / "Vazgeç").
// POST: CSRF kontrolünden sonra kampanyaSil() ile kampanyayı ve ona bağlı
//       NPC'leri / seans notlarını siler, listeye yönlendirir.
// Silme asla GET ile yapılmaz: bir bağlantıya tıklamak veri silemez.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$kampanya = kayitBulVeyaDon(KAMPANYA_DOSYASI, $id, 'kampanya', 'kampanyalar.php');

$npcSayisi = count(kampanyayaAitKayitlar(NPC_DOSYASI, $id));
$seansSayisi = count(kampanyayaAitKayitlar(SEANS_DOSYASI, $id));

if (postMu()) {
    csrfKontrol('kampanya_sil.php?id=' . urlencode($id));

    if (kampanyaSil($id)) {
        mesajEkle('basari', '"' . $kampanya['ad'] . "\" kampanyası, $npcSayisi NPC/karakter ve $seansSayisi seans notuyla birlikte silindi. Diğer kampanyalar korundu.");
    } else {
        mesajEkle('hata', 'Kampanya zaten silinmiş; hiçbir veri değiştirilmedi.');
    }
    yonlendir('kampanyalar.php');
}

$sayfaBasligi = 'Kampanyayı sil';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel onay-kutusu">
    <h1>Kampanya silinsin mi?</h1>
    <p>Şu kayıtlar <strong>kalıcı olarak</strong> silinecek:</p>
    <ul>
        <li><strong><?= e($kampanya['ad']) ?></strong> kampanyası (<?= e($kampanya['dunya']) ?> · <?= e($kampanya['sistem']) ?>)</li>
        <li><?= $npcSayisi ?> NPC / karakter</li>
        <li><?= $seansSayisi ?> seans notu</li>
    </ul>
    <p class="soluk">Bu işlem geri alınamaz. Diğer kampanyalar etkilenmez.</p>

    <form method="post" class="dugme-grubu">
        <?= csrfAlani() ?>
        <button type="submit" class="dugme dugme-tehlike-dolu">Sil</button>
        <a class="dugme" href="kampanya.php?id=<?= e(urlencode($id)) ?>">Vazgeç</a>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
