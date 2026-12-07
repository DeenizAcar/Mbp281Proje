<?php
// =====================================================================
// ayarlar.php — Uygulamanın her yerinde kullanılan sabitler.
// Dosya yolları ve "izin verilen değerler" listeleri tek yerde durur;
// doğrulama, formlar ve filtreler bu listeleri okur.
// =====================================================================

date_default_timezone_set('Europe/Istanbul');

// JSON dosyalarının klasörü. Normalde proje içindeki data/ klasörüdür.
// Test betiği KD_VERI_KLASORU ortam değişkeniyle geçici bir klasör verir,
// böylece testler gerçek verilere dokunmaz.
define('VERI_KLASORU', getenv('KD_VERI_KLASORU') ?: dirname(__DIR__) . '/data');

define('KULLANICI_DOSYASI', VERI_KLASORU . '/users.json');
define('KAMPANYA_DOSYASI', VERI_KLASORU . '/kampanyalar.json');
define('NPC_DOSYASI', VERI_KLASORU . '/npc_ve_karakterler.json');
define('SEANS_DOSYASI', VERI_KLASORU . '/seans_notlari.json');

// Formlarda seçilebilen, doğrulamada kabul edilen değerler
const KAMPANYA_DURUMLARI = ['Hazırlıkta', 'Aktif', 'Tamamlandı'];
const NPC_TURLERI = ['NPC', 'Oyuncu', 'Canavar'];

// Sıralama seçenekleri: anahtar URL'de gider, değer ekranda görünür
const KAMPANYA_SIRALAMALARI = [
    'yeni'   => 'En yeni eklenen',
    'eski'   => 'En eski eklenen',
    'ad'     => 'Ada göre (A–Z)',
    'oyuncu' => 'Oyuncu sayısı (çoktan aza)',
];
const NPC_SIRALAMALARI = [
    'onem' => 'Önem (yüksekten)',
    'ad'   => 'Ada göre (A–Z)',
];
