<?php
// =====================================================================
// oturum.php — Giriş, çıkış, sayfa koruması ve CSRF koruması.
// Giriş yapınca kullanıcının id'si $_SESSION'a yazılır; korunan her sayfa
// ve her veri değiştiren işlem önce girisGerekli() ile bunu kontrol eder.
// =====================================================================

function oturumuBaslat(): void
{
    // Sadece sunucunun ürettiği oturum kimliklerini kabul et
    ini_set('session.use_strict_mode', '1');
    // Oturum çerezine JavaScript erişemesin, başka sitelerden gelen POST'larda gönderilmesin
    session_set_cookie_params(['httponly' => true, 'samesite' => 'Lax']);
    session_name('SIKINTIYOK');
    session_start();
}

function girisYapildiMi(): bool
{
    return isset($_SESSION['kullanici_id']);
}

// Korunan sayfaların en başında çağrılır. Giriş yoksa giriş sayfasına gönderir.
function girisGerekli(): void
{
    if (!girisYapildiMi()) {
        mesajEkle('hata', 'Bu sayfayı görmek için önce giriş yapmalısınız.');
        yonlendir('giris.php');
    }
    // Korunan sayfalar tarayıcı önbelleğine alınmasın: çıkıştan sonra "geri" tuşu
    // eski sayfayı önbellekten gösteremez, sunucuya sorar ve giriş sayfasına yönlenir.
    header('Cache-Control: no-store, no-cache, must-revalidate');
}

// kullanicilar.json içinde kullanıcı adı ve parolası eşleşen kullanıcıyı bulur.
// Parola düz metin olarak saklanmaz; password_verify girilen parolayı
// kayıtlı hash ile karşılaştırır. Bulunamazsa null döner.
function kullaniciDogrula(string $kullaniciAdi, string $parola): ?array
{
    foreach (okuJson(KULLANICI_DOSYASI) as $kullanici) {
        if ($kullanici['kullanici_adi'] === $kullaniciAdi
            && password_verify($parola, $kullanici['parola_hash'])) {
            return $kullanici;
        }
    }
    return null;
}

// Başarılı girişten sonra oturuma kullanıcıyı yazar.
// session_regenerate_id(true): girişten önceki oturum kimliği geçersiz olur
// (session fixation saldırısına karşı).
function girisYap(array $kullanici): void
{
    session_regenerate_id(true);
    $_SESSION['kullanici_id'] = $kullanici['id'];
    $_SESSION['kullanici_adi'] = $kullanici['kullanici_adi'];
    $_SESSION['rol'] = $kullanici['rol'] ?? 'oyuncu';
}

// Oturumdaki her şeyi siler, oturum çerezini geçersiz kılar.
function cikisYap(): void
{
    $_SESSION = [];
    $ayar = session_get_cookie_params();
    setcookie(session_name(), '', time() - 3600, $ayar['path'], $ayar['domain'], $ayar['secure'], $ayar['httponly']);
    session_destroy();
}

// ---------- CSRF koruması ----------
// Her oturuma rastgele bir anahtar verilir ve her POST formuna gizli alan olarak konur.
// Başka bir site kullanıcı adına form gönderse bile bu anahtarı bilemeyeceği için işlem reddedilir.

function csrfAnahtari(): string
{
    if (empty($_SESSION['csrf'])) {
        $_SESSION['csrf'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf'];
}

// Formların içine konacak gizli alan
function csrfAlani(): string
{
    return '<input type="hidden" name="csrf" value="' . e(csrfAnahtari()) . '">';
}

// POST işlemlerinin başında çağrılır. Anahtar tutmazsa işlem yapılmadan geri gönderilir.
function csrfKontrol(string $geriAdres): void
{
    $gelen = $_POST['csrf'] ?? '';
    if (!is_string($gelen) || !hash_equals(csrfAnahtari(), $gelen)) {
        mesajEkle('hata', 'Güvenlik anahtarı geçersiz veya süresi dolmuş. Sayfayı yenileyip tekrar deneyin; hiçbir veri değiştirilmedi.');
        yonlendir($geriAdres);
    }
}

function postMu(): bool
{
    return $_SERVER['REQUEST_METHOD'] === 'POST';
}

function yoneticiMi(): bool
{
    return girisYapildiMi() && ($_SESSION['rol'] ?? '') === 'yonetici';
}

function yoneticiGerekli(): void
{
    girisGerekli();
    if (!yoneticiMi()) {
        mesajEkle('hata', 'Bu işlem için yönetici hesabı gerekiyor. Hiçbir veri değiştirilmedi.');
        yonlendir('index.php');
    }
}

// Kaydi yalnizca sahibi veya yonetici degistirebilir
function sahibiVeyaYonetici(array $kayit): bool
{
    return girisYapildiMi() && ($kayit['kullanici_id'] === $_SESSION['kullanici_id'] || yoneticiMi());
}
