# Kampanya Defteri

Dungeons & Dragons oynatan bir **Zindan Efendisi (Dungeon Master)** için kampanya, NPC/karakter ve
seans notu yönetim uygulaması. İnternet Programcılığı II dönem projesidir.

Saf **PHP 8 + HTML + CSS + JavaScript** ile yazıldı; framework, Composer paketi veya veritabanı yok.
Veriler `data/` klasöründeki **JSON dosyalarında** tutulur.

---

## Çalışan özellikler

| # | Özellik | Ayrıntı |
|---|---|---|
| 1 | **Kampanya yönetimi** | Ekle, listele, düzenle, sil. Durum rozetleri (Hazırlıkta / Aktif / Tamamlandı), etiketler, özet. |
| 2 | **NPC / karakter ve seans notları** | Her kampanyanın içinde NPC/Oyuncu/Canavar kayıtları (önem 1–5 yıldız) ve tarihli seans notları; hepsinde ekle/listele/düzenle/sil. |
| 3 | **Arama, filtre, sıralama + tercihler** | Kampanyalarda metin araması, durum filtresi, 4 sıralama; NPC'lerde tür filtresi ve sıralama. Seçimler ve tema (koyu / açık) **localStorage**'da hatırlanır. |
| ★ | **Bonus: İnisiyatif sırası** | Kampanya sayfasında, JavaScript ile çalışan savaş sırası aracı (d20 atma, tur sayacı). Veri kaydetmez. |

Ayrıca:

- **Giriş / çıkış:** `password_hash` ile saklanan parola, `password_verify` ile doğrulama, PHP session,
  girişte `session_regenerate_id`, POST ile çıkış.
- **Güvenlik:** tüm çıktılarda `htmlspecialchars`, tüm POST formlarında CSRF anahtarı, silme yalnızca
  POST ile ve onay sayfasından sonra, `data/` klasörü tarayıcıya kapalı.
- **Doğrulama:** tüm alanlar PHP'de kontrol edilir (boş, uzunluk, tam sayı aralığı, izinli değer,
  gerçek tarih). Hata mesajı hangi alanın nasıl düzeltileceğini söyler; yazılanlar formda kalır.
- **Mesajlar:** başarı/hata mesajları, liste boşken “Henüz kayıt eklenmedi”, filtre sonuç vermezse
  “Uygun kayıt bulunamadı”, olmayan id istenirse veri değiştirilmeden anlaşılır hata.
- **Güvenli JSON yazma:** `flock` kilidi + geçici dosya + `rename`. Dosya bozuksa veri asla ezilmez.
- **Kaydedilmemiş değişiklik uyarısı:** formda değişiklik varken “Vazgeç”e basılırsa veya sayfa
  kapatılırsa “Kaydetmeden çıkılsın mı?” diye sorulur. Çıkış yaparken de onay istenir.
- **Mobil uyumlu**, iki tema (koyu parşömen / açık parşömen).

---

## Kurulum

### XAMPP (Windows)

1. Proje klasörünü `C:\xampp\htdocs\kampanya-defteri` olacak şekilde kopyalayın
   (klasörün içinde doğrudan `index.php` görünmeli).
2. XAMPP Control Panel'den **Apache**'yi başlatın (MySQL gerekmez).
3. Tarayıcıda açın: **http://localhost/kampanya-defteri/**
   - Apache portunu değiştirdiyseniz (ör. 8080): `http://localhost:8080/kampanya-defteri/`

### MAMP (macOS)

1. Klasörü `/Applications/MAMP/htdocs/kampanya-defteri` olarak kopyalayın.
2. MAMP'ı açıp **Start** deyin.
3. Tarayıcıda açın: **http://localhost:8888/kampanya-defteri/** (MAMP'ın varsayılan Apache portu 8888)

> `data/` klasörüne **yazma izni** olmalı (XAMPP'ta varsayılan olarak vardır; macOS'ta gerekirse
> `chmod 775 data`). Apache'nin `.htaccess` dosyalarını okuması için `AllowOverride All` gerekir;
> XAMPP ve MAMP'ta htdocs için bu varsayılan ayardır.

### Alternatif: PHP'nin yerleşik sunucusu

```bash
php -S localhost:8000 router.php
```
Sonra **http://localhost:8000/** açılır. (`router.php`, Apache'deki `.htaccess` korumasının
`php -S` karşılığıdır; onsuz çalıştırmayın.) XAMPP'ta PHP'nin yolu: `C:\xampp\php\php.exe`.

