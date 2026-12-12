<?php
// profil.php - Kendi skorlarim ve yorumlarim
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$oyunlar = array_column(okuJson(OYUN_DOSYASI), null, 'id');
$benim = fn($k) => $k['kullanici_id'] === $_SESSION['kullanici_id'] && isset($oyunlar[$k['oyun_id']]);
$skorlar = array_values(array_filter(okuJson(SKOR_DOSYASI), $benim));
$yorumlar = array_values(array_filter(okuJson(YORUM_DOSYASI), $benim));

$sayfaBasligi = 'Profilim';
require __DIR__ . '/includes/ust.php';
?>
<h1>👤 <?= e($_SESSION['kullanici_adi']) ?></h1>
<div class="iki-sutun">
    <section class="panel">
        <h2>Rekorlarım</h2>
        <?php if (!$skorlar): ?><p class="soluk">Henüz kayıtlı skorun yok.</p><?php endif; ?>
        <ul class="liste">
            <?php foreach ($skorlar as $s): ?>
                <li>
                    <a href="oyun.php?id=<?= e($s['oyun_id']) ?>"><?= e($oyunlar[$s['oyun_id']]['ad']) ?></a>
                    <strong><?= number_format($s['puan'], 0, ',', '.') ?></strong>
                    <span class="soluk"><?= e(tarihGoster($s['tarih'])) ?></span>
                    <a href="skor_sil.php?id=<?= e($s['id']) ?>">Sil</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
    <section class="panel">
        <h2>Yorumlarım</h2>
        <?php if (!$yorumlar): ?><p class="soluk">Henüz yorum yazmadın.</p><?php endif; ?>
        <ul class="liste">
            <?php foreach ($yorumlar as $y): ?>
                <li>
                    <a href="oyun.php?id=<?= e($y['oyun_id']) ?>#yorumlar"><?= e($oyunlar[$y['oyun_id']]['ad']) ?></a>
                    <?= yildizlar($y['yildiz']) ?>
                    <span><?= e(kisalt($y['metin'], 60)) ?></span>
                    <a href="yorum_form.php?id=<?= e($y['id']) ?>">Düzenle</a>
                    <a href="yorum_sil.php?id=<?= e($y['id']) ?>">Sil</a>
                </li>
            <?php endforeach; ?>
        </ul>
    </section>
</div>
<?php require __DIR__ . '/includes/alt.php'; ?>
