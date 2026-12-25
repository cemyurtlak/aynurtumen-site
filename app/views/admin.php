<?php
// Yönetim paneli sayfaları
function admin_when($iso): string { return $iso ? intl_fmt(strtotime((string)$iso), 'tr-TR', 'dMMMMHHmm') : '—'; }

function admin_shell(string $body, ?string $tab = null): string {
  $tabs = [['randevular', 'Randevular'], ['odemeler', 'Ödemeler'], ['uyeler', 'Üyeler'], ['kitaplar', 'Kitaplar'], ['etkinlikler', 'Etkinlikler'], ['hizmetler', 'Hizmetler ve ücretler'], ['mesajlar', 'Mesajlar'], ['sohbetler', 'Sohbetler'], ['instagram', 'Instagram']];
  $tabs[] = ['/musaitlik', 'Müsaitlik takvimi'];
  $nav = $tab ? join_map($tabs, fn($x) => '<a href="' . ($x[0][0] === '/' ? $x[0] : '/admin/' . $x[0]) . '"' . ($x[0] === $tab ? ' aria-current="page"' : '') . '>' . $x[1] . '</a>') : '';
  return '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Yönetim paneli · Aynur Tümen</title><link rel="stylesheet" href="/css/site.css?v=' . asset_version() . '"></head>
  <body class="admin"><header class="admin-top"><div class="wrap admin-top-in"><b>Aynur Tümen · Yönetim</b><nav>' . $nav . '<a href="/" target="_blank">Siteyi aç</a>' . ($tab ? '<a href="/admin/cikis">Çıkış</a>' : '') . '</nav></div></header>
  <main class="wrap admin-main">' . $body . '</main></body></html>';
}

function admin_login(?string $error = null): string {
  return admin_shell('<form class="form admin-login" method="post" action="/admin/giris"><h1>Yönetim paneli</h1>' . ($error ? '<p class="form-error">' . esc($error) . '</p>' : '') . '<label>Şifre<input type="password" name="password" required autofocus></label><button class="btn btn-violet">Giriş yap</button></form>');
}

const STATUS_LABEL = ['confirmed' => 'Onaylandı', 'paid' => 'Ödendi · arama bekliyor', 'pending' => 'Ödeme bekleniyor', 'request' => 'Talep', 'cancelled' => 'İptal edildi', 'confirmed_pending_meeting' => 'Onaylanıyor'];

