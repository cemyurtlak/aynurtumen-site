# Geliştirme Günlüğü – aynurtumen.com.tr

(En yeni aşama en üstte. Bu dosyadan önceki işler `CLAUDE.md` notlarında ve git geçmişindedir.)

---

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
