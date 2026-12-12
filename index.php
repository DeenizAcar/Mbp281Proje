<?php
// index.php - Oyun listesi: arama, kategori filtresi, siralama (herkese acik)
require __DIR__ . '/includes/baslat.php';

$q = alanDegeri($_GET, 'q');
$kategori = alanDegeri($_GET, 'kategori');
$kategori = in_array($kategori, KATEGORILER, true) ? $kategori : '';
$sirala = alanDegeri($_GET, 'sirala');
$sirala = isset(SIRALAMALAR[$sirala]) ? $sirala : 'onerilen';

$tumOyunlar = okuJson(OYUN_DOSYASI);
$istatistik = oyunIstatistikleri();
$oyunlar = oyunlariSirala(oyunlariFiltrele($tumOyunlar, $q, $kategori), $sirala, $istatistik);

require __DIR__ . '/includes/ust.php';
?>
<section class="kahraman">
    <h1>Canın mı sıkıldı?</h1>
    <p><?= count($tumOyunlar) ?> küçük oyun. İndirme yok, bekleme yok.</p>
    <button type="button" class="dugme dugme-ana dugme-buyuk" data-rastgele-oyun>🎲 Bana bir oyun seç</button>
</section>

<form class="filtre" method="get" action="index.php" data-hatirla="sy_filtre">
    <input type="search" name="q" value="<?= e($q) ?>" placeholder="Oyun ara…" aria-label="Oyun ara">
    <select name="kategori" data-otomatik-gonder aria-label="Kategori">
        <option value="">Tüm kategoriler</option>
        <?php foreach (KATEGORILER as $k): ?>
            <option value="<?= e($k) ?>" <?= $k === $kategori ? 'selected' : '' ?>><?= e($k) ?></option>
        <?php endforeach; ?>
    </select>
    <select name="sirala" data-otomatik-gonder aria-label="Sıralama">
        <?php foreach (SIRALAMALAR as $anahtar => $ad): ?>
            <option value="<?= e($anahtar) ?>" <?= $anahtar === $sirala ? 'selected' : '' ?>><?= e($ad) ?></option>
        <?php endforeach; ?>
    </select>
    <button type="submit" class="dugme">Uygula</button>
    <a class="dugme" href="index.php?temizle=1">Temizle</a>
</form>

<?php if (!$tumOyunlar): ?>
    <p class="bos-durum">Henüz oyun eklenmedi.</p>
<?php elseif (!$oyunlar): ?>
    <p class="bos-durum">Uygun oyun bulunamadı. Aramayı veya kategoriyi değiştirin.</p>
<?php else: ?>
    <div class="kartlar">
        <?php foreach ($oyunlar as $oyun): $i = $istatistik[$oyun['id']] ?? null; ?>
            <article class="kart" style="--renk: <?= e($oyun['renk']) ?>" data-oyun="<?= e($oyun['id']) ?>">
                <button type="button" class="favori" data-favori="<?= e($oyun['id']) ?>" aria-pressed="false" title="Favorilere ekle">♡</button>
                <a href="oyun.php?id=<?= e($oyun['id']) ?>">
                    <span class="kart-emoji"><?= e($oyun['emoji']) ?></span>
                    <h2><?= e($oyun['ad']) ?></h2>
                    <p><?= e($oyun['aciklama']) ?></p>
                    <span class="kart-alt">
                        <span class="rozet"><?= e($oyun['kategori']) ?></span>
                        <?php if ($i && $i['yorum']): ?><span>★ <?= number_format($i['ortalama'], 1, ',', '') ?></span><?php endif; ?>
                        <?php if ($i && $i['oynayan']): ?><span>👥 <?= $i['oynayan'] ?></span><?php endif; ?>
                    </span>
                </a>
            </article>
        <?php endforeach; ?>
    </div>
<?php endif; ?>
<?php require __DIR__ . '/includes/alt.php'; ?>
