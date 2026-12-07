# ANLATIM — Sunum Çalışma Notları

Bu dosya, projeyi hocaya anlatırken kullanmak için hazırlandı: her özelliğin verisi nereden gelip
nereye gidiyor, hangi dosya ve fonksiyon ne yapıyor, neden böyle tasarlandı, hangi sorular gelebilir.

---

## 0. Büyük resim (30 saniyede anlatım)

> “Her sayfa en başta `includes/baslat.php`'yi çağırır; bu dosya fonksiyonları yükler ve oturumu
> başlatır. Korunan sayfalar `girisGerekli()` ile giriş kontrolü yapar. Form gelince önce CSRF
> anahtarını, sonra `dogrulama.php`'deki fonksiyonla alanları kontrol ederim. Veri geçerliyse
> `veri.php`'deki fonksiyon JSON dosyasını okur, kaydı id'sine göre ekler/değiştirir/siler ve
> dosyayı güvenli şekilde geri yazar. Sonra başka sayfaya yönlendiririm (PRG), mesaj oturum
> üzerinden bir kere gösterilir.”

Katmanlar:

| Katman | Dosya | Görevi |
|---|---|---|
| Sayfalar | `index.php`, `kampanyalar.php`, `kampanya_form.php` … | İsteği alır, fonksiyonları çağırır, HTML basar |
| Doğrulama | `includes/dogrulama.php` | Formdan gelen veriyi kontrol eder, `[veri, hatalar]` döndürür |
| Veri | `includes/veri.php` | JSON okuma/yazma ve kayıt işlemleri — **dosyaya yalnızca burası dokunur** |
| Oturum | `includes/oturum.php` | Giriş, çıkış, sayfa koruması, CSRF |
| Yardımcı | `includes/yardimci.php` | `e()`, `yonlendir()`, mesajlar, küçük biçimlendirmeler |
| Görünüm | `includes/ust.php`, `alt.php`, `assets/css/stil.css` | Ortak HTML ve stil |
| Tarayıcı | `assets/js/uygulama.js`, `inisiyatif.js` | Tema, filtre hafızası, onaylar; **veri kaydetmez** |

---

## 1. Kampanya ekleme: form → doğrulama → JSON → liste

1. Kullanıcı **“+ Yeni Kampanya”**ya tıklar → `kampanya_form.php` (GET) açılır.
   - `girisGerekli()` → giriş yoksa `index.php`'ye yönlendirir.
   - `$_GET['id']` boş olduğu için **ekleme modu**; `$form` varsayılan değerlerle dolar.
   - Formun içinde `csrfAlani()` gizli CSRF anahtarını basar.
2. Kullanıcı formu gönderir → aynı dosya, bu kez **POST**.
   - `csrfKontrol()` → anahtar tutmazsa işlem yapılmadan geri gönderilir.
   - `kampanyaDogrula($_POST)` (`dogrulama.php`):
     - Her alan `alanDegeri()` ile okunur: metin değilse (ör. `ad[]=...` dizisi) boş sayılır, boşluklar atılır.
     - `uzunlukHatasi()`, `secenekHatasi()`, `tamSayiHatasi()`, `etiketHatasi()` her alan için
       ya `null` (sorun yok) ya da mesaj döndürür. `array_filter` null'ları atar → kalanlar hatalardır.
     - Dönüş: `[$veri, $hatalar]`.
3. **Hata varsa:** sayfa yönlendirme yapmadan formu tekrar basar. `hataOzeti()` üstte liste, her alanın
   altında `alanHatasi()`; kullanıcının yazdıkları `$form`'a geri konur, kaybolmaz. JSON'a hiçbir şey yazılmaz.
4. **Hata yoksa:** `kampanyaEkle($veri)` (`veri.php`)
   - `olusturma_tarihi`'ni sunucu ekler (`date('Y-m-d H:i')`).
   - `kayitEkle()` → `okuJson()` ile listeyi okur → `yeniId()` ile rastgele id üretir →
     `['id' => $id] + $kayit` ile listenin sonuna ekler → `yazJson()` ile dosyaya yazar → id'yi döndürür.
5. `mesajEkle('basari', ...)` mesajı oturuma koyar, `yonlendir('kampanya.php?id=...')` → **PRG**.
6. Tarayıcı `kampanya.php`'yi GET ile açar; `ust.php` içindeki `mesajlariAl()` mesajı bir kez gösterir ve siler.