Gereksinim: **PHP 8.0 veya üstü** (XAMPP 8.x ile gelir). Ek eklenti gerekmez (`json`, `mbstring`, `session` standart).

---

## Deneme hesabı

| Kullanıcı adı | Parola |
|---|---|
| `dm` | `ejderha123` |

Parola `data/users.json` içinde düz metin olarak değil, **hash** olarak durur. Üyelik ekranı yoktur.
Parolayı değiştirmek için yeni hash üretip `users.json`'daki `parola_hash` alanına yapıştırın:

```bash
php -r "echo password_hash('yeni-parola', PASSWORD_DEFAULT), PHP_EOL;"
```

---

## Veri dosyaları

Tümü `data/` klasöründedir. Bu klasör `data/.htaccess` ile tarayıcıya kapalıdır
(`http://localhost/kampanya-defteri/data/users.json` → **403**).

| Dosya | İçerik |
|---|---|
| `data/users.json` | `id`, `kullanici_adi`, `parola_hash` |
| `data/kampanyalar.json` | `id`, `ad`, `dunya`, `sistem`, `durum`, `oyuncu_sayisi`, `ozet`, `etiketler` (dizi), `olusturma_tarihi` |
| `data/npc_ve_karakterler.json` | `id`, `kampanya_id`, `ad`, `tur` (NPC/Oyuncu/Canavar), `aciklama`, `onem` (1–5) |
| `data/seans_notlari.json` | `id`, `kampanya_id`, `tarih` (YYYY-AA-GG), `baslik`, `not` |

- Her kaydın `id`'si rastgele 16 karakterlik bir metindir (ör. `c1a0e5f2b7d94a31`) ve hiç değişmez.
- Örnek veriler tamamen **sentetiktir** (4 kampanya, 8 NPC, 6 seans notu); gerçek kişisel veri yoktur.
- Örnek verilere dönmek için: `git checkout -- data/`
- Yazma sırasında oluşan `*.lock` / `*.tmp` dosyaları `.gitignore`'dadır.

**Yapılandırma:** Gizli anahtar veya şifre gerektiren bir ayar yoktur. Tüm sabitler
`includes/ayarlar.php` içindedir. İsteğe bağlı tek ayar `KD_VERI_KLASORU` ortam değişkenidir:
verilirse JSON dosyaları o klasörden okunur (test betiği bunu kullanır).

---

## localStorage'da saklanan tercihler

| Anahtar | Örnek değer | Ne işe yarar |
|---|---|---|
| `kd_tema` | `"koyu"` / `"acik"` | Tema; sayfa çizilmeden önce okunup uygulanır. |
| `kd_kampanya_filtre` | `{"q":"kül","durum":"Aktif","sirala":"ad"}` | Kampanya listesindeki son arama/filtre/sıralama. Liste sayfası parametresiz açılırsa otomatik uygulanır. “Temizle” siler. |
| `kd_npc_filtre` | `{"tur":"Canavar","npc_sirala":"onem"}` | Kampanya sayfasındaki NPC tür filtresi ve sıralaması. |

Parola, hash, oturum bilgisi veya giriş yetkisi localStorage'a **asla** yazılmaz. Oturum yalnızca
sunucudaki PHP session'da tutulur.

---

## Dosya yapısı

```
kampanya-defteri/
├── index.php              Giriş sayfası
├── cikis.php              Çıkış (yalnızca POST)
├── kampanyalar.php        Kampanya listesi + arama/filtre/sıralama
├── kampanya.php           Kampanya detayı: NPC'ler, seans notları, inisiyatif aracı
├── kampanya_form.php      Kampanya ekle / düzenle
├── kampanya_sil.php       Kampanya silme onayı + silme
├── npc_form.php           NPC ekle / düzenle
├── npc_sil.php            NPC silme onayı + silme
├── seans_form.php         Seans notu ekle / düzenle
├── seans_sil.php          Seans notu silme onayı + silme
├── router.php             Yalnızca "php -S" için erişim koruması
├── includes/              (tarayıcıya kapalı)
│   ├── baslat.php         Her sayfanın ilk satırı: dosyaları yükler, oturumu açar
│   ├── ayarlar.php        Sabitler: dosya yolları, izinli değerler
│   ├── veri.php           okuJson, yazJson, kayitEkle/Guncelle/Sil, filtre ve sıralama
│   ├── dogrulama.php      kampanyaDogrula, npcDogrula, seansDogrula
│   ├── oturum.php         giriş/çıkış, girisGerekli, CSRF
│   ├── yardimci.php       e(), yonlendir, mesajlar, küçük yardımcılar
│   ├── ust.php / alt.php  Ortak sayfa üstü ve altı
├── assets/css/stil.css    Tüm görünüm, iki tema
├── assets/js/uygulama.js  Tema, filtre hafızası, onaylar, değişiklik uyarısı
├── assets/js/inisiyatif.js İnisiyatif sırası aracı
├── data/                  JSON dosyaları (tarayıcıya kapalı)
├── tests/test.php         Uçtan uca test betiği
├── README.md
└── ANLATIM.md             Sunum çalışma notları
```

