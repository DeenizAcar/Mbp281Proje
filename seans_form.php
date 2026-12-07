<?php
// =====================================================================
// seans_form.php — Seans notu EKLEME ve DÜZENLEME formu.
//   seans_form.php?kampanya_id=...  -> bu kampanyaya yeni not ekle
//   seans_form.php?id=...           -> mevcut notu düzenle
// Akış: form -> seansDogrula() -> seansEkle()/seansGuncelle() -> seans_notlari.json -> kampanya.php
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$duzenleme = ($id !== '');

// Yeni not için tarih varsayılan olarak bugün
$form = ['tarih' => date('Y-m-d'), 'baslik' => '', 'not' => ''];

if ($duzenleme) {
    $seans = kayitBulVeyaDon(SEANS_DOSYASI, $id, 'seans notu', 'kampanyalar.php');
    $kampanyaId = $seans['kampanya_id'];
    foreach ($form as $alan => $varsayilan) {
        $form[$alan] = (string) $seans[$alan];
    }
} else {
    $kampanyaId = alanDegeri($_GET, 'kampanya_id');
}

$kampanya = kayitBulVeyaDon(KAMPANYA_DOSYASI, $kampanyaId, 'kampanya', 'kampanyalar.php');
$kampanyaAdresi = 'kampanya.php?id=' . urlencode($kampanyaId);

$hatalar = [];

if (postMu()) {
    csrfKontrol($kampanyaAdresi);

    [$veri, $hatalar] = seansDogrula($_POST);

    if (!$hatalar) {
        if ($duzenleme) {
            if (seansGuncelle($id, $veri)) {
                mesajEkle('basari', '"' . $veri['baslik'] . '" notu güncellendi.');
            } else {
                mesajEkle('hata', 'Bu seans notu bu arada silinmiş; hiçbir değişiklik yapılmadı.');
            }
        } else {
            seansEkle($kampanyaId, $veri);
            mesajEkle('basari', '"' . $veri['baslik'] . '" seans notu eklendi.');
        }
        yonlendir($kampanyaAdresi . '#seanslar');
    }

    foreach ($form as $alan => $eskiDeger) {
        $form[$alan] = alanDegeri($_POST, $alan);
    }
}

$sayfaBasligi = $duzenleme ? 'Seans notunu düzenle' : 'Yeni seans notu';
require __DIR__ . '/includes/ust.php';
?>
<p><a href="<?= e($kampanyaAdresi) ?>">← <?= e($kampanya['ad']) ?></a></p>

<section class="sayfa-baslik">
    <div>
        <p class="ust-yazi"><?= e($kampanya['ad']) ?></p>
        <h1><?= $duzenleme ? e($seans['baslik']) : 'Yeni Seans Notu' ?></h1>
    </div>
</section>

<?= hataOzeti($hatalar) ?>

<form method="post" class="panel form" data-degisiklik-izle novalidate>
    <?= csrfAlani() ?>
    <div class="form-izgara">
        <label class="alan<?= hataSinifi($hatalar, 'tarih') ?>">
            <span>Seans tarihi *</span>
            <input type="date" name="tarih" value="<?= e($form['tarih']) ?>" required>
            <?= alanHatasi($hatalar, 'tarih') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'baslik') ?>">
            <span>Başlık *</span>
            <input type="text" name="baslik" value="<?= e($form['baslik']) ?>" maxlength="100" required placeholder="ör. 4. Seans: Batık Tapınak">
            <?= alanHatasi($hatalar, 'baslik') ?>
        </label>

        <label class="alan alan-genis<?= hataSinifi($hatalar, 'not') ?>">
            <span>Not *</span>
            <textarea name="not" maxlength="5000" rows="10" required placeholder="Ne oldu? Kim neyi öğrendi? Hangi ipuçları bırakıldı?"><?= e($form['not']) ?></textarea>
            <small>En fazla 5000 karakter.</small>
            <?= alanHatasi($hatalar, 'not') ?>
        </label>
    </div>

    <div class="form-dugmeler">
        <a class="dugme" href="<?= e($kampanyaAdresi) ?>#seanslar" data-vazgec>Vazgeç</a>
        <button type="submit" class="dugme dugme-ana"><?= $duzenleme ? 'Değişiklikleri Kaydet' : 'Notu Ekle' ?></button>
    </div>
</form>
<?php require __DIR__ . '/includes/alt.php'; ?>
