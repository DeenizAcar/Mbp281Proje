<?php
// kampanyalar.php — Kampanya listesi (korunan sayfa).
require __DIR__ . '/includes/baslat.php';
girisGerekli();

$kampanyalar = okuJson(KAMPANYA_DOSYASI);

$sayfaBasligi = 'Kampanyalar';
require __DIR__ . '/includes/ust.php';
?>
<section class="sayfa-baslik">
    <h1>Kampanyalar</h1>
</section>
<?php if (!$kampanyalar): ?>
    <p class="bos-durum">Henüz kayıt eklenmedi.</p>
<?php endif; ?>
<?php require __DIR__ . '/includes/alt.php'; ?>
