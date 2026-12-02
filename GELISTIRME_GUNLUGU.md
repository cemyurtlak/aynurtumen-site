# Geliştirme Günlüğü – aynurtumen.com.tr

(En yeni aşama en üstte. Bu dosyadan önceki işler `CLAUDE.md` notlarında ve git geçmişindedir.)

---

## Aşama 1 – Alt bilgiye tasarımcı imzası: "Web tasarım: Alfalen" (03.12.2026)
**İstek:** Cem: Siteyi kendisi yaptığı için alt bilgiye Alfalen bağlantısı eklensin (Aynur Hanım'ın onayı alındı).

**Yapılanlar:**
- `app/views/layout.php`: alt şeride (`.footer-bottom`) telif ile KVKK bağlantıları arasına "Web tasarım: Alfalen" eklendi. Bağlantı: `https://alfalen.com/?utm_source=aynurtumen&utm_medium=footer`, yeni sekmede, `rel="noopener"`. Ortaya konuldu çünkü CSS son span'ı (`span:last-child`) bağlantı listesi olarak biçimliyor.
- Çeviri: `app/locales/en.json` "Web design:", `ru.json` "Веб-дизайн:", `de.json` "Webdesign:" (anahtar "Web tasarım:").
- Kayıt kuralı için bu dosya açıldı; `CLAUDE.md`'ye not eklendi.

**Değişen dosyalar:** app/views/layout.php, app/locales/{en,ru,de}.json, CLAUDE.md, GELISTIRME_GUNLUGU.md (yeni)

**Test durumu:** PHP sözdizimi temiz, JSON'lar geçerli; alt şerit 390 ve 1366 px'te taşmasız. Yayın: GitHub Desktop → Commit → Push (Actions → guncelle.php).
