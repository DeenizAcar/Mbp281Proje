<?php
// =====================================================================
// cikis.php — Oturumu kapatır. Yalnızca POST + CSRF ile çalışır;
// böylece başka bir sitedeki bir bağlantı kullanıcıyı habersizce çıkaramaz.
// =====================================================================
require __DIR__ . '/includes/baslat.php';

if (!postMu()) {
    yonlendir('kampanyalar.php');
}
csrfKontrol('kampanyalar.php');

cikisYap();

// Eski oturum silindi; "çıkış yapıldı" mesajını taşımak için yeni, boş bir oturum aç
oturumuBaslat();
mesajEkle('basari', 'Çıkış yapıldı. Defter kapandı.');
yonlendir('index.php');