## 2. Listeleme, arama, filtre, sıralama

`kampanyalar.php`:
1. `$_GET`'ten `q`, `durum`, `sirala` okunur. `durum` izinli listede (`KAMPANYA_DURUMLARI`) değilse,
   `sirala` izinli anahtarlarda (`KAMPANYA_SIRALAMALARI`) değilse **yok sayılır** (varsayılana döner).
2. `okuJson(KAMPANYA_DOSYASI)` → tüm kampanyalar.
3. `kampanyalariFiltrele()` → durum eşleşmeli; arama metni ad, dünya, sistem, özet ve etiketlerin
   birleşiminde geçmeli. Her iki taraf `kucukHarf()` ile küçültülür (Türkçe `I→ı`, `İ→i` dahil).
4. `kampanyalariSirala()` → `usort` ile: yeni/eski (tarih metni), ad (`siralamaAnahtari()` ile
   Türkçe harf düzeni), oyuncu sayısı.
5. Mesaj seçimi:
   - Dosyada hiç kampanya yoksa → **“Henüz kayıt eklenmedi.”**
   - Kampanya var ama filtreden hiçbiri geçmediyse → **“Uygun kayıt bulunamadı.”**
6. Her değer ekrana `e()` (= `htmlspecialchars`) ile yazılır.

NPC'ler için aynısı `kampanya.php`'de: `npcleriFiltrele()` (tür) + `npcleriSirala()` (önem / ad).

## 3. Güncelleme

1. “Düzenle” → `kampanya_form.php?id=c1a0e5f2b7d94a31`.
2. `kayitBulVeyaDon()` → id biçimi (`gecerliIdMi`: 16 hex karakter) ve kaydın varlığı kontrol edilir.
   Yoksa: “İstenen kampanya bulunamadı … Hiçbir veri değiştirilmedi.” mesajıyla listeye döner.
3. Form kayıttaki değerlerle dolar (etiket dizisi `implode(', ')` ile metne çevrilir).
4. POST → aynı doğrulama → `kampanyaGuncelle($id, $veri)` → `kayitGuncelle()`:
   - Listede **id'si eşleşen** kaydı bulur, `array_merge($eski, $yeni)` ile alanları değiştirir.
     `olusturma_tarihi` `$veri`'de olmadığı için eskisi korunur; `id` ayrıca tekrar yazılır, değişemez.
   - Kayıt bulunamazsa dosyaya **hiç yazmadan** `false` döner → yeni kayıt da oluşmaz.
5. Kayıt listede **yerinde** değiştiği için kopya oluşmaz; aynı adlı başka kayıt etkilenmez (id farklı).

## 4. Silme

1. “Sil” bağlantısı → `kampanya_sil.php?id=...` (**GET**) → sadece **onay sayfası**: neyin silineceği
   yazılır (kampanya adı + bağlı NPC ve seans notu sayısı), “Sil” / “Vazgeç”.
2. “Sil” düğmesi bir **POST** formudur → `csrfKontrol()` → `kampanyaSil($id)`:
   - `kayitSil(KAMPANYA_DOSYASI, $id)` → id'si eşleşmeyenleri yeni listeye koyar, eşleşeni atlar.
     Hiçbiri atlanmadıysa (kayıt yoksa) yazmadan `false`.
   - `kampanyayaAitleriSil()` ile o kampanyanın NPC'leri ve seans notları da silinir.
3. Diğer kampanyalar listeye aynen kopyalandığı için korunur.

NPC ve seans notu silme (`npc_sil.php`, `seans_sil.php`) aynı iki adımlı yapıdadır; yalnızca tek kaydı siler.

## 5. NPC ve seans notları

- Her kayıtta `kampanya_id` vardır (ilişki). `npc_form.php?kampanya_id=...` ile eklenir.
- Kaydetmeden önce `kayitBulVeyaDon(KAMPANYA_DOSYASI, $kampanyaId, ...)` ile kampanyanın gerçekten
  var olduğu kontrol edilir; olmayan kampanyaya kayıt eklenemez.
- Düzenlemede kampanya, formdan değil **kayıttan** okunur; `npcGuncelle()`'ye giden `$veri`'de
  `kampanya_id` olmadığı için kayıt başka kampanyaya taşınamaz (formu kurcalasalar bile).
