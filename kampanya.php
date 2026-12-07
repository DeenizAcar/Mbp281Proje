<?php
// =====================================================================
// kampanya.php?id=... — Bir kampanyanın detay sayfası.
// Kampanya bilgileri, NPC/karakterleri ve seans notları burada görünür.
// =====================================================================
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$id = alanDegeri($_GET, 'id');
$kampanya = kayitBulVeyaDon(KAMPANYA_DOSYASI, $id, 'kampanya', 'kampanyalar.php');

// NPC filtresi URL'den gelir: ?id=...&tur=Canavar&npc_sirala=ad (geçersiz değerler yok sayılır)
$turFiltresi = alanDegeri($_GET, 'tur');
if (!in_array($turFiltresi, NPC_TURLERI, true)) {
    $turFiltresi = '';
}
$npcSiralama = alanDegeri($_GET, 'npc_sirala');
if (!array_key_exists($npcSiralama, NPC_SIRALAMALARI)) {
    $npcSiralama = 'onem';
}

// Bu kampanyaya bağlı NPC'ler -> türe göre süz -> sırala
$tumNpcler = kampanyayaAitKayitlar(NPC_DOSYASI, $id);
$npcler = npcleriSirala(npcleriFiltrele($tumNpcler, $turFiltresi), $npcSiralama);

// Seans notları: en yeni seans üstte (YYYY-AA-GG metin olarak doğru sıralanır)
$seanslar = kampanyayaAitKayitlar(SEANS_DOSYASI, $id);
usort($seanslar, function ($a, $b) {
    return strcmp($b['tarih'], $a['tarih']);
});

$sayfaBasligi = $kampanya['ad'];
require __DIR__ . '/includes/ust.php';
?>
<p><a href="kampanyalar.php">← Tüm kampanyalar</a></p>

<article class="panel detay-baslik">
    <div class="ust-satir">
        <h1><?= e($kampanya['ad']) ?></h1>
        <span class="rozet <?= e(rozetSinifi($kampanya['durum'])) ?>"><?= e($kampanya['durum']) ?></span>
    </div>
    <p class="meta">
        <span>◎ <?= e($kampanya['dunya']) ?></span>
        <span>⚄ <?= e($kampanya['sistem']) ?></span>
        <span>⚔ <?= (int) $kampanya['oyuncu_sayisi'] ?> oyuncu</span>
        <span>✎ <?= e(tarihGoster($kampanya['olusturma_tarihi'])) ?></span>
    </p>
    <?php if ($kampanya['etiketler']): ?>
        <ul class="etiketler">
            <?php foreach ($kampanya['etiketler'] as $etiket): ?>
                <li class="etiket"><?= e($etiket) ?></li>
            <?php endforeach; ?>
        </ul>
    <?php endif; ?>
    <?php if ($kampanya['ozet'] !== ''): ?>
        <p class="ozet-metni"><?= e($kampanya['ozet']) ?></p>
    <?php else: ?>
        <p class="soluk"><em>Özet yazılmamış.</em></p>
    <?php endif; ?>
    <div class="dugme-grubu">
        <a class="dugme" href="kampanya_form.php?id=<?= e(urlencode($id)) ?>">Düzenle</a>
        <a class="dugme dugme-tehlike" href="kampanya_sil.php?id=<?= e(urlencode($id)) ?>">Sil</a>
    </div>
</article>

<!-- ============ NPC ve karakterler ============ -->
<section class="panel" id="npcler">
    <div class="bolum-baslik">
        <h2>NPC ve Karakterler <span class="sayi">(<?= count($tumNpcler) ?>)</span></h2>
        <a class="dugme dugme-ana dugme-kucuk" href="npc_form.php?kampanya_id=<?= e(urlencode($id)) ?>">+ Yeni</a>
    </div>

    <?php if ($tumNpcler): ?>
        <form method="get" action="kampanya.php#npcler" class="kucuk-filtre" data-hatirla="kd_npc_filtre">
            <input type="hidden" name="id" value="<?= e($id) ?>">
            <label class="alan">
                <span>Tür</span>
                <select name="tur" data-otomatik-gonder>
                    <option value="">Tümü</option>
                    <?php foreach (NPC_TURLERI as $tur): ?>
                        <option value="<?= e($tur) ?>" <?= $turFiltresi === $tur ? 'selected' : '' ?>><?= e($tur) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <label class="alan">
                <span>Sırala</span>
                <select name="npc_sirala" data-otomatik-gonder>
                    <?php foreach (NPC_SIRALAMALARI as $anahtar => $etiket): ?>
                        <option value="<?= e($anahtar) ?>" <?= $npcSiralama === $anahtar ? 'selected' : '' ?>><?= e($etiket) ?></option>
                    <?php endforeach; ?>
                </select>
            </label>
            <noscript><button type="submit" class="dugme dugme-kucuk">Uygula</button></noscript>
        </form>
    <?php endif; ?>

    <?php if (!$tumNpcler): ?>
        <p class="bos-durum">Henüz kayıt eklenmedi.</p>
    <?php elseif (!$npcler): ?>
        <p class="bos-durum">Uygun kayıt bulunamadı. Başka bir tür seçin.</p>
    <?php else: ?>
        <div class="npc-listesi">
            <?php foreach ($npcler as $npc): ?>
                <article class="npc-karti">
                    <div class="npc-ust">
                        <span class="rozet <?= e(rozetSinifi($npc['tur'])) ?>"><?= e($npc['tur']) ?></span>
                        <?= onemYildizlari((int) $npc['onem']) ?>
                    </div>
                    <h3><?= e($npc['ad']) ?></h3>
                    <p><?= $npc['aciklama'] !== '' ? e($npc['aciklama']) : '<em class="soluk">Açıklama yok.</em>' ?></p>
                    <div class="dugme-grubu">
                        <a class="dugme dugme-kucuk" href="npc_form.php?id=<?= e(urlencode($npc['id'])) ?>">Düzenle</a>
                        <a class="dugme dugme-kucuk dugme-tehlike" href="npc_sil.php?id=<?= e(urlencode($npc['id'])) ?>">Sil</a>
                    </div>
                </article>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>
