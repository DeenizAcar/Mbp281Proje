<?php
// oyun.php?id=... - Oyun sahnesi, liderlik tablosu ve yorumlar
require __DIR__ . '/includes/baslat.php';

$id = alanDegeri($_GET, 'id');
$oyun = kayitBulVeyaDon(OYUN_DOSYASI, $id, 'oyun', 'index.php');
$adres = 'oyun.php?id=' . urlencode($id);

$hatalar = [];
$form = ['yildiz' => '5', 'metin' => ''];
if (postMu()) {   // yeni yorum
    girisGerekli();
    csrfKontrol($adres);
    [$veri, $hatalar] = yorumDogrula($_POST);
    $form = ['yildiz' => alanDegeri($_POST, 'yildiz'), 'metin' => alanDegeri($_POST, 'metin')];
    if (!$hatalar) {
        kayitEkle(YORUM_DOSYASI, [
            'oyun_id' => $id, 'kullanici_id' => $_SESSION['kullanici_id'], 'kullanici_adi' => $_SESSION['kullanici_adi'],
        ] + $veri + ['tarih' => date('Y-m-d H:i')]);
        mesajEkle('basari', 'Yorumunuz eklendi.');
        yonlendir($adres . '#yorumlar');
    }
}

$skorlar = enIyiSkorlar($id);
$yorumlar = array_reverse(oyunaAitKayitlar(YORUM_DOSYASI, $id));
$rekor = 0;
if (girisYapildiMi()) {
    foreach (oyunaAitKayitlar(SKOR_DOSYASI, $id) as $s) {
        if ($s['kullanici_id'] === $_SESSION['kullanici_id']) {
            $rekor = $s['puan'];
        }
    }
}
$motorVar = in_array($oyun['motor'], motorListesi(), true);

$sayfaBasligi = $oyun['ad'];
require __DIR__ . '/includes/ust.php';
?>
<div class="oyun-baslik" style="--renk: <?= e($oyun['renk']) ?>">
    <span class="kart-emoji"><?= e($oyun['emoji']) ?></span>
    <div>
        <h1><?= e($oyun['ad']) ?></h1>
        <p class="soluk"><?= e($oyun['aciklama']) ?></p>
    </div>
    <?php if (yoneticiMi()): ?>
        <div class="dugme-grubu">
            <a class="dugme dugme-kucuk" href="oyun_form.php?id=<?= e($id) ?>">Düzenle</a>
            <a class="dugme dugme-kucuk dugme-tehlike" href="oyun_sil.php?id=<?= e($id) ?>">Sil</a>
        </div>
    <?php endif; ?>
</div>

<?php if ($motorVar): ?>
<section class="oyun-kutu panel" id="oyun" style="--renk: <?= e($oyun['renk']) ?>"
         data-oyun-id="<?= e($id) ?>" data-motor="<?= e($oyun['motor']) ?>"
         data-csrf="<?= girisYapildiMi() ? e(csrfAnahtari()) : '' ?>" data-rekor="<?= (int) $rekor ?>">
    <div class="hud">
        <span>Puan <strong data-puan>0</strong></span>
        <span data-bilgi></span>
        <span>Rekorun <strong data-rekor-yazi>0</strong></span>
        <button type="button" class="ikon-dugme" data-ses title="Sesi aç/kapat">🔊</button>
    </div>
    <div class="sahne" data-sahne></div>
    <noscript><p>Oyunlar için JavaScript açık olmalı.</p></noscript>
</section>
<script src="assets/js/cerceve.js" defer></script>
<script src="assets/js/oyunlar/<?= e($oyun['motor']) ?>.js" defer></script>
<?php else: ?>
    <p class="mesaj mesaj-hata">Bu oyunun motor dosyası bulunamadı.</p>
<?php endif; ?>

<p class="nasil"><strong>Nasıl oynanır?</strong> <?= e($oyun['nasil']) ?></p>

<div class="iki-sutun">
    <section class="panel">
        <h2>🏆 En iyiler</h2>
        <?php if (!$skorlar): ?>
            <p class="soluk">Henüz skor yok. İlk sen ol!</p>
        <?php else: ?>
            <ol>
                <?php foreach ($skorlar as $s): ?>
                    <li><?= e($s['kullanici_adi']) ?> — <strong><?= number_format($s['puan'], 0, ',', '.') ?></strong></li>
                <?php endforeach; ?>
            </ol>
        <?php endif; ?>
        <?php if (!girisYapildiMi()): ?>
            <p class="soluk">Skorunun kaydedilmesi için <a href="giris.php">giriş yap</a>.</p>
        <?php endif; ?>
    </section>

    <section class="panel" id="yorumlar">
        <h2>💬 Yorumlar</h2>
        <?php if (girisYapildiMi()): ?>
            <?= hataOzeti($hatalar) ?>
            <form method="post" action="<?= e($adres) ?>#yorumlar" class="form" data-degisiklik-izle novalidate>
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
                    <textarea name="metin" rows="2" maxlength="300"><?= e($form['metin']) ?></textarea>
                    <?= alanHatasi($hatalar, 'metin') ?>
                </label>
                <button type="submit" class="dugme dugme-ana">Gönder</button>
            </form>
        <?php else: ?>
            <p class="soluk">Yorum yazmak için <a href="giris.php">giriş yap</a>.</p>
        <?php endif; ?>

        <?php if (!$yorumlar): ?>
            <p class="soluk">Henüz yorum yok.</p>
        <?php endif; ?>
        <?php foreach ($yorumlar as $y): ?>
            <div class="yorum">
                <div><strong><?= e($y['kullanici_adi']) ?></strong> <?= yildizlar($y['yildiz']) ?></div>
                <p><?= nl2br(e($y['metin'])) ?></p>
                <?php if (sahibiVeyaYonetici($y)): ?>
                    <a href="yorum_form.php?id=<?= e($y['id']) ?>">Düzenle</a> ·
                    <a href="yorum_sil.php?id=<?= e($y['id']) ?>">Sil</a>
                <?php endif; ?>
            </div>
        <?php endforeach; ?>
    </section>
</div>
<?php require __DIR__ . '/includes/alt.php'; ?>
