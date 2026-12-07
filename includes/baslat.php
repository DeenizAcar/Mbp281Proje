<?php
// =====================================================================
// baslat.php — Her sayfanın ilk satırında çağrılır.
// Ayarları ve fonksiyon dosyalarını yükler, oturumu (session) başlatır.
// =====================================================================

require_once __DIR__ . '/ayarlar.php';
require_once __DIR__ . '/yardimci.php';
require_once __DIR__ . '/veri.php';
require_once __DIR__ . '/dogrulama.php';
require_once __DIR__ . '/oturum.php';

oturumuBaslat();

// Yakalanmamış bir hata olursa (ör. JSON dosyası bozuk) beyaz sayfa yerine
// anlaşılır bir hata sayfası gösterilir. Hata, yazma işleminden ÖNCE
// fırlatıldığı için dosyalara hiçbir şey yazılmamış olur.
set_exception_handler('hataSayfasiGoster');
