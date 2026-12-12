<?php
// =====================================================================
// ayarlar.php - Uygulamanin her yerinde kullanilan sabitler.
// =====================================================================
date_default_timezone_set('Europe/Istanbul');

// JSON klasoru. Test betigi KD_VERI_KLASORU ile gecici klasor verir.
define('VERI_KLASORU', getenv('KD_VERI_KLASORU') ?: dirname(__DIR__) . '/data');

define('KULLANICI_DOSYASI', VERI_KLASORU . '/kullanicilar.json');
define('OYUN_DOSYASI', VERI_KLASORU . '/oyunlar.json');
define('SKOR_DOSYASI', VERI_KLASORU . '/skorlar.json');
define('YORUM_DOSYASI', VERI_KLASORU . '/yorumlar.json');

const KATEGORILER = ['Refleks', 'Zekâ', 'Kelime', 'Şans & Strateji', 'Rahatlama', 'Macera'];
const SIRALAMALAR = [
    'onerilen' => 'Önerilen sıra',
    'populer'  => 'En çok oynanan',
    'puan'     => 'En çok beğenilen',
    'ad'       => 'Ada göre (A–Z)',
];
const EN_YUKSEK_PUAN = 10000000;

// Oyun motorlari: assets/js/oyunlar/<motor>.js dosyalari
function motorListesi(): array
{
    $liste = [];
    foreach (glob(dirname(__DIR__) . '/assets/js/oyunlar/*.js') as $dosya) {
        $liste[] = basename($dosya, '.js');
    }
    return $liste;
}
