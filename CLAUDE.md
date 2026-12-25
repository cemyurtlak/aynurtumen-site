# Aynur Tümen web sitesi (PHP) – yapay zekâ için çalışma notları

Bu klasör **canlı sitenin kaynağıdır** (www.aynurtumen.com.tr, Hostinger). Buradaki değişiklik GitHub'a gönderilince site kendiliğinden güncellenir.

## Kurallar
- Her değişiklik **4 dilde** yapılır: Türkçe, İngilizce, Rusça, Almanca (`app/locales/` ve sayfa metinleri). Biri unutulmaz.
- Her değişiklikten sonra **mobil görünüm** kontrol edilir (dar ekran, ~380 px).
- Ödeme / satın alma yok. Randevular WhatsApp'a, bilgiler önceden doldurulmuş mesajla gider.
- **Kayıt:** her değişiklik `GELISTIRME_GUNLUGU.md`'ye yeni aşama olarak (en yeni en üstte) yazılır.
- Alt bilgide tasarımcı imzası var: "Web tasarım: Alfalen" (`footer-credit`, ortadaki span; çeviri anahtarı "Web tasarım:"). Son span'ı (KVKK bağlantıları) yerinden oynatmayın, CSS `span:last-child`'a bağlı.
- **Spam kalkanı** (`app/lib/spam.php`, Alfalen ile aynı dosya): iletişim formunda kural + Claude sınıflandırması; spam bildirim göndermez, IP özeti 30 gün engellenir, /admin/mesajlar'da "Spam değil". Asistan "siteyi kim yaptı" sorusunda Alfalen'i anlatır (sistem metni 13. kural).
- Gizli dosyalar GitHub'a gitmez: `app/ayarlar.env`, `app/guncelle_anahtar.php`, `GUNCELLEME_ANAHTARI.txt`, `SITEYI_GUNCELLE.html` (`.gitignore` içinde). Depo herkese açıktır; içine şifre/anahtar yazılmaz.

## Yapı
- Kök = sunucudaki `public_html`. `index.php` her isteği `app/router.php`'ye verir.
- `app/lib/` iş mantığı, `app/views/` HTML şablonları, `app/locales/` çeviriler, `app/data/` içerik JSON'ları.
- Bilgisayarda deneme: `php -S localhost:8080 dev-router.php` → http://localhost:8080

## Güncelleme nasıl işler
0. Cem'in isteği: değişiklikten sonra commit ve push'u **Claude kendisi yapar** (bilgisayar kullanımıyla GitHub Desktop: özet yaz → Commit to main → Push origin), sonra Actions'ta "BİTTİ ✓"yi kontrol edip Cem'e bildirir.
1. GitHub Desktop → Commit → Push (depo: cemyurtlak/aynurtumen-site, dal: main).
2. GitHub Actions (`.github/workflows/guncelle.yml`) sunucudaki `guncelle.php`'yi gizli anahtarla çağırır.
3. `guncelle.php` depoyu zip olarak indirir, PHP dosyalarını sözdizimi için dener, değişen dosyaları yazar. **Hiçbir dosyayı silmez.**
   - **Actions 403 verirse (Hostinger bot koruması) Claude yayını kendisi yapar, Cem'e bırakmaz:** Chrome'da hPanel → Dosya Yöneticisi → dosya → "Editörde aç"; sayfada `fetch('https://raw.githubusercontent.com/cemyurtlak/aynurtumen-site/main/<yol>')` ile içeriği al, `navigator.clipboard.writeText` ile panoya koy, editörde Ctrl+A, Ctrl+V, Ctrl+S. Sonra "İçeriği kopyala" ile sunucudaki içeriği GitHub'dakiyle karşılaştır. ("Henüz yayına alınacak değişiklik yok" uyarısı önemsiz; dosya kaydedilir.) SITEYI_GUNCELLE.html yerel dosya olduğu için Chrome uzantısı açamaz.