- Doğrulama: `npcDogrula()` (ad 2–60, tür listede, önem 1–5 tam sayı, açıklama ≤1000),
  `seansDogrula()` (tarih gerçek bir YYYY-AA-GG — `2026-02-30` reddedilir, başlık 2–100, not 1–5000).

## 6. Parola hash ve oturum (session) akışı

**Giriş** (`index.php`):
1. Form POST → `csrfKontrol()` → kullanıcı adı ve parola boş mu?
2. `kullaniciDogrula($ad, $parola)` (`oturum.php`): `users.json`'u okur, kullanıcı adı eşleşen kaydın
   `parola_hash`'ini **`password_verify($parola, $hash)`** ile kontrol eder.
3. Yanlışsa: “Kullanıcı adı veya parola hatalı.” (hangisinin yanlış olduğu söylenmez).
4. Doğruysa `girisYap()`:
   - **`session_regenerate_id(true)`** → girişten önceki oturum kimliği çöpe atılır, yenisi verilir.
   - `$_SESSION['kullanici_id']` ve `$_SESSION['kullanici_adi']` yazılır.
5. Kampanyalara yönlendirilir.

**Koruma:** Her korunan sayfanın 2. satırı `girisGerekli()`: `$_SESSION['kullanici_id']` yoksa giriş
sayfasına gönderir. Ekleme, güncelleme ve silme sayfaları da bunu yaptığı için **giriş yapmadan veri
değiştiren bir POST da çalışmaz** (testte denendi). Ayrıca `Cache-Control: no-store` başlığı gönderir:
çıkıştan sonra tarayıcının “geri” tuşu eski sayfayı önbellekten gösteremez.

**Çıkış** (`cikis.php`, yalnızca POST + CSRF):
`cikisYap()` → `$_SESSION = []` → oturum çerezinin süresi geçmişe ayarlanır → `session_destroy()`.
Sonra korunan sayfalar tekrar giriş ister.

