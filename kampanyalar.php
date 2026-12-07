<?php
// =====================================================================
// kampanyalar.php — Kampanya listesi, arama, durum filtresi ve sıralama.
// Veri akışı: kampanyalar.json -> okuJson() -> kampanyalariFiltrele()
//             -> kampanyalariSirala() -> kartlar halinde ekrana.
// Filtre seçimleri URL'de (GET) gelir: ?q=kül&durum=Aktif&sirala=ad
// Tarayıcı bu seçimleri localStorage'a da kaydeder (assets/js/uygulama.js);
// sayfa parametresiz açılırsa son seçimler otomatik uygulanır.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

// GET parametrelerini oku; listede olmayan değerler yok sayılır
$arama = alanDegeri($_GET, 'q');
$durum = alanDegeri($_GET, 'durum');
if (!in_array($durum, KAMPANYA_DURUMLARI, true)) {
    $durum = '';
}
$siralama = alanDegeri($_GET, 'sirala');
if (!array_key_exists($siralama, KAMPANYA_SIRALAMALARI)) {
    $siralama = 'yeni';
}

$tumKampanyalar = okuJson(KAMPANYA_DOSYASI);
$kampanyalar = kampanyalariFiltrele($tumKampanyalar, $arama, $durum);
$kampanyalar = kampanyalariSirala($kampanyalar, $siralama);
$filtreVar = ($arama !== '' || $durum !== '');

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

<?php if (!$tumKampanyalar): ?>
    <p class="bos-durum">Henüz kayıt eklenmedi. İlk kampanyanı eklemek için “+ Yeni Kampanya”ya tıkla.</p>
<?php else: ?>

    <form method="get" action="kampanyalar.php" class="panel filtre-cubugu" data-hatirla="kd_kampanya_filtre" role="search">
        <label class="alan alan-arama">
            <span>Ara</span>
            <input type="search" name="q" value="<?= e($arama) ?>" placeholder="Ad, dünya, sistem, etiket…" maxlength="80">
        </label>
        <label class="alan">
            <span>Durum</span>
            <select name="durum" data-otomatik-gonder>
                <option value="">Tümü</option>
                <?php foreach (KAMPANYA_DURUMLARI as $secenek): ?>
                    <option value="<?= e($secenek) ?>" <?= $durum === $secenek ? 'selected' : '' ?>><?= e($secenek) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <label class="alan">
            <span>Sırala</span>
            <select name="sirala" data-otomatik-gonder>
                <?php foreach (KAMPANYA_SIRALAMALARI as $anahtar => $etiket): ?>
                    <option value="<?= e($anahtar) ?>" <?= $siralama === $anahtar ? 'selected' : '' ?>><?= e($etiket) ?></option>
                <?php endforeach; ?>
            </select>
        </label>
        <div class="dugme-grubu">
            <button type="submit" class="dugme dugme-ana">Uygula</button>
            <a class="dugme" href="kampanyalar.php?temizle=1">Temizle</a>
        </div>
    </form>

    <?php if ($filtreVar): ?>
        <p class="sonuc-sayisi"><?= count($tumKampanyalar) ?> kampanyadan <?= count($kampanyalar) ?> tanesi gösteriliyor.</p>
    <?php endif; ?>

    <?php if (!$kampanyalar): ?>
        <p class="bos-durum">Uygun kayıt bulunamadı. Aramayı değiştirin ya da <a href="kampanyalar.php?temizle=1">filtreleri temizleyin</a>.</p>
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
<?php endif; ?>
<?php require __DIR__ . '/includes/alt.php'; ?>
