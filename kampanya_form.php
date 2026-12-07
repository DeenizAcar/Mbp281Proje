<?php
// =====================================================================
// kampanya_form.php — Kampanya EKLEME ve DÜZENLEME formu (aynı dosya).
//   kampanya_form.php          -> yeni kampanya
//   kampanya_form.php?id=...   -> mevcut kampanyayı düzenle
// GET: formu gösterir.
// POST: kampanyaDogrula() ile kontrol eder; geçerliyse kampanyaEkle() / kampanyaGuncelle()
//       ile JSON'a yazar ve detay sayfasına yönlendirir (PRG). Hatalıysa formu
//       kullanıcının yazdıklarıyla ve hata mesajlarıyla tekrar gösterir.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$duzenleme = ($id !== '');

// Yeni kampanya için varsayılan değerler
$form = [
    'ad' => '', 'dunya' => '', 'sistem' => 'D&D 5e', 'durum' => 'Hazırlıkta',
    'oyuncu_sayisi' => '4', 'ozet' => '', 'etiketler' => '',
];

if ($duzenleme) {
    // id yoksa veya hatalıysa hiçbir şey değiştirmeden listeye dön
    $kampanya = kayitBulVeyaDon(KAMPANYA_DOSYASI, $id, 'kampanya', 'kampanyalar.php');
    // Formu kayıttaki değerlerle doldur. Etiketler dizi olduğu için ayrıca "a, b, c" metnine çevrilir.
    foreach (['ad', 'dunya', 'sistem', 'durum', 'oyuncu_sayisi', 'ozet'] as $alan) {
        $form[$alan] = (string) $kampanya[$alan];
    }
    $form['etiketler'] = implode(', ', $kampanya['etiketler']);
}

$hatalar = [];

if (postMu()) {
    csrfKontrol($duzenleme ? 'kampanya_form.php?id=' . urlencode($id) : 'kampanya_form.php');

    [$veri, $hatalar] = kampanyaDogrula($_POST);

    if (!$hatalar) {
        if ($duzenleme) {
            if (kampanyaGuncelle($id, $veri)) {
                mesajEkle('basari', '"' . $veri['ad'] . '" kampanyası güncellendi.');
            } else {
                mesajEkle('hata', 'Kampanya bu arada silinmiş; güncelleme yapılamadı, yeni kayıt da oluşturulmadı.');
                yonlendir('kampanyalar.php');
            }
            yonlendir('kampanya.php?id=' . urlencode($id));
        }

        $yeniId = kampanyaEkle($veri);
        mesajEkle('basari', '"' . $veri['ad'] . '" kampanyası deftere eklendi.');
        yonlendir('kampanya.php?id=' . urlencode($yeniId));
    }

    // Hata var: kullanıcının yazdıkları kaybolmasın, formu onlarla tekrar doldur
    foreach ($form as $alan => $eskiDeger) {
        $form[$alan] = alanDegeri($_POST, $alan);
    }
}

$sayfaBasligi = $duzenleme ? 'Kampanyayı düzenle' : 'Yeni kampanya';
$vazgecAdresi = $duzenleme ? 'kampanya.php?id=' . urlencode($id) : 'kampanyalar.php';
require __DIR__ . '/includes/ust.php';
?>
<section class="sayfa-baslik">
    <div>
        <p class="ust-yazi"><?= $duzenleme ? 'Kampanyayı düzenle' : 'Yeni sayfa aç' ?></p>
        <h1><?= $duzenleme ? e($kampanya['ad']) : 'Yeni Kampanya' ?></h1>
    </div>
</section>

<?= hataOzeti($hatalar) ?>

<form method="post" class="panel form" data-degisiklik-izle novalidate>
    <?= csrfAlani() ?>
    <div class="form-izgara">
        <label class="alan alan-genis<?= hataSinifi($hatalar, 'ad') ?>">
            <span>Kampanya adı *</span>
            <input type="text" name="ad" value="<?= e($form['ad']) ?>" maxlength="80" required placeholder="ör. Kül Tacının Laneti">
            <?= alanHatasi($hatalar, 'ad') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'dunya') ?>">
            <span>Dünya *</span>
            <input type="text" name="dunya" value="<?= e($form['dunya']) ?>" maxlength="60" required placeholder="ör. Forgotten Realms">
            <?= alanHatasi($hatalar, 'dunya') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'sistem') ?>">
            <span>Oyun sistemi *</span>
            <input type="text" name="sistem" value="<?= e($form['sistem']) ?>" maxlength="40" required placeholder="ör. D&D 5e">
            <?= alanHatasi($hatalar, 'sistem') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'durum') ?>">
            <span>Durum *</span>
            <select name="durum" required>
                <?php foreach (KAMPANYA_DURUMLARI as $durum): ?>
                    <option value="<?= e($durum) ?>" <?= $form['durum'] === $durum ? 'selected' : '' ?>><?= e($durum) ?></option>
                <?php endforeach; ?>
            </select>
            <?= alanHatasi($hatalar, 'durum') ?>
        </label>

        <label class="alan<?= hataSinifi($hatalar, 'oyuncu_sayisi') ?>">
            <span>Oyuncu sayısı *</span>
            <input type="number" name="oyuncu_sayisi" value="<?= e($form['oyuncu_sayisi']) ?>" min="1" max="12" step="1" required>
            <?= alanHatasi($hatalar, 'oyuncu_sayisi') ?>
        </label>

        <label class="alan alan-genis<?= hataSinifi($hatalar, 'etiketler') ?>">
            <span>Etiketler</span>
            <input type="text" name="etiketler" value="<?= e($form['etiketler']) ?>" placeholder="ör. korku, siyaset, ejderha">
            <small>Virgülle ayırın. En fazla 10 etiket, her biri en fazla 30 karakter.</small>
            <?= alanHatasi($hatalar, 'etiketler') ?>
        </label>

        <label class="alan alan-genis<?= hataSinifi($hatalar, 'ozet') ?>">
            <span>Özet</span>
            <textarea name="ozet" maxlength="1000" rows="6" placeholder="Kampanyanın konusu, ana tehdit, oyuncuların başlangıç noktası…"><?= e($form['ozet']) ?></textarea>
            <small>İsteğe bağlı, en fazla 1000 karakter.</small>
            <?= alanHatasi($hatalar, 'ozet') ?>
        </label>
    </div>

    <div class="form-dugmeler">
        <a class="dugme" href="<?= e($vazgecAdresi) ?>" data-vazgec>Vazgeç</a>
        <button type="submit" class="dugme dugme-ana"><?= $duzenleme ? 'Değişiklikleri Kaydet' : 'Kampanyayı Ekle' ?></button>
    </div>
</form>
<?php require __DIR__ . '/includes/alt.php'; ?>
