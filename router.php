<?php
// =====================================================================
// router.php — YALNIZCA PHP'nin yerleşik test sunucusu (php -S) için.
// XAMPP/Apache, data/ klasöründeki .htaccess dosyasını okuyup erişimi engeller;
// php -S ise .htaccess okumaz. Bu dosya aynı korumayı php -S'te sağlar.
// Kullanım: php -S localhost:8000 router.php
// =====================================================================

$yol = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);

// data/, includes/, tests/ klasörleri ve nokta ile başlayan dosyalar (.git, .htaccess) dışarıya kapalı
if (preg_match('#^/(data|includes|tests)(/|$)#i', $yol) || strpos($yol, '/.') !== false) {
    http_response_code(403);
    echo '403 - Bu dosyaya tarayıcıdan erişilemez.';
    return true;
}

// Diğer her şeyi (php sayfaları, css, js) sunucu normal şekilde verir
return false;
