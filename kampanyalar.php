<?php
// =====================================================================
// kampanyalar.php — Kampanya listesi (korunan sayfa).
// Veri akışı: kampanyalar.json -> okuJson() -> sırala -> kartlar halinde ekrana.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$kampanyalar = okuJson(KAMPANYA_DOSYASI);

// En yeni kampanya en üstte
usort($kampanyalar, function ($a, $b) {
    return strcmp($b['olusturma_tarihi'], $a['olusturma_tarihi']);
});

$sayfaBasligi = 'Kampanyalar';
require __DIR__ . '/includes/ust.php';
?>
<section class="sayfa-baslik">
    <div>
        <p class="ust-yazi">Zindan Efendisinin rafı</p>
        <h1>Kampanyalar</h1>
    </div>
    <a class="dugme dugme-ana" href="kampanya_form.php">+ Yeni Kampanya</a>
</section>

<?php if (!$kampanyalar): ?>
    <p class="bos-durum">Henüz kayıt eklenmedi. İlk kampanyanı eklemek için “+ Yeni Kampanya”ya tıkla.</p>
<?php else: ?>
    <div class="kart-izgara">
        <?php foreach ($kampanyalar as $kampanya): ?>
            <?php $baglanti = 'kampanya.php?id=' . urlencode($kampanya['id']); ?>
            <article class="panel kampanya-karti">
                <div class="npc-ust">
                    <span class="rozet <?= e(rozetSinifi($kampanya['durum'])) ?>"><?= e($kampanya['durum']) ?></span>
                    <span class="soluk">⚔ <?= (int) $kampanya['oyuncu_sayisi'] ?> oyuncu</span>
                </div>
                <h2><a href="<?= e($baglanti) ?>"><?= e($kampanya['ad']) ?></a></h2>
                <p class="meta"><span><?= e($kampanya['dunya']) ?></span><span><?= e($kampanya['sistem']) ?></span></p>
                <p class="ozet"><?= e(kisalt($kampanya['ozet'], 160)) ?></p>
                <?php if ($kampanya['etiketler']): ?>
                    <ul class="etiketler">
                        <?php foreach ($kampanya['etiketler'] as $etiket): ?>
                            <li class="etiket"><?= e($etiket) ?></li>
                        <?php endforeach; ?>
                    </ul>
                <?php endif; ?>
                <div class="kart-alt">
                    <a class="dugme dugme-kucuk dugme-ana" href="<?= e($baglanti) ?>">Aç</a>
                    <a class="dugme dugme-kucuk" href="kampanya_form.php?id=<?= e(urlencode($kampanya['id'])) ?>">Düzenle</a>
                    <a class="dugme dugme-kucuk dugme-tehlike" href="kampanya_sil.php?id=<?= e(urlencode($kampanya['id'])) ?>">Sil</a>
                </div>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/alt.php'; ?>
