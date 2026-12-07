<?php
// =====================================================================
// npc_form.php — NPC / karakter EKLEME ve DÜZENLEME formu.
//   npc_form.php?kampanya_id=...  -> bu kampanyaya yeni NPC ekle
//   npc_form.php?id=...           -> mevcut NPC'yi düzenle (kampanyası kayıttan okunur)
// Akış: form -> npcDogrula() -> npcEkle()/npcGuncelle() -> npc_ve_karakterler.json -> kampanya.php
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$duzenleme = ($id !== '');

$form = ['ad' => '', 'tur' => 'NPC', 'aciklama' => '', 'onem' => '3'];

if ($duzenleme) {
    $npc = kayitBulVeyaDon(NPC_DOSYASI, $id, 'NPC / karakter', 'kampanyalar.php');
    $kampanyaId = $npc['kampanya_id'];
    foreach ($form as $alan => $varsayilan) {
        $form[$alan] = (string) $npc[$alan];
    }
} else {
    $kampanyaId = alanDegeri($_GET, 'kampanya_id');
}

// NPC'nin bağlı olduğu kampanya gerçekten var mı? Yoksa hiçbir şey yazmadan listeye dön.
$kampanya = kayitBulVeyaDon(KAMPANYA_DOSYASI, $kampanyaId, 'kampanya', 'kampanyalar.php');
$kampanyaAdresi = 'kampanya.php?id=' . urlencode($kampanyaId);

$hatalar = [];

if (postMu()) {
    csrfKontrol($kampanyaAdresi);

    [$veri, $hatalar] = npcDogrula($_POST);

    if (!$hatalar) {
        if ($duzenleme) {
            if (npcGuncelle($id, $veri)) {
                mesajEkle('basari', '"' . $veri['ad'] . '" güncellendi.');
            } else {
                mesajEkle('hata', 'Bu NPC bu arada silinmiş; hiçbir değişiklik yapılmadı.');
            }
        } else {
            npcEkle($kampanyaId, $veri);
            mesajEkle('basari', '"' . $veri['ad'] . '" (' . $veri['tur'] . ') kampanyaya eklendi.');
        }
        yonlendir($kampanyaAdresi . '#npcler');
    }

    foreach ($form as $alan => $eskiDeger) {
        $form[$alan] = alanDegeri($_POST, $alan);
    }
}

$sayfaBasligi = $duzenleme ? 'NPC düzenle' : 'Yeni NPC / karakter';
require __DIR__ . '/includes/ust.php';
?>
<p><a href="<?= e($kampanyaAdresi) ?>">← <?= e($kampanya['ad']) ?></a></p>

<section class="sayfa-baslik">
    <div>
        <p class="ust-yazi"><?= e($kampanya['ad']) ?></p>
        <h1><?= $duzenleme ? e($npc['ad']) : 'Yeni NPC / Karakter' ?></h1>
    </div>
</section>

<?= hataOzeti($hatalar) ?>

<form method="post" class="panel form" data-degisiklik-izle novalidate>
    <?= csrfAlani() ?>
    <div class="form-izgara">
        <label class="alan alan-genis<?= hataSinifi($hatalar, 'ad') ?>">
            <span>Ad *</span>
            <input type="text" name="ad" value="<?= e($form['ad']) ?>" maxlength="60" required placeholder="ör. Kervan Ustası Merel">
            <?= alanHatasi($hatalar, 'ad') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'tur') ?>">
            <span>Tür *</span>
            <select name="tur" required>
                <?php foreach (NPC_TURLERI as $tur): ?>
                    <option value="<?= e($tur) ?>" <?= $form['tur'] === $tur ? 'selected' : '' ?>><?= e($tur) ?></option>
                <?php endforeach; ?>
            </select>
            <?= alanHatasi($hatalar, 'tur') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'onem') ?>">
            <span>Önem (1–5) *</span>
            <select name="onem" required>
                <?php for ($derece = 5; $derece >= 1; $derece--): ?>
                    <option value="<?= $derece ?>" <?= $form['onem'] === (string) $derece ? 'selected' : '' ?>>
                        <?= str_repeat('★', $derece) ?> (<?= $derece ?>)
                    </option>
                <?php endfor; ?>
            </select>
            <?= alanHatasi($hatalar, 'onem') ?>
        </label>

        <label class="alan alan-genis<?= hataSinifi($hatalar, 'aciklama') ?>">
            <span>Açıklama</span>
            <textarea name="aciklama" maxlength="1000" rows="5" placeholder="Görünüşü, motivasyonu, sırları…"><?= e($form['aciklama']) ?></textarea>
            <small>İsteğe bağlı, en fazla 1000 karakter.</small>
            <?= alanHatasi($hatalar, 'aciklama') ?>
        </label>
    </div>

    <div class="form-dugmeler">
        <a class="dugme" href="<?= e($kampanyaAdresi) ?>#npcler" data-vazgec>Vazgeç</a>
        <button type="submit" class="dugme dugme-ana"><?= $duzenleme ? 'Değişiklikleri Kaydet' : 'Ekle' ?></button>
    </div>
</form>
<?php require __DIR__ . '/includes/alt.php'; ?>