</section>

<!-- ============ Seans notları ============ -->
<section class="panel" id="seanslar">
    <div class="bolum-baslik">
        <h2>Seans Notları <span class="sayi">(<?= count($seanslar) ?>)</span></h2>
        <a class="dugme dugme-ana dugme-kucuk" href="seans_form.php?kampanya_id=<?= e(urlencode($id)) ?>">+ Yeni Not</a>
    </div>

    <?php if (!$seanslar): ?>
        <p class="bos-durum">Henüz kayıt eklenmedi.</p>
    <?php else: ?>
        <ol class="seans-listesi">
            <?php foreach ($seanslar as $seans): ?>
                <li class="seans-notu">
                    <h3><?= e($seans['baslik']) ?></h3>
                    <span class="tarih"><?= e(tarihGoster($seans['tarih'])) ?></span>
                    <p class="not-metni"><?= e($seans['not']) ?></p>
                    <div class="dugme-grubu">
                        <a class="dugme dugme-kucuk" href="seans_form.php?id=<?= e(urlencode($seans['id'])) ?>">Düzenle</a>
                        <a class="dugme dugme-kucuk dugme-tehlike" href="seans_sil.php?id=<?= e(urlencode($seans['id'])) ?>">Sil</a>
                    </div>
                </li>
            <?php endforeach; ?>
        </ol>
    <?php endif; ?>
</section>

<!-- ============ İnisiyatif sırası (yalnızca JavaScript, hiçbir şey kaydetmez) ============ -->
<section class="panel" id="inisiyatif" data-inisiyatif>
    <div class="bolum-baslik">
        <h2>İnisiyatif Sırası</h2>
        <span class="tur-sayaci">Tur <strong data-tur>1</strong></span>
    </div>
    <p class="soluk">Savaş başında katılımcıları ekleyin; sıra büyükten küçüğe dizilir. Bu araç hiçbir şey kaydetmez, sayfa yenilenince sıfırlanır.</p>

    <form class="inisiyatif-formu" data-inisiyatif-formu novalidate>
        <label class="alan">
            <span>Ad</span>
            <input type="text" name="ad" maxlength="40" placeholder="ör. Goblin 1" autocomplete="off">
        </label>
        <label class="alan alan-sayi">
            <span>İnisiyatif</span>
            <input type="number" name="deger" min="-10" max="50" step="1">
        </label>
        <button type="button" class="dugme" data-zar-at title="1–20 arası rastgele sayı">🎲 d20 at</button>
        <button type="submit" class="dugme dugme-ana">Ekle</button>
    </form>
    <p class="alan-hata" data-inisiyatif-hata role="alert" hidden></p>

    <?php if ($tumNpcler): ?>
        <div class="hizli-ekle">
            <span class="soluk">Hızlı ekle:</span>
            <?php foreach ($tumNpcler as $npc): ?>
                <button type="button" class="hizli-dugme" data-hizli-ad="<?= e($npc['ad']) ?>"><?= e($npc['ad']) ?></button>
            <?php endforeach; ?>
        </div>
    <?php endif; ?>

    <ol class="inisiyatif-listesi" data-inisiyatif-listesi></ol>
    <p class="bos-durum" data-inisiyatif-bos>Sıra boş. Savaşa katılanları ekleyin.</p>

    <div class="dugme-grubu">
        <button type="button" class="dugme dugme-ana" data-sonraki>Sıradaki ▶</button>
        <button type="button" class="dugme dugme-tehlike" data-sifirla>Sırayı temizle</button>
    </div>
</section>
<script src="assets/js/inisiyatif.js" defer></script>
<?php require __DIR__ . '/includes/alt.php'; ?>