function admin_bookings(): string {
  $list = Store::read('bookings', []);
  usort($list, fn($a, $b) => strtotime($a['start']) <=> strtotime($b['start']));
  $cut = time() - 3 * 3600;
  $upcoming = array_values(array_filter($list, fn($b) => strtotime($b['start']) >= $cut));
  $past = array_reverse(array_values(array_filter($list, fn($b) => strtotime($b['start']) < $cut)));
  $base = rtrim(env('SITE_URL'), '/');
  $row = function ($b) use ($base) {
    $d = I18n::dateParts($b['start'], 'tr');
    $link = !empty($b['meeting']) ? "$base/gorusme/{$b['id']}?k={$b['key']}" : '';
    $msg = 'Merhaba ' . explode(' ', $b['name'])[0] . ", {$b['itemName']} randevunuz {$d['day']} {$d['month']} {$d['hm']} için onaylandı." . ($link ? " Görüşme odası: $link" : '');
    $phone = preg_replace('/^0/', '90', preg_replace('/\D/', '', $b['phone']));
    $lang = !empty($b['lang']) && $b['lang'] !== 'tr' ? ' <span class="status" title="Kayıt dili">' . ['en' => 'İngilizce', 'ru' => 'Rusça', 'de' => 'Almanca'][$b['lang']] . '</span>' : '';
    $wa = 'https://wa.me/' . $phone . '?text=' . js_uri($msg);
    return '<tr>
      <td><b>' . $d['day'] . ' ' . $d['month'] . '</b><br>' . $d['dow'] . ' ' . $d['hm'] . '</td>
      <td>' . esc($b['itemName']) . '<br><small>' . esc(Booking::sekil($b)) . ' · ' . I18n::duration((int)$b['duration'], 'tr') . '</small></td>
      <td>' . esc($b['name']) . $lang . '<br><small>' . esc($b['phone']) . ' · ' . esc($b['email']) . '</small>' . ($b['note'] ? '<br><small class="note-cell">“' . esc($b['note']) . '”</small>' : '') . '</td>
      <td><span class="status status-' . esc($b['status']) . '">' . (STATUS_LABEL[$b['status']] ?? esc($b['status'])) . '</span></td>
      <td><div class="actions">
        ' . (!empty($b['meeting']) ? '<a class="btn btn-violet btn-xs" href="/gorusme/' . $b['id'] . '?k=' . $b['key'] . '" target="_blank">Odaya gir</a>' : '') . '
        <a class="btn btn-wa btn-xs" href="' . esc($wa) . '" target="_blank">WhatsApp</a>
        ' . ($b['status'] === 'paid' ? '<form class="onay-saat" method="post" action="/admin/randevular/' . $b['id'] . '/onayla" onsubmit="return confirm(\'Danışanla saat netleşti mi? Onaylanınca danışana onay e-postası gider. Ardından Shopier > Siparişler\\\'de bu siparişi tamamlandı olarak işaretleyin; para bundan sonra hesabınıza aktarılır.\')"><label>Kesin saat<input type="date" name="tarih" value="' . esc(substr($b['start'], 0, 10)) . '" required><input type="time" name="saat" step="1800" value="' . esc(substr($b['start'], 11, 5)) . '" required></label><button class="btn btn-violet btn-xs">Onayla</button></form>' : '') . '
        ' . ($b['status'] === 'request' || $b['status'] === 'pending' ? '<form method="post" action="/admin/randevular/' . $b['id'] . '/onayla" onsubmit="return confirm(\'Görüşme kesinleşti mi? Onaylanınca danışana onay e-postası gider.\')"><button class="btn btn-violet btn-xs">Onayla</button></form>' : '') . '
        ' . ($b['status'] !== 'cancelled' ? '<form method="post" action="/admin/randevular/' . $b['id'] . '/iptal" onsubmit="return confirm(\'' . (!empty($b['payment']) ? 'Bu randevunun ödemesi alınmış. İptal edilsin mi? Danışana iade e-postası gider; ardından Shopier > İadeler > İade Oluştur ile ücreti iade edin ve Ödemeler sekmesinde İade edildi olarak işaretleyin.' : 'Bu randevu iptal edilsin mi?') . '\')"><button class="btn btn-line btn-xs">İptal et</button></form>' : '') . '
        <form method="post" action="/admin/randevular/' . $b['id'] . '/sil" onsubmit="return confirm(\'Bu kayıt tamamen silinsin mi? Kimseye bildirim gitmez, geri alınamaz.\')"><button class="btn btn-line btn-xs">Sil</button></form>
      </div></td></tr>';
  };
  $table = fn($rows) => $rows ? '<div class="table-wrap"><table class="admin-table"><thead><tr><th>Zaman</th><th>Çalışma</th><th>Danışan</th><th>Durum</th><th></th></tr></thead><tbody>' . join_map($rows, $row) . '</tbody></table></div>' : '<p class="muted">Kayıt yok.</p>';
  $confirmed = count(array_filter($upcoming, fn($b) => $b['status'] === 'confirmed'));
  $requests = count(array_filter($upcoming, fn($b) => in_array($b['status'], ['request', 'paid'], true)));
  $unread = count(array_filter(Store::read('messages', []), fn($m) => empty($m['read'])));
  return admin_shell("<div class=\"admin-stats\"><div><b>$requests</b><span>bekleyen talep / arama</span></div><div><b>$confirmed</b><span>yaklaşan onaylı randevu</span></div><div><b>$unread</b><span>okunmamış mesaj</span></div></div>
  <h1>Yaklaşan randevular</h1>" . $table($upcoming) . '<h2>Geçmiş</h2>' . $table($past), 'randevular');
}

function admin_events(string $base = ''): string {
  $cs = Calendar::status(); $ts = Translate::status();
  $now = time();
  $gcal = array_values(array_filter(Calendar::events(), fn($e) => strtotime($e['start']) > $now));
  $manual = array_values(array_filter(Store::read('events', []), fn($e) => !(!empty($e['ornek']) && $cs['configured'])));
  usort($manual, fn($a, $b) => strtotime($a['start']) <=> strtotime($b['start']));
  $row = function ($e, $google) {
    $d = I18n::dateParts($e['start'], 'tr');
    $reg = ($e['registration'] ?? true) !== false;
    return '<tr><td><b>' . $d['day'] . ' ' . $d['month'] . ' ' . $d['year'] . '</b><br>' . $d['hm'] . '</td><td>' . esc($e['title']) . (!empty($e['ornek']) ? ' <span class="status">örnek</span>' : '') . (!$reg ? ' <span class="status">yalnızca duyuru</span>' : '') . '<br><small>' . esc($e['location']) . ' · ' . I18n::duration((int)$e['duration'], 'tr') . '</small></td><td>' . (['online' => 'Online', 'yuzyuze' => 'Yüz yüze', 'kamp' => 'Kamp'][$e['type']] ?? esc($e['type'])) . '</td><td>' . (!empty($e['price']) ? tl($e['price']) : 'Ücretsiz') . '</td><td>' . ($reg ? $e['capacity'] : '—') . '</td><td>'
      . ($google ? '<small class="muted">Google Takvim\'den düzenlenir</small>' : '<form method="post" action="/admin/etkinlikler/' . esc($e['id']) . '/sil" onsubmit="return confirm(\'Etkinlik silinsin mi?\')"><button class="btn btn-line btn-xs">Sil</button></form>') . '</td></tr>';
  };
  $head = '<thead><tr><th>Tarih</th><th>Etkinlik</th><th>Tür</th><th>Ücret</th><th>Kontenjan</th><th></th></tr></thead>';
  $feed = $base . '/takvim/randevular.ics?anahtar=' . Calendar::feedKey();
  $every = (int)env('CALENDAR_REFRESH_MINUTES', '15');
  $status = $cs['configured']
    ? '<p><span class="status status-confirmed">Bağlı</span> Son güncelleme: ' . admin_when($cs['at']) . ' · ' . count($gcal) . " yaklaşan etkinlik. Takvim her $every dakikada bir okunur.</p>"
      . ($cs['lastError'] ? '<p class="form-error">Son okumada sorun: ' . esc($cs['lastError']) . '. Önceki liste gösterilmeye devam ediyor.</p>' : '')
      . '<form method="post" action="/admin/takvim/yenile"><button class="btn btn-line btn-xs">Şimdi yenile</button></form>'
    : '<p><span class="status">Bağlı değil</span> Aşağıdaki "Bağlantı ayarları" bölümüne "Site Etkinlikleri" takviminin gizli iCal adresi yazıldığında, o takvimdeki her etkinlik burada ve sitede kendiliğinden görünür. Kurulum: BENI-OKU.md, bölüm 9.</p>';
  $deepl = $ts['enabled'] ? 'açık' . ($ts['pending'] ? ' · ' . $ts['pending'] . ' metin sırada' : '') . ($ts['lastError'] ? ' · <span class="form-error">' . esc($ts['lastError']) . '</span>' : '') : 'kapalı (DeepL anahtarı yok); yeni metinler diğer dillerde Türkçe görünür';
  $fields = join_map([['GOOGLE_CALENDAR_ICS_URL', 'Site Etkinlikleri takviminin gizli iCal adresi', 'https://calendar.google.com/calendar/ical/.../basic.ics'], ['GOOGLE_BUSY_ICS_URL', "Aynur Hanım'ın kendi takviminin gizli iCal adresi (isteğe bağlı)", 'https://calendar.google.com/calendar/ical/.../basic.ics'], ['DEEPL_API_KEY', 'DeepL anahtarı', 'xxxxxxxx-xxxx-xxxx-xxxx-xxxxxxxxxxxx:fx']],
    fn($x) => Config::fromEnv($x[0]) ? '<p class="muted">' . $x[1] . ': .env dosyasından ayarlı.</p>' : '<label>' . $x[1] . '<input name="' . $x[0] . '" type="' . ($x[0] === 'DEEPL_API_KEY' ? 'password' : 'url') . '" placeholder="' . $x[2] . '" value="' . esc(Config::get($x[0])) . '" autocomplete="off"></label>');
  $gTable = $cs['configured'] ? '<h2>Google Takvim\'den gelenler</h2><div class="table-wrap"><table class="admin-table">' . $head . '<tbody>' . (join_map($gcal, fn($e) => $row($e, true)) ?: '<tr><td colspan="6">Takvimde yaklaşan etkinlik yok.</td></tr>') . '</tbody></table></div><h2>Elle eklenenler</h2>' : '';
  return admin_shell('<h1>Etkinlikler</h1>
  <section class="admin-box">
    <h2>Google Takvim</h2>
    ' . $status . '
    <p class="muted">Kendi takvim meşguliyeti: ' . ($cs['busyConfigured'] ? 'bağlı, dolu saatler randevuya kapalı' : 'bağlı değil') . '.</p>
    <p class="muted">Otomatik çeviri (DeepL): ' . $deepl . '.</p>
    <details' . ($cs['configured'] && $ts['enabled'] ? '' : ' open') . '><summary>Bağlantı ayarları</summary>
      <form class="form" method="post" action="/admin/baglantilar">
        ' . $fields . '
        <button class="btn btn-violet btn-sm">Kaydet ve takvimi oku</button>
      </form>
    </details>
    <details><summary>Randevuları Google Takvim\'de görmek için</summary>
      <p>Google Takvim → sol taraftaki "Diğer takvimler" yanındaki + → "URL ile" → aşağıdaki adresi yapıştırın. Onaylanan randevular takvimde görünür (Google bu tür takvimleri birkaç saatte bir yeniler). Adresi kimseyle paylaşmayın.</p>
      <input readonly value="' . esc($feed) . '" onclick="this.select()">
    </details>
  </section>
  ' . $gTable . '
  <div class="table-wrap"><table class="admin-table">' . $head . '<tbody>' . (join_map($manual, fn($e) => $row($e, false)) ?: '<tr><td colspan="6">Etkinlik yok.</td></tr>') . '</tbody></table></div>
  <h2>Yeni etkinlik ekle</h2>
  <form class="form admin-form" method="post" action="/admin/etkinlikler">
    <label>Başlık<input name="title" required placeholder="Örn. Dolunay çalışması ve niyet"></label>
    <div class="row"><label>Tarih<input type="date" name="date" required></label><label>Saat<input type="time" name="time" required></label></div>
    <div class="row"><label>Tür<select name="type"><option value="online">Online</option><option value="yuzyuze">Yüz yüze</option><option value="kamp">Kamp</option></select></label><label>Süre (dakika)<input type="number" name="duration" value="90" min="15"></label></div>
    <div class="row"><label>Ücret (₺, ücretsizse 0; sitede gösterilmez)<input type="number" name="price" value="0" min="0"></label><label>Kontenjan<input type="number" name="capacity" value="30" min="1"></label></div>
    <label>Yer<input name="location" placeholder="Online, canlı · ya da Sarıyer, İstanbul"></label>
    <label>Açıklama<textarea name="description" rows="3"></textarea></label>
    <button class="btn btn-violet">Etkinliği yayınla</button>
  </form>', 'etkinlikler');
}

function admin_services(): string {
  $list = Store::read('services', []);
  return admin_shell('<h1>Hizmetler</h1><p class="muted">Süre ve açıklamalar sitede ve randevu ekranında hemen güncellenir. Online ücret, kartla ödeme açıkken randevuda tahsil edilir. Ücretlerin bilgilendirme sayfasındaki karşılığı ayrıca güncellenir.</p>
  <form class="form admin-form" method="post" action="/admin/hizmetler">
    ' . join_map($list, fn($x) => '<fieldset class="svc-edit"><legend>' . esc($x['name']) . '</legend>
      <div class="row">' . (!empty($x['bookable']) ? join_map($x['modes'], fn($m) => '<label>' . ($m === 'online' ? 'Online ücret (₺)' : 'Yüz yüze ücret (₺)') . '<input type="number" min="0" name="price_' . $x['id'] . '_' . $m . '" value="' . ($x['prices'][$m] ?? $x['price'] ?? '') . '"></label>') : '<label>Ücret (₺)<input type="number" disabled></label>') . '<label>Süre (dakika)<input type="number" min="0" name="duration_' . $x['id'] . '" value="' . ($x['duration'] ?? '') . '" ' . (!empty($x['bookable']) ? '' : 'disabled') . '></label></div>
      <label>Kısa açıklama<textarea name="short_' . $x['id'] . '" rows="2">' . esc($x['short']) . '</textarea></label></fieldset>') . '
    <button class="btn btn-violet">Kaydet</button>
  </form>', 'hizmetler');
}

// Mesajın kalıcı anahtarı (silme için): id varsa o, yoksa zaman+ad özeti
function msg_key(array $m): string { return (string)($m['id'] ?? '') !== '' ? (string)$m['id'] : substr(md5(($m['at'] ?? '') . '|' . ($m['name'] ?? '') . '|' . ($m['message'] ?? '')), 0, 16); }

function admin_messages(): string {
  $list = array_reverse(Store::read('messages', []));
  $spam = fn($m) => empty($m['spam']) ? '' : '<p style="margin:.4rem 0;padding:.5rem .7rem;border-radius:8px;background:#fff3cd;color:#7a5a00;font-size:.85rem">🚫 <b>Spam olarak ayrıldı</b> (bildirim gönderilmedi, gönderen adres engellendi): ' . esc($m['spam'])
    . ' <form method="post" action="/admin/spam-degil" style="display:inline"><input type="hidden" name="id" value="' . esc($m['id'] ?? '') . '"><button type="submit">Spam değil</button></form></p>';
  $eng = Spam::liste(); $engHtml = '';
  if ($eng) {
    foreach ($eng as $k => $e) $engHtml .= '<li><code>' . esc(substr($k, 0, 8)) . '…</code> · ' . esc($e['son'] ?? '') . ' · ' . (int)($e['sayi'] ?? 1) . ' deneme · ' . esc(mb_substr($e['neden'] ?? '', 0, 120)) . ' <form method="post" action="/admin/engel-kaldir" style="display:inline"><input type="hidden" name="k" value="' . esc($k) . '"><button type="submit">Kaldır</button></form></li>';
    $engHtml = '<h2>Engelli adresler (' . count($eng) . ')</h2><p class="muted">Spam gönderen adreslerden gelen form mesajları bildirim göndermeden kaydedilir, sohbet asistanı çalışmaz. Engel ' . (int)(env('SPAM_ENGEL_GUN') ?: 30) . ' gün sonra kendiliğinden kalkar.</p><ul>' . $engHtml . '</ul>';
  }
  return admin_shell('<h1>Mesajlar</h1>' . ($list ? join_map($list, fn($m) => '<article class="msg ' . (!empty($m['read']) ? '' : 'msg-new') . '"' . (!empty($m['spam']) ? ' style="opacity:.7"' : '') . '><header><b>' . esc($m['name']) . '</b> · ' . esc($m['topic']) . ' · <small>' . intl_fmt(strtotime($m['at']), 'tr-TR', 'dMyHms') . '</small></header>' . $spam($m) . '<p>' . esc($m['message']) . '</p><small>' . esc($m['email']) . ' ' . ($m['phone'] ? '· ' . esc($m['phone']) : '') . '</small> <form method="post" action="/admin/mesajlar/sil" style="display:inline" onsubmit="return confirm(\'Bu mesaj silinsin mi? Kimseye bildirim gitmez, geri alınamaz.\')"><input type="hidden" name="k" value="' . esc(msg_key($m)) . '"><button class="btn btn-line btn-xs" type="submit">Sil</button></form></article>') : '<p class="muted">Mesaj yok.</p>') . $engHtml, 'mesajlar');
}

/* ---------- Ödemeler ---------- */
const SIPARIS_DURUM = ['bekliyor' => 'Ödeme bekleniyor', 'odendi' => 'Ödendi', 'basarisiz' => 'Başarısız', 'iade' => 'İade edildi'];
const SIPARIS_TUR = ['randevu' => 'Randevu / etkinlik', 'uyelik' => 'Üyelik', 'uyelik-yenileme' => 'Üyelik yenileme', 'kitap' => 'Kitap'];
function admin_odemeler(?string $not = null): string {
  $l = array_reverse(Store::read('siparisler', []));
  $l = array_values(array_filter($l, fn($s) => $s['durum'] !== 'bekliyor' || time() - strtotime($s['createdAt']) < 86400)); // yarım kalan eski denemeler gizlenir
  $toplam = array_sum(array_map(fn($s) => $s['durum'] === 'odendi' && gmdate('Y-m', strtotime($s['paidAt'] ?? $s['createdAt'])) === gmdate('Y-m') ? ($s['tahsil'] ?? $s['kurus']) : 0, $l)) / 100;
  $row = fn($s) => '<tr><td>' . admin_when($s['paidAt'] ?? $s['createdAt']) . '<br><small>' . esc($s['id']) . '</small>' . (!empty($s['bildirim']['orderid']) ? '<br><small>Shopier no: ' . esc($s['bildirim']['orderid']) . '</small>' : '') . '</td>'
    . '<td>' . esc(SIPARIS_TUR[$s['tur']] ?? $s['tur']) . '<br><small>' . esc($s['urun']) . '</small></td>'
    . '<td>' . esc($s['ad']) . '<br><small>' . esc($s['tel']) . ' · ' . esc($s['email']) . '</small></td>'
    . '<td><b>' . tl(($s['tahsil'] ?? $s['kurus']) / 100) . '</b>' . (!empty($s['bildirim']['test_mode']) && $s['bildirim']['test_mode'] === '1' ? '<br><small>TEST</small>' : '') . '</td>'
    . '<td><span class="status status-' . esc($s['durum']) . '">' . (SIPARIS_DURUM[$s['durum']] ?? esc($s['durum'])) . '</span>' . (!empty($s['bildirim']['failed_reason_msg']) ? '<br><small>' . esc($s['bildirim']['failed_reason_msg']) . '</small>' : '') . '</td>'
    . '<td>' . ($s['durum'] === 'odendi' ? (($s['saglayici'] ?? 'paytr') === 'shopier'
      ? '<form method="post" action="/admin/odemeler/' . esc($s['id']) . '/iade" onsubmit="return confirm(\'Bu ödeme Shopier üzerinden alındı. Parayı Shopier panelinde İadeler > İade Oluştur bölümünden iade edin. Burada yalnız kayıt iade olarak işaretlenecek. Devam edilsin mi?\')"><button class="btn btn-line btn-xs">İade edildi olarak işaretle</button></form>'
      : '<form method="post" action="/admin/odemeler/' . esc($s['id']) . '/iade" onsubmit="return confirm(\'' . tl(($s['tahsil'] ?? $s['kurus']) / 100) . ' kartına iade edilsin mi? Bu işlem geri alınamaz.\')"><button class="btn btn-line btn-xs">İade et</button></form>') : '') . '</td></tr>';
  $oa = Odeme::ayar(); $yil = Odeme::yilToplam();
  $esikSatir = '<p class="muted">Bu yıl kartla tahsilat: <b>' . tl($yil) . '</b> / eşik ' . tl($oa['yillikEsik']) . ' (%' . number_format($oa['yillikEsik'] > 0 ? $yil / $oa['yillikEsik'] * 100 : 0, 1, ',', '.') . '). Kartla ödenen: ' . esc(implode(', ', array_map(fn($x) => $x === 'online' ? 'online hizmetler ve üyelik' : 'yüz yüze', $oa['kartlaSekiller']))) . '.</p>';
  $durum = Odeme::on() ? (Odeme::esikAsildi() ? '<p class="form-error">Yıllık eşiğe ulaşıldı: kartla ödeme yıl sonuna kadar kapalı.</p>' : '<p class="muted">Kartla ödeme <b>açık</b> (' . Odeme::saglayiciAd() . ')' . (Odeme::test() === '1' ? ' (deneme modu)' : '') . (Odeme::otomatik() ? ' · üyelik otomatik yenileme açık' : ' · üyelik otomatik yenileme kapalı') . '.</p>') . $esikSatir
    : '<p class="form-error">Kartla ödeme kapalı: ' . (!Odeme::anahtarVar() ? 'Ödeme sağlayıcısı tanımlı değil: PayTR için PAYTR_MERCHANT_ID / KEY / SALT, Shopier için SHOPIER_OSB_KULLANICI / SHOPIER_OSB_SIFRE app/ayarlar.env dosyasına yazılmalı (Shopier ürün numaraları settings.json "odeme.shopier.urunler"). ' : '') . (!Odeme::saticiTamam() ? 'Satıcı bilgileri (unvan ve adres; şirketse vergi dairesi ve no) settings.json dosyasında eksik.' : '') . '</p>';
  $tablo = $l ? '<div class="table-wrap"><table class="admin-table"><thead><tr><th>Zaman</th><th>Ürün</th><th>Kişi</th><th>Tutar</th><th>Durum</th><th></th></tr></thead><tbody>' . join_map($l, $row) . '</tbody></table></div>' : '<p class="muted">Henüz ödeme yok.</p>';
  return admin_shell(($not ? '<p class="form-error">' . esc($not) . '</p>' : '') . '<div class="admin-stats"><div><b>' . tl($toplam) . '</b><span>bu ay tahsil edilen</span></div></div><h1>Ödemeler</h1>' . $durum . $tablo, 'odemeler');
}

/* ---------- Üyeler ---------- */
function admin_uyeler(?string $link = null): string {
  $l = Uye::hepsi();
  usort($l, fn($a, $b) => strcmp($b['createdAt'], $a['createdAt']));
  $aktif = count(array_filter($l, fn($u) => Uye::erisim($u)));
  $row = function ($u) {
    $ab = $u['abonelik'] ?? null;
    $d = !$ab ? '<span class="status">Ödeme yapmadı</span>' : (Uye::erisim($u) ? '<span class="status status-confirmed">Aktif · ' . date('d.m.Y', Uye::bitis($u)) . '</span>' . (!empty($ab['otomatik']) ? '<br><small>Otomatik yenileme açık</small>' : '<br><small>Otomatik yenileme kapalı</small>') : '<span class="status status-cancelled">Bitti · ' . date('d.m.Y', Uye::bitis($u)) . '</span>');
    return '<tr><td>' . esc($u['ad']) . '<br><small>' . esc($u['tel']) . ' · ' . esc($u['email']) . '</small></td><td>' . admin_when($u['createdAt']) . '</td><td>' . $d . '</td><td><div class="actions">'
      . '<form method="post" action="/admin/uyeler/' . esc($u['id']) . '/uzat" onsubmit="return confirm(\'Üyelik ' . Uye::ayar()['gun'] . ' gün uzatılsın mı? (Havale ile ödeme vb. için; karttan ücret alınmaz)\')"><button class="btn btn-violet btn-xs">' . Uye::ayar()['gun'] . ' gün ekle</button></form>'
      . '<form method="post" action="/admin/uyeler/' . esc($u['id']) . '/sifre"><button class="btn btn-line btn-xs">Şifre yenileme linki</button></form></div></td></tr>';
  };
  $tablo = $l ? '<div class="table-wrap"><table class="admin-table"><thead><tr><th>Üye</th><th>Kayıt</th><th>Üyelik</th><th></th></tr></thead><tbody>' . join_map($l, $row) . '</tbody></table></div>' : '<p class="muted">Henüz üye yok.</p>';
  $lk = $link ? '<div class="sum-box"><p>Bu bağlantıyı üyeye WhatsApp’tan gönderin (2 gün geçerli):</p><p><input class="copy-input" value="' . esc($link) . '" readonly onclick="this.select()"></p></div>' : '';
  return admin_shell('<div class="admin-stats"><div><b>' . $aktif . '</b><span>aktif üye</span></div><div><b>' . count($l) . '</b><span>toplam hesap</span></div></div><h1>Üyeler</h1>' . $lk . $tablo, 'uyeler');
}

/* ---------- Asistan sohbetleri (site penceresi + WhatsApp) ---------- */
function sohbet_dosyalari(): array {
  $out = [];
  $ekip = Asistan::ekip();
  foreach (glob(Asistan::dir() . '/{w,k}_*.json', GLOB_BRACE) ?: [] as $f) {
    $c = json_decode((string)@file_get_contents($f), true);
    if (!$c || empty($c['msgs'])) continue;
    $wa = str_starts_with(basename($f), 'k_');
    $last = end($c['msgs']);
    $ilk = '';
    foreach ($c['msgs'] as $m) if ($m['r'] === 'u') { $ilk = $m['t']; break; }
    $out[] = [
      'id' => basename($f, '.json'), 'wa' => $wa,
      'ekip' => $wa && in_array($c['phone'] ?? '', $ekip, true),
      'ad' => $wa ? ($c['name'] ?? '') : ($c['ad'] ?? ''),
      'tel' => $wa ? ('+' . ($c['phone'] ?? '')) : ($c['telefon'] ?? ''),
      'son' => (int)($last['ts'] ?? filemtime($f)), 'ilk' => $ilk,
      'n' => count(array_filter($c['msgs'], fn($m) => $m['r'] === 'u')),
      'ozet' => (string)($c['ozet'] ?? ''),
      'devir' => $wa ? (string)($c['handoffWhy'] ?? '') : (string)(explode('|', (string)($c['notified'] ?? ''))[0] ?: ($c['bekleyen'] ?? '')),
      'lang' => $c['lang'] ?? 'tr', 'c' => $c,
    ];
  }
  usort($out, fn($a, $b) => $b['son'] <=> $a['son']);
  return $out;
}

function admin_sohbetler(array $q = []): string {
  $hepsi = sohbet_dosyalari();
  $kanal = $q['kanal'] ?? '';
  $ara = trim((string)($q['q'] ?? ''));
  $l = array_values(array_filter($hepsi, function ($x) use ($kanal, $ara) {
    if ($kanal === 'web' && $x['wa']) return false;
    if ($kanal === 'wa' && !$x['wa']) return false;
    if ($ara !== '') {
      $hay = mb_strtolower($x['ad'] . ' ' . $x['tel'] . ' ' . $x['ozet'] . ' ' . implode(' ', array_map(fn($m) => $m['t'], $x['c']['msgs'])));
      if (!str_contains($hay, mb_strtolower($ara))) return false;
    }
    return true;
  }));
  $gun = time() - 86400; $hafta = time() - 7 * 86400;
  $bugun = count(array_filter($hepsi, fn($x) => $x['son'] > $gun && !$x['ekip']));
  $haftalik = count(array_filter($hepsi, fn($x) => $x['son'] > $hafta && !$x['ekip']));
  $u = Asistan::kullanim();
  $tavan = (float)(env('ASISTAN_AYLIK_TAVAN_USD') ?: 5);
  $tarih = fn($ts) => intl_fmt($ts, 'tr-TR', 'dMMMMHHmm');
  $row = fn($x) => '<tr><td>' . $tarih($x['son']) . '</td>'
    . '<td>' . ($x['ekip'] ? '<span class="status">Ekip</span>' : ($x['wa'] ? '<span class="status status-confirmed">WhatsApp</span>' : '<span class="status">Site</span>')) . ($x['lang'] !== 'tr' ? ' <small>' . esc(strtoupper($x['lang'])) . '</small>' : '') . '</td>'
    . '<td>' . esc($x['ad'] ?: '—') . ($x['tel'] !== '' && $x['tel'] !== '+' ? '<br><small>' . esc($x['tel']) . '</small>' : '') . '</td>'
    . '<td><a href="/admin/sohbetler/' . esc($x['id']) . '">' . esc(mb_strimwidth($x['ozet'] !== '' ? $x['ozet'] : $x['ilk'], 0, 140, '…')) . '</a></td>'
    . '<td>' . $x['n'] . '</td>'
    . '<td>' . ($x['devir'] !== '' ? '<span class="status status-bekliyor">Ekibe iletildi</span><br><small>' . esc(['kayit' => 'Kayıt isteği', 'kayıt' => 'Kayıt isteği', 'kisisel' => 'Kişisel konu', 'kişisel' => 'Kişisel konu', 'acil' => 'Acil', 'güncelleme' => 'Tercih değişti'][$x['devir']] ?? $x['devir']) . '</small>' : '') . '</td></tr>';
  $sec = fn($v, $ad) => '<a class="btn btn-xs ' . ($kanal === $v ? 'btn-violet' : 'btn-line') . '" href="/admin/sohbetler' . ($v !== '' ? '?kanal=' . $v : '') . '">' . $ad . '</a>';
  $filtre = '<form class="sohbet-filtre" method="get" action="/admin/sohbetler">' . $sec('', 'Hepsi') . ' ' . $sec('web', 'Site') . ' ' . $sec('wa', 'WhatsApp')
    . ($kanal !== '' ? '<input type="hidden" name="kanal" value="' . esc($kanal) . '">' : '') . '<input type="search" name="q" value="' . esc($ara) . '" placeholder="İsim, telefon ya da kelime ara"><button class="btn btn-line btn-xs">Ara</button></form>';
  $tablo = $l ? '<div class="table-wrap"><table class="admin-table"><thead><tr><th>Son mesaj</th><th>Kanal</th><th>Kişi</th><th>Konu</th><th>Mesaj</th><th>Durum</th></tr></thead><tbody>' . join_map(array_slice($l, 0, 300), $row) . '</tbody></table></div>' : '<p class="muted">Sohbet bulunamadı.</p>';
  return admin_shell('<div class="admin-stats"><div><b>' . $bugun . '</b><span>son 24 saatte sohbet</span></div><div><b>' . $haftalik . '</b><span>son 7 günde sohbet</span></div><div><b>$' . number_format((float)$u['usd'], 2) . '</b><span>bu ay asistan harcaması (tavan $' . number_format($tavan, 0) . ')</span></div></div>'
    . '<h1>Sohbetler</h1><p class="muted">Sitedeki sohbet penceresinde ve WhatsApp’ta asistanla yapılan konuşmalar. Bir satıra tıklayınca konuşmanın tamamı açılır. Her konuşmada en son 60 mesaj saklanır.</p>' . $filtre . $tablo, 'sohbetler');
}

function admin_sohbet(string $id): ?string {
  if (!preg_match('/^[wk]_[a-f0-9]{16,40}$/', $id)) return null;
  $f = Asistan::dir() . '/' . $id . '.json';
  if (!is_file($f)) return null;
  $c = json_decode((string)file_get_contents($f), true) ?: [];
  $wa = $id[0] === 'k';
  $ad = $wa ? ($c['name'] ?? '') : ($c['ad'] ?? '');
  $tel = $wa ? '+' . ($c['phone'] ?? '') : ($c['telefon'] ?? '');
  $etiket = ['u' => $ad ?: ($wa ? 'Kişi' : 'Ziyaretçi'), 'a' => 'Asistan', 'h' => 'Ekip', 's' => 'Sistem'];
  $msgs = join_map($c['msgs'] ?? [], fn($m) => '<div class="sohbet-msg sohbet-' . esc($m['r']) . '"><small>' . esc($etiket[$m['r']] ?? $m['r']) . ' · ' . intl_fmt((int)$m['ts'], 'tr-TR', 'dMMMMHHmm') . (!empty($m['p']) ? ' · ' . esc($m['p']) : '') . '</small><p>' . nl2br(esc($m['t'])) . '</p></div>');
  $wlink = preg_replace('/\D/', '', $tel);
  if (strlen($wlink) === 11 && $wlink[0] === '0') $wlink = '9' . $wlink; elseif (strlen($wlink) === 10 && $wlink[0] === '5') $wlink = '90' . $wlink;
  $bilgi = '<div class="sum-box"><p><b>' . ($wa ? 'WhatsApp' : 'Site sohbet penceresi') . '</b> · ' . esc($ad ?: 'İsim vermedi') . ($tel !== '' && $tel !== '+' ? ' · ' . esc($tel) : '') . ' · başlangıç ' . intl_fmt((int)($c['created'] ?? filemtime($f)), 'tr-TR', 'dMMMMHHmm') . '</p>'
    . (!empty($c['ozet']) ? '<p><b>Özet:</b> ' . esc($c['ozet']) . '</p>' : '')
    . (strlen($wlink) >= 11 ? '<p><a class="btn btn-violet btn-xs" href="https://wa.me/' . esc($wlink) . '" target="_blank" rel="noopener">WhatsApp’tan yaz</a></p>' : '') . '</div>';
  return admin_shell('<p><a href="/admin/sohbetler">← Sohbetler</a></p><h1>Sohbet</h1>' . $bilgi . '<div class="sohbet-akis">' . $msgs . '</div>', 'sohbetler');
}

/* ---------- Müsaitlik takvimi (Aşama 22) ---------- */
function musaitlik_giris(?string $hata = null): string {
  return admin_shell('<form class="form admin-login" method="post" action="/musaitlik/giris"><h1>Müsaitlik takvimi</h1><p class="muted">Boş ve dolu saatlerinizi işaretlemek için şifrenizi yazın.</p>' . ($hata ? '<p class="form-error">' . esc($hata) . '</p>' : '') . '<label>Şifre<input type="password" name="sifre" required autofocus autocomplete="current-password"></label><button class="btn btn-violet">Giriş yap</button></form>');
}

function page_musaitlik(): string {
  $admin = admin_ok();
  $ust = $admin ? '<a href="/admin/randevular">← Yönetim paneli</a>' : '<a href="/musaitlik/cikis">Çıkış</a>';
  return '<!doctype html><html lang="tr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><meta name="robots" content="noindex"><title>Müsaitlik takvimi · Aynur Tümen</title><link rel="stylesheet" href="/css/site.css?v=' . asset_version() . '"></head>
  <body class="admin musait-body"><header class="admin-top"><div class="wrap admin-top-in"><b>Müsaitlik takvimi</b><nav>' . $ust . '</nav></div></header>
  <main class="wrap admin-main musait" data-musait>
    <p class="musait-yardim"><span class="m-ornek m-acik"></span> Açık: danışanlar sitede bu saatlerden randevu alıp ödeme yapabilir. <span class="m-ornek m-kapali"></span> Kapalı. <span class="m-ornek m-dolu"></span> Randevu var. ✎ Not. Değişiklikler kendiliğinden kaydedilir.</p>
    <div class="musait-sekme" role="tablist"><button type="button" class="on" data-sekme="gunler">Günler</button><button type="button" data-sekme="liste">Randevular<span data-liste-sayi></span></button><button type="button" data-sekme="hafta">Haftalık düzen</button><span class="musait-durum" data-durum aria-live="polite"></span></div>
    <section data-panel="gunler"><div class="musait-izgara">
      <div><div class="musait-takvim" data-takvim></div></div>
      <div class="musait-gun" data-gun></div>
    </div></section>
    <section data-panel="liste" hidden><p class="muted">Yaklaşan bütün randevular ve kapattığınız saatler, tarih sırasıyla. Güne dokununca takvimde açılır. Liste 2 dakikada bir kendiliğinden yenilenir.</p><div data-liste></div></section>
    <section data-panel="hafta" hidden><p class="muted">Takvimde özel ayar yapmadığınız günler bu düzene göre açılır.</p><div data-hafta></div></section>
  </main>
  <script src="/js/musaitlik.js?v=' . asset_version() . '"></script></body></html>';
}

/* ---------- Instagram otomasyonu (/admin/instagram, Aşama 36) ---------- */
function admin_instagram(): string {
  $d = IgOto::durumBilgi();
  $sonuc = $_SESSION['ig_sonuc'] ?? null; unset($_SESSION['ig_sonuc']);
  $t = fn($x) => $x ? date('d.m.Y H:i', $x) : '—';
  $h = '<h1>Instagram otomasyonu</h1><ul><li>Bağlantı: ' . ($d['on'] ? 'açık (@' . esc(env('IG_KULLANICI_ADI') ?: 'aynurtumen') . ')' : 'ayarlı değil (ayarlar.env: IG_TOKEN, IG_USER_ID)') . '</li><li>DM asistanı: ' . ($d['dm'] ? 'açık' : 'kapalı') . '</li><li>Son tarama: ' . $t($d['son_tarama']) . '</li>'
    . ($d['token_bitis'] ? '<li>Token geçerlilik sonu: ' . $t($d['token_bitis']) . ' (30 günde bir kendiliğinden yenilenir)</li>' : '') . ($d['son_hata'] !== '' ? '<li style="color:#b00">Son hata: ' . esc($d['son_hata']) . '</li>' : '') . '</ul>';
  if ($sonuc) $h .= '<p style="padding:.5rem .7rem;border-radius:8px;background:#eef6ee">Tarama: ' . esc(json_encode($sonuc, JSON_UNESCAPED_UNICODE)) . '</p>';
  $h .= '<form method="post" action="/admin/instagram/tara"><button class="btn" type="submit">Şimdi tara</button></form>' . admin_ig_takvim() . '<h2>Kurallar (app/ig-kurallar.json)</h2><ul>';
  foreach (IgOto::kurallar() as $r) $h .= '<li><b>' . esc($r['ad'] ?? '') . '</b> · ' . esc(implode(', ', (array)($r['kelimeler'] ?? []))) . (!empty($r['bitis']) ? ' · bitiş ' . esc(substr((string)$r['bitis'], 0, 10)) : '') . '<br><small style="white-space:pre-line;color:#555">' . esc((string)$r['dm']) . '</small></li>';
  $h .= '</ul><h2>Son işlemler</h2><ul>';
  foreach (array_slice($d['kayit'], 0, 100) as $e) $h .= '<li>' . esc($t((int)$e['at'])) . ' · ' . (($e['ok'] ?? false) ? '✅' : '⚠️') . ' ' . (!empty($e['kullanici']) ? '<a href="https://instagram.com/' . esc($e['kullanici']) . '" target="_blank" rel="noopener">@' . esc($e['kullanici']) . '</a> · ' : '') . esc($e['kural'] ?? $e['tur'] ?? '') . ' · ' . esc($e['not'] ?? '') . (!empty($e['yorum']) ? '<br><small>“' . esc($e['yorum']) . '”</small>' : '') . '</li>';
  return admin_shell($h . '</ul>', 'instagram');
}


// Aşama 38: Instagram paylaşım takvimi — video/fotoğraf yükle, açıklama ve zaman yaz; zamanı gelince otomatik paylaşılır
function admin_ig_takvim(): string {
  $not = $_SESSION['ig_yayin_not'] ?? null; unset($_SESSION['ig_yayin_not']);
  $durumAd = ['bekliyor' => '🕓 Bekliyor', 'konteyner' => '⏳ Instagram işliyor', 'yayinda' => '✅ Paylaşıldı', 'hata' => '⚠️ Paylaşılamadı', 'gecikti' => '⏰ Zamanı geçti'];
  $tur = ''; foreach (IgYayin::TURLER as $k => $v) $tur .= '<option value="' . $k . '">' . esc($v) . '</option>';
  $h = '<h2 id="takvim">Paylaşım takvimi</h2>'
    . (IgYayin::on() ? '' : '<p style="color:#b00">Instagram hesabı bağlanınca paylaşım başlar. Şimdiden yükleyip takvime ekleyebilirsiniz.</p>')
    . ($not ? '<p style="padding:.5rem .7rem;border-radius:8px;background:' . (str_starts_with($not, '✅') ? '#eef6ee' : '#fdecec') . '">' . esc($not) . '</p>' : '')
    . '<p>Videoyu ya da fotoğrafları telefondan seçin, açıklamayı yazın, paylaşım zamanını seçin. Zamanı gelince sistem Instagram’da paylaşır ve size WhatsApp’tan haber verir.</p>'
    . '<form class="form ig-yukle" data-ig-yukle method="post" action="/admin/instagram/ekle" enctype="multipart/form-data" style="max-width:640px">'
    . '<label>Ne paylaşılacak?<select name="tur" required>' . $tur . '</select></label>'
    . '<label>Video ya da fotoğraf(lar)<input type="file" data-dosya accept="video/mp4,video/quicktime,image/jpeg" multiple required></label>'
    . '<label data-kapak-kutu>Kapak fotoğrafı (isteğe bağlı, yalnız Reels, JPG)<input type="file" name="kapak" accept="image/jpeg"></label>'
    . '<label>Açıklama<textarea name="aciklama" rows="6" maxlength="2200" placeholder="Gönderinin açıklaması, etiketler (#) dahil"></textarea></label>'
    . '<label>Paylaşım zamanı<input type="datetime-local" name="zaman" required value="' . esc(IgYayin::onerilenZaman()) . '"></label>'
    . '<p data-feed-kutu><label style="display:inline"><input type="checkbox" name="sadece_reels" value="1" style="width:auto;display:inline;margin-right:.4rem">Yalnız Reels sekmesinde görünsün (profil ızgarasına düşmesin)</label></p>'
    . '<input type="hidden" name="dosyalar" value="">'
    . '<button class="btn btn-violet" type="submit">Yükle ve takvime ekle</button><p data-ilerleme aria-live="polite" style="font-weight:600"></p></form>'
    . '<p style="font-size:.9em;color:#555">Hikâyede açıklama görünmez. Video en fazla ' . IgYayin::MAKS_MB . ' MB; Reels için dikey (9:16), 3 sn – 15 dk. Fotoğraflar JPG olmalı (Instagram PNG kabul etmez).</p>';
  $l = IgYayin::plan();
  if (!$l) return $h . '<p>Takvimde gönderi yok.</p>' . admin_ig_js();
  $h .= '<ul style="list-style:none;padding:0">';
  foreach (array_reverse($l) as $g) {
    $id = esc($g['id']); $zt = date('Y-m-d\TH:i', strtotime((string)$g['zaman']));
    $on = '';
    foreach ((array)$g['medya'] as $f) if (empty($g['temiz'])) $on .= preg_match('/\.(mp4|mov)$/i', $f) ? '<video src="' . esc(IgYayin::yol($g, $f)) . '" preload="metadata" muted style="height:120px;border-radius:8px;margin-right:6px"></video>' : '<img src="' . esc(IgYayin::yol($g, $f)) . '" alt="" loading="lazy" style="height:120px;border-radius:8px;margin-right:6px">';
    $degis = in_array($g['durum'], ['bekliyor', 'hata', 'gecikti'], true);
    $h .= '<li style="border:1px solid #ddd;border-radius:12px;padding:1rem;margin:0 0 1rem"><b>' . esc(date('d.m.Y H:i', strtotime((string)$g['zaman']))) . ' · ' . esc(IgYayin::TURLER[$g['tur']] ?? $g['tur']) . '</b> · ' . ($durumAd[$g['durum']] ?? esc($g['durum']))
      . (!empty($g['link']) ? ' · <a href="' . esc($g['link']) . '" target="_blank" rel="noopener">Instagram’da aç</a>' : '') . (!empty($g['hata']) && $g['durum'] !== 'yayinda' ? '<br><small style="color:#b00">' . esc($g['hata']) . '</small>' : '')
      . '<div style="display:flex;overflow-x:auto;margin:.6rem 0">' . $on . '</div>';
    if ($degis) $h .= '<form method="post" action="/admin/instagram/gonderi" class="form"><input type="hidden" name="id" value="' . $id . '"><label>Açıklama<textarea name="aciklama" rows="4" maxlength="2200">' . esc($g['aciklama']) . '</textarea></label><label>Zaman<input type="datetime-local" name="zaman" value="' . $zt . '"></label>'
      . '<div style="display:flex;gap:.5rem;flex-wrap:wrap"><button class="btn" name="islem" value="kaydet">Kaydet</button><button class="btn" name="islem" value="simdi" onclick="return confirm(\'Şimdi Instagram’da paylaşılsın mı?\')">Şimdi paylaş</button><button class="btn" name="islem" value="sil" onclick="return confirm(\'Bu gönderi takvimden silinsin mi?\')">Sil</button></div></form>';
    else $h .= '<p style="white-space:pre-line;color:#444;margin:0">' . esc(mb_substr((string)$g['aciklama'], 0, 300)) . '</p>';
    $h .= '</li>';
  }
  return $h . '</ul>' . admin_ig_js();
}
function admin_ig_js(): string {
  return <<<'JS'
<script>
(()=>{const f=document.querySelector('[data-ig-yukle]');if(!f)return;const tur=f.tur,kk=f.querySelector('[data-kapak-kutu]'),fk=f.querySelector('[data-feed-kutu]'),il=f.querySelector('[data-ilerleme]'),dosya=f.querySelector('[data-dosya]');
const goster=()=>{kk.style.display=fk.style.display=tur.value==='reels'?'':'none';};tur.onchange=goster;goster();
const P=4*1024*1024,rid=()=>[...crypto.getRandomValues(new Uint8Array(12))].map(b=>b.toString(16).padStart(2,'0')).join('');
f.onsubmit=async e=>{if(f.dosyalar.value)return;e.preventDefault();const fs=[...dosya.files];if(!fs.length)return;const btn=f.querySelector('button[type=submit]');btn.disabled=true;
const top=fs.reduce((a,x)=>a+x.size,0);let gitti=0;const liste=[];
try{for(const x of fs){const yid=rid();for(let i=0,n=0;i<x.size||n===0;i+=P,n++){const r=await fetch('/admin/instagram/parca?y='+yid+'&n='+n,{method:'POST',headers:{'Content-Type':'application/octet-stream','X-Ig':'1'},body:x.slice(i,i+P)});const j=await r.json().catch(()=>({hata:'Sunucu cevap vermedi.'}));if(!r.ok||j.hata)throw new Error(j.hata||'Yükleme hatası');gitti+=Math.min(P,x.size-i);il.textContent='Yükleniyor… %'+Math.round(gitti*100/Math.max(top,1));if(x.size===0)break;}liste.push({yid,ad:x.name});}
f.dosyalar.value=JSON.stringify(liste);dosya.removeAttribute('required');dosya.value='';il.textContent='Takvime ekleniyor…';f.submit();}
catch(err){il.textContent='⚠️ '+err.message;btn.disabled=false;}};})();
</script>
JS;
}
