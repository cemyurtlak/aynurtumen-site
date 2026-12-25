# Geliştirme Günlüğü – aynurtumen.com.tr

(En yeni aşama en üstte. Bu dosyadan önceki işler `CLAUDE.md` notlarında ve git geçmişindedir.)

---

## Aşama 38 – Instagram otomatik paylaşım takvimi (video yükle, zamanı gelince paylaşılsın) (25.12.2026)
**İstek:** Cem: Aynur Hanım’ın hesabına da otomatik video paylaşımı kurulsun; videoları Aynur Hanım kendisi hazırladığı için önceden yükleyebileceği bir sistem olsun.

**Yapılanlar:**
- Yeni `app/lib/igyayin.php` (`IgYayin`, alfalen.com’daki sistemin uyarlaması): panelden eklenen gönderileri zamanı gelince Instagram API ile paylaşır. Türler: Reels, tek fotoğraf, 2–10 fotoğraflık kaydırmalı gönderi, hikâye. Reels için isteğe bağlı kapak ve “yalnız Reels sekmesinde” seçeneği.
- Panel `/admin/instagram` → “Paylaşım takvimi”: telefondan dosya seç, açıklama yaz, zaman seç (önerilen: takvimde boş olan ilk gün 20:00) → “Yükle ve takvime ekle”. Büyük videolar 4 MB’lık parçalarla yüklenir (PHP yükleme sınırına takılmaz, ilerleme yüzdesi görünür). Listede önizleme, durum (bekliyor / Instagram işliyor / paylaşıldı / paylaşılamadı / zamanı geçti), açıklama ve zaman düzenleme, “Şimdi paylaş”, “Sil”.
- Denetimler: tür–dosya uyumu, açıklama ≤ 2.200 karakter, ≤ 30 etiket, yalnız JPG fotoğraf, video ≤ 300 MB.
- Paylaşım `IgOto::tick` (ziyaretçi geldikçe) ve `cron.php` ile; video işlenirken sonraki taramada yayınlanır; 3 denemede olmazsa ve 20 saatten fazla gecikirse ekibe WhatsApp bildirimi; paylaşılınca bağlantısıyla bildirim. Paylaşımdan 3 gün sonra dosyalar sunucudan silinir, 2 günden eski yarım yüklemeler temizlenir.
- `.gitignore`: `app/data/ig-plan.json`, `app/data/ig-yukleme/`, `ig-medya/`. `/api/ig-tara` paylaşım taramasını da yapar.

**Değişen dosyalar:** app/lib/igyayin.php (yeni), app/views/admin.php, app/router.php, app/bootstrap.php, app/lib/igoto.php, app/cron.php, .gitignore, CLAUDE.md, GELISTIRME_GUNLUGU.md.

**Test:** php -l temiz; yerel sunucuda (390 px) Reels (2,7 MB video + kapak) ve 2 fotoğraflı kaydırmalı gönderi yüklendi, hatalı tür (Reels’e fotoğraf) reddedildi, düzenle/sil çalıştı, silinince dosyalar da silindi. Instagram’a gerçek paylaşım hesap bağlanınca denenecek.

---

## Aşama 37 – Instagram takipçi sayısı kendiliğinden güncelleniyor (25.12.2026)
**İstek:** Cem: Aynur Hanım'ın takipçisi 213 bin oldu, sitede hâlâ 212 bin yazıyor; otomatik güncellensin.

**Yapılanlar:**
- `IgOto::takipciBin()` / `takipciYenile()`: takipçi sayısı 6 saatte bir arka planda Instagram API'sinden (`followers_count`; önce IG_TOKEN, yoksa IG_ACCESS_TOKEN) okunur, `app/data/ig-takipci.json`'da saklanır, bin olarak aşağı yuvarlanır. Okunamazsa settings.json `instagramTakipciBin`, o da yoksa 213.
- Sabit "212 bin" yazan 4 yer (alt bilgi "Instagram · N bin", ana sayfa Instagram bölümü, ana sayfa ve Hakkında sayaçları) artık bu değeri kullanıyor. Çeviri anahtarları `{n}` yer tutuculu: "Instagram · {n} bin", "@aynurtumen · {n} bin kişilik topluluk" (EN/RU/DE).

**Değişen dosyalar:** app/lib/igoto.php, app/views/layout.php, app/views/pages.php, app/locales/en|ru|de.json, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde TR/EN/RU/DE ana sayfa ve Hakkında'da 213 bin / 213K / 213 тыс. / 213 Tsd. görünüyor; PHP sözdizimi temiz. Gerçek sayı, @aynurtumen bağlanınca (IG_TOKEN) kendiliğinden gelecek.

---