4. Hiç dokunulmayanlar: ayarlar, randevular (`bookings.json`), mesajlar, otomatik çeviriler, önbellekler.
5. `events.json` ve `services.json` panelden de değişebildiği için yalnız commit mesajında `[icerik]` varsa yazılır (eskisi `app/data/yedek/`e kopyalanır).

## E-posta (şimdilik kapalı)
- Aynur Hanım'ın isteğiyle her şey WhatsApp'a yönleniyor: randevu ve iletişim formu bilgileri WhatsApp'ta hazır mesaj olarak açılır, mesajlar `app/data/messages.json`'a da kaydedilir.
- E-posta kodu yerinde duruyor. Açmak için sunucudaki `app/ayarlar.env`'de `MAIL_ENABLED=1` yapın ve `SMTP_PASS`'e info@aynurtumen.com.tr kutusunun **doğru** şifresini yazın (24.11.2026'da yazılan şifre SMTP girişinde reddedildi). Hostinger editöründe Ctrl+S yetmez, sağ üstteki **Dağıt** düğmesine de basılmalı.
- Açınca test: tek e-posta gönderip Gmail'de başlıklarda `dkim=pass` ve `dmarc=pass` görülmeli.

## Yazı çevirileri (Gemini)
- `app/lib/yaziceviri.php`: 75 yazı EN/RU/DE'ye bir kez çevrilir, `app/data/yazi-ceviri/<dil>.json` içinde saklanır. Çeviriler ChatGPT Codex ile yapıldı (kaynak: `websitesi/ceviri-codex/<dil>/<slug>.json`), git'te tutulur ve guncelle.php her güncellemede yazar (ICERIK). Türkçe bir yazı değişirse o yazının çevirisi `src` tutmadığı için gizlenir; yeniden çevirip bu dosyaya eklemek gerekir.
- Anahtarlar yalnız sunucudaki `app/ayarlar.env` → `GEMINI_KEYS=a,b,c` (Cem kendisi yazar, Dağıt'a basar). Asla git'e/sohbete yazılmaz.
- Çeviri ziyaretçi geldikçe arka planda ilerler (`YaziCeviri::tick`, 2 dk'da bir ~35 sn); elle hızlandırmak için `/api/yazi-cevir?k=<GÜNCELLEME_ANAHTARI>` (veya cron.php). Biten yazı tam çevrilmiş görünür; eksik dilde Türkçe + "Bu yazı Türkçedir" notu ve noindex ile görünür.
- Türkçe yazı değişirse özeti değişir ve o yazı kendiliğinden yeniden çevrilir. Çeviri bitince sitemap/hreflang o dili ekler.

## Arama motorları ve yapay zekâ aramaları
- robots.txt tüm botlara açık (yalnız /admin, randevu/ödeme adımları kapalı); yapay zekâ botları engellenmiyor.
- `/llms.txt`: yapay zekâ araçları için site özeti; settings, services ve posts'tan otomatik üretilir.
- IndexNow (Bing, Yandex vb.): anahtar `app/indexnow-key.php`, doğrulama dosyası `/<anahtar>.txt` (router). guncelle.php içerik değiştiyse sitemap'teki tüm adresleri Bing'in IndexNow adresine bildirir (diğer IndexNow motorlarıyla paylaşılır); son durum `app/data/indexnow-son.txt`.
- Google Search Console: alan mülkü aynurtumen.com.tr (Cem'in hesabı). Yazılara isteğe bağlı `seoTitle`/`seoDesc` (yalnız Türkçe sayfada başlık/açıklama; çeviri eşleşmesini bozmaz).

## WhatsApp asistanı
- `app/lib/whatsapp.php` (Meta Cloud API) + `app/lib/asistan.php` (Claude Haiku 5.5). Webhook: `GET/POST /api/whatsapp`. Bilgisayar/ngrok gerekmez.
- Bilgi kaynağı `bilgi_body()` (/bilgi sayfası) + örnek olmayan etkinlikler. Ücret değişince yalnız /bilgi güncellenir.
- Kayıt, dekont, kişisel konu, acil, bilinmeyen → bildirim (aynı nedenle 6 saatte bir). Bildirimler hem `ASISTAN_BILDIRIM_HEDEF` (virgülle çoklu; şu an 905336127531) hem ASISTAN_BILDIRIM_NUMARASI (905534534321) numaralarına gider. Ekip sayılan numaralar ("." kodu, komutlar) ikisinin birleşimi. Bir numaraya ücretsiz (24 saat penceresi) mesaj gidemezse şablon denenir ve bildirimin içeriği `BILDIRIM_EPOSTA`'ya (varsayılan cemyurtlak@gmail.com) e-postayla gelir. Aşama 29: pencere açık mı diye kişinin bota son yazdığı zamana (`lastUser`, 23 sa 45 dk) bakılır; kapalıysa düz mesaj hiç denenmez, doğrudan şablon gider (Meta kapalı pencerede de düz mesaja "ok" döner ama teslim etmez). Her gönderim `_gunluk.log`'da "EKIP ..." satırı. Bildirim numaraları şu an: 905534534321 (Cem), 905336127531, 905307307761. Asistan susmaz, ekip dönecek der; ekip Business uygulamasından yazınca (smb_message_echoes) 2 saat araya girmez.
- Ertesi gün takip mesajı 20–23,5. saatte (24 saatlik ücretsiz pencere içinde). Konuşmalar `app/data/whatsapp/` içinde, 90 günde silinir; harcama `_kullanim.json`, olaylar `_gunluk.log`.
- Aylık tavan ASISTAN_AYLIK_TAVAN_USD (varsayılan 5$); Console tarafında da aylık 10$ sınır ve otomatik yükleme kapalı.
- Test: okulun k12 Meta uygulaması + test numarası. Canlıda Aynur Hanım'ın kendi Meta Business hesabı ve numarası (coexistence) bağlanacak.

## Ekip numarası
- Ekip (bildirim) numarası: "aç" / "." / "etkinleştir" yazınca yalnız 24 saatlik bildirim penceresi açılır, cevap gelmez, yapay zekâ çalışmaz. Ekip numarasının diğer mesajlarına müşteri asistanı cevap vermez; denemek için mesajın başına "test" yazılır. "durum", "bitti 4321", "etkinlikler" komutları aynen çalışır.

## Öne çıkan etkinlikler (app/vitrin.json)
- Kodla yönetilen etkinlikler + `gizle` (gösterilmeyecek id'ler, panel/WhatsApp listesindekiler dahil). app/data dışında: her güncellemede yazılır, [icerik] gerekmez.
- `featured: true` → ana sayfada hero altı bant + tüm sayfalarda üst duyuru şeridi (× ile kapatılır, localStorage `duyuru-kapali`) + schema.org Event + /etkinlikler paylaşım görseli. Aynı anda en yakın tek öne çıkan etkinlik gösterilir.
- `saatBelli: false` → saat/süre yerine "Saat ve yer bilgisi WhatsApp'tan"; `gorunurBitis` → listeden düşme anı; `waText` → "Yerini ayırt" WhatsApp düğmesi; `image` → images/ altında uzantısız ad (`-kare` eki kare kesit).
- Yeni metinlerin EN/RU/DE karşılıkları locales'e eklenmeli. Etkinlik geçince kayıt dosyada kalabilir, kendiliğinden gizlenir.
- schema.org Event'te `offers` var (Google 19.12.2026'da eksik dedi): etkinlik bağlantısı + `price` sayıysa TRY fiyat. Ücretli öne çıkan etkinliğe `price` yazmak zengin sonucu iyileştirir.
- Etkinlik botu ve panel bu dosyayı görmez (yalnız events.json); WhatsApp asistanı görür (Events::upcoming).

## WhatsApp'tan etkinlik takvimi
- `app/lib/etkinlikbot.php`. Yalnız ETKINLIK_YETKILI_NUMARA (yoksa ASISTAN_BILDIRIM_NUMARASI; şu an 905534534321) için çalışır. Google Takvim kullanılmıyor; kaynak `app/data/events.json` (deploy'da korunur, PANEL listesi).
- Her mesaj komut sayılmaz: takvim kelimesi/tarih/saat/etkinlik adı ya da açık taslak varsa Claude niyeti sınıflar (degil/belirsiz/degisiklik/liste/iptal). "degil" → normal asistan akışı.
- Önizlemeyi kod yazar, değişiklik yalnız "evet/onaylıyorum" ile uygulanır; onay anında yeniden doğrulanır. Taslak 2 saat sonra düşer. "hayır/iptal/vazgeç" iptal eder.
- Her değişiklikten önce `app/data/yedek/*-etkinlik-wa-events.json`; "geri al" son değişikliği geri getirir. "etkinlikler" listeyi verir.
- Başlık/açıklama/yer Claude ile en/ru/de çevrilip `app/locales/otomatik/*.json`'a yazılır (curated çeviri varsa o öncelikli).

## İletişim formu ve web sohbeti
- Asistan ayarlıysa (`form_wa_on()`) iletişim formu ziyaretçinin WhatsApp'ını açmaz: mesaj `Asistan::team()` ile bildirim numaralarına (ASISTAN_BILDIRIM_HEDEF + ASISTAN_BILDIRIM_NUMARASI) gider (telefon zorunlu). Gönderilemezse eski wa.me yöntemine düşer.
- `Asistan::team()`: önce düz mesaj (24 saat penceresi), olmazsa `WA_SABLON_BILDIRIM` şablonu ({{1}} başlık, {{2}} kişi, {{3}} ayrıntı). Şablon için Meta'da ödeme yöntemi gerekir.
- Web sohbeti: `js/sohbet.js` + layout'taki `[data-chat]` (metinler Türkçe, translateHtml çevirir) → `POST /api/sohbet` → `Asistan::web()`. Konuşmalar `app/data/whatsapp/w_<sid>.json`. Ad/telefon alınınca ekibe özetli bildirim. Kapatmak için `SOHBET_KAPALI=1`.
- Asistan dürüsttür: sorulursa dijital asistan olduğunu söyler; kişilik/psikolojik analiz yapılmaz, yalnız kişinin söylediklerinden özet.


## Ödeme (PayTR) ve aylık üyelik
- `app/lib/odeme.php`, `app/lib/uye.php`, `app/views/odeme.php`. `Odeme::on()` = PAYTR_MERCHANT_ID/KEY/SALT var + settings.json `satici` (unvan, adres, vergiDairesi, vergiNo) dolu + ODEME_KAPALI≠1. Kapalıyken ödeme/üyelik satışı ve bağlantıları gizli, randevu eskisi gibi WhatsApp'la.
- PayTR Bildirim URL: `https://www.aynurtumen.com.tr/odeme/bildirim` (yanıt düz "OK"). Sipariş no `AT...`, siparişler `app/data/siparisler.json` (git'e girmez).
- Randevu ödemesi iFrame; üyelik `UYELIK_OTOMATIK=1` iken Direkt API + kart saklama (store_card) ile, sonraki aylar `Uye::tick()` saklı karttan (non_3d + recurring_payment). Bu, PayTR'nin Direkt API, Kart Saklama ve Non3D yetkilerini ister. Bildirimde `utoken`/`ctoken` geldiği varsayıldı; mağaza açılınca deneme modunda doğrulanmalı (gelmezse saklı kart çekimi çalışmaz).
- Üye içerikleri `app/icerik/egitimler.json` ve `kitaplar.json` (app/data dışında, her deploy'da yazılır). Videolar için korumalı servis (ör. Bunny Stream, alan adı kısıtlı, imzalı bağlantı) düşünülüyor.
- **Dijital kitaplar (Aşama 30):** sayfalar panel > Kitaplar'dan PDF seçilerek yüklenir (tarayıcıda pdf.js ile 1100 px webp'ye çevrilir) ve YALNIZ sunucuda `app/data/kitaplar/<id>/` durur — depo herkese açık olduğu için kitap sayfaları/PDF'ler asla git'e konmaz. Okuyucu `/uye/oku/<id>` (`app/views/kitap.php`, `js/okuyucu.js`, page-flip); sayfa isteği `/uye/kitap/<id>/<n>` X-Okur başlığındaki günlük HMAC anahtarıyla, XOR'lu yanıt, tuvale çizim + ad/e-posta filigranı, hız sınırı (Kitap::DAKIKA/GUN), kaldığı yer `kitap-ilerleme.json`. Erişim: aktif üye ya da yönetici oturumu (önizleme). `kitap_okur()` üye oturumunu kapatıp yönetici oturumuna geçerken `session_id()`'yi at_admin çereziyle ayarlar (iki PHP oturumu aynı anda açık olamaz). Ekran görüntüsü yalnız caydırılır (perde, PrintScreen, yazdırma engeli); tamamen engellenemez.
- Sözleşme metni değişirse `SOZLESME_SURUM` artırılır (siparişte onaylanan sürüm saklanır).
- Fiyatlar: services.json'da hizmet başına `prices: {online, yuzyuze}` desteklenir; /bilgi sayfasındaki fiyatlarla eşitlenmeli (şu an farklı).
- 19.12.2026: Aynur Hanım vergi levhasız, GVK mük. 20/B sosyal içerik üreticisi istisna belgesiyle (Sarıyer VD, 14.12.2026) PayTR'ye **Bireysel Başvuru** yaptı (Sanal POS + Abonelik Yöntemi, ref 1F7Y9Z7566098043). 20/B: tahsilat yalnız özel banka hesabına, banka %15 keser, 2026 yıllık sınır 5,3 milyon TL (aşılırsa yılın tamamı beyan). Yüz yüze seans, fiziksel etkinlik ve tek tek e-kitap satışı 20/B dışında; ileride kurulacak limited şirket bunlar ve sınır yaklaşınca devralacak (iki satıcılı yapı + eşik ~4,5 milyon TL planlandı, henüz kodlanmadı). Satıcı bilgisinde vergi no yerine ad soyad/adres/iletişim gösterilecek.
- Aşama 15: `satici.tip` (bireysel/sirket), `odeme.kartlaSekiller` (şu an yalnız online), `odeme.yillikEsik` (4,5 milyon TL; eşikte kartla ödeme ve otomatik yenileme kapanır, %90'da ve eşikte bildirim, `app/data/odeme-esik-<yıl>.txt`). Şirket kurulunca: ikinci PayTR mağazası (ör. PAYTR_SIRKET_*), siparişte satıcı seçimi, yüz yüze ve kitap satışını şirkete açmak.
- Ücretler iki yerde: services.json `prices` (randevu/ödeme) ve pages.php `bilgi_body()` (bilgilendirme sayfası + WhatsApp asistanı). Biri değişince diğeri de güncellenmeli.
- 21.12.2026 (Aşama 19): PayTR bireysel başvuruyu reddetti (sebep yazmadı; büyük ihtimalle sektör: aile dizimi/koçluk). Aynur Hanım'ın **limited şirketi kurulmuş**: Aynur Tümen Akademi Eğitim ve Danışmanlık Ltd. Şti., Sarıyer VD 7352182522 (Shopier'de "S Aynur tumen akademi..." yazıyor; unvanın tam yazımı doğrulanacak). Satıcı = şirket, 20/B eşiği kapalı (`yillikEsik` 0).
- Şu anki sağlayıcı **Shopier** (geçici): `SHOPIER_OSB_KULLANICI` / `SHOPIER_OSB_SIFRE` yalnız sunucudaki ayarlar.env'de (Shopier > Ek Özellikler > Sipariş Bildirimi; Cem yazar). Ürün numaraları settings.json `odeme.shopier.urunler` (anahtar `<hizmetId>:<şekil>` ya da `uyelik`). **Fiyat değişince Shopier'deki ürün fiyatı da değiştirilmeli** (üç yer: services.json, bilgi_body, Shopier). Yeni ücretli hizmet/etkinlik kartla satılacaksa Shopier'de gizli + dijital ürün açılıp numarası eklenir.
- Shopier OSB URL: `https://www.aynurtumen.com.tr/odeme/shopier-bildirim` (Shopier panelinde kaydedilip "Bildirim testi" ile denenmeli, sonra "Aktifleştir"). Shopier dükkanı 21.12.2026'da tatil modundaydı (satışa kapalı).
- Şirket bilgileriyle PayTR ve iyzico'ya "online eğitim ve bireysel gelişim programları" olarak yeniden başvurulacak; onay gelirse PayTR anahtarları girilip `odeme.saglayici` = "paytr" yapılır (otomatik yenilenen üyelik yalnız PayTR'de).
- Aşama 21: yüz yüze bireysel seanslar da kartla (Shopier ürünleri `<hizmet>:yuzyuze`), şehir seçimi Antalya / İstanbul (`Booking::SEHIRLER`, randevuda `sehir`). Takvim şehirden bağımsız: Aynur Hanım bir şehirdeyken diğer şehir için açık saatleri panelden kapatmalı.
- Satıcı iptali: panel > Randevular > İptal (saat boşalır), sonra Shopier panelinde İadeler > İade Oluştur ile Shopier sipariş noyla iade; panel > Ödemeler'de "İade edildi olarak işaretle". Shopier iadede hizmet bedelini de müşteriye iade eder (help.shopier.com); iade için Shopier bakiyesinde tutar kadar para olmalı. Ödeme aktarımı her çarşamba.
- Aşama 22: **Müsaitlik takvimi** `/musaitlik` (şifre ayarlar.env `MUSAITLIK_SIFRE`, Cem belirler; panel oturumu da geçer). Veri `app/data/musaitlik.json` (sunucuda, git'e girmez): `hafta` (0=Pazar … 6, `saatler` tam saat başlangıçları, `sehir` ''/Antalya/İstanbul/online) + `gunler` (tarihe özel, haftalığı ezer; geçmiş günler kendiliğinden silinir). Randevu saatleri yalnız buradaki açık saatlerden çıkar; settings.json `hours` artık yalnız dosya yokken başlangıç değeri.
- Ödeme sonrası telefon onayı (`odeme.aramaOnayi`): seans ödemesi → `paid` ("Ödendi · arama bekliyor"), saat ayrılı; panelde kesin saat yazılıp Onayla ya da İptal (+ Shopier iadesi). Shopier'de para, sipariş Shopier panelinde tamamlandı/kapatıldı olarak işaretlenince haftalık (çarşamba) aktarımla geçer; bu adım şimdilik elle (Shopier API'si kişisel erişim anahtarı ister, o da Aynur Hanım'ın telefonuyla iki adımlı doğrulama gerektiriyor). İlk gerçek siparişte Shopier'in dijital siparişleri nasıl kapattığı doğrulanmalı.
- Shopier üyelik ürünü 54503514 stok 0 (Tükendi); üyelik açılınca stok 999 yapılır.
- Aşama 23: randevu en erken `enAzSaatOnce` saat sonrasına (settings.json, şu an 48).
- Aşama 24: müsaitlik sayfasında randevular (takvim kutusu + gün paneli + "Randevular" sekmesi, sıralı liste) ve saat/gün notları (`musaitlik.json` → `notlar`, yalnız bu sayfada). `Booking::create` çakışmayı kilit altında yeniden denetler (`Booking::tutuyor`).
- Danışana bildirim: site e-postası kapalı (MAIL_ENABLED yok) olduğu sürece ödeme/onay/iptal e-postaları gitmez; danışan yalnız sonuç sayfasını ve Shopier makbuzunu görür. Ekip bildirimi WhatsApp botuyla (24 saat penceresi yoksa şablon/e-posta yedeği).
- Aşama 26: müsaitlik takviminde şehir ayarı yok (tek takvim; `sehir` alanı yok sayılır, Booking::slotsFor şehre bakmaz). Randevular sekmesi kapatılan saatleri de listeler (haftalığa göre kapatılan + notlu kapalı saatler, `durum: kapali`).
- Aşama 27: iyzico site kriterleri — /yasal'da #gizlilik ve #teslimat, alt bilgide iyzico/Visa/Mastercard logo bandı (images/odeme/), menüde "Hakkımızda". iyzico şirket başvurusu 22.12.2026'da gönderildi (hesap aynurtmn@gmail.com); onaylanırsa entegrasyon (iyzico Checkout Form) ve `odeme.saglayici` ayarı yapılacak. PayTR şirket ön başvurusu ref 1P70979S2100Q1Q9.
- **Ödeme anlatımı (Aşama 35):** Ödeme açıkken (`Odeme::on()`, şu an Shopier) `/bilgi` ve WhatsApp/site asistanı iki yol anlatır: randevu sayfasından kartla online ödeme ya da WhatsApp + IBAN/dekont. Ödeme sağlayıcısı ya da akışı değişirse bu iki yer de güncellenir (Instagram DM asistanı da aynı bilgiyi kullanacak).

## Instagram otomasyonu (@aynurtumen, Aşama 36)
- `app/lib/igoto.php` (`IgOto`) + kurallar `app/ig-kurallar.json`. Yorum → DM (anahtar kelime) ve DM asistanı (sitedeki asistan + `IgOto::durum()` Instagram kuralları). Panel: `/admin/instagram`. Meta uygulaması: Alfalen'in "İletişim" uygulaması (Instagram ile giriş); @aynurtumen test kullanıcısı olarak eklenip token üretilir.
- Kurallar Aynur Hanım'ın onayıyla: DM'de "siz"; danışmanlık/yorum/sağlık iddiası yok; acil → 112 (+183) metni ve ⚠️ ACİL bildirimi; yas/kişisel → kısa sıcak metin + devir; basın/iş birliği/şikâyet/iade → devir. Bildirimler bildirim numaralarının hepsine (Cem, Meryem Hanım, Aynur Hanım). Yorumlara yapay zekâ ile herkese açık cevap yazılmaz.
- CÜMLE kuralı video başına: dm'deki {cumle} doldurulur, `medya` (gönderi kimliği) eklenir, `kapali` kaldırılır. Etkinlik kuralları (NİYET, KAMP) tarihi geçince güncellenir; `bitis` alanı kuralı kendiliğinden kapatır.
- **Takipçi sayısı (Aşama 37):** sitede Instagram takipçi sayısı elle yazılmaz; `IgOto::takipciBin()` 6 saatte bir API'den okur (yedek: settings.json `instagramTakipciBin`). Yeni bir yerde gösterilecekse bu fonksiyon ve `{n}` yer tutuculu çeviri kullanılır.
- **Otomatik paylaşım (Aşama 38):** `app/lib/igyayin.php` (`IgYayin`). Aynur Hanım / ekip `/admin/instagram` → “Paylaşım takvimi”nden video ya da fotoğrafı telefondan yükler, açıklama ve zamanı yazar; zamanı gelince Instagram’da paylaşılır (Reels, tek fotoğraf, 2–10 fotoğraflık kaydırmalı gönderi, hikâye). Videolar 4 MB’lık parçalarla yüklenir (en fazla 300 MB). Takvim `app/data/ig-plan.json`, dosyalar `/ig-medya/<tarih>-<rastgele>/` (ikisi de git’e girmez; paylaşımdan 3 gün sonra dosyalar silinir). Tarama `IgOto::tick` (ziyaretçi geldikçe ~2 dk) ve cron.php ile; 20 saatten fazla geciken gönderi otomatik paylaşılmaz, ekibe bildirilir. Paylaşım, hata ve gecikme bildirimleri WhatsApp’tan (Cem, Meryem, Aynur). Fotoğraflar JPG olmalı (Instagram PNG kabul etmez). `IG_YAYIN=0` → paylaşım kapalı. Token’da `instagram_business_content_publish` izni olmalı (hesap bağlanırken verilir).