**Oturum çerezi ayarları** (`oturumuBaslat()`): `httponly` (JavaScript okuyamaz), `samesite=Lax`
(başka sitelerden gelen POST'larda gönderilmez), `use_strict_mode` (sunucunun üretmediği kimlik kabul edilmez).

**Hash nasıl üretildi?** `password_hash('ejderha123', PASSWORD_DEFAULT)` → `$2y$10$...` (bcrypt).
Hash'in içinde algoritma, maliyet ve rastgele **salt** vardır; aynı parola her seferinde farklı hash verir.

## 7. CSRF koruması

1. `csrfAnahtari()` oturuma bir kere `bin2hex(random_bytes(32))` ile rastgele anahtar koyar.
2. Her POST formunda `csrfAlani()` bu anahtarı gizli alan olarak basar.
3. Her POST işleminin başında `csrfKontrol()` gelen anahtarı `hash_equals()` ile karşılaştırır.
4. Kötü niyetli başka bir site, kullanıcının tarayıcısından form gönderse bile bu anahtarı
   bilemez → işlem reddedilir, hiçbir veri değişmez.

## 8. JSON'u güvenli okuma / yazma

**`okuJson($dosya)`**
- Dosya yoksa → `[]` (ilk çalıştırma).
- Okunamazsa / JSON bozuksa / içi liste değilse / id'siz kayıt varsa → **`VeriHatasi` fırlatır.**
- `baslat.php`'deki `set_exception_handler('hataSayfasiGoster')` bu hatayı yakalar ve anlaşılır bir
  hata sayfası gösterir. Hata, yazmadan **önce** fırlatıldığı için `yazJson()` hiç çağrılmaz →
  **bozuk dosyanın üzerine boş liste asla yazılmaz.**

**`yazJson($dosya, $liste)`**
1. `json_encode(... JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE)` → okunaklı, Türkçe karakterli JSON.
2. `kampanyalar.json.lock` dosyası açılır, **`flock(LOCK_EX)`** ile kilitlenir: aynı anda başka bir
   istek yazamaz, sırasını bekler.
3. Veri önce **geçici dosyaya** (`kampanyalar.json.ab12cd34.tmp`) yazılır.
4. **`rename(geçici, asıl)`** ile asıl dosyanın yerine konur. Yeniden adlandırma tek adımlık bir işlemdir:
   dosya ya tamamen eski ya tamamen yeni haliyle görünür. Yazma yarıda kesilirse (disk dolu, elektrik)
   sadece geçici dosya bozulur, asıl veri sağlam kalır.
5. `finally` bloğunda kilit her durumda bırakılır.

## 9. localStorage akışı

**Tema**
1. `ust.php`'nin `<head>`'indeki küçük betik, sayfa çizilmeden **önce** `localStorage.getItem('kd_tema')`
   okur ve `<html data-tema="acik">` yapar. (Önce okunduğu için ekran bir an yanlış renkte yanıp sönmez.)
2. CSS'te renkler değişkendir (`--zemin`, `--metin`…); `[data-tema="acik"]` seçicisi bunları değiştirir.
3. Menüdeki düğme → `temaDugmesiniHazirla()` → özniteliği değiştirir ve `kd_tema`'yı kaydeder.

**Filtre / sıralama**
1. Filtre formunda `data-hatirla="kd_kampanya_filtre"` özniteliği var.
2. Form gönderilirken (`submit`) `filtreHafizasiniHazirla()` seçimleri `{"q":…, "durum":…, "sirala":…}`
   olarak JSON'a çevirip kaydeder. Açılır listede seçim yapınca form kendiliğinden gönderilir.
3. Sayfa **parametresiz** açılırsa (ör. menüden “Kampanyalar”): kayıtlı seçimler okunur, forma
   yerleştirilir ve sayfa `location.replace('kampanyalar.php?q=…&durum=…')` ile o seçimlerle yeniden
   yüklenir. `replace` geçmişe kayıt eklemez, geri tuşu döngüye girmez.
4. “Temizle” → `kampanyalar.php?temizle=1` → kayıt silinir.
5. **Filtrelemeyi her zaman PHP yapar**; JavaScript yalnızca seçimi hatırlar. JS kapalı olsa da filtre çalışır.

**Ne saklanmaz:** parola, hash, oturum kimliği, giriş bilgisi. Bunlar sadece sunucudadır.

## 10. Bonus: inisiyatif sırası (`assets/js/inisiyatif.js`)

- `katilimcilar` dizisi `{ad, deger}` nesneleri tutar; `sort` ile büyükten küçüğe dizilir.
- `siradaki` sırası gelen nesnedir; “Sıradaki” ile ilerler, sona gelince `turNumarasi++`.
- Ekrana `textContent` ile yazılır (`innerHTML` değil) → isimdeki HTML kodu çalışmaz.
- Hiçbir yere kaydedilmez; bilerek kalıcı değil (ödevde “kalıcı veri gerektirmez” deniyor).

---

## 11. Tasarım kararları ve nedenleri

| Karar | Neden |
|---|---|
| **Rastgele 16 karakterlik id** (`bin2hex(random_bytes(8))`) | Liste sırası silme/sıralamayla değişir; id değişmez. Artan sayı (max+1) kullansaydım, son kayıt silinince aynı numara yeni kayda verilebilir ve eski NPC'ler yanlış kampanyaya bağlanırdı. Rastgele id tekrar etmez. |
| **Silme: GET'te onay sayfası, POST'ta silme** | Bağlantıya tıklamak (veya tarayıcının ön yüklemesi, arama motoru) veri silemesin. JavaScript kapalı olsa da onay çalışır. |
| **Hatalı formda yönlendirme yok** | PRG başarılı işlemden sonra yapılır. Hatada formu doğrudan tekrar basmak, kullanıcının yazdıklarını ve hata mesajlarını oturuma taşımadan göstermenin en basit yolu. |
| **Filtre PHP'de, hafıza JS'de** | “Uygun kayıt bulunamadı” mesajı ve filtre mantığı sunucuda tek yerde; JS sadece tercih saklar. |
| **Kampanya silinince bağlı kayıtlar da silinir** | Sahipsiz NPC/not hiçbir yerde görünmez, dosyada boşuna yer kaplar. Onay sayfasında kaç kaydın silineceği yazar. |
| **`VeriHatasi` adında kendi hata sınıfı** | Kullanıcıya gösterilecek mesajları (dosya bozuk vb.) PHP'nin iç hatalarından ayırmak için. İç hataların ayrıntısı ekrana değil log'a gider. |
| **Doğrulama fonksiyonları `null` veya mesaj döndürür** | `array_filter` ile tek satırda hata listesi çıkar; her kural kısa ve ayrı test edilebilir. |
| **Kilit ayrı `.lock` dosyasında** | Asıl dosya `rename` ile değiştirildiği için onu kilitlemek işe yaramaz; sabit kalan ayrı bir dosya kilitlenir. |
| **Türkçe camelCase isimler** | Ders Türkçe, fonksiyon adları ne yaptığını doğrudan söylüyor (`kampanyaEkle`). Kodda Türkçe karakter yok, her editörde sorunsuz. |
| **`router.php`** | `php -S` `.htaccess` okumaz; test sunucusunda da `data/` kapalı kalsın diye. |

---

## 12. Hocanın sorabileceği 15 soru

**1. Neden id kullandın, liste sırası yetmez miydi?**
Sıra, silme ve sıralamayla değişir. 3. kaydı silince 4. kayıt 3. olur; o an açık olan bir düzenleme
formu yanlış kaydı değiştirir. Aynı adlı iki kampanya da ada göre ayırt edilemez. Id hiç değişmez ve
her işlem (`kayitGuncelle`, `kayitSil`) id ile kaydı bulur.

**2. Id'yi neden rastgele ürettin, 1-2-3 diye artsa olmaz mıydı?**
Artan sayıda son kayıt silinince aynı numara tekrar verilebilir; silinmiş kampanyaya ait eski NPC'ler
yeni kampanyaya bağlanmış gibi görünür. `random_bytes` ile üretilen 16 karakter tekrar etmez.

**3. JSON dosyası bozulursa ne olur?**
`okuJson()` `json_decode` sonucunu kontrol eder; dizi değilse `VeriHatasi` fırlatır. Hata sayfası
dosyanın adını ve ne yapılacağını söyler. Yazmadan önce durulduğu için bozuk dosyanın üzerine boş liste
yazılmaz; kullanıcı dosyayı düzeltebilir veya yedekten dönebilir. (Testte bozuk JSON'la ekleme/silme
denendi, dosya bayt bayt aynı kaldı.)

**4. Yazarken neden geçici dosya + rename?**
`file_put_contents` dosyayı önce sıfırlar, sonra yazar. Arada kesilirse dosya yarım kalır. Önce geçici
dosyaya yazıp `rename` edince asıl dosya ya eski ya yeni haliyle tam durur.

**5. `flock` ne işe yarıyor?**
Aynı anda iki isteğin dosyaya yazmasını engeller; ikinci istek kilidi bekler. Kilit `finally` içinde her
durumda bırakılır.

**6. Neden `password_verify` kullandın, hash'i kendin karşılaştırsan?**
`password_hash` her seferinde rastgele salt ekler; aynı parola farklı hash üretir, düz `===` ile
karşılaştırılamaz. `password_verify` salt'ı hash'in içinden okuyup doğru karşılaştırır ve zamanlama
saldırısına karşı güvenlidir. Parola dosyada düz metin olarak hiç durmaz.

**7. `session_regenerate_id` neden girişte çağrılıyor?**
Session fixation'a karşı: saldırgan kurbana önceden bildiği bir oturum kimliği verirse, giriş
sonrası o kimlik geçersiz olur ve saldırgan girişli oturumu ele geçiremez.

**8. CSRF nedir, sende nasıl engelleniyor?**
Kullanıcı girişliyken başka bir sitenin, kullanıcının tarayıcısı üzerinden bizim sitemize istek
göndermesi (ör. gizli bir form ile kampanya silmek). Her POST formuna oturuma özel rastgele bir anahtar
koyuyorum; `csrfKontrol()` `hash_equals` ile eşleşmezse işlem yapılmaz. Ayrıca çerez `SameSite=Lax`.

**9. XSS'i nasıl engelledin?**
Ekrana yazılan her kullanıcı verisi `e()` fonksiyonundan geçer (`htmlspecialchars`, `ENT_QUOTES`, UTF-8).
`<script>` adlı bir kampanya ekranda yazı olarak görünür, çalışmaz (testte denendi). JavaScript'te de
`innerHTML` yerine `textContent` kullandım.

**10. Giriş yapmadan biri silme isteği gönderirse?**
`kampanya_sil.php`'nin ilk işi `girisGerekli()`; oturum yoksa giriş sayfasına yönlendirir, alttaki
silme kodu hiç çalışmaz. Sadece butonu gizlemek yetmezdi, çünkü istek elle de gönderilebilir.

**11. Neden HTML `required` yeterli değil?**
Tarayıcıda kapatılabilir, curl/Postman ile form hiç kullanılmadan istek gönderilebilir. Asıl kontrol
`dogrulama.php`'de sunucuda. Formlarda `novalidate` bile koydum ki PHP'nin mesajları görünsün.

**12. Kullanıcı sayı yerine “dört” veya “-3” yazarsa?**
`tamSayiHatasi()` `filter_var(FILTER_VALIDATE_INT, min_range, max_range)` kullanır; “dört”, “3.5”, “-3”
reddedilir ve mesaj girilen değeri ve doğru aralığı söyler: “Oyuncu sayısı 1 ile 12 arasında bir tam
sayı olmalı (girilen: "-3")”. Yazılan diğer alanlar formda kalır.

**13. PRG nedir, neden kullandın?**
Post → Redirect → Get. Kayıttan sonra başka sayfaya yönlendiriyorum. Yönlendirmeseydim, kullanıcı F5'e
basınca tarayıcı formu tekrar gönderir ve aynı kampanya iki kez eklenirdi. Mesajı yönlendirmeden sonra
göstermek için oturumda tutuyorum (`mesajEkle` / `mesajlariAl`).

**14. localStorage'da ne var, neden parolayı orada tutmadın?**
Sadece tema ve son filtre/sıralama seçimleri. localStorage'ı sayfadaki her JavaScript okuyabilir, süresi
dolmaz, şifrelenmez; yetki bilgisi orada tutulursa çalınabilir veya elle değiştirilebilir. Giriş bilgisi
sunucudaki session'da, tarayıcıda yalnızca `httponly` oturum çerezi var.

**15. `users.json`'u tarayıcıdan indirebilir miyim?**
Hayır. `data/.htaccess` Apache'ye “bu klasöre erişime izin verme” der (`Require all denied`), adres
403 döner. `php -S` için aynı korumayı `router.php` sağlar. Hash'ler indirilseydi saldırgan çevrimdışı
parola tahmini yapabilirdi.

**Yedek sorular:**
- *Güncellemede kopya neden oluşmuyor?* `kayitGuncelle()` listeye yeni eleman eklemez, bulduğu
  indeksteki elemanı değiştirir; bulamazsa hiç yazmaz.
- *İki kişi aynı anda düzenlerse?* Yazma kilitli ama okuma-değiştirme-yazma bir bütün olarak kilitli
  değil; sonra kaydeden kazanır. Tek DM'in kullandığı bir uygulama için bilinçli bir sadelik (README'de yazılı).