## Aşama 36 – Instagram yorum → DM ve DM asistanı (@aynurtumen) (25.12.2026)
**İstek:** Cem: alfalen.com'daki Instagram otomasyonu Aynur Hanım'ın hesabına da kurulsun (yorumlara otomatik DM, DM'lere otomatik cevap); sitedeki asistandan yararlanılsın. Kurallar Aynur Hanım'ı tanıyan sohbette hazırlandı, Cem düzeltti; Aynur Hanım hepsini onayladı. DM'lerde "siz"; bildirimler Cem, Meryem Hanım ve Aynur Hanım'a; basın/iş birliği de aynı kişilere; ekip her zaman cevap verebiliyor (mesai saati yok); seansları Aynur Hanım kendisi yapıyor; yabancı dilde de seans yapılabiliyor. Asistan "siteyi kim yaptı" sorusunda Alfalen'i ayrıntılı anlatsın.

**Yapılanlar:**
- `app/lib/igoto.php` (yeni, `IgOto`; ana sayfa akışındaki `Instagram` sınıfından ayrı): yorum → DM (Instagram özel yanıtı, yorum başına 1, 7 gün içinde, + kısa yorum cevabı) ve DM asistanı. DM'lere `Asistan::claude` (sitenin BİLGİ'si ve kuralları) + `IgOto::durum()` Instagram kuralları (siz hitabı, yasak kelimeler, acil 112/183 metni, yas mesajı, devir durumları, kartla ödeme/havale) cevap verir. Konuşmanın ilk cevabında (ve 7 günlük aradan sonra) "Aynur Tümen'in dijital asistanıyım" tanıtımı. Ekip DM'ye elle yazarsa 12 saat susar; yalnız son 24 saatteki mesajlar. Devir/acil → `Asistan::team` (bildirim numaralarının hepsine). Yorumlara yapay zekâ ile herkese açık cevap YOK.
- `app/ig-kurallar.json` (yeni): RANDEVU, TAKVİM, NİYET (31.12.2026'da biter, `bitis`), KAMP, KİTAP, DİZİM, CÜMLE (kapalı; video başına kurulacak), EĞİTİM, VİDEO.
- `/admin/instagram` (panel sekmesi): durum, kurallar, son işlemler, "Şimdi tara". `GET /api/ig-tara?k=IG_TARAMA_ANAHTARI`. `IgOto::tick()` ziyaretlerde 2 dk'da bir; `cron.php` de tarar.
- `Asistan::system()` kural 13: siteyi kimin yaptığı sorulunca Alfalen'i ayrıntılı anlatır (bu sitedeki özellikler örnek, alfalen.com/ornek-siteler, /fiyatlar, WhatsApp 0553 453 43 21; rakam söylemez).
- Ayarlar (yalnız sunucudaki ayarlar.env): IG_TOKEN, IG_USER_ID, IG_KULLANICI_ADI=aynurtumen, IG_TARAMA_ANAHTARI; kapatmak için IG_DM_ASISTAN=0.

**Değişen dosyalar:** app/lib/igoto.php (yeni), app/ig-kurallar.json (yeni), app/lib/asistan.php, app/bootstrap.php, app/router.php, app/views/admin.php, app/cron.php, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; yerelde ana sayfa 200, /admin/instagram girişe yönlendiriyor, /api/ig-tara anahtarsız 403; anahtar kelime eşleşmeleri (KİTAP/kıtap, NİYET, RANDEVU) denendi. Canlı bağlantı @aynurtumen Meta uygulamasına bağlanınca (test kullanıcısı daveti + token) yapılacak.

---

## Aşama 35 – Bilgi sayfası ve asistan kartla ödemeyi de anlatıyor (25.12.2026)
**İstek:** Cem: Siteye Shopier bağlandı, tüm ödemeler kartla da yapılabiliyor; asistan ve bilgiler hâlâ yalnız IBAN'ı anlatıyordu (Instagram DM asistanı hazırlığında fark edildi).

**Yapılanlar:**
- `/bilgi` "Nasıl kayıt olunur?": ödeme açıksa (`Odeme::on()`) iki yol: randevu sayfasından kayıt + güvenli sayfada kartla ödeme (ödeme otomatik bildirilir, onay WhatsApp'tan) ya da WhatsApp + IBAN/dekont. Ödeme kapalıysa eski 3 adım. Yeni metinler EN/RU/DE.
- `Asistan::system()` kural 4: ödeme açıksa kişiye iki yol söylenir; kartla ödemek isteyene randevu bağlantısı verilir (devir yok), havale isteyene IBAN için ekip döner (devir: kayıt). IBAN yine yazılmaz.
- Kural 13: "yazılım stüdyosu" → "yazılım firması" (Alfalen metinlerinde "stüdyo" kullanılmaz).

**Değişen dosyalar:** app/views/pages.php, app/lib/asistan.php, app/locales/en|ru|de.json, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; yerelde /bilgi ve /en/bilgi açılıyor (yerelde ödeme kapalı olduğu için eski adımlar görünüyor), canlıda kartla ödeme adımı kontrol edildi.

---

## Aşama 34 – Profil simgesi ve menüsü, kullanıcı adıyla giriş, tanıtım hesabı (23.12.2026)
**İstek:** Cem: Aynur Hanım'a örnek göstermek için kullanıcı adı "aynur", şifresi "aynur" olan bir hesap; üye çıkışını bulmak zor — bilgisayarda sağ üstte profil simgesi, altında menü (çıkış vb.), telefonda menü düğmesinin yanında.

**Yapılanlar:**
- `layout.php`: giriş yapmış üyeye üst çubukta sağda (telefonda menü düğmesinin solunda) adının baş harfiyle yuvarlak profil simgesi; tıklayınca ad/e-posta, Üye alanı, Kitaplarım, Hesabım, Çıkış yap (üyeliği yoksa "Üyelik"). Yalnız `at_uye` çerezi varken üye okunur. `site.js` aç/kapa, `site.css` stilleri.
- `Uye::dogrula`: e-posta bulunamazsa `kadi` (kullanıcı adı) alanıyla da giriş. Giriş formunda alan "E-posta ya da kullanıcı adı" (type=text). Yeni metinler EN/RU/DE.
- Tanıtım hesabı sunucudaki `app/data/uyeler.json`'a doğrudan eklendi (git'e girmez): kullanıcı adı `aynur`, ad "Aynur Tümen (tanıtım)", e-posta yok, `tanitim: true`, 14 gün üyelik. Şifre kısa ve tahmin edilebilir olduğu için hesap süreli; tanıtımdan sonra panelden süresi dolmaya bırakılmalı ya da kaldırılmalı.

**Değişen dosyalar:** app/views/layout.php, js/site.js, css/site.css, app/lib/uye.php, app/views/odeme.php, app/locales/en|ru|de.json, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde (Playwright) masaüstü ve iPhone 13: "aynur" kullanıcı adıyla giriş, profil menüsü açılıyor, Çıkış yap ana sayfaya döndürüyor ve simge kayboluyor.

---

## Aşama 33 – Filigrana site ve Instagram adresi (23.12.2026)
**İstek:** Cem: Filigranda üyenin e-postası yerine site adresi ya da Aynur Tümen'in Instagram adresi, ya da ikisi birden daha mantıklı değil mi?

**Karar ve yapılanlar:** İkisi birlikte: çapraz satırlar sırayla "aynurtumen.com.tr · @aynurtumen" (görüntü paylaşılırsa tanıtım olur) ve okuyan üyenin adı/e-postası (paylaşanın kim olduğu belli olur, caydırıcı). Alt satırda ikisi yan yana. `okuyucu.js` filigran(), `kitap.php` ayarına `marka`.

**Değişen dosyalar:** js/okuyucu.js, app/views/kitap.php, GELISTIRME_GUNLUGU.md

**Test durumu:** JS sözdizimi temiz; canlıda okuyucu açılıp görüntü kontrol edildi.

---

## Aşama 32 – Okuyucuda Yükseliş kataloğuyla aynı yakınlaştırma ve dokunma (23.12.2026)
**İstek:** Cem: Kullanım Yükseliş kataloğuyla aynı olsun, özellikle yakınlaştırma/uzaklaştırma (onunki kolaydı).

**Yapılanlar:** `js/okuyucu.js`'ye Yükseliş `/katalog` flipbook'unun yakınlaştırma ve dokunma kodu aynen taşındı: bilgisayarda fare tekerleğiyle imlecin olduğu yere yakınlaştırma (1–4 kat), yakınken sürükleyerek gezinme, çift tıklamayla 2,2 kat yakınlaştır/geri; telefonda iki parmakla yakınlaştırma, yakınken tek parmakla gezinme, çift dokunmayla yakınlaştır/geri, kaydırarak ya da sağ/sol kenara dokunarak sayfa çevirme; sayfa çevrilince yakınlaştırma sıfırlanır, Esc kapatır. `#zw` sarmalayıcısı eklendi. Yakınlaşınca sayfalar daha yüksek çözünürlükte yeniden çizilir (bulanıklaşmaz, filigran da yeniden basılır).

**Değişen dosyalar:** js/okuyucu.js, app/views/kitap.php, GELISTIRME_GUNLUGU.md

**Test durumu:** Playwright: masaüstünde tekerlek ve çift tıklama; iPhone 13'te kaydırma, kenara dokunma, iki parmakla yakınlaştırma çalıştı, yakın görüntü net.

---

## Aşama 31 – Telefonda sayfa çevirme, girişten sonra üye alanı (23.12.2026)
**İstek:** Cem: Telefondan açınca sayfalar çevrilemiyor; üye girişi yapar yapmaz doğrudan kitap açıldı.

**Yapılanlar:**
- `js/okuyucu.js`: dokunmatik ekranlarda kendi dokunma işleyicisi: sola/sağa kaydırınca (40 px üstü) sonraki/önceki sayfa; sayfanın sağ %40'ına dokununca sonraki, sol %40'ına dokununca önceki. (page-flip kütüphanesinin dokunma işleyicisi telefonda sayfayı çevirmiyordu; alttaki çubuk düğmeleri zaten çalışıyordu.)
- Giriş yapmadan kitap adresine gelinirse girişten sonra kitaba değil önce **üye alanına** (/uye, kitap listesi) dönülür; oturum kapanınca okuyucudan da /uye'ye.
- Canlıda kitaplar panelden yüklendi: Aşk Kodları 200, Para Kodları 184 sayfa (Aşama 30). Cem deneme üye hesabı açtı, panelden 30 gün eklendi.

- Düzeltme (aynı gün): telefon eski `okuyucu.js`'yi önbellekten kullanıyordu (sürüm etiketi `asset_version()` yalnız site.css/site.js tarihine bakıyordu, JS 7 gün önbellekte). Okuyucu sayfası artık kendi sürüm etiketini okuyucu.js + page-flip + kitap.php tarihlerinden üretir. Üye alanına "Hesabım" ve "Çıkış yap" düğmeleri eklendi (Cem çıkış yerini bulamadı).

**Değişen dosyalar:** js/okuyucu.js, app/router.php, app/views/kitap.php, app/views/odeme.php, GELISTIRME_GUNLUGU.md

**Test durumu:** Playwright iPhone 13 öykünmesi: alt çubuk, kaydırma ve sağ kenara dokunma ile sayfa çevriliyor.

---

## Aşama 30 – Üye alanında sayfa çevirmeli, indirilemez kitap okuyucusu (23.12.2026)
**İstek:** Cem: Aynur Tümen'in kitapları (Desktop\Aynur Tümen Kitaplar: şimdilik Aşk Kodları ve Para Kodları, sayısı artacak) ücretli üyelikte üye profilinden "Kitaplar" bölümünde Yükseliş kataloğu gibi sayfa çevrilerek okunsun; kaldığı yerden devam etsin; kesinlikle indirilemesin, mümkünse ekran görüntüsü alınamasın. Örnek sayfa yapılsın, Cem kendisi girip kontrol edecek. Ayrıca: asistan "Test Bey/Hanım" yazmış; cinsiyet bilinmiyorsa yalnız adıyla hitap etsin.

**Yapılanlar:**
- `app/lib/kitap.php` (Kitap sınıfı): kitap listesi = `app/icerik/kitaplar.json` sırası + panelden eklenenler; sayfalar yalnız sunucuda `app/data/kitaplar/<id>/s001.webp…` (+ `meta.json`, klasörde `.htaccess` ile ikinci kilit; GitHub'a gitmez, deploy silmez). Okuyucu anahtarı: kişi + kitap + gün için HMAC (gizli anahtar `app/data/kitaplar/_anahtar.txt`, ilk kullanımda üretilir). Sayfa baytları anahtar + sayfa no'dan türeyen 32 baytlık diziyle XOR'lanarak gönderilir. Hız sınırı: kişi başı dakikada 90, günde 1500 sayfa (`app/data/kitap-hiz.json`). Kaldığı yer `app/data/kitap-ilerleme.json`.
- Okuyucu `/uye/oku/<id>` (`app/views/kitap.php` + `js/okuyucu.js` + `js/vendor/page-flip-2.0.7.browser.js`, MIT, Yükseliş kataloğundaki kütüphane): masaüstünde çift sayfa, telefonda tek sayfa; köşeden çevirme, oklar, sayfaya git kaydırıcısı, büyüt, tam ekran; sayfa `<img>` değil tuvale (canvas) çizilir; her sayfada okuyanın adı ve e-postası silik çapraz filigran + alt satır. Açılışta kaldığı sayfadan başlar ("Baştan başla" düğmesi). Yalnız yakın sayfalar bellekte tutulur.
- Koruma (caydırıcı): sağ tık, seçme, sürükleme, Ctrl+S/P/C/U/A, F12, Ctrl+Shift+I/J/C/S engelli; PrintScreen'de ve pencereden çıkınca (masaüstü) / sekme gizlenince içerik perdeyle kapanır, pano temizlenir; yazdırmada boş sayfa. Sayfa adresi tarayıcıda doğrudan açılırsa 403 (anahtar başlığı + Sec-Fetch kontrolü). Okuyucu sayfası noindex, no-store, iframe'e konamaz.
- Üye alanı (`page_uyeAlani`): Dijital kitaplar kapaklı kartlar (books.json renkli kapakları), ilerleme çubuğu, "Devam et / Oku"; sayfası yüklenmemiş kitap "Yakında". Hesabım'a "Kitaplarım" düğmesi. Yönetici oturumuyla /uye ve okuyucu "Yönetici önizlemesi" olarak açılır (filigranda bu yazar).
- Yönetim paneli > **Kitaplar** (`/admin/kitaplar`): her kitapta "PDF yükle" → PDF tarayıcıda pdf.js (cdnjs 3.11.174) ile 1100 px genişliğinde sayfa görsellerine çevrilir, tek tek sunucuya yüklenir (eskisi silinir), sonunda sayfa sayısı doğrulanır; "Okuyucuda aç", "Üyelere kapat/aç"; "Yeni kitap ekle" (ad + kısa adres + PDF).
- `kitaplar.json`'dan `durum` alanı kaldırıldı (durum artık sayfaların yüklenmesinden çıkar). Üyelik sayfasındaki kitap sayısı da buradan.
- Yeni metinlerin EN/RU/DE karşılıkları locales'e eklendi; okuyucu arayüzü 4 dilde (`okuyucu_metin()`).
- Asistan (`Asistan::system()` 8. kural): "Bey/Hanım" yalnız cinsiyet kesin belliyse; emin değilse yalnız adıyla, ad yoksa hitapsız.

**Değişen dosyalar:** app/lib/kitap.php (yeni), app/views/kitap.php (yeni), js/okuyucu.js (yeni), js/vendor/page-flip-2.0.7.browser.js + page-flip-LICENSE.txt (yeni), app/bootstrap.php, app/router.php, app/views/odeme.php, app/views/admin.php, app/icerik/kitaplar.json, app/locales/en|ru|de.json, css/site.css, app/lib/asistan.php, .gitignore, GELISTIRME_GUNLUGU.md, CLAUDE.md

**Test durumu:** Yerelde (Playwright): panelden Aşk Kodları PDF'si yüklendi (200 sayfa, ~36 MB, ~35 sn); deneme üyesiyle masaüstü (çift sayfa) ve 390 px telefon (tek sayfa) okuma, filigran, oklarla çevirme, kapatıp açınca kaldığı sayfadan devam, sayfa adresine doğrudan girişte 403, yönetici önizlemesi ve büyütme denendi. Not: ekran görüntüsü tamamen engellenemez (telefonun kendi ekran görüntüsü, başka cihazla fotoğraf); filigran kimin paylaştığını gösterir.

---

## Aşama 29 – Ekip bildirimleri kapalı pencerede şablonla gider (23.12.2026)
**İstek:** Cem: Siteden asistan mesajı ya da satın alma olunca WhatsApp bildirimi 3 numaraya da (0530 730 77 61, 0533 612 75 31, 0553 453 43 21) gitmeli; son denemede yalnız 0530 730 77 61'e geldi.

**Bulgu:** ayarlar.env doğru: `ASISTAN_BILDIRIM_NUMARASI=905534534321`, `ASISTAN_BILDIRIM_HEDEF=905336127531,905307307761`, `WA_SABLON_BILDIRIM=ekip_bildirimi`. Sorun kodda: Meta, 24 saatlik pencere kapalı numaraya giden düz mesajı da "kabul edildi" diye yanıtlıyor (teslim etmiyor, sonradan 131047 hatası). Kod bunu başarı sayıp şablona hiç geçmiyordu; o gün bota yazmamış numaralara bildirim sessizce gitmiyordu. `_gunluk.log`'da hiç "GONDERILEMEDI" yoktu.

**Yapılanlar:** `Asistan::team()`: her numara için kişinin bota son yazdığı zamana (`lastUser`) bakılır; son 23 saat 45 dakika içinde yazdıysa düz mesaj (ücretsiz), değilse doğrudan onaylı şablon (`ekip_bildirimi`, ücretli). Her gönderim `_gunluk.log`'a "EKIP <numara> duz mesaj / pencere kapali / sablon gonderildi" diye yazılır.

**Değişen dosyalar:** app/lib/asistan.php, GELISTIRME_GUNLUGU.md, CLAUDE.md

**Yayın:** GitHub Actions Hostinger bot korumasına (403) takıldığı için Aşama 28 (app/views/pages.php) ve Aşama 29 (app/lib/asistan.php) dosyaları Hostinger Dosya Yöneticisi editörüyle sunucuya yazıldı (GitHub'daki ham dosya panoya alınıp editöre yapıştırıldı, Ctrl+S). Kayıttan sonra sunucudaki içerik GitHub'dakiyle birebir karşılaştırıldı: aynı. Site açılıyor.

**Test durumu:** Sözdizimi temiz. Canlı deneme Cem'in onayıyla yapılacak (şablonun Meta'da onaylı ve ödeme yönteminin tanımlı olması gerekir; değilse log'da "SABLON GONDERILEMEDI" görünür).

---

## Aşama 28 – Etkinlik yapısal verisine "offers" alanı (23.12.2026)
**İstek:** Cem: tüm sitelerin Search Console'unu kontrol et, yapılması gereken bir şey var mı. Search Console 19.12.2026'da aynurtumen.com.tr için "Etkinlikler yapılandırılmış verisi: 'offers' alanı eksik" (kritik olmayan) uyarısı göndermişti.

**Yapılanlar:**
- `eventJsonLd()` (schema.org Event) her etkinliğe `offers` ekliyor: `Offer` + etkinlik bağlantısı (/etkinlikler#id), `availability` InStock, `validFrom` (etkinlikten 30 gün önce); `price` sayıysa `price` + `priceCurrency` TRY. Ücret belli değilse (`price: null`) fiyatsız teklif.
- Search Console genel durumu (23.12.2026): site haritası başarılı (340 sayfa), 384 sayfa dizinde; dizinde olmayanların çoğu eski OpenCart adresleri, standart etiketli dil sürümleri ve kasıtlı noindex. Başka işlem gerekmedi.

**Değişen dosyalar:** app/views/pages.php, GELISTIRME_GUNLUGU.md, CLAUDE.md

**Test durumu:** Yerelde örnek iki etkinlikle JSON-LD üretildi; ücretsiz/ücreti belirsiz ve 900 TL'lik etkinlikte `offers` doğru çıktı. Sözdizimi denetimi temiz.

## Aşama 27 – iyzico web sitesi kriterleri (gizlilik, teslimat, logolar, Hakkımızda) (22.12.2026)
**İstek:** Cem: iyzico şirket başvurusu tamamlandı; iyzico'nun istediği web sitesi kriterleri (Hakkımızda, SSL, Teslimat ve İade Şartları, Gizlilik Sözleşmesi, Mesafeli Satış Sözleşmesi, Visa/MasterCard logoları, iyzico ile Öde logosu) sitede var mı kontrol et, yoksa ekle.

**Yapılanlar:**
- /yasal: yeni "Gizlilik politikası" (`#gizlilik`: toplanan bilgiler, SSL, kart bilgisinin saklanmaması, paylaşım sınırları, saklama süresi, başvuru hakkı) ve "Teslimat şartları" (`#teslimat`: hizmet satışı, kargo yok; seans/etkinlik/dijital içeriğin nasıl verildiği, verilemezse tam iade) bölümleri; "İptal ve iade" başlığı "İptal ve iade şartları" oldu. Üstteki bölüm bağlantılarına eklendi.
- Alt bilgi: yasal bağlantılar KVKK · Gizlilik politikası · Çerez politikası · Mesafeli satış sözleşmesi · Teslimat ve iade şartları (son span'ın yeri değişmedi). Altına iyzico'nun resmî logo bandı (iyzico ile Öde, Mastercard, Visa, American Express, Troy; beyaz sürüm, `images/odeme/iyzico-logo-bandi.png` + @2x) eklendi.
- "Hakkında" menü adı "Hakkımızda", alt bilgideki "Hakkında ve basında" → "Hakkımızda ve basında" (adres /hakkinda aynı). Yeni başlık ve bağlantıların EN/RU/DE çevirileri eklendi; uzun paragraflar otomatik çeviriyle.
- Zaten olanlar: SSL (https), Mesafeli satış sözleşmesi ve ön bilgilendirme (/yasal#mesafeli, #onbilgi), alt bilgide şirket unvanı/adres/VKN.
- iyzico başvurusu (Aynur Hanım'ın hesabı, aynurtmn@gmail.com) 22.12.2026'da gönderildi; PayTR şirket ön başvurusu ref 1P70979S2100Q1Q9.

**Değişen dosyalar:** app/views/pages.php, app/views/layout.php, css/site.css, app/locales/en|ru|de.json, images/odeme/iyzico-logo-bandi.png, images/odeme/iyzico-logo-bandi@2x.png, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde /yasal'da #gizlilik ve #teslimat var, alt bilgide logolar ve yeni bağlantılar; masaüstü ve 390 px alt bilgi ekran görüntüsü kontrol edildi.

## Aşama 26 – Tek takvim (şehir ayarı kaldırıldı), kapalı saatler randevu listesinde (21.12.2026)
**İstek:** Cem: Sistem karışık; şehir seçeneğine gerek yok, tek takvim olsun, oradan kapatılsın. Kapatılan zamanlar da randevular listesinde otomatik görünsün.

**Yapılanlar:**
- Müsaitlik sayfasından günlük ve haftalık şehir seçenekleri kaldırıldı; takvim kutularında şehir etiketi yok. `Booking::slotsFor` artık şehre bakmıyor: açık saat online ve yüz yüze (Antalya/İstanbul) için açık. Aynur Hanım başka şehirdeyken saatleri kapatır. (musaitlik.json'daki eski `sehir` değerleri yok sayılır.)
- Randevular sekmesi artık kapatılan saatleri de tarih sırasıyla gösterir: haftalık düzende açık olup o gün kapatılan saatler + notlu kapalı saatler, ardışık saatler tek satırda (ör. "12:00–14:00 Kapalı · ✎ Diş hekimi"), "Takvimde aç" bağlantısıyla. Gün notu tarih başlığının altında. Durum filtresine "Kapalı saatler" eklendi; sekme sayacı yalnız randevuları sayar.

**Değişen dosyalar:** app/lib/booking.php, app/lib/musaitlik.php, js/musaitlik.js, app/views/admin.php, css/site.css, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde eski "Antalya" ayarlı günde yüz yüze İstanbul için 9 boş saat geldi (şehir yok sayılıyor); 12–13 notlu ve 13–14 kapalı saat listede "12:00–14:00 Kapalı · ✎ Diş hekimi" olarak, gün notu başlık altında göründü; 390 px ekran görüntüsü kontrol edildi.

## Aşama 25 – Şehir seçeneğinin anlamı netleşti, Randevular sekmesine filtreler (21.12.2026)
**İstek:** Cem: "Belirtilmedi / İstanbul / Antalya" filtre gibi duruyor; takvimde her şey seçilebilir olsun, filtreler randevular kısmında olsun.

**Yapılanlar:**
- Gün panelindeki şehir seçeneği filtre değil, danışanın randevu ekranını belirleyen ayar; adları ve açıklaması değişti: "Bu gün yüz yüze seans hangi şehirde alınabilir?" → Antalya ve İstanbul (varsayılan, eski "Belirtilmedi") / Yalnız Antalya / Yalnız İstanbul / Yüz yüze yok, yalnız online. Altında kısa açıklama. Takvimde tüm günler ve saatler eskisi gibi seçilebilir.
- Randevular sekmesi: arama kutusu (ad, telefon, hizmet) + Durum filtresi (Tümü / Arama bekliyor / Onaylı / Ödeme bekleniyor / WhatsApp talebi) + Şekil filtresi (Tümü / Online / Yüz yüze · Antalya / Yüz yüze · İstanbul / Etkinlik); her seçenekte adet. Seçili filtreler tarayıcıda hatırlanır. Veriye `tip` alanı eklendi.

**Değişen dosyalar:** app/lib/musaitlik.php, js/musaitlik.js, css/site.css, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde 3 randevu (online, yüz yüze Antalya, yüz yüze İstanbul): "Yüz yüze · Antalya" filtresi 1 sonuç, "zey" araması 1 sonuç; 390 px ekran görüntüsü kontrol edildi; JS hatası yok.

## Aşama 24 – Müsaitlik takviminde randevular, sıralı liste ve kapalı saat notları (21.12.2026)
**İstek:** Cem: Müsaitlik sayfasında kimin ne ile dolu olduğu otomatik görünsün; takvimde ve ayrıca sıralı bir listede. Aynur Hanım kapattığı saatlere neden kapalı olduğunu not yazabilsin.

**Yapılanlar:**
- Takvim kutularında o günün randevuları (saat + ad, 2'den fazlaysa +N) ve not işareti ✎.
- Gün panelinde randevulu saat kutusu: ad soyad, hizmet, şekil/şehir, durum (Onaylı / Ödendi · arama bekliyor / Ödeme bekleniyor / WhatsApp talebi); randevulu saat dokunmayla kapatılamaz. Altında o günün randevuları: telefon, danışan notu, "Ara" ve "WhatsApp" bağlantıları.
- Yeni "Randevular (N)" sekmesi: yaklaşan bütün randevular tarih sırasıyla, güne göre gruplu; gün başlığına dokununca takvimde o gün açılır. Etkinlik kayıtları da listede.
- Her saate ✎ ile not (ör. "Diş hekimi"); kapalı saatte kutuda not görünür. Ayrıca "Bu güne not". Notlar yalnız bu sayfada görünür, danışana gösterilmez; `musaitlik.json` → `notlar[tarih] = {gun, saat:{13: '...'}}`, geçmiş günlerinki kendiliğinden silinir. Not yazmak günü "özel ayar"a çevirmez.
- Sayfa 2 dakikada bir yenilenir (yeni randevular görünür; yazı yazarken yenilemez).
- Aynı saate eşzamanlı iki kaydı önleme: `Booking::create` saati kilit altında yeniden denetler; çakışırsa "Bu saat az önce başka biri tarafından alındı".

**Değişen dosyalar:** app/lib/musaitlik.php, app/lib/booking.php, js/musaitlik.js, app/views/admin.php, css/site.css, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde 2 randevu (biri sahte Shopier ödemesiyle "Ödendi"), saat notu, gün notu; takvim, gün paneli ve liste masaüstü + 390 px ekran görüntüleriyle kontrol edildi; aynı saate ikinci kayıt reddedildi; JS hatası yok.

## Aşama 23 – Randevu en erken 48 saat sonrasına (21.12.2026)
**İstek:** Cem: Danışanlar en erken 48 saat sonrasına randevu alabilsin.

**Yapılanlar:** Randevu için en erken süre 12 saatten 48 saate çıkarıldı; değer settings.json `enAzSaatOnce` (saat) ile değiştirilebilir. Hem sihirbazdaki gün/saat listesi hem sunucudaki kayıt denetimi bu değeri kullanır. Etkinlik kayıtları etkilenmez.

**Değişen dosyalar:** app/lib/booking.php, app/data/settings.json, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde 48 saatten yakın saatlerin kapalı, sonrasının açık geldiği ve yakın saatle kaydın reddedildiği denendi.

## Aşama 22 – Müsaitlik takvimi sayfası + ödeme sonrası telefonla saat onayı (21.12.2026)
**İstek:** Cem: Aynur Hanım şifreyle girdiği bir sayfada boş/dolu gün ve saatlerini kolayca işaretlesin; danışanlar yalnız açık saatlerden satın alsın. Ödeme yapan kişiyi arayıp saati netleştirelim; "onayla" deyince para hesaba geçsin, "iptal" deyince iade olsun. Üyelik ürünü Shopier'de de kapansın; unvan "S Aynur Tümen Akademi" doğru.

**Yapılanlar:**
- Yeni sayfa `/musaitlik` (noindex): şifre ayarlar.env `MUSAITLIK_SIFRE` (en az 6 karakter; 5 hatalı denemede 10 dk bekleme; 60 gün hatırlayan imzalı çerez `at_musait`, şifre değişince düşer). Yönetim paneline girmiş olan da açabilir (panel menüsünde "Müsaitlik takvimi").
- Sayfada: önümüzdeki 60 günün takvimi (açık saat sayısı, şehir, randevu sayısı), seçilen gün için saat saat (07–23) dokunarak aç/kapat, "Bu gün neredesiniz?" (Belirtilmedi / Antalya / İstanbul / Yalnız online), hızlı düğmeler (bütün günü kapat, 10–20 aç, haftalık düzene döndür), o günkü randevular. "Haftalık düzen" sekmesi: özel ayar yapılmayan günlerin varsayılanı. Değişiklikler kendiliğinden kaydedilir.
- `app/lib/musaitlik.php` + `app/data/musaitlik.json` (yalnız sunucuda, .gitignore). Dosya yoksa haftalık düzen settings.json `hours`'tan türetilir (eski çalışma saatleri korunur).
- `Booking::slotsFor()` artık müsaitlik takviminden çalışır; yüz yüze seçen danışana o gün "Yalnız online" ya da başka şehir işaretliyse saat gösterilmez (sihirbaz `mode`/`sehir`'i /api/days ve /api/slots'a gönderir).
- Ödeme sonrası akış (settings.json `odeme.aramaOnayi` = true): seans ödemesi gelince randevu "Ödendi · arama bekliyor" (`paid`) olur, saat ayrılı kalır; danışana "ödemeniz alındı, sizi arayacağız" sayfası/e-postası, ekibe danışanın numarasıyla bildirim. Panelde "Kesin saat" (tarih+saat) ile Onayla → saat değiştiyse güncellenir (eski saat `oncekiStart`), onay e-postası gider. İptal → danışana iade e-postası, Shopier'den iade hatırlatması. Etkinlikler eskisi gibi ödemeyle otomatik onaylanır.
- Ön bilgilendirme "İfa" maddesine telefonla saat teyidi ve anlaşılamazsa tam iade eklendi (SOZLESME_SURUM 2026-12-21b); sihirbaz özetine ve Shopier ödeme adımlarına aynı bilgi. Yeni metinlerin EN/RU/DE çevirileri locales'e eklendi.
- Shopier: aylık üyelik ürünü (54503514) stok 0 → "Tükendi", satın alınamıyor (açmak için stok tekrar 999).
- settings.json satıcı unvanı: "S Aynur Tümen Akademi Eğitim ve Danışmanlık Limited Şirketi".

**Değişen dosyalar:** app/lib/musaitlik.php (yeni), js/musaitlik.js (yeni), app/lib/booking.php, app/lib/odeme.php, app/router.php, app/bootstrap.php, app/views/admin.php, app/views/pages.php, app/views/odeme.php, js/booking.js, css/site.css, app/locales/en|ru|de.json, app/data/settings.json, .gitignore, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde: yanlış şifre 401, doğru şifre çerez; gün ayarı (14–16, İstanbul) kaydedildi; online 3 saat, yüz yüze Antalya 0 saat, İstanbul 3 saat; Antalya'yla kayıt reddedildi; sahte Shopier OSB → `paid`, saat dolu; sonuç sayfası TR/EN; panelde saat 14→15 değiştirilerek onaylandı, iptal çalıştı; sihirbazda Antalya seçince İstanbul günü kapalı, İstanbul seçince açık; masaüstü ve 390 px ekran görüntüleri kontrol edildi.

## Aşama 21 – Yüz yüze seanslar sitede kartla (Antalya / İstanbul) (21.12.2026)
**İstek:** Cem: Yüz yüze bireysel seanslar da siteden satın alınabilsin; danışan Antalya ya da İstanbul'u seçsin. Ayrıca: işim çıkarsa satışı nasıl iptal ederim, para kaybeder miyim?

**Yapılanlar:**
- Shopier'de 4 gizli dijital ürün daha: bireysel aile dizimi yüz yüze 15.000 TL (54504053), çift dizimi yüz yüze 15.000 TL (54504061), yaşam koçluğu yüz yüze 10.000 TL (54504083), bilinçaltı dönüşüm yüz yüze 10.000 TL (54504109). settings.json `odeme.kartlaSekiller` = online + yuzyuze.
- Randevu sihirbazı "Görüşme şekli" adımında: Online / Yüz yüze · Antalya / Yüz yüze · İstanbul. Yüz yüzede şehir zorunlu (sunucuda da denetleniyor, `Booking::SEHIRLER`); randevuya `sehir` kaydedilir. Ödeme özetinde, ekip bildiriminde, WhatsApp mesajında ve paneldeki randevu listesinde "Yüz yüze · Antalya" görünür (`Booking::sekil()`).
- Metinler: "Online ya da Antalya ve İstanbul'da yüz yüze"; /bilgi bireysel kartlarında "Yüz yüze · Antalya veya İstanbul" (grup çalışması İstanbul kaldı); iletişim "Antalya ve Sarıyer, İstanbul".
- Panel > Ödemeler: Shopier sipariş no görünüyor; Shopier ödemesinde düğme "İade edildi olarak işaretle" (para Shopier panelinden iade edilir).
- Etkinlikler Shopier ürünü olmadığı için eskisi gibi WhatsApp talebiyle.

**Değişen dosyalar:** js/booking.js, app/lib/booking.php, app/lib/odeme.php, app/router.php, app/views/admin.php, app/views/pages.php, app/data/settings.json, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde: şehirsiz yüz yüze kayıt 400 hatası; Antalya seçilince ödeme sayfası 54504053 ürününe gidiyor, özet "Yüz yüze, Antalya"; sahte OSB ile randevu onaylandı, `sehir` = Antalya; /bilgi yeni metin; sihirbaz ekran görüntüsü kontrol edildi.

## Aşama 20 – Aylık üyelik satışı kapatıldı (21.12.2026)
**İstek:** Cem: Aylık üyelik şimdilik kapansın; kitaplar ve videolar henüz hazır değil.

**Yapılanlar:** settings.json `uyelik.acik` = false. Sonuç: alt bilgideki "Aylık üyelik" ve "Üye girişi" bağlantıları gizli, /uyelik sayfası "çok yakında" + WhatsApp "Haber ver" düğmesi gösterir, üyelik ödemesi başlatılamaz. Shopier'deki üyelik ürünü (54503514, gizli) duruyor; açınca yeniden kullanılır.

**Değişen dosyalar:** app/data/settings.json, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde /uyelik "çok yakında" gösterdi, üyelik başlatma isteği /uyelik'e geri döndü, alt bilgide üyelik bağlantıları yok.

## Aşama 19 – Shopier ile kartla ödeme, satıcı şirket (21.12.2026)
**İstek:** Cem: PayTR bireysel başvuruyu kabul etmedi. Aynur Hanım'ın şirket adına açık Shopier hesabı var; siteye şimdilik Shopier bağlansın. Şirket bilgileriyle PayTR ve iyzico'ya "online eğitim ve bireysel gelişim programları" olarak ayrıca başvurulacak; onaylanan olursa ödeme yöntemi değiştirilecek. Fiyatlar /bilgi sayfasındakiler.

**Yapılanlar:**
- Shopier'de 5 gizli (yalnız linkle açılan), dijital ürün açıldı: bireysel aile dizimi online 6.500 TL (54503433), çift dizimi online 15.000 TL (54503459), yaşam koçluğu online 6.500 TL (54503469), bilinçaltı dönüşüm online 6.500 TL (54503493), aylık üyelik 30 gün 10.000 TL (54503514). Ürünlerde "sipariş notu" alanı danışandan sitedeki ödeme kodunu ister. Shopier hesabında geliştirici modu açıldı (kişisel erişim anahtarı iki adımlı doğrulama istediği için oluşturulamadı; gerekmedi).
- Site Shopier'i ikinci ödeme sağlayıcısı olarak tanıyor (`Odeme::saglayici()`): `SHOPIER_OSB_KULLANICI` / `SHOPIER_OSB_SIFRE` (sunucudaki ayarlar.env) + settings.json `odeme.shopier.urunler`. PayTR anahtarları da girilirse `odeme.saglayici` hangisinin kullanılacağını seçer.
- Ödeme sayfası (Shopier): sipariş özeti, kopyalanabilir ödeme kodu (AT…), "Shopier'de öde" düğmesi; sayfa 5 sn'de bir durumu sorar (/odeme/durum/…), ödeme gelince onay sayfasına geçer.
- Shopier Otomatik Sipariş Bildirimi: POST /odeme/shopier-bildirim (imza: HMAC-SHA256(res + kullanıcı, şifre), yanıt "success"). Eşleme önce sipariş notundaki ödeme koduyla, yoksa aynı e-posta + aynı tutar (son 3 gün). Aynı bildirim ikinci kez işlenmez (`app/data/shopier-osb.json`). Eşleşmeyen ödeme ekibe WhatsApp + e-postayla bildirilir; eksik tutar uyarısı var.
- Randevu sihirbazında yalnız Shopier ürünü olan hizmet + biçimler kartla ödenir (şu an online seanslar); diğerleri eskisi gibi WhatsApp talebi. Ödeme beklerken saat 60 dk ayrılı (önce 30).
- Üyelik Shopier'de otomatik yenilenmez (mevcut hatırlatma e-postası devam eder). Sözleşme, ön bilgilendirme, KVKK ve iade metinleri sağlayıcıya göre değişiyor (PayTR metinleri aynen duruyor). Sözleşme sürümü 2026-12-21.
- Satıcı bilgisi şirkete çevrildi: Aynur Tümen Akademi Eğitim ve Danışmanlık Limited Şirketi, Mavi Su Caddesi No:42 Kilyos Sarıyer/İstanbul, Sarıyer VD 7352182522 (Shopier hesabındaki kayıttan; unvanın tam yazımı doğrulanacak). `odeme.yillikEsik` = 0 (20/B sınırı şirkette gerekmez; 0 = sınır yok).
- Shopier iadesi panelden "İade" ile yalnız kayda işlenir; para Shopier panelinden iade edilir.

**Değişen dosyalar:** app/lib/odeme.php, app/lib/booking.php, app/lib/uye.php, app/router.php, app/views/odeme.php, app/views/pages.php, app/views/admin.php, app/data/settings.json, js/booking.js, css/site.css, .gitignore, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde sahte OSB anahtarlarıyla: online randevu → Shopier ödeme sayfası (doğru ürün linki); yanlış imza 400; e-posta+tutarla eşleşme → sipariş ödendi, randevu onaylandı; aynı bildirim tekrar → işlem yok; eşleşmeyen ödeme → bildirim; farklı e-posta ama notta kod → eşleşti; yüz yüze → WhatsApp talebi; üyelik → 54503514 linki, ödemeyle üye alanı açıldı; yasal sayfa Shopier metinleri. Masaüstü ve mobil ekran görüntüsü kontrol edildi. Canlıda kartla ödeme, OSB anahtarları ayarlar.env'e yazılana ve Shopier tatil modu kapanana kadar kapalı kalır.

## Aşama 18 – Panelde asistan sohbetleri (21.12.2026)
**İstek:** Cem: Yükseliş Koleji'nin yönetim panelinde yapay zekâ asistanıyla yapılan konuşmalar görünüyor; aynısı Aynur Tümen'in paneline de eklensin.

**Yapılanlar:**
- Panele "Sohbetler" sekmesi (/admin/sohbetler): sitedeki sohbet penceresi (w_*.json) ve WhatsApp (k_*.json) konuşmaları, en yeni üstte. Sütunlar: son mesaj, kanal (Site / WhatsApp / Ekip), kişi (ad, telefon), konu (asistanın özeti, yoksa ilk soru), kişinin mesaj sayısı, ekibe iletildiyse nedeni. Kanal filtresi ve isim/telefon/kelime araması. Üstte son 24 saat ve 7 gündeki sohbet sayısı ile bu ayki asistan harcaması.
- Sohbet ayrıntısı (/admin/sohbetler/{w|k}_…): bütün mesajlar balon şeklinde (kişi, asistan, ekip), saat ve sitede hangi sayfadan yazıldığı, özet ve "WhatsApp'tan yaz" düğmesi.
- `Asistan::kullanim()` eklendi (aylık harcama). `.gitignore`'a `app/data/whatsapp/` eklendi (sohbetler yanlışlıkla depoya girmesin).
- Kayıt düzeni değişmedi: her konuşmada en son 60 mesaj saklanıyor (asistan zaten böyle tutuyordu).

**Değişen dosyalar:** app/views/admin.php, app/router.php, app/lib/asistan.php, css/site.css, .gitignore, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz. Yerelde örnek bir site ve bir WhatsApp sohbetiyle liste, filtre, arama, ayrıntı sayfası ve giriş yapmadan erişim engeli denendi; ekran görüntüleri kontrol edildi.

## Aşama 17 – Çift dizimi ücreti (19.12.2026)
**İstek:** Cem: Çift dizimi 15.000 TL; Zoom grup temsilci ücreti 3.500 TL (değişmedi).

**Yapılanlar:** services.json çift dizimi online ve yüz yüze 15.000 TL (önceden 6.000). /bilgi sayfasına online ve yüz yüze "Çift dizimi" kartları eklendi (asistan da buradan okur). Zoom temsilci 3.500 TL olarak kaldı.

**Değişen dosyalar:** app/data/services.json, app/views/pages.php, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; /bilgi yerelde kontrol edildi; [icerik] etiketiyle yayınlandı.

## Aşama 16 – Güncel ücretler, yaşam koçluğu ve bilinçaltı dönüşüm seansı (19.12.2026)
**İstek:** Cem güncel ücretleri verdi (hepsi 1 saat): aile dizimi yüz yüze bireysel 15.000, yüz yüze grup açılımcı 15.000, yüz yüze grup temsilci 5.500, online bireysel 6.500, Zoom grup 6.500 (4 saat); yaşam koçluğu (ilişki, ebeveyn, öğrenci) online 6.500 / yüz yüze 10.000; bilinçaltı dönüşüm seansı online 6.500 / yüz yüze 10.000.

**Yapılanlar:**
- `app/data/services.json`: bireysel aile dizimi `prices` online 6.500 / yüz yüze 15.000; "Koçluk seansı" → "Yaşam koçluğu seansı" (ilişki, ebeveyn, öğrenci koçluğu) online 6.500 / yüz yüze 10.000; yeni "Bilinçaltı dönüşüm seansı" (randevu alınabilir, online 6.500 / yüz yüze 10.000). Çift dizimi değişmedi (ücreti Cem'e soruldu).
- /bilgi (WhatsApp asistanı da ücretleri buradan okur): online ve yüz yüze kartlar yeni ücretlerle; yüz yüze grup temsilci 5.500; Zoom grup kartına "4 saat"; yaşam koçluğu ve bilinçaltı dönüşüm kartları eklendi.
- Panel "Hizmetler": her hizmette online ve yüz yüze ücret ayrı girilebiliyor (`prices`).
- EN/RU/DE çevirileri.

**Değişen dosyalar:** app/data/services.json, app/views/pages.php, app/views/admin.php, app/router.php, app/locales/{en,ru,de}.json, GELISTIRME_GUNLUGU.md, CLAUDE.md

**Test durumu:** PHP sözdizimi temiz; /bilgi dört dilde, panel hizmet ücretleri yerelde kontrol edildi. services.json PANEL listesinde olduğu için [icerik] etiketiyle yayınlandı (sunucudaki eski kopya yedeklenir).

## Aşama 15 – Ödeme 20/B'ye uyarlandı: bireysel satıcı, yalnız online, yıllık eşik (19.12.2026)
**İstek:** Cem: Aynur Hanım vergi levhasız, GVK mük. 20/B sosyal içerik üreticisi istisna belgesiyle PayTR'ye bireysel başvurdu (Sanal POS + Abonelik, ref 1F7Y9Z7566098043). Limited şirket ileride kurulacak. "Web sitesinde güncellenecek bir şey varsa güncelleyelim."

**Yapılanlar:**
- Satıcı tipi: settings.json `satici.tip` = `bireysel` (vergi dairesi/no gerekmez, unvan "Aynur Tümen") ya da `sirket` (vergi dairesi/no zorunlu). Alt bilgi ve sözleşmelerdeki satıcı satırı vergi no yoksa onu göstermiyor. Adres boş: doldurulmadan kartla ödeme açılmaz.
- Yalnız online kartla: settings.json `odeme.kartlaSekiller: ["online"]`. 20/B yalnız internet üzerinden verilen hizmetleri kapsadığı için yüz yüze seans ve fiziksel etkinlik kaydı eskisi gibi WhatsApp'la alınır; online seans ve üyelik kartla ödenir. Randevu sihirbazı (`data-pay-modes`) seçilen biçime göre ödeme ya da WhatsApp adımını gösterir.
- Yıllık eşik: `odeme.yillikEsik` (4.500.000 TL; 20/B sınırı 2026'da 5.300.000 TL). Bu yılki gerçek (test olmayan, iade düşülmüş) tahsilat %90'a gelince ve eşikte ekibe WhatsApp ve e-posta (cemyurtlak@gmail.com) gider; eşikte kartla ödeme, üyelik satışı ve otomatik yenileme yıl sonuna kadar kapanır. Panel "Ödemeler" sekmesi yıl toplamını ve eşiği gösteriyor.
- Randevu özetindeki "Taksit seçenekleri" rozeti kaldırıldı (varsayılan tek çekim).

**Değişen dosyalar:** app/lib/odeme.php, app/lib/booking.php, app/lib/uye.php, app/views/odeme.php, app/views/pages.php, app/views/admin.php, js/booking.js, app/data/settings.json, .gitignore, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP ve JS sözdizimi temiz. Yerelde sahte anahtarla: online seans ödemeye yönlendi, yüz yüze seans WhatsApp'a düştü; eşik 9.000 TL yapılınca bir ödeme sonrası eşik aşıldı, sihirbazda kartla ödeme ve üyelik satışı kapandı, panel uyarı gösterdi, günlüğe ESIK kaydı düştü. Şirket (ikinci PayTR mağazası) desteği henüz yok; şirket kurulunca eklenecek.

## Aşama 14 – Kartla ödeme (PayTR) ve aylık ücretli üyelik (19.12.2026)
**İstek:** Cem: PayTR'ye başvurulacak (şahıs, vergi levhası var). Satılacaklar: eğitim, danışmanlık, seans, dijital kitap (çoğaltılmaması için önlem). Ücretli üyelik: örneğin 10.000 TL'ye 1 ay boyunca tüm eğitim videoları ve dijital kitaplar. Üyelik her ay otomatik çekilsin; seans ücreti randevu alınırken hemen ödensin. Kitaplar: Aşk Kodları, Para Kodları, Cinsel Kodlar (PDF'ler sonra gelecek, katalog gibi sayfa çevirmeli okuyucu, indirilemez). Videolar henüz çekilmedi.

**Yapılanlar:**
- `app/lib/odeme.php` (Odeme): sipariş kaydı `app/data/siparisler.json`; PayTR iFrame (tek çekim, `ODEME_TAKSIT=1` ile taksit), Direkt API kart saklama formu, saklı karttan tekrarlayan çekim, kart listesi, iade; bildirim (`POST /odeme/bildirim`) imza doğrulamalı ve tekrar gelen bildirimi yok sayar; günlük `app/data/odeme-log.txt`.
- `app/lib/uye.php` (Uye): üye hesabı (`app/data/uyeler.json`, şifre hash'li), giriş/çıkış, şifre yenileme bağlantısı, aynı anda tek cihaz, giriş denemesi sınırı (15 dk'da 8). Üyelik ödemesi bitiş tarihini 30 gün uzatır. `Uye::tick()` saatte bir: otomatik yenilemede bitişe 1 günden az kala karttan çeker (en çok 3 deneme, başarısızsa ekibe bildirim), otomatik değilse bitişten 3 gün önce e-posta hatırlatması.
- `app/views/odeme.php`: ödeme sayfası, kart formu, sonuç sayfası, /uyelik satış sayfası, üye kayıt/giriş/şifre, /hesap (otomatik yenilemeyi aç/kapat), /uye üye alanı (video ve kitap kartları, şimdilik "Yakında"), ön bilgilendirme formu, mesafeli satış sözleşmesi, üyelik koşulları (`SOZLESME_SURUM`).
- Randevu: kartla ödeme açıkken sihirbaz sözleşme onayı ister, randevu "ödeme bekleniyor" olarak tutulur, ödeme sayfasına yönlenir; ödeme gelince randevu onaylanır (30 dk içinde ödenmezse yer boşa çıkar). Hizmetlerde yüz yüze/online için ayrı fiyat (`prices`) desteklenir.
- /yasal: KVKK'ya PayTR ve üyelik eklendi; "İptal ve iade" yeniden yazıldı (öneri, Cem onayı bekliyor).
- Panel: "Ödemeler" (bu ay tahsilat, iade düğmesi) ve "Üyeler" (elle süre ekleme, şifre yenileme bağlantısı) sekmeleri.
- Alt bilgi: mesafeli satış bağlantısı, satıcı bilgileri satırı, üyelik ve üye girişi bağlantıları (yalnız ödeme açıkken).
- `app/icerik/egitimler.json` (boş) ve `kitaplar.json` (3 kitap, "yakında"). settings.json: `satici` (boş) ve `uyelik` (10.000 TL / 30 gün).
- AYARLAR-ORNEK: PAYTR_*, PAYTR_TEST_MODE, ODEME_KAPALI, ODEME_TAKSIT, UYELIK_OTOMATIK. .gitignore: sipariş, üye ve günlük dosyaları. EN/RU/DE çevirileri.
- **Kapalı başlar:** PayTR bilgileri ve satıcı bilgileri girilmeden ödeme, üyelik satışı ve ilgili bağlantılar görünmez; site eskisi gibi çalışır.

**Değişen dosyalar:** app/lib/odeme.php (yeni), app/lib/uye.php (yeni), app/views/odeme.php (yeni), app/icerik/*.json (yeni), app/lib/booking.php, app/router.php, app/bootstrap.php, app/cron.php, app/views/pages.php, app/views/layout.php, app/views/admin.php, js/booking.js, css/site.css, app/data/settings.json, app/locales/*.json, app/AYARLAR-ORNEK.txt, .gitignore, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz. Yerelde sahte anahtarlarla uçtan uca: randevu onaysız reddedildi, onaylı randevu ödemeye yönlendi ve yer tutuldu; sahte imzalı bildirim reddedildi, doğru imzalı bildirim randevuyu onayladı, ikinci bildirim yok sayıldı; üye kaydı, iki onay kutusu, kart formu (PayTR'ye gider), ödeme bildirimi sonrası üye alanı açıldı; ikinci cihazdan girişte ilk oturum kapandı; panel sekmeleri çalıştı. PayTR sunucusuna bu ortamdan erişilemediği için gerçek token alma ve tekrarlayan çekim, mağaza açılınca deneme modunda denenmeli (özellikle bildirimde `utoken` gelip gelmediği).

## Aşama 13 – Antalya etkinliğinin yeri: Konyaaltı (17.12.2026)
**İstek:** Cem: Etkinlik için "Konyaaltı bölgesinde" yazılsın; tam yeri soran olursa asistan, tam adresin WhatsApp'tan iletişim kurulunca iletileceğini söylesin.

**Yapılanlar:** `app/vitrin.json`: yer "Konyaaltı, Antalya", açıklama Konyaaltı'nı ve "Tam adres, WhatsApp'tan iletişime geçtiğinizde iletilir" bilgisini içeriyor. Kart meta satırı "10:00–19:00 · Konyaaltı, Antalya · Tam adres WhatsApp'tan"; üst şerit ve ana sayfa bandında da Konyaaltı. Asistanın bilgi metnine: tam adres sorulursa WhatsApp'tan iletişime geçilince iletileceğini söyle, adres uydurma. schema.org Event adresi: addressLocality Konyaaltı, addressRegion Antalya. EN/RU/DE çevirileri eklendi.

**Değişen dosyalar:** app/vitrin.json, app/views/pages.php, app/lib/asistan.php, app/locales/{en,ru,de}.json, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; dört dilde kart, şerit ve JSON-LD yerelde kontrol edildi.

## Aşama 12 – Antalya etkinliğinin saati: 10.00–19.00 (17.12.2026)
**İstek:** Cem: Etkinlik saati belli oldu, 10.00–19.00 arası.

**Yapılanlar:** `app/vitrin.json`: başlangıç 10:00, süre 540 dk, `gorunurBitis` 19:00, `saatBelli` kaldırıldı, yeni `saatAraligi: true`. Kart meta satırı "10:00–19:00 · Antalya · Yer bilgisi WhatsApp'tan"; ana sayfa bandında tarih yanında saat aralığı; açıklama saati içeriyor, "yer ve katılım bilgisi" için WhatsApp/asistan. schema.org Event'e saatli `startDate` ve `endDate`. Asistanın bilgi metni artık "10:00–19:00" diyor. EN/RU/DE çevirileri güncellendi.

**Değişen dosyalar:** app/vitrin.json, app/views/pages.php, app/lib/asistan.php, app/locales/{en,ru,de}.json, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; dört dilde kart, ana sayfa bandı, JSON-LD ve asistan bilgi metni yerelde kontrol edildi.

## Aşama 11 – Duyuru bağlantısı düzeltildi, asistanla yer ayırtma (17.12.2026)
**İstek:** Cem: Üst şeritteki "Yerini ayırt"a basınca etkinlik kartı menünün altında kalıyordu. Yer ayırtma yalnız WhatsApp'tan değil sitedeki yapay zekâ asistanıyla konuşarak da yapılabilsin.

**Yapılanlar:**
- `css/site.css`: `scroll-padding-top` (şerit varken 9,5rem, yokken 6,5rem); hedef kart kısa süre altın parlamayla vurgulanıyor (`.event:target`).
- Etkinlik kartı ve ana sayfa bandına ikinci düğme: "Asistanla ayırt" / "Sitedeki asistanla ayırt" (`chatAskBtn`, `data-chat-ask`). Sohbet penceresini açar ve hazır yer ayırtma mesajını (sayfa dilinde) gönderir. Sohbet kapalıysa (SOHBET_KAPALI, anahtar yok) düğme çıkmaz.
- `js/sohbet.js`: `[data-chat-ask]` tıklamalarını dinler.
- `app/lib/asistan.php` `bilgi()`: saati belli olmayan etkinlikte asistan saat uydurmasın diye "(saat ve adres henüz duyurulmadı; ekip bildirecek)"; öne çıkan etkinlikte açıklama ve "yer ayırtmak isteyenin adını ve telefonunu al, devret (kayıt)" notu. Asistan zaten ad + telefon alınca ekibe "Kayıt isteği (web sohbeti)" bildirimi gönderiyor.
- Etkinlik açıklaması WhatsApp ve sitedeki asistanı birlikte anıyor; EN/RU/DE güncellendi, yeni düğme metinleri çevrildi.

**Değişen dosyalar:** css/site.css, js/sohbet.js, app/views/pages.php, app/lib/asistan.php, app/vitrin.json, app/locales/{en,ru,de}.json, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; yerelde (1915 px ve 390 px) şeride tıklayınca kart menünün altında tam görünüyor; "Asistanla ayırt" sohbeti açıp mesajı gönderiyor (yanıt sahte API ile denendi). Canlıda kontrol edilecek.

## Aşama 10 – Antalya 20 Aralık etkinliği öne çıkarıldı (17.12.2026)
**İstek:** Cem: Aynur Hanım'ın "Antalya 20 Aralık – Aynur Tümen ile Aile Dizimi" görselini siteye ekle, etkinlik takvimine koy, ekstra öne çıkar. Örnek "Anne çalışması: anneyle barışmak" (20 Aralık, online) kaldırılsın.

**Yapılanlar:**
- Görselin yazılı kısmı kesildi; yazılar sitede metin olarak (4 dilde) duruyor. `images/etkinlik/antalya-20-aralik.jpg` (1200×630, bant ve paylaşım) ve `-kare.jpg` (600×600, kart ve WhatsApp önizlemesi).
- Yeni `app/vitrin.json`: kodla yönetilen öne çıkan etkinlikler + `gizle` listesi. app/data dışında olduğu için her güncellemede yazılır; sunucudaki panel/WhatsApp etkinlik listesine (events.json) ve services.json'a dokunulmadı ([icerik] gerekmedi).
- `Events`: vitrin etkinliklerini ekler, `gizle`dekileri (anne-calismasi) çıkarır, `gorunurBitis` desteği, `featured()`.
- Etkinlik kartı: görsel, "Öne çıkan" rozeti, altın çerçeve, `saatBelli:false` ise "Saat ve yer bilgisi WhatsApp'tan", `waText` varsa "Yerini ayırt" WhatsApp düğmesi. Kartlara id (bağlantı #çapası).
- Ana sayfa: hero'nun hemen altında öne çıkan etkinlik bandı (fotoğraf, kalan gün, tarih/yer, WhatsApp'tan yerini ayırt, Tüm takvim).
- Tüm sayfalarda üst duyuru şeridi (altın): tarih · yer · ad · "Yerini ayırt"; × ile kapatılınca o etkinlik için gizlenir (localStorage). Görüşme odasında yok.
- Google için schema.org Event (yalnız öne çıkan etkinlik; saat belli değilse yalnız tarih). /etkinlikler paylaşım görseli öne çıkan etkinliğin fotoğrafı.
- EN/RU/DE çevirileri eklendi.

**Değişen dosyalar:** app/vitrin.json (yeni), app/lib/events.php, app/views/pages.php, app/views/layout.php, css/site.css, js/site.js, app/locales/{en,ru,de}.json, images/etkinlik/* (yeni), CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; yerelde TR/EN/RU/DE ana sayfa ve etkinlikler sayfası üretildi, çeviriler tam; masaüstü (1366 px) ve mobil (390 px) ekran görüntüleriyle kontrol edildi. Canlıda kontrol edilecek.

## Aşama 9 – Instagram takipçi sayısı 212 bin (11.12.2026)
**İstek:** Cem: 211 bin'i 212 bin yap.

**Yapılanlar:** "211" geçen her yer 212 yapıldı: alt bilgi, ana sayfa sayaç ve topluluk satırı, hakkında sayacı; EN/RU/DE çevirileri (212K, 212 тыс., 212 Tsd., 212,000/212.000).

**Değişen dosyalar:** app/views/layout.php, app/views/pages.php, app/locales/{en,ru,de}.json, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde 211 kalmadı; PHP ve JSON geçerli. Canlıda dört dilde kontrol edilecek.

## Aşama 8 – WhatsApp gidemezse e-posta (11.12.2026)
**İstek:** Cem: Bildirim WhatsApp'tan gönderilemediğinde (günlük "." yazılmadığı için) cemyurtlak@gmail.com'a bildirim ve içeriği e-postayla gelsin.

**Yapılanlar:** `Asistan::team()`: herhangi bir numaraya ücretsiz düz mesaj gidemezse (şablon denense de) bildirimin tamamı ve her numaranın durumu (şablonla gitti / gönderilemedi) `BILDIRIM_EPOSTA` adresine (varsayılan cemyurtlak@gmail.com, `0` kapatır) e-postayla gider; e-posta sistemi kapalı olsa da (`force`). Hiçbir WhatsApp'a ulaşılamazsa ayrıca ADMIN_EMAIL'e (farklıysa). Form mesajları ve asistan devirleri aynı yoldan geçer.

**Değişen dosyalar:** app/lib/asistan.php, app/AYARLAR-ORNEK.txt, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; sahte WhatsApp/Mailer ile yerel deneme aşağıda.

## Aşama 7 – Panelde talep ve mesaj silme (11.12.2026)
**İstek:** Cem: Yönetim panelindeki talepleri kimseye bildirim gitmeden silebilmek.

**Yapılanlar:** Randevular listesinde her kayda "Sil" (`POST /admin/randevular/{id}/sil`), Mesajlar sayfasında her mesaja "Sil" (`POST /admin/mesajlar/sil`, anahtar `msg_key()`: id yoksa zaman+ad+metin özeti). Kayıt tamamen silinir, onay sorulur, danışana ya da ekibe hiçbir bildirim gitmez. "İptal et" eskisi gibi duruyor.

**Değişen dosyalar:** app/router.php, app/views/admin.php, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; canlıda panelden denenecek.

## Aşama 6 – Bildirimler iki numaraya (11.12.2026)
**İstek:** Cem: Form ve asistan bildirimleri hem 0553 453 43 21'e hem 0533 612 75 31'e gitsin.

**Yapılanlar:** `Asistan::hedefler()` artık `ASISTAN_BILDIRIM_HEDEF` ile `ASISTAN_BILDIRIM_NUMARASI`'nın birleşimini döndürüyor (tekrar eden numara bir kez). Sunucu ayarı değişmedi: HEDEF=905336127531, NUMARASI=905534534321. Her numaraya ayrı mesaj gider (24 saat penceresi yoksa ayrı şablon ücreti).

**Değişen dosyalar:** app/lib/asistan.php, app/AYARLAR-ORNEK.txt, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; canlı form denemesi aşağıda.

## Aşama 5 – Site bildirimleri ayrı numaraya (06.12.2026)
**İstek:** Cem: Sitedeki WhatsApp numarası (0530) aynen kalsın, siteden gelen bildirimler 0533 612 75 31'e gitsin.

**Yapılanlar:**
- `app/lib/asistan.php`: yeni isteğe bağlı ayar `ASISTAN_BILDIRIM_HEDEF` (virgülle birden çok numara). `Asistan::team()` bildirimleri buraya gönderir, yoksa eskisi gibi `ASISTAN_BILDIRIM_NUMARASI`'na. Her numaraya önce düz mesaj, olmazsa `WA_SABLON_BILDIRIM` şablonu; hiçbirine gitmezse ADMIN_EMAIL yedeği.
- Ekip sayılan numaralar ("." kodu, komutlar) iki ayarın birleşimi. Etkinlik botu değişmedi (ETKINLIK_YETKILI_NUMARA / ASISTAN_BILDIRIM_NUMARASI).
- `app/views/helpers.php`: `form_wa_on()` bildirim hedefine bakıyor. `AYARLAR-ORNEK.txt`, `CLAUDE.md` güncellendi.
- Sunucudaki `app/ayarlar.env`'e eklenecek: `ASISTAN_BILDIRIM_HEDEF=905336127531` ve `WA_SABLON_BILDIRIM=ekip_bildirimi`.

**Değişen dosyalar:** app/lib/asistan.php, app/views/helpers.php, app/AYARLAR-ORNEK.txt, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** PHP sözdizimi temiz; numara ayrıştırma yerelde denendi (boşluklu/+90'lı yazım tek numara olarak okunuyor; ekip listesi iki numarayı içeriyor).

## Aşama 4 – Spam engellenince e-posta + «spam değil» ile öğrenme (03.12.2026)
**İstek:** Cem: Spam engellenince cemyurtlak@gmail.com'a e-posta gelsin; panelde «spam değil» derse engel kalksın ve yapay zekâ öğrensin.

**Yapılanlar:**
- `app/lib/spam.php` (dört sitede aynı dosya):
  - Yeni spam kararında **cemyurtlak@gmail.com**'a e-posta gider: site, neden, formdaki alanlar ve yönetim paneli bağlantısı. WhatsApp bildirimi gönderilmez, yapay zekâ yanıtı harcanmaz. Engelli adresin tekrar gönderimlerinde ve bot tuzağında e-posta gitmez. Günde en fazla 20 e-posta (`SPAM_EPOSTA_GUNLUK`). Adres `SPAM_BILDIRIM_EPOSTA` ile değişir, `SPAM_EPOSTA=0` kapatır.
  - E-posta sitenin kendi e-posta sistemiyle (Mailer/Eposta), o çalışmazsa sunucunun `mail()` gönderimiyle gider.
  - Öğrenme: spam sayılan mesaj metni adres özetiyle `spam-ornek.json`'da 45 gün bekler. Panelde «Spam değil» denince (`Spam::spamDegil`) engel kalkar ve o metin "gerçek mesaj örneği" olur. Son 15 örnek, yapay zekânın sistem metnine "bunlara benzeyenlere spam deme" diye eklenir.
  - Hata düzeltmesi: `kendiAlan` boşken bağlantı kontrolündeki regex uyarı veriyordu.
- `router.php`: denetle'ye panel yolu `/admin/mesajlar` verildi; «spam değil» ve engel kaldırma `Spam::spamDegil` çağırıyor.
- `AYARLAR-ORNEK.txt`: spam ayarları belgelendi. `.gitignore`: `spam-ornek.json`.

**Değişen dosyalar:** app/lib/spam.php, app/router.php, app/AYARLAR-ORNEK.txt, .gitignore, GELISTIRME_GUNLUGU.md

**Test durumu:** Sahte Mailer ve sahte Claude API ile yerelde: SEO teklifi spam → 1 e-posta (doğru alıcı, panel bağlantısı); engelli adresin tekrarı e-posta göndermedi; «spam değil» sonrası engel kalktı, örnek kaydedildi ve sonraki istekte sistem metninde göründü; günlük tavan çalıştı. PHP sözdizimi temiz.

## Aşama 3 – Instagram takipçi sayısı 211 bin (03.12.2026)
**İstek:** Cem: sitede 210 bin takipçi yazıyor, artık 211 bin.

**Yapılanlar:** "210 bin" geçen her yer 211 bin yapıldı: alt bilgi (Instagram · 211 bin), ana sayfa sayaç ve "@aynurtumen · 211 bin kişilik topluluk", hakkında sayfası sayaç; EN/RU/DE çevirileri (211K, 211 тыс., 211 Tsd., 211,000/211.000).

**Değişen dosyalar:** app/views/layout.php, app/views/pages.php, app/locales/{en,ru,de}.json, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde TR/EN/RU/DE ana sayfada yalnız 211 görünüyor, eski 210 kalmadı.

## Aşama 2 – Spam kalkanı + asistana "siteyi kim yaptı" cevabı (03.12.2026)
**İstek:** Cem: Formlardan gelen SEO/reklam teklifleri ve dolandırıcılık mesajları ayıklansın, gönderen engellensin. Asistana "bu siteyi kim yaptı" diye sorulunca Cem/Alfalen anlatılsın ve alfalen.com'a yönlendirilsin.

**Yapılanlar:**
- Yeni `app/lib/spam.php` (Alfalen'deki ile aynı): kural puanı + Claude Haiku sınıflandırması (yalnız işaret varsa) + IP özeti engeli (30 gün, aylık tavan 1$).
- `POST /iletisim`: spam ise mesaj kaydedilir ama ekibe WhatsApp/e-posta bildirimi gitmez, gönderene normal "iletildi" sayfası görünür. Bot tuzağını dolduranın adresi engellenir. `POST /api/sohbet`: engelli adreste yapay zekâ çalışmaz.
- `/admin/mesajlar`: spam mesaj sarı uyarı + "Spam değil" (engel kalkar, bildirim o an gider); altta "Engelli adresler" ve "Kaldır".
- `app/lib/asistan.php` sistem metni 13. kural: site ve asistanı Alfalen (kurucu Cem Yurtlak) yaptı, https://alfalen.com; yalnızca sorulunca, kişinin dilinde 1-2 cümle, devretmeden.
- `.gitignore`: spam-engel.json, spam-kullanim.json.

**Değişen dosyalar:** app/lib/spam.php (yeni), app/bootstrap.php, app/router.php, app/views/admin.php, app/lib/asistan.php, .gitignore, CLAUDE.md, GELISTIRME_GUNLUGU.md

**Test durumu:** Yerelde SEO spam örneği ayrıldı, Rusça gerçek randevu mesajı geçti; panel sayfası hatasız üretiliyor. Yapay zekâ yolu sahte API ile denendi.

## Aşama 1 – Alt bilgiye tasarımcı imzası: "Web tasarım: Alfalen" (03.12.2026)
**İstek:** Cem: Siteyi kendisi yaptığı için alt bilgiye Alfalen bağlantısı eklensin (Aynur Hanım'ın onayı alındı).

**Yapılanlar:**
- `app/views/layout.php`: alt şeride (`.footer-bottom`) telif ile KVKK bağlantıları arasına "Web tasarım: Alfalen" eklendi. Bağlantı: `https://alfalen.com/?utm_source=aynurtumen&utm_medium=footer`, yeni sekmede, `rel="noopener"`. Ortaya konuldu çünkü CSS son span'ı (`span:last-child`) bağlantı listesi olarak biçimliyor.
- Çeviri: `app/locales/en.json` "Web design:", `ru.json` "Веб-дизайн:", `de.json` "Webdesign:" (anahtar "Web tasarım:").
- Kayıt kuralı için bu dosya açıldı; `CLAUDE.md`'ye not eklendi.

**Değişen dosyalar:** app/views/layout.php, app/locales/{en,ru,de}.json, CLAUDE.md, GELISTIRME_GUNLUGU.md (yeni)

**Test durumu:** PHP sözdizimi temiz, JSON'lar geçerli; alt şerit 390 ve 1366 px'te taşmasız. Yayın: GitHub Desktop → Commit → Push (Actions → guncelle.php).
