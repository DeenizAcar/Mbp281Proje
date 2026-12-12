<?php
// oyun_form.php[?id=...] - Oyun karti ekle / duzenle (yalnizca yonetici)
require __DIR__ . '/includes/baslat.php';
yoneticiGerekli();

$id = alanDegeri($_GET, 'id');
$oyun = $id === '' ? null : kayitBulVeyaDon(OYUN_DOSYASI, $id, 'oyun', 'index.php');
$motorlar = motorListesi();

$form = $oyun ?? ['ad' => '', 'aciklama' => '', 'nasil' => '', 'kategori' => KATEGORILER[0], 'emoji' => '🎮', 'renk' => '#6366f1', 'motor' => $motorlar[0] ?? ''];
$hatalar = [];
if (postMu()) {
    csrfKontrol('index.php');
    [$veri, $hatalar] = oyunDogrula($_POST);
    $form = $veri;
    if (!$hatalar) {
        if ($oyun === null) {
            $id = kayitEkle(OYUN_DOSYASI, $veri);
            mesajEkle('basari', '"' . $veri['ad'] . '" eklendi.');
        } else {
            kayitGuncelle(OYUN_DOSYASI, $id, $veri);
            mesajEkle('basari', '"' . $veri['ad'] . '" güncellendi.');
        }
        yonlendir('oyun.php?id=' . urlencode($id));
    }
}

$sayfaBasligi = $oyun === null ? 'Oyun ekle' : 'Oyun düzenle';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1><?= e($sayfaBasligi) ?></h1>
    <?= hataOzeti($hatalar) ?>
    <form method="post" class="form" data-degisiklik-izle novalidate>
        <?= csrfAlani() ?>
        <?php foreach (['ad' => 'Oyun adı', 'aciklama' => 'Kısa açıklama', 'emoji' => 'Simge (emoji)'] as $alan => $etiket): ?>
            <label class="alan<?= hataSinifi($hatalar, $alan) ?>">
                <span><?= $etiket ?></span>
                <input type="text" name="<?= $alan ?>" value="<?= e($form[$alan]) ?>">
                <?= alanHatasi($hatalar, $alan) ?>
            </label>
        <?php endforeach; ?>
        <label class="alan<?= hataSinifi($hatalar, 'nasil') ?>">
            <span>Nasıl oynanır</span>
            <textarea name="nasil" rows="4"><?= e($form['nasil']) ?></textarea>
            <?= alanHatasi($hatalar, 'nasil') ?>
        </label>
        <label class="alan<?= hataSinifi($hatalar, 'kategori') ?>">
            <span>Kategori</span>
            <select name="kategori">
                <?php foreach (KATEGORILER as $k): ?>
                    <option <?= $k === $form['kategori'] ? 'selected' : '' ?>><?= e($k) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="alan<?= hataSinifi($hatalar, 'motor') ?>">
            <span>Oyun motoru</span>
            <select name="motor">
                <?php foreach ($motorlar as $m): ?>
                    <option <?= $m === $form['motor'] ? 'selected' : '' ?>><?= e($m) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="alan<?= hataSinifi($hatalar, 'renk') ?>">
            <span>Kart rengi</span>
            <input type="color" name="renk" value="<?= e($form['renk']) ?>">
            <?= alanHatasi($hatalar, 'renk') ?>
        </label>
        <div class="dugme-grubu">
            <button type="submit" class="dugme dugme-ana">Kaydet</button>
            <a class="dugme" href="<?= $oyun === null ? 'index.php' : 'oyun.php?id=' . e($id) ?>" data-vazgec>Vazgeç</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