- *Olmayan id ile adres yazarsam?* `kayitBulVeyaDon()` “bulunamadı, hiçbir veri değiştirilmedi” mesajıyla
  listeye döner; `../../etc/passwd` gibi bir değer `gecerliIdMi()` biçim kontrolünden geçemez.

---

## 13. Canlı gösterim için önerilen sıra (≈5 dk)

1. `http://localhost/kampanya-defteri/data/users.json` → **403** (dosya korunuyor).
2. `kampanyalar.php`'yi giriş yapmadan aç → giriş sayfasına atıyor.
3. Yanlış parola → hata. `dm` / `ejderha123` → giriş.
4. Yeni kampanya: oyuncu sayısına `-3`, adı boş bırak → alan alan hata mesajları, yazılanlar duruyor.
5. Düzelt, kaydet → başarı mesajı, detay sayfası. `data/kampanyalar.json`'u editörde aç, yeni kaydı ve id'sini göster.
6. Aynı adla ikinci kampanya ekle → iki ayrı id. Birini düzenle → diğeri değişmiyor.
7. NPC ekle, tür filtresiyle süz. Seans notu ekle.
8. Listede “Aktif” filtresi + “Ada göre” sırala → menüden tekrar “Kampanyalar”a tıkla → seçim hatırlandı.
   Tema değiştir, sayfayı yenile → tema kaldı. (F12 → Application → Local Storage'da anahtarları göster.)
9. Kampanya sil → onay sayfasında bağlı kayıt sayıları → Sil.
10. İnisiyatif aracı: 3 katılımcı, d20 at, “Sıradaki” ile tur ilerlet.
11. Çıkış → geri tuşuyla korunan sayfaya dönmeyi dene → giriş istiyor.
12. (İsteğe bağlı) Testleri çalıştır: `C:\xampp\php\php.exe tests\test.php`.
