<?php
// skor_kaydet.php - Oyun bitince JavaScript buraya POST eder; JSON cevap doner.
require __DIR__ . '/includes/baslat.php';
header('Content-Type: application/json; charset=utf-8');

function cevap(int $kod, array $veri): void
{
    http_response_code($kod);
    echo json_encode($veri, JSON_UNESCAPED_UNICODE);
    exit;
}

if (!postMu()) {
    cevap(405, ['hata' => 'Yalnızca POST.']);
}
if (!girisYapildiMi()) {
    cevap(401, ['hata' => 'Skor için giriş yapmalısın.']);
}
$csrf = $_POST['csrf'] ?? '';
if (!is_string($csrf) || !hash_equals(csrfAnahtari(), $csrf)) {
    cevap(403, ['hata' => 'Güvenlik anahtarı geçersiz, sayfayı yenile.']);
}

$id = alanDegeri($_POST, 'oyun_id');
$puan = alanDegeri($_POST, 'puan');
if (!gecerliIdMi($id) || idIleBul(okuJson(OYUN_DOSYASI), $id) === null) {
    cevap(404, ['hata' => 'Oyun bulunamadı.']);
}
if (tamSayiHatasi('Puan', $puan, 1, EN_YUKSEK_PUAN) !== null) {
    cevap(422, ['hata' => 'Geçersiz puan.']);
}

$rekorMu = skorKaydet($id, $_SESSION['kullanici_id'], $_SESSION['kullanici_adi'], (int) $puan);
cevap(200, ['rekor' => $rekorMu]);
