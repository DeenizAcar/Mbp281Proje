# 🎈 Sıkıntı Yok

Canı sıkılanlar için 18 küçük tarayıcı oyunundan oluşan bir site. İnternet Programcılığı II dönem projesidir.

Saf **PHP 8 + HTML + CSS + JavaScript** ile yazıldı; framework, Composer paketi veya veritabanı yok.
Veriler `data/` klasöründeki **JSON dosyalarında** tutulur.

## Oyunlar

| Oyun | Ne yapılır | Kategori |
|---|---|---|
| ⚡ Refleks Tuzağı | Yalnızca yeşilde bas, sahte renklere kanma | Refleks |
| 🎯 Göz Kararı | Süre, orta nokta, nokta sayısı, açı, doluluk tahmini | Zekâ |
| 🍲 Mutfak Simyası | Malzemeleri birleştirip yiyecek keşfet | Zekâ |
| 🤝 Pazarlık Ustası | Satıcıyı kaçırmadan fiyatı kır | Şans & Strateji |
| 🫖 Çay Ocağı | Tıklayarak büyüyen çay işletmesi | Rahatlama |
| 🪰 Sinek Avı | Sinekleri ez, arılara dokunma | Refleks |
| 🐛 Aç Tırtıl | Yaprak ye, uza, taşlara çarpma | Macera |
| 🃏 Kaçak Kartlar | Eşleştirme; kartlar ara sıra yer değiştirir | Zekâ |
| 🎹 Nota Tekrarı | Ezgiyi tekrarla, bazen tersten | Zekâ |
| 🔤 Harf Çorbası | Karışık harflerden kelime bul | Kelime |
| 🗺️ Define Avı | Uzaklık ipuçlarıyla sandık bul | Macera |
| 🏗️ Kule Dik | Blokları doğru anda bırak | Refleks |
| 🫧 Patpat Naylon | Kabarcık patlat | Rahatlama |
| 🔴 Sakın Basma | Basmaman gereken düğme | Rahatlama |
| 🌧️ Yağan Kelimeler | Kelimeler düşmeden yaz | Kelime |
| 🧮 Hesap Makinesi Yok | 60 saniyelik zihinden işlem | Zekâ |
| 🔦 Fener Labirenti | Karanlıkta anahtarı bul, kapıdan çık | Macera |
| 🎲 Zar Cesareti | Robota karşı "bir daha at mı, sakla mı?" | Şans & Strateji |

## Site özellikleri

- **Arama, kategori filtresi, 4 sıralama** (önerilen, en çok oynanan, en çok beğenilen, ada göre); seçimler hatırlanır.
- **Favoriler** (♡), **"Bana bir oyun seç"** düğmesi, açık / koyu tema, telefon uyumu.
- **Üyelik ve giriş:** parolalar `password_hash` ile saklanır. Giriş yapmadan da oynanır.
- **Skor tablosu:** her oyuncunun her oyundaki en iyi skoru.
- **Yorumlar:** 1–5 yıldız; ekle, düzenle, sil.
- **Yönetici:** oyun kartı ekle, düzenle, sil.
- **Onaylar:** her silmede "Sil / Vazgeç", çıkışta "Programdan çıkmak istiyor musunuz?", yarım kalan oyunda ve kaydedilmemiş formda uyarı.

## Kurulum

**XAMPP:** Klasörü `C:\xampp\htdocs\sikinti-yok` olarak kopyalayın, Apache'yi başlatın,
`http://localhost/sikinti-yok/` adresini açın (XAMPP Apache varsayılan portu 80; portu değiştirdiyseniz ör. `http://localhost:8080/sikinti-yok/`). MAMP için klasör `/Applications/MAMP/htdocs/sikinti-yok`, adres `http://localhost:8888/sikinti-yok/`.

**PHP'nin yerleşik sunucusu:**

```bash
php -S localhost:8000 router.php
```

