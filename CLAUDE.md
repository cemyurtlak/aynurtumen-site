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
- Kayıt, dekont, kişisel konu, acil, bilinmeyen → bildirim (aynı nedenle 6 saatte bir). Bildirimler hem `ASISTAN_BILDIRIM_HEDEF` (virgülle çoklu; şu an 905336127531) hem ASISTAN_BILDIRIM_NUMARASI (905534534321) numaralarına gider. Ekip sayılan numaralar ("." kodu, komutlar) ikisinin birleşimi. Bir numaraya ücretsiz (24 saat penceresi) mesaj gidemezse şablon denenir ve bildirimin içeriği `BILDIRIM_EPOSTA`'ya (varsayılan cemyurtlak@gmail.com) e-postayla gelir. Asistan susmaz, ekip dönecek der; ekip Business uygulamasından yazınca (smb_message_echoes) 2 saat araya girmez.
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
