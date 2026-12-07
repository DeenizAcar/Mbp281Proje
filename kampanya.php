<?php
// =====================================================================
// kampanya.php?id=... — Bir kampanyanın detay sayfası.
// Kampanya bilgileri, NPC/karakterleri ve seans notları burada görünür.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$kampanya = kayitBulVeyaDon(KAMPANYA_DOSYASI, $id, 'kampanya', 'kampanyalar.php');

$sayfaBasligi = $kampanya['ad'];
require __DIR__ . '/includes/ust.php';
?>
<p><a href="kampanyalar.php">← Tüm kampanyalar</a></p>

<article class="panel detay-baslik">
    <div class="ust-satir">
        <h1><?= e($kampanya['ad']) ?></h1>
        <span class="rozet <?= e(rozetSinifi($kampanya['durum'])) ?>"><?= e($kampanya['durum']) ?></span>
    </div>
    <p class="meta">
        <span>◎ <?= e($kampanya['dunya']) ?></span>
        <span>⚄ <?= e($kampanya['sistem']) ?></span>
        <span>⚔ <?= (int) $kampanya['oyuncu_sayisi'] ?> oyuncu</span>
        <span>✎ <?= e(tarihGoster($kampanya['olusturma_tarihi'])) ?></span>
    </p>
    <?php if ($kampanya['etiketler']): ?>
        <ul class="etiketler">
            <?php foreach ($kampanya['etiketler'] as $etiket): ?>
                <li class="etiket"><?= e($etiket) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($kampanya['ozet'] !== ''): ?>
        <p class="ozet-metni"><?= e($kampanya['ozet']) ?></p>
    <?php else: ?>
        <p class="soluk"><em>Özet yazılmamış.</em></p>
    <?php endif; ?>
    <div class="dugme-grubu">
        <a class="dugme" href="kampanya_form.php?id=<?= e(urlencode($id)) ?>">Düzenle</a>
        <a class="dugme dugme-tehlike" href="kampanya_sil.php?id=<?= e(urlencode($id)) ?>">Sil</a>
    </div>
</article>
<?php require __DIR__ . '/includes/alt.php'; ?>