XAMPP'ta PHP'nin yolu `C:\xampp\php\php.exe`. Gereksinim: PHP 8.0+. `data/` klasörüne yazma izni gerekir.

## Deneme hesabı

| Kullanıcı adı | Parola | Rol |
|---|---|---|
| `dm` | `ejderha123` | yönetici |

"Üye ol" ile açılan hesaplar **oyuncu** rolündedir.

## Veri dosyaları

| Dosya | İçerik |
|---|---|
| `data/kullanicilar.json` | `id`, `kullanici_adi`, `rol`, `parola_hash` |
| `data/oyunlar.json` | `id`, `ad`, `aciklama`, `nasil`, `kategori`, `emoji`, `renk`, `motor` |
| `data/skorlar.json` | `id`, `oyun_id`, `kullanici_id`, `kullanici_adi`, `puan`, `tarih` |
| `data/yorumlar.json` | `id`, `oyun_id`, `kullanici_id`, `kullanici_adi`, `yildiz`, `metin`, `tarih` |

`data/` klasörü tarayıcıya kapalıdır. Üye olan herkes `kullanicilar.json`'a yazılır; commit etmeden önce kontrol edin.

## Tarayıcıda (localStorage) saklananlar

`sy_tema`, `sy_filtre`, `sy_favori`, `sy_ses`, `sy_rekor_<oyun>` ve sonsuz oyunların ilerlemesi (`sy_kayit_<oyun>`).
Parola veya oturum bilgisi **saklanmaz**.

## Dosya yapısı

```
index.php          Oyun listesi (arama / filtre / sıralama)
oyun.php           Oyun sahnesi, skor tablosu, yorumlar
skor_kaydet.php    Skoru kaydeder (JSON cevap)
oyun_form.php      Oyun ekle / düzenle       oyun_sil.php
yorum_form.php     Yorum düzenle             yorum_sil.php
profil.php         Kendi skor ve yorumların  skor_sil.php
giris.php  kayit.php  cikis.php
router.php         "php -S" için erişim koruması
includes/          Ayarlar, veri, doğrulama, oturum, sayfa üstü/altı
assets/js/cerceve.js     Oyunların ortak çerçevesi
assets/js/oyunlar/*.js   18 oyun motoru
assets/js/uygulama.js    Tema, onaylar, filtre hafızası, favoriler
```

## Testler

```bash
C:\xampp\php\php.exe tests\test.php
```

Verinin bir kopyasıyla `127.0.0.1:8010` üzerinde sunucu açar ve 41 kontrol yapar (giriş, üyelik, CSRF,
XSS, skor, yorum, oyun yönetimi, bozuk dosya). Gerçek veriye dokunmaz.

## Bilinen sınırlar

- Skorlar tarayıcıda hesaplanır; teknik bilgisi olan biri sahte puan gönderebilir.
- Aynı anda iki yazma olursa sonra kaydeden kazanır.
- Giriş denemesi ve üyelik sayısı sınırı yok.

## Eski proje

Önceki ödev ("Kampanya Defteri") `kampanya-defteri-odevi` git etiketinde duruyor.

## Yapay Zekâ Kullanım Beyanı

Bu projenin kodu, testleri ve dokümanları yapay zekâ asistanı (Claude) yardımıyla hazırlandı.
Kodun tamamını okuyup anlamak ve sunumda açıklamak öğrencinin sorumluluğundadır. Çalışma notları: `ANLATIM.md`.

## Canlı sürüm (GitHub Pages)

**https://deenizacar.github.io/Mbp281Proje/**

Pages PHP çalıştıramadığı için `statik/olustur.php`, `oyunlar.json`'dan statik bir sürüm üretir
(`.github/workflows/pages.yml` her push'ta bunu yayınlar). Canlı sürümde 18 oyun, arama, filtre ve favoriler vardır;
üyelik, ortak skor tablosu ve yorumlar yalnızca PHP sürümündedir.
