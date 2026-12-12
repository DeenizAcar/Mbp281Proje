# ANLATIM — Sunum Çalışma Notları

## 30 saniyede

"Her PHP sayfası önce `includes/baslat.php`'yi çağırır; fonksiyonlar yüklenir, oturum açılır. Form gelince
önce CSRF anahtarını, sonra `dogrulama.php` ile alanları kontrol ederim. Geçerliyse `veri.php` JSON dosyasını
güvenli şekilde günceller ve yönlendiririm. Oyunların kendisi JavaScript'tir; bitince puanı `skor_kaydet.php`'ye yollar."

## Katmanlar

| Katman | Dosya |
|---|---|
| Sayfalar | `index.php`, `oyun.php`, `*_form.php`, `*_sil.php` |
| Veri (dosyaya yalnızca burası dokunur) | `includes/veri.php` |
| Doğrulama | `includes/dogrulama.php` |
| Oturum, roller, CSRF | `includes/oturum.php` |
| Oyun çerçevesi | `assets/js/cerceve.js` |
| Oyunlar | `assets/js/oyunlar/<motor>.js` |

## Bir oyun nasıl çalışır?

1. `index.php` → `oyunlar.json` okunur, filtrelenir, kartlar basılır.
2. `oyun.php?id=…` → kaydın `motor` alanına göre `assets/js/oyunlar/<motor>.js` yüklenir.
3. Motor `Oyun({ alt, baslat(sahne, api) })` çağırır. `cerceve.js` "Başla" ekranını, puanı, sesi ve oyun sonunu yönetir.
4. `api.bekle / tekrar / kare / dinle` ile açılan zamanlayıcı ve dinleyiciler oyun bitince kendiliğinden temizlenir.
5. `api.bitir(puan)` → `fetch('skor_kaydet.php')` → `skorKaydet()` yalnızca daha yüksek puanı yazar.

## Sorulabilecek sorular

**Neden JSON, veritabanı değil?** Küçük veri, kurulum gerektirmiyor. Yazma `flock` + geçici dosya + `rename`
ile yapılıyor; dosya yarım kalmıyor. JSON bozuksa `VeriHatasi` fırlatılıyor ve üzerine yazılmıyor.

**CSRF nedir?** Başka bir sitenin, girişli kullanıcının tarayıcısından istek yollaması. Her POST'ta oturuma
özel rastgele anahtar `hash_equals` ile karşılaştırılıyor (skor gönderiminde de).

**XSS'i nasıl engelledin?** PHP'de her çıktı `e()` (`htmlspecialchars`) ile; JavaScript'te kullanıcı verisi
`textContent` ile yazılıyor.

**Silme neden iki adımlı?** GET yalnızca onay sayfası gösterir; silme POST + CSRF ile olur.

**Roller nasıl çalışıyor?** `kullanicilar.json`'daki `rol` girişte oturuma yazılır. `yoneticiGerekli()` oyun
ekleme/düzenleme/silmeyi korur; `sahibiVeyaYonetici()` yorum ve skorları korur.

**Skor hilesi yapılabilir mi?** Evet. Puan tarayıcıda hesaplanıyor. Sunucu giriş, CSRF, oyun kimliği ve
sayı aralığını kontrol eder ama oyunun gerçekten oynandığını bilemez. Engellemek için oyun mantığının
sunucuda da doğrulanması gerekirdi.

**Yeni oyun nasıl eklenir?** Kod: `assets/js/oyunlar/yeni.js` içine `Oyun({...})`. Sonra yönetici
"+ Oyun ekle" ile kartını açıp motor olarak `yeni`'yi seçer.

## Canlı gösterim sırası (≈5 dk)

1. Ana sayfa: arama, kategori, sıralama; sayfayı yeniden aç → seçim hatırlandı.
2. İki oyun oyna (Refleks Tuzağı, Mutfak Simyası).
3. Üye ol → bir oyun bitir → skor tablosunda görün.
4. Yorum ekle, düzenle, sil (onay ekranı).
5. `dm` ile gir → oyun ekle, sil (bağlı yorum/skor sayısı onayda yazıyor).
6. `…/data/kullanicilar.json` → 403.
7. `php tests/test.php`.
