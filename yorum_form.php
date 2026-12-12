<?php
// yorum_form.php?id=... - Yorum duzenleme (sahibi veya yonetici)
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$yorum = kayitBulVeyaDon(YORUM_DOSYASI, $id, 'yorum', 'index.php');
$geri = 'oyun.php?id=' . urlencode($yorum['oyun_id']) . '#yorumlar';
if (!sahibiVeyaYonetici($yorum)) {
    mesajEkle('hata', 'Yalnızca kendi yorumunuzu düzenleyebilirsiniz.');
    yonlendir($geri);
}

$hatalar = [];
$form = ['yildiz' => (string) $yorum['yildiz'], 'metin' => $yorum['metin']];
if (postMu()) {
    csrfKontrol($geri);
    [$veri, $hatalar] = yorumDogrula($_POST);
    $form = ['yildiz' => alanDegeri($_POST, 'yildiz'), 'metin' => alanDegeri($_POST, 'metin')];
    if (!$hatalar) {
        kayitGuncelle(YORUM_DOSYASI, $id, $veri);
        mesajEkle('basari', 'Yorum güncellendi.');
        yonlendir($geri);
    }
}

$sayfaBasligi = 'Yorumu düzenle';
require __DIR__ . '/includes/ust.php';
?>
<section class="panel dar">
    <h1>Yorumu düzenle</h1>
    <?= hataOzeti($hatalar) ?>
    <form method="post" class="form" data-degisiklik-izle novalidate>
        <?= csrfAlani() ?>
        <label class="alan<?= hataSinifi($hatalar, 'yildiz') ?>">
            <span>Yıldız</span>
            <select name="yildiz">
                <?php for ($y = 5; $y >= 1; $y--): ?>
                    <option value="<?= $y ?>" <?= (string) $y === $form['yildiz'] ? 'selected' : '' ?>><?= str_repeat('★', $y) ?></option>
                <?php endfor; ?>
            </select>
        </label>
        <label class="alan<?= hataSinifi($hatalar, 'metin') ?>">
            <span>Yorum</span>
            <textarea name="metin" rows="3" maxlength="300"><?= e($form['metin']) ?></textarea>
            <?= alanHatasi($hatalar, 'metin') ?>
        </label>
        <div class="dugme-grubu">
            <button type="submit" class="dugme dugme-ana">Kaydet</button>
            <a class="dugme" href="<?= e($geri) ?>" data-vazgec>Vazgeç</a>
        </div>
    </form>
</section>
<?php require __DIR__ . '/includes/alt.php'; ?>