**İsimlendirme:** Kodun tamamında **Türkçe** isimler kullanıldı. Fonksiyon ve değişkenler
`camelCase` (`kampanyaEkle`, `$hatalar`), sabitler `BUYUK_HARF` (`KAMPANYA_DOSYASI`), JSON alanları
ve form alanları ödevdeki veri modeline uygun `alt_cizgi` (`oyuncu_sayisi`, `kampanya_id`).
Kod içinde Türkçe karakter kullanılmadı (ı, ş, ğ yok); arayüz metinleri tam Türkçedir.

---

## Testler

```bash
C:\xampp\php\php.exe tests\test.php     # Windows / XAMPP
php tests/test.php                      # macOS / Linux
```

Betik, `data/*.json` dosyalarını `tests/calisma/` klasörüne kopyalar, uygulamayı bu kopyayla
`php -S 127.0.0.1:8000` üzerinde başlatır ve tarayıcı gibi (çerez + CSRF dahil) istek gönderir.
Gerçek verilere dokunmaz. **8000 portu boş olmalıdır.** Son çalıştırma: **78/78 başarılı**.

Kapsanan durumlar: doğru/yanlış parola, boş giriş, girişte oturum kimliğinin yenilenmesi, giriş
yapmadan korunan sayfa / ekleme / silme, çıkıştan sonra erişim, CSRF'siz istekler, `data/` ve
`includes/` erişimi, ekleme/listeleme/güncelleme/silme, aynı adlı iki kayıt, güncellemede kopya
oluşmaması, silmede diğerlerinin korunması, olmayan/hatalı id, boş alan, negatif sayı, metin/ondalık
sayı, izinsiz değer, çok uzun metin, dizi olarak gönderilen alan, geçersiz tarih, XSS denemesi,
bozuk JSON'da verinin ezilmemesi, sunucu yeniden başlatılınca kalıcılık, kampanya silinince bağlı
kayıtların silinmesi, arama/filtre/sıralama, boş liste mesajları, sunucu günlüğünde PHP uyarısı olmaması.

---

## Bilinen eksikler / sınırlar

- **Tek kullanıcı için tasarlandı.** Kilit yalnızca yazma anını korur; iki kişi aynı anda aynı
  dosyayı düzenlerse sonra kaydeden kazanır (önceki değişiklik kaybolabilir). Tek DM'in kullandığı
  bir uygulamada pratikte sorun olmaz.
- Kampanya silme üç dosyayı sırayla değiştirir. Arada bir hata olursa kampanya silinmiş ama bazı
  NPC/notlar geride kalmış olabilir; bunlar hiçbir sayfada görünmez, başka veriyi bozmaz.
- Giriş denemelerinde sayı sınırı (brute-force koruması) yok.
- Parola değiştirme ve kullanıcı ekleme ekranı yok (ödev gereği tek deneme hesabı).
- Yazı tipleri (Cinzel, EB Garamond) Google Fonts'tan gelir; internet yoksa Georgia'ya düşer.
- Alfabetik sıralama Türkçe harfleri (ç, ğ, ı, ö, ş, ü) doğru yere koyar ama tam bir dil
  kuralları kütüphanesi (intl/Collator) kullanmaz; XAMPP'ta bu eklenti varsayılan kapalıdır.
- İnisiyatif sırası bilerek kaydedilmez; sayfa yenilenince sıfırlanır.
- Oturum çerezi `Secure` işaretli değil (localhost HTTP üzerinde çalıştığı için).

---

## Yapay Zekâ Kullanım Beyanı

Bu projenin kodu, testleri ve dokümanları yapay zekâ asistanı (Claude) yardımıyla hazırlandı.
Kodun tamamını okuyup anlamak ve sunumda açıklamak öğrencinin sorumluluğundadır. Çalışma notları
için `ANLATIM.md` dosyasına bakın.
