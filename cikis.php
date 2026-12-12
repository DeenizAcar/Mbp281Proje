<?php
// =====================================================================
// cikis.php — Oturumu kapatır. Yalnızca POST + CSRF ile çalışır;
// böylece başka bir sitedeki bir bağlantı kullanıcıyı habersizce çıkaramaz.
// =====================================================================
require __DIR__ . '/includes/baslat.php';

if (!postMu()) {
    yonlendir('index.php');
}
csrfKontrol('index.php');

cikisYap();

// Eski oturum silindi; "çıkış yapıldı" mesajını taşımak için yeni, boş bir oturum aç
oturumuBaslat();
mesajEkle('basari', 'Çıkış yapıldı. Yine bekleriz!');
yonlendir('index.php');
