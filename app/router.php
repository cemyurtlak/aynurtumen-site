<?php
// İstek yönlendirici: hangi adres hangi sayfayı açar
require __DIR__ . '/bootstrap.php';

$uri = $_SERVER['REQUEST_URI'] ?? '/';
$rawPath = rawurldecode(parse_url($uri, PHP_URL_PATH) ?: '/');
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';
if ($method === 'HEAD') $method = 'GET'; // HEAD istekleri (ör. arama motoru, bağlantı önizleme) GET gibi yanıtlanır; gövde gönderilmez
[$lang, $path] = I18n::splitPath($rawPath);
$https = (!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off') || ($_SERVER['HTTP_X_FORWARDED_PROTO'] ?? '') === 'https';
$base = rtrim(env('SITE_URL') ?: (($https ? 'https' : 'http') . '://' . ($_SERVER['HTTP_HOST'] ?? 'localhost')), '/');
I18n::set($lang, $base);
$isAdmin = str_starts_with($path, '/admin');

function html(string $s, int $code = 200): void {
  global $isAdmin;
  http_response_code($code);
  header('Content-Type: text/html; charset=utf-8');
  echo $isAdmin ? $s : I18n::translateHtml($s);
}
function redirect(string $to, int $code = 302): void {
  http_response_code($code);
  header('Location: ' . I18n::prefix($to));
}
function json_out($v, int $code = 200): void {
  http_response_code($code);
  header('Content-Type: application/json; charset=utf-8');
  echo js_json($v);
}
function body(): array {
  if (str_contains($_SERVER['CONTENT_TYPE'] ?? '', 'application/json')) return json_decode((string)file_get_contents('php://input'), true) ?: [];
  return $_POST;
}
function posts(): array { return Store::read('posts', ['posts' => []])['posts'] ?? []; }
// Yazılarda arama: başlık, kategori, özet ve yazının tamamında; Türkçe harfsiz yazılanı da bulur (baba = Baba, iliski = ilişki)
function fold_tr(string $s): string { return strtr(tr_lower($s), ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u', 'â' => 'a', 'î' => 'i', 'û' => 'u']); }
function search_posts(array $posts, string $q, string $lang = 'tr'): array {
  $words = array_values(array_filter(preg_split('/\s+/u', fold_tr(trim(mb_substr($q, 0, 80)))), fn($w) => $w !== ''));
  if (!$words) return array_column($posts, 'slug');
  $out = [];
  foreach ($posts as $p) {
    $hay = fold_tr(($p['title'] ?? '') . ' ' . ($p['category'] ?? '') . ' ' . ($p['excerpt'] ?? '') . ' ' . html_entity_decode(strip_tags($p['html'] ?? ''), ENT_QUOTES, 'UTF-8'));
    if ($lang !== 'tr' && ($t = YaziCeviri::get($p, $lang))) $hay .= ' ' . fold_tr($t['title'] . ' ' . $t['excerpt'] . ' ' . html_entity_decode(strip_tags($t['html']), ENT_QUOTES, 'UTF-8'));
    foreach ($words as $w) if (!str_contains($hay, $w)) continue 2;
    $out[] = $p['slug'];
  }
  return $out;
}

// Arka plan işleri: takvim ve çeviri süresi dolduysa yanıttan sonra yenilenir
Calendar::tick();
Translate::tick();
YaziCeviri::tick();
Asistan::tick();
IgOto::tick(); // Instagram yorum → DM ve DM asistanı (en çok 2 dakikada bir, arka planda)
later([Uye::class, 'tick']); // üyelik yenileme ve hatırlatma (saatte bir)

// Yönetim paneli oturumu
function admin_ok(): bool {
  if (session_status() !== PHP_SESSION_ACTIVE) {
    session_name('at_admin');
    session_set_cookie_params(['lifetime' => 12 * 3600, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => (bool)$GLOBALS['https']]);
    session_start();
  }
  return !empty($_SESSION['admin']) && $_SESSION['admin'] > time();
}
// Giriş/kayıt sonrası dönülecek sayfa (yalnız site içi adresler)
function uye_sonra(): string { $s = (string)($_POST['sonra'] ?? $_GET['sonra'] ?? '/uye'); return preg_match('#^/[a-z0-9/_-]*$#', $s) ? $s : '/uye'; }
function need_admin(): bool { if (admin_ok()) return true; redirect('/admin'); return false; }
// Aşama 30: kitabı okuyan kişi — üyeliği aktif üye ya da (önizleme için) yönetim paneli oturumu
function kitap_okur(): ?array {
  $u = Uye::aktif();
  if ($u && Uye::erisim($u)) return ['id' => 'u:' . $u['id'], 'ad' => (string)$u['ad'], 'email' => (string)$u['email'], 'uye' => $u];
  if (!isset($_COOKIE['at_admin']) || !preg_match('/^[A-Za-z0-9,-]{16,128}$/', (string)$_COOKIE['at_admin'])) return null;
  if (session_status() === PHP_SESSION_ACTIVE) { session_write_close(); session_id((string)$_COOKIE['at_admin']); } // üye oturumu kapanır, yönetici oturumuna bakılır
  if (admin_ok()) return ['id' => 'admin', 'ad' => 'Yönetici önizlemesi', 'email' => '', 'uye' => null];
  return null;
}

$m = [];
$route = $method . ' ' . $path;
switch (true) {
  /* ---------- Eski sitedeki adreslerden yönlendirme (Google sıralamasını korur) ---------- */
  case $path === '/index.php' && $method === 'GET':
    $r = (string)($_GET['route'] ?? '');
    if ($r === 'journal3/blog/post') {
      $p = null; foreach (posts() as $x) if ((string)($x['oldId'] ?? '') === (string)($_GET['journal_blog_post_id'] ?? '')) $p = $x;
      redirect($p ? '/yazilar/' . $p['slug'] : '/yazilar', 301); break;
    }
    $map = ['journal3/blog' => '/yazilar', 'information/contact' => '/iletisim', 'common/home' => '/'];
    if (isset($map[$r])) { redirect($map[$r], 301); break; }
    if ($r === 'information/information') { redirect(['4' => '/hakkinda', '9' => '/hakkinda', '10' => '/hakkinda', '11' => '/hizmetler'][(string)($_GET['information_id'] ?? '')] ?? '/', 301); break; }
    redirect('/', 301); break;

  /* ---------- Sayfalar ---------- */
  case $route === 'GET /': html(page_home(YouTube::get(), Instagram::posts(6), posts())); break;
  case $route === 'GET /aile-dizimi': html(page_aileDizimi()); break;
  case $route === 'GET /hizmetler': html(page_hizmetler()); break;
  case $route === 'GET /etkinlikler': html(page_etkinlikler()); break;
  case $route === 'GET /videolar': html(page_videolar(YouTube::get())); break;
  case $route === 'GET /kitap': html(page_kitap()); break;
  case $route === 'GET /yazilar': html(page_yazilar(posts())); break;
  case $method === 'GET' && (bool)preg_match('#^/yazilar/([^/]+)$#', $path, $m):
    $post = null; foreach (posts() as $p) if ($p['slug'] === $m[1]) $post = $p;
    $post ? html(page_yazi($post, posts())) : html(page_notFound(), 404); break;
  case $route === 'GET /hakkinda': html(page_hakkinda(YouTube::get())); break;
  case $route === 'GET /galeri': html(page_galeri(Instagram::posts(6))); break;
  case $route === 'GET /iletisim': html(page_iletisim()); break;
  case $route === 'POST /iletisim':
    $b = $_POST;
    if (!empty($b['website'])) { Spam::engelle('bot tuzağı (gizli alan dolduruldu)'); html(page_iletisim(true)); break; } // bot tuzağı
    $waForm = !mail_on() && form_wa_on();
    if (empty($b['name']) || (mail_on() && empty($b['email'])) || ($waForm && strlen(preg_replace('/\D/', '', (string)($b['phone'] ?? ''))) < 10) || empty($b['message']) || empty($b['kvkk'])) { html(page_iletisim(false, mail_on() ? 'Lütfen ad, e-posta ve mesaj alanlarını doldurup KVKK onayını işaretleyin.' : ($waForm ? 'Lütfen ad, telefon ve mesaj alanlarını doldurup KVKK onayını işaretleyin.' : 'Lütfen ad ve mesaj alanlarını doldurup KVKK onayını işaretleyin.')), 400); break; }
    $msg = ['id' => rand_hex(4), 'at' => gmdate('Y-m-d\TH:i:s.v\Z'), 'name' => (string)$b['name'], 'email' => (string)($b['email'] ?? ''), 'phone' => (string)($b['phone'] ?? ''), 'topic' => (string)($b['topic'] ?? ''), 'message' => mb_substr((string)$b['message'], 0, 3000), 'read' => false];
    // Spam kalkanı: reklam/SEO teklifi/dolandırıcılık ise kaydedilir ama bildirim gitmez, gönderen IP'si engellenir (gönderene "iletildi" görünür)
    $sp = Spam::denetle(['Ad' => $msg['name'], 'E-posta' => $msg['email'], 'Telefon' => $msg['phone'], 'Konu' => $msg['topic'], 'Mesaj' => $msg['message']], $msg['phone'],
      'aynurtumen.com.tr', 'Aynur Tümen: aile dizimi ve konstelasyon uzmanı; bireysel seans, grup çalışması, kamp ve akademi eğitimleri. Form; randevu, kayıt ve bilgi isteyen danışanlar içindir (Türkçe, İngilizce, Rusça, Almanca yazabilirler)', 'aynurtumen.com.tr', '/admin/mesajlar');
    if ($sp['spam']) { $msg += ['spam' => $sp['neden'], 'ipk' => Spam::anahtar()]; $msg['read'] = true; }
    Store::update('messages', [], function ($l) use ($msg) { $l[] = $msg; return $l; });
    if (!empty($msg['spam'])) { html(page_iletisim(true)); break; }
    if ($waForm) { // mesaj doğrudan ekibin WhatsApp'ına bildirim olarak gider; ziyaretçinin WhatsApp'ı açılmaz
      $tel = preg_replace('/\D/', '', $msg['phone']);
      if (strlen($tel) === 10 && $tel[0] === '5') $tel = '90' . $tel; elseif (strlen($tel) === 11 && $tel[0] === '0') $tel = '9' . $tel;
      $ok = Asistan::team('📩 Siteden yeni mesaj', $msg['name'] . ' · ' . $msg['phone'], 'Konu: ' . $msg['topic'] . "\n" . $msg['message'] . "\n👉 wa.me/$tel");
      if ($ok) { html(page_iletisim(true)); break; }
      // gönderilemezse eski yönteme düş: ziyaretçinin WhatsApp'ında hazır mesaj açılır
    }
    if (!mail_on()) { // e-posta kapalı: mesaj kaydedilir ve WhatsApp'ta hazır yazılmış olarak açılır
      $wa = implode("\n", array_merge(['Merhaba, web sitenizden yazıyorum.', '', 'Ad soyad: ' . $msg['name']], $msg['phone'] !== '' ? ['Telefon: ' . $msg['phone']] : [], ['Konu: ' . $msg['topic'], '', $msg['message']]));
      redirect('https://wa.me/' . settings()['phoneIntl'] . '?text=' . js_uri($wa), 303); break;
    }
    if (env('ADMIN_EMAIL')) later(fn() => Mailer::send(env('ADMIN_EMAIL'), 'Siteden yeni mesaj: ' . $msg['name'], '<p><b>' . esc($msg['name']) . '</b> · ' . esc($msg['email']) . ' · ' . esc($msg['phone']) . ' · ' . esc($msg['topic']) . '</p><p>' . nl2br(esc($msg['message'])) . '</p>'));
    html(page_iletisim(true)); break;
  case $route === 'GET /yasal': html(page_yasal()); break;
  case $route === 'GET /bilgi': header('X-Robots-Tag: noindex'); html(page_bilgi()); break;

  /* ---------- Randevu ---------- */
  case $route === 'GET /randevu': html(page_randevu($_GET)); break;
  case $route === 'GET /api/yazi-ara': json_out(['slugs' => search_posts(posts(), (string)($_GET['q'] ?? ''), (string)($_GET['lang'] ?? 'tr'))]); break;
  // Yazı çevirisi (Gemini): GitHub'daki zamanlanmış iş çağırır; güncelleme anahtarıyla korunur
  /* ---------- WhatsApp asistanı (Meta Cloud API webhook) ---------- */
  case $route === 'POST /api/sohbet':
    $b = body();
    if (!WhatsApp::on() && env('ANTHROPIC_API_KEY') === '') { json_out(['ok' => false], 503); break; }
    if (Spam::engelli()) { json_out(['ok' => true, 'cevap' => 'Mesajınızı aldık.']); break; } // spam gönderen adres: yapay zekâ çalıştırılmaz
    $lang = in_array($b['lang'] ?? '', I18n::LANGS, true) ? $b['lang'] : 'tr';
    json_out(Asistan::web((string)($b['sid'] ?? ''), (string)($b['mesaj'] ?? ''), $lang, (string)($_SERVER['REMOTE_ADDR'] ?? ''), (string)($b['sayfa'] ?? ''))); break;
  case $route === 'GET /api/whatsapp':
    $ch = WhatsApp::verify($_GET);
    if ($ch === null) { http_response_code(403); echo 'forbidden'; break; }
    header('Content-Type: text/plain'); echo $ch; break;
  case $route === 'POST /api/whatsapp':
    $raw = (string)file_get_contents('php://input');
    if (!WhatsApp::signatureOk($raw)) { http_response_code(403); echo 'bad signature'; break; }
    $msgs = WhatsApp::parse(json_decode($raw, true) ?: []);
    // Meta'ya hemen 200 dönülür, cevap arka planda hazırlanır (Meta 20 sn içinde yanıt bekler)
    json_out(['ok' => true]);
    if ($msgs) later(function () use ($msgs) { @set_time_limit(120); foreach ($msgs as $mm) !empty($mm['echo']) ? Asistan::humanReply($mm['to'], $mm['text']) : Asistan::handle($mm); });
    break;
  case $route === 'GET /api/yazi-cevir':
    $oz = is_file(APP_DIR . '/guncelle_anahtar.php') ? (string)(include APP_DIR . '/guncelle_anahtar.php') : '';
    $k = (string)($_GET['k'] ?? '');
    if ($oz === '' || $k === '' || !hash_equals($oz, hash('sha256', $k))) { html(page_notFound(), 404); break; }
    @set_time_limit(90); ignore_user_abort(true); header('X-Robots-Tag: noindex');
    json_out(YaziCeviri::run(max(15, min(45, (int)($_GET['sure'] ?? 40))))); break;
  case $route === 'GET /api/slots': json_out(['slots' => Booking::slotsFor((string)($_GET['date'] ?? ''), (string)($_GET['service'] ?? ''), ($_GET['mode'] ?? '') ?: null, ($_GET['sehir'] ?? '') ?: null)]); break;
  case $route === 'GET /api/days':
    // Önümüzdeki günlerden hangilerinde boş saat olduğunu döndürür
    $service = (string)($_GET['service'] ?? '');
    $days = (int)(Store::read('settings', [])['bookingDaysAhead'] ?? 60);
    $out = [];
    for ($i = 0; $i <= $days; $i++) {
      $d = gmdate('Y-m-d', time() + 3 * 3600 + $i * 86400);
      $out[$d] = false;
      foreach (Booking::slotsFor($d, $service, ($_GET['mode'] ?? '') ?: null, ($_GET['sehir'] ?? '') ?: null) as $s) if ($s['free']) { $out[$d] = true; break; }
    }
    json_out(['days' => (object)$out]); break;
  case $route === 'POST /api/bookings':
    $r = Booking::create(body());
    if (isset($r['errors'])) { json_out(['errors' => $r['errors']], 400); break; }
    $b = $r['booking'];
    if ($b['status'] === 'pending') { // ödemeye yönlendir
      $in = body();
      $s = Odeme::olustur(['tur' => 'randevu', 'ref' => $b['id'], 'ad' => $b['name'], 'email' => $b['email'] ?: ('musteri+' . $b['id'] . '@aynurtumen.com.tr'), 'tel' => $b['phone'],
        'urun' => $b['itemName'] . ($b['mode'] === 'yuzyuze' && !empty($b['sehir']) ? ' · Yüz yüze, ' . $b['sehir'] : '') . ' · ' . Booking::fmtDate($b['start']), 'tutar' => $b['price'], 'lang' => $b['lang'], 'shopierUrun' => $b['itemId'] . ':' . $b['mode'],
        'onay' => ['at' => gmdate('Y-m-d\TH:i:s\Z'), 'ip' => (string)($_SERVER['REMOTE_ADDR'] ?? ''), 'surum' => SOZLESME_SURUM]]);
      Store::update('bookings', [], fn($l) => array_map(fn($x) => $x['id'] === $b['id'] ? array_merge($x, ['siparis' => $s['id']]) : $x, $l));
      json_out(['redirect' => "/odeme/{$s['id']}?k={$s['key']}"]); break;
    }
    later(fn() => Booking::requested($b));
    // Asistan ayarlıysa bilgiler doğrudan ekibin WhatsApp'ına gider; ziyaretçinin WhatsApp'ı açılmaz
    if (form_wa_on() && Booking::notifyTeam($b)) { json_out(['redirect' => "/randevu/talep/{$b['id']}?k={$b['key']}&g=1"]); break; }
    json_out(['wa' => Booking::waUrl($b), 'redirect' => "/randevu/talep/{$b['id']}?k={$b['key']}"]); break;
  case $method === 'GET' && (bool)preg_match('#^/randevu/talep/(\w+)$#', $path, $m):
    $b = Booking::find($m[1], (string)($_GET['k'] ?? ''));
    if (!$b) { html(page_notFound(), 404); break; }
    if ($b['status'] === 'confirmed') { redirect("/randevu/onay/{$b['id']}?k={$b['key']}"); break; }
    html($b['status'] === 'paid' ? page_odendi($b) : page_talep($b)); break;
  case $method === 'GET' && (bool)preg_match('#^/randevu/onay/(\w+)$#', $path, $m):
    $b = Booking::find($m[1], (string)($_GET['k'] ?? ''));
    (!$b || $b['status'] !== 'confirmed') ? html(page_notFound(), 404) : html(page_onay($b)); break;
  case $method === 'GET' && (bool)preg_match('#^/randevu/(\w+)/takvim\.ics$#', $path, $m):
    $b = Booking::find($m[1], (string)($_GET['k'] ?? ''));
    if (!$b) { http_response_code(404); echo 'Not Found'; break; }
    $f = fn($t) => gmdate('Ymd\THis\Z', $t);
    $st = strtotime($b['start']); $end = $st + $b['duration'] * 60;
    $room = !empty($b['meeting']) ? $base . I18n::prefix("/gorusme/{$b['id']}?k={$b['key']}") : '';
    header('Content-Type: text/calendar; charset=utf-8');
    header('Content-Disposition: attachment; filename="aynur-tumen-randevu.ics"');
    echo implode("\r\n", array_filter(['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Aynur Tumen//TR', 'BEGIN:VEVENT',
      "UID:{$b['id']}@aynurtumen", 'DTSTAMP:' . $f(time()), 'DTSTART:' . $f($st), 'DTEND:' . $f($end),
      'SUMMARY:' . t($b['itemName']) . ' · Aynur Tümen', 'DESCRIPTION:' . ($room ? str_replace('{url}', $room, (string)t('Görüşme odası: {url}')) : t('Adres WhatsApp ile iletilecek.')),
      $room ? "URL:$room" : '', 'BEGIN:VALARM', 'TRIGGER:-PT1H', 'ACTION:DISPLAY', 'DESCRIPTION:' . t('Görüşmeniz 1 saat sonra'), 'END:VALARM', 'END:VEVENT', 'END:VCALENDAR']));
    break;
  case $method === 'GET' && (bool)preg_match('#^/gorusme/(\w+)$#', $path, $m):
    $b = Booking::find($m[1], (string)($_GET['k'] ?? ''));
    if (!$b || $b['status'] !== 'confirmed' || empty($b['meeting'])) { html(page_message('Görüşme bulunamadı', 'Bağlantı hatalı ya da randevu iptal edilmiş olabilir. Onay e-postanızdaki bağlantıyı kullanın.'), 404); break; }
    html(page_gorusme($b)); break;

  /* ---------- Ödeme (PayTR / Shopier) ---------- */
  case $route === 'POST /odeme/shopier-bildirim':
    // Shopier OSB: oturum yok; başarılıysa yalnızca "success" yazılır
    header('Content-Type: text/plain; charset=utf-8');
    if (!Odeme::shopierBildirim($_POST)) { http_response_code(400); echo 'fail'; break; }
    echo 'success'; break;
  case $route === 'POST /odeme/bildirim':
    // PayTR sunucusundan gelir: oturum yok, yanıt yalnızca "OK"
    $ok = Odeme::anahtarVar() && Odeme::bildirim($_POST);
    header('Content-Type: text/plain; charset=utf-8');
    if (!$ok) { http_response_code(400); echo 'PAYTR notification failed'; break; }
    echo 'OK'; break;
  case $method === 'GET' && (bool)preg_match('#^/odeme/durum/(\w+)$#', $path, $m):
    header('X-Robots-Tag: noindex'); header('Cache-Control: no-store');
    $s = Odeme::bul($m[1], (string)($_GET['k'] ?? ''));
    $s ? json_out(['durum' => $s['durum']]) : json_out(['durum' => null], 404); break;
  case $method === 'GET' && (bool)preg_match('#^/odeme/sonuc/(\w+)$#', $path, $m):
    header('X-Robots-Tag: noindex');
    $s = Odeme::bul($m[1], (string)($_GET['k'] ?? ''));
    $s ? html(page_odemeSonuc($s, !empty($_GET['h']))) : html(page_notFound(), 404); break;
  case $method === 'GET' && (bool)preg_match('#^/odeme/(\w+)$#', $path, $m):
    header('X-Robots-Tag: noindex');
    $s = Odeme::bul($m[1], (string)($_GET['k'] ?? ''));
    if (!$s || !Odeme::on()) { html(page_notFound(), 404); break; }
    if ($s['durum'] !== 'bekliyor') { redirect("/odeme/sonuc/{$s['id']}?k={$s['key']}"); break; }
    if (time() - strtotime($s['createdAt']) > Booking::HOLD_MINUTES * 60) { html(page_message('Ödeme süresi doldu', 'Bu ödeme bağlantısının süresi doldu. Lütfen kaydınızı yeniden oluşturun.'), 410); break; }
    if (($s['saglayici'] ?? 'paytr') === 'shopier') {
      $link = Odeme::shopierLink($s['shopierUrun'] ?? null);
      $link ? html(page_odemeShopier($s, $link)) : html(page_message('Ödeme sayfası bulunamadı', 'Bu hizmet için online ödeme henüz açılmadı. Lütfen WhatsApp üzerinden bize yazın.'), 404);
      break;
    }
    $ip = (string)($_SERVER['HTTP_CF_CONNECTING_IP'] ?? $_SERVER['REMOTE_ADDR'] ?? '');
    if ($s['api'] === 'direkt') {
      $u = Uye::bul($s['ref']);
      html(page_odemeKart($s, Odeme::direktForm($s, $ip, $u['abonelik']['utoken'] ?? null))); break;
    }
    $t = Odeme::iframeToken($s, $ip);
    html(page_odeme($s, $t['token'] ?? null, $t['hata'] ?? null)); break;

  /* ---------- Üyelik ---------- */
  case $route === 'GET /uyelik': html(page_uyelik(Uye::aktif())); break;
  case $route === 'POST /uyelik/basla':
    $u = Uye::aktif();
    if (!$u) { redirect('/uye/giris?sonra=/uyelik', 303); break; }
    if (!Uye::satista()) { redirect('/uyelik', 303); break; }
    if (empty($_POST['agree']) || empty($_POST['dijital'])) { html(page_uyelik($u, 'Devam etmek için iki onay kutusunu da işaretleyin.'), 400); break; }
    $s = Uye::siparis($u, (string)($_SERVER['REMOTE_ADDR'] ?? ''), I18n::lang());
    redirect("/odeme/{$s['id']}?k={$s['key']}", 303); break;
  case $route === 'GET /uye/kayit': if (Uye::aktif()) { redirect('/hesap'); break; } html(page_uyeForm('kayit', [], [], uye_sonra())); break;
  case $route === 'POST /uye/kayit':
    if (!empty($_POST['website'])) { redirect('/', 303); break; }
    $r = Uye::kaydol($_POST);
    if (isset($r['hata'])) { html(page_uyeForm('kayit', $_POST, $r['hata'], uye_sonra()), 400); break; }
    Uye::girisYap($r['uye']);
    if (form_wa_on()) later(fn() => Asistan::team('👤 Yeni hesap', $r['uye']['ad'] . ' · ' . $r['uye']['tel'], 'E-posta: ' . $r['uye']['email'] . "
Henüz ödeme yapmadı."));
    redirect(uye_sonra(), 303); break;
  case $route === 'GET /uye/giris': if (Uye::aktif()) { redirect(uye_sonra()); break; } html(page_uyeForm('giris', [], [], uye_sonra())); break;
  case $route === 'POST /uye/giris':
    $fk = DATA_DIR . '/uye-giris-' . substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 12) . '.txt';
    $fails = is_file($fk) ? json_decode((string)file_get_contents($fk), true) : [0, 0];
    if ($fails[0] >= 8 && time() - $fails[1] < 900) { html(page_uyeForm('giris', $_POST, ['Çok fazla hatalı deneme. 15 dakika sonra tekrar deneyin.'], uye_sonra()), 429); break; }
    $u = Uye::dogrula((string)($_POST['email'] ?? ''), (string)($_POST['sifre'] ?? ''));
    if (!$u) { file_put_contents($fk, json_encode([$fails[0] + 1, time()])); html(page_uyeForm('giris', $_POST, ['E-posta ya da şifre hatalı.'], uye_sonra()), 401); break; }
    @unlink($fk);
    Uye::girisYap($u);
    redirect(uye_sonra(), 303); break;
  case $route === 'GET /uye/cikis': Uye::cikis(); redirect('/'); break;
  case $route === 'GET /uye/sifre-unuttum': html(page_sifre('unuttum')); break;
  case $route === 'POST /uye/sifre-unuttum':
    if (($u = Uye::epostaIle((string)($_POST['email'] ?? ''))) && mail_on() && ($link = Uye::yenilemeLinki($u['id'])))
      later(fn() => Mailer::send($u['email'], 'Şifre yenileme', '<p>Merhaba ' . esc($u['ad']) . ',</p><p>Yeni şifre belirlemek için: <a href="' . esc($link) . '">' . esc($link) . '</a></p><p>Bağlantı 2 gün geçerlidir. Bu isteği siz yapmadıysanız bu e-postayı yok sayın.</p>'));
    html(page_sifre('unuttum', ['gonderildi' => true])); break;
  case $route === 'GET /uye/sifre':
    $u = Uye::yenilemeGecerli((string)($_GET['u'] ?? ''), (string)($_GET['t'] ?? ''));
    $u ? html(page_sifre('yeni', ['u' => $u['id'], 't' => (string)$_GET['t']])) : html(page_message('Bağlantı geçersiz', 'Şifre yenileme bağlantısının süresi dolmuş ya da hatalı. Yeniden isteyin.'), 410); break;
  case $route === 'POST /uye/sifre':
    $u = Uye::yenilemeGecerli((string)($_POST['u'] ?? ''), (string)($_POST['t'] ?? ''));
    if (!$u) { html(page_message('Bağlantı geçersiz', 'Şifre yenileme bağlantısının süresi dolmuş ya da hatalı. Yeniden isteyin.'), 410); break; }
    if (mb_strlen((string)($_POST['sifre'] ?? '')) < 8) { html(page_sifre('yeni', ['u' => $u['id'], 't' => (string)$_POST['t'], 'hata' => 'Şifre en az 8 karakter olmalı.']), 400); break; }
    Uye::sifreDegistir($u['id'], (string)$_POST['sifre']);
    Uye::girisYap(Uye::bul($u['id']));
    redirect('/hesap', 303); break;
  case $route === 'GET /hesap':
    $u = Uye::aktif();
    $u ? html(page_hesap($u)) : redirect('/uye/giris?sonra=/hesap'); break;
  case $route === 'POST /hesap/yenileme':
    $u = Uye::aktif();
    if ($u) Uye::otomatikAyarla($u['id'], ($_POST['ac'] ?? '') === '1');
    redirect('/hesap', 303); break;
  case $route === 'GET /uye':
    $u = Uye::aktif();
    if ($u && Uye::erisim($u)) { html(page_uyeAlani($u)); break; }
    $o = kitap_okur(); // yönetici önizlemesi
    if ($o && $o['id'] === 'admin') { html(page_uyeAlani(null)); break; }
    redirect($u ? '/uyelik' : '/uye/giris?sonra=/uye'); break;

  /* ---------- Dijital kitap okuyucusu (Aşama 30) ---------- */
  case $method === 'GET' && (bool)preg_match('#^/uye/oku/([a-z0-9-]+)$#', $path, $m):
    $o = kitap_okur();
    if (!$o) { redirect(Uye::aktif() ? '/uyelik' : '/uye/giris?sonra=/uye'); break; } // girişten sonra önce üye alanı (kitap listesi) açılır
    $k = Kitap::bul($m[1]);
    if (!$k || $k['sayfa'] < 1 || ($k['durum'] !== 'yayinda' && $o['id'] !== 'admin')) { redirect('/uye'); break; }
    header('Cache-Control: no-store, private'); header('X-Robots-Tag: noindex, nofollow');
    header("Content-Security-Policy: frame-ancestors 'none'");
    http_response_code(200); header('Content-Type: text/html; charset=utf-8');
    echo page_okuyucu($k, $o, Kitap::anahtar($o['id'], $k['id']), Kitap::yer($o['id'], $k['id'])); break;
  case $method === 'GET' && (bool)preg_match('#^/uye/kitap/([a-z0-9-]+)/(\d{1,4})$#', $path, $m):
    // Yalnız okuyucunun kendi isteği: anahtar başlıkta, tarayıcıdan doğrudan açılan adres (ör. adres çubuğu) reddedilir
    $o = kitap_okur(); $tok = (string)($_SERVER['HTTP_X_OKUR'] ?? '');
    $sfs = (string)($_SERVER['HTTP_SEC_FETCH_SITE'] ?? 'same-origin'); $sfd = (string)($_SERVER['HTTP_SEC_FETCH_DEST'] ?? 'empty');
    if (!$o || !Kitap::anahtarGecerli($o['id'], $m[1], $tok) || $sfs !== 'same-origin' || $sfd !== 'empty') { http_response_code(403); echo 'Yetkisiz'; break; }
    $k = Kitap::bul($m[1]); $n = (int)$m[2];
    if (!$k || ($k['durum'] !== 'yayinda' && $o['id'] !== 'admin') || $n > $k['sayfa'] || !($f = Kitap::sayfaDosyasi($k['id'], $n))) { http_response_code(404); echo 'Yok'; break; }
    if (!Kitap::hiz($o['id'])) { http_response_code(429); header('Retry-After: 10'); echo 'Yavas'; break; }
    header('Content-Type: application/octet-stream'); header('Cache-Control: no-store, private, max-age=0'); header('X-Robots-Tag: noindex');
    echo Kitap::karistir((string)file_get_contents($f), $tok, $n); break;
  case $method === 'POST' && (bool)preg_match('#^/uye/kitap/([a-z0-9-]+)/yer$#', $path, $m):
    $o = kitap_okur(); $tok = (string)($_SERVER['HTTP_X_OKUR'] ?? '');
    if (!$o || !Kitap::anahtarGecerli($o['id'], $m[1], $tok)) { json_out(['ok' => false], 403); break; }
    $k = Kitap::bul($m[1]); $s = (int)(body()['s'] ?? 0);
    if ($k && $s >= 1 && $s <= $k['sayfa']) Kitap::yerYaz($o['id'], $k['id'], $s);
    json_out(['ok' => true]); break;

  /* ---------- Yönetim paneli ---------- */
  /* ---------- Müsaitlik takvimi (Aşama 22): ayrı şifreyle (ayarlar.env MUSAITLIK_SIFRE) ya da yönetim paneli oturumuyla ---------- */
  case $route === 'GET /musaitlik':
    Musaitlik::girisli() ? html(page_musaitlik()) : html(musaitlik_giris(Musaitlik::sifreVar() ? null : 'Bu sayfanın şifresi henüz belirlenmedi (ayarlar.env: MUSAITLIK_SIFRE, en az 6 karakter).')); break;
  case $route === 'POST /musaitlik/giris':
    if (!Musaitlik::sifreVar()) { html(musaitlik_giris('Bu sayfanın şifresi henüz belirlenmedi.'), 403); break; }
    $kf = DATA_DIR . '/musait-giris-' . substr(hash('sha256', (string)($_SERVER['REMOTE_ADDR'] ?? '')), 0, 16) . '.txt';
    [$n, $t0] = array_map('intval', explode(':', (string)@file_get_contents($kf) ?: '0:0') + [0, 0]);
    if ($n >= 5 && time() - $t0 < 600) { html(musaitlik_giris('Çok fazla hatalı deneme. 10 dakika sonra tekrar deneyin.'), 429); break; }
    if (!hash_equals(env('MUSAITLIK_SIFRE'), (string)($_POST['sifre'] ?? ''))) { @file_put_contents($kf, ($n + 1) . ':' . time()); html(musaitlik_giris('Şifre hatalı.'), 401); break; }
    @unlink($kf); Musaitlik::girisYap(); redirect('/musaitlik', 303); break;
  case $route === 'GET /musaitlik/cikis': Musaitlik::cikis(); redirect('/musaitlik'); break;
  case $route === 'GET /musaitlik/veri':
    if (!Musaitlik::girisli()) { json_out(['hata' => 'giris'], 401); break; }
    header('Cache-Control: no-store'); json_out(Musaitlik::veri()); break;
  case $route === 'POST /musaitlik/kaydet':
    if (!Musaitlik::girisli()) { json_out(['hata' => 'Oturum kapandı, sayfayı yenileyip tekrar giriş yapın.'], 401); break; }
    if (!str_contains((string)($_SERVER['CONTENT_TYPE'] ?? ''), 'application/json')) { json_out(['hata' => 'Geçersiz istek.'], 400); break; }
    $hata = Musaitlik::guncelle(body());
    $hata ? json_out(['hata' => $hata], 400) : json_out(['ok' => true] + Musaitlik::veri()); break;
  case $route === 'GET /admin': admin_ok() ? redirect('/admin/randevular') : html(admin_login()); break;
  case $route === 'POST /admin/giris':
    $pw = env('ADMIN_PASSWORD');
    if (mb_strlen($pw) < 10 || $pw === 'aynur2026') { html(admin_login('Güvenlik için yönetim paneli kilitli: app/ayarlar.env dosyasında en az 10 karakterlik yeni bir ADMIN_PASSWORD belirleyin.'), 403); break; }
    admin_ok();
    $fails = $_SESSION['fails'] ?? [0, 0];
    if ($fails[0] >= 5 && time() - $fails[1] < 600) { html(admin_login('Çok fazla hatalı deneme. 10 dakika sonra tekrar deneyin.'), 429); break; }
    if (!hash_equals(hash('sha256', $pw), hash('sha256', (string)($_POST['password'] ?? '')))) {
      $_SESSION['fails'] = [$fails[0] + 1, time()];
      html(admin_login('Şifre hatalı.'), 401); break;
    }
    session_regenerate_id(true);
    $_SESSION['admin'] = time() + 12 * 3600; unset($_SESSION['fails']);
    redirect('/admin/randevular', 303); break;
  case $route === 'POST /admin/spam-degil':
    if (!need_admin()) break;
    $id = (string)($_POST['id'] ?? ''); $bul = null;
    Store::update('messages', [], function ($l) use ($id, &$bul) {
      foreach ($l as &$x) if (($x['id'] ?? '') === $id && !empty($x['spam'])) { if (!empty($x['ipk'])) Spam::spamDegil($x['ipk']); unset($x['spam'], $x['ipk']); $x['spam_degil'] = true; $bul = $x; }
      return $l;
    });
    if ($bul && form_wa_on()) Asistan::team('📩 Siteden yeni mesaj (spam değil olarak işaretlendi)', $bul['name'] . ' · ' . $bul['phone'], 'Konu: ' . $bul['topic'] . "\n" . $bul['message']);
    redirect('/admin/mesajlar', 303); break;
  case $route === 'POST /admin/engel-kaldir':
    if (!need_admin()) break;
    Spam::spamDegil((string)($_POST['k'] ?? '')); redirect('/admin/mesajlar', 303); break;
  case $route === 'GET /admin/cikis': admin_ok(); $_SESSION = []; session_destroy(); redirect('/admin'); break;
  case $route === 'GET /admin/randevular': if (need_admin()) html(admin_bookings()); break;
  case $method === 'POST' && (bool)preg_match('#^/admin/randevular/(\w+)/onayla$#', $path, $m):
    if (!need_admin()) break;
    try {
      $b = Booking::find($m[1]);
      if ($b && !empty($_POST['tarih']) && !empty($_POST['saat'])) Booking::saatDegistir($m[1], (string)$_POST['tarih'], (string)$_POST['saat']);
      Booking::confirm($m[1], $b && !empty($b['payment']) ? null : ['provider' => 'manuel', 'at' => gmdate('Y-m-d\TH:i:s.v\Z')]);
    } catch (Throwable $e) { error_log('[onay] ' . $e->getMessage()); }
    redirect('/admin/randevular', 303); break;
  case $method === 'POST' && (bool)preg_match('#^/admin/randevular/(\w+)/iptal$#', $path, $m):
    if (!need_admin()) break;
    $id = $m[1];
    $once = Booking::find($id);
    Store::update('bookings', [], fn($l) => array_map(fn($b) => $b['id'] === $id ? array_merge($b, ['status' => 'cancelled', 'cancelledAt' => gmdate('Y-m-d\TH:i:s.v\Z')]) : $b, $l));
    if ($once && !empty($once['payment']) && $once['status'] !== 'cancelled') { // ödemesi alınmış randevu: danışana iade bilgisi
      $L = $once['lang'] ?: 'tr'; $tt = fn($x) => t($x, $L);
      Mailer::send($once['email'], $tt('Randevunuz iptal edildi') . ': ' . $tt($once['itemName']), '<p>' . $tt('Merhaba') . ' ' . esc($once['name']) . ',</p><p>' . $tt('Randevunuz iptal edildi. Ödemenizin tamamı kartınıza iade edilecek; bankanıza göre hesabınıza yansıması birkaç iş günü sürebilir.') . '</p><p>Aynur Tümen</p>');
    }
    redirect('/admin/randevular', 303); break;
  // Kaydı tamamen siler; danışana, ekibe ya da kimseye bildirim gitmez
  case $method === 'POST' && (bool)preg_match('#^/admin/randevular/(\w+)/sil$#', $path, $m):
    if (!need_admin()) break;
    $id = $m[1];
    Store::update('bookings', [], fn($l) => array_values(array_filter($l, fn($b) => $b['id'] !== $id)));
    redirect('/admin/randevular', 303); break;
  case $route === 'POST /admin/mesajlar/sil':
    if (!need_admin()) break;
    $k = (string)($_POST['k'] ?? '');
    if ($k !== '') Store::update('messages', [], fn($l) => array_values(array_filter($l, fn($x) => msg_key($x) !== $k)));
    redirect('/admin/mesajlar', 303); break;
  case $route === 'GET /admin/odemeler': if (need_admin()) html(admin_odemeler()); break;
  case $method === 'POST' && (bool)preg_match('#^/admin/odemeler/(\w+)/iade$#', $path, $m):
    if (!need_admin()) break;
    $r = Odeme::iade($m[1]);
    $r['ok'] ? redirect('/admin/odemeler', 303) : html(admin_odemeler('İade yapılamadı: ' . $r['msg']), 400); break;
  case $route === 'GET /admin/uyeler': if (need_admin()) html(admin_uyeler()); break;
  /* ---------- Kitap sayfaları yükleme (Aşama 30): PDF tarayıcıda görsele çevrilir, sayfalar tek tek gelir ---------- */
  case $route === 'GET /admin/kitaplar': if (need_admin()) html(admin_kitaplar()); break;
  case $method === 'POST' && (bool)preg_match('#^/admin/kitaplar/([a-z0-9-]+)/(basla|sayfa/(\d{1,4})|bitti|durum)$#', $path, $m):
    if (!admin_ok()) { http_response_code(403); echo 'Yetkisiz'; break; }
    $org = (string)($_SERVER['HTTP_ORIGIN'] ?? ''); if ($org !== '' && preg_replace('#^https?://#', '', $org) !== ($_SERVER['HTTP_HOST'] ?? '')) { http_response_code(403); echo 'Yetkisiz'; break; }
    $id = $m[1];
    if (!Kitap::gecerliId($id)) { http_response_code(400); echo 'Geçersiz kitap adresi (yalnız küçük harf, rakam, tire).'; break; }
    if ($m[2] === 'basla') {
      $b = body(); $eski = Kitap::meta($id) ?? [];
      Kitap::sayfalariSil($id);
      Kitap::metaYaz($id, array_merge($eski, ['baslik' => trim((string)($b['baslik'] ?? ($eski['baslik'] ?? $id))) ?: $id, 'sayfa' => 0, 'durum' => 'yukleniyor', 'eskiDurum' => ($eski['durum'] ?? '') === 'gizli' ? 'gizli' : 'yayinda']));
      json_out(['ok' => true]);
    } elseif ($m[2] === 'bitti') {
      $b = body(); $eski = Kitap::meta($id) ?? [];
      $n = (int)($b['sayfa'] ?? 0); $var = 0; for ($i = 1; $i <= $n; $i++) if (Kitap::sayfaDosyasi($id, $i)) $var++;
      if ($n < 1 || $var !== $n) { http_response_code(400); echo "Eksik sayfa var ($var / $n). PDF'yi yeniden yükleyin."; break; }
      Kitap::metaYaz($id, array_merge($eski, ['sayfa' => $n, 'en' => (int)($b['en'] ?? 0), 'boy' => (int)($b['boy'] ?? 0), 'durum' => ($eski['eskiDurum'] ?? 'yayinda') === 'gizli' ? 'gizli' : 'yayinda', 'yuklendi' => gmdate('Y-m-d\TH:i:s\Z')]));
      json_out(['ok' => true]);
    } elseif ($m[2] === 'durum') {
      $eski = Kitap::meta($id);
      if ($eski) Kitap::metaYaz($id, array_merge($eski, ['durum' => ($_POST['d'] ?? '') === 'gizli' ? 'gizli' : 'yayinda']));
      redirect('/admin/kitaplar', 303);
    } else {
      $hata = Kitap::sayfaKaydet($id, (int)$m[3], (string)file_get_contents('php://input'));
      $hata ? (function () use ($hata) { http_response_code(400); echo $hata; })() : json_out(['ok' => true]);
    }
    break;
  case $method === 'POST' && (bool)preg_match('#^/admin/uyeler/(\w+)/sifre$#', $path, $m):
    if (need_admin()) html(admin_uyeler(Uye::yenilemeLinki($m[1]))); break;
  case $method === 'POST' && (bool)preg_match('#^/admin/uyeler/(\w+)/uzat$#', $path, $m):
    if (!need_admin()) break;
    $gun = Uye::ayar()['gun'];
    Uye::guncelle($m[1], function ($x) use ($gun) {
      $taban = max(time(), Uye::bitis($x) ?? 0);
      $x['abonelik'] = array_merge((array)($x['abonelik'] ?? []), ['durum' => 'aktif', 'bitis' => gmdate('Y-m-d\TH:i:s\Z', $taban + $gun * 86400), 'manuel' => gmdate('Y-m-d\TH:i:s\Z')]);
      $x['abonelik']['otomatik'] = $x['abonelik']['otomatik'] ?? false;
      return $x;
    });
    redirect('/admin/uyeler', 303); break;
  case $route === 'GET /admin/etkinlikler': if (need_admin()) html(admin_events($base)); break;
  case $route === 'POST /admin/takvim/yenile': if (!need_admin()) break; Calendar::refresh(); redirect('/admin/etkinlikler', 303); break;
  case $route === 'POST /admin/baglantilar':
    if (!need_admin()) break;
    $b = $_POST; $bad = false;
    foreach (['GOOGLE_CALENDAR_ICS_URL', 'GOOGLE_BUSY_ICS_URL'] as $k) if (!empty($b[$k]) && !preg_match('/^(https?|webcal):\/\/\S+$/', trim($b[$k]))) $bad = true;
    if (!$bad) Config::save($b);
    Calendar::refresh();
    later([Translate::class, 'syncNow']);
    redirect('/admin/etkinlikler', 303); break;
  case $route === 'POST /admin/etkinlikler':
    if (!need_admin()) break;
    $b = $_POST;
    $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtr(tr_lower((string)($b['title'] ?: 'etkinlik')), ['ç' => 'c', 'ğ' => 'g', 'ı' => 'i', 'ö' => 'o', 'ş' => 's', 'ü' => 'u'])), '-');
    $ev = ['id' => $slug . '-' . rand_hex(2), 'title' => (string)$b['title'], 'type' => (string)$b['type'], 'start' => "{$b['date']}T{$b['time']}:00+03:00", 'duration' => (int)$b['duration'] ?: 90,
      'location' => (string)($b['location'] ?: ($b['type'] === 'online' ? 'Online, canlı' : '')), 'capacity' => (int)$b['capacity'] ?: 30, 'price' => (int)$b['price'], 'description' => (string)($b['description'] ?? '')];
    Store::update('events', [], function ($l) use ($ev) { $l[] = $ev; return $l; });
    later([Translate::class, 'syncNow']);
    redirect('/admin/etkinlikler', 303); break;
  case $method === 'POST' && (bool)preg_match('#^/admin/etkinlikler/([\w-]+)/sil$#', $path, $m):
    if (!need_admin()) break;
    $id = $m[1];
    Store::update('events', [], fn($l) => array_values(array_filter($l, fn($e) => $e['id'] !== $id)));
    redirect('/admin/etkinlikler', 303); break;
  case $route === 'GET /admin/hizmetler': if (need_admin()) html(admin_services()); break;
  case $route === 'POST /admin/hizmetler':
    if (!need_admin()) break;
    $p = $_POST;
    Store::update('services', [], fn($l) => array_map(function ($x) use ($p) {
      if (isset($p['price_' . $x['id']]) && $p['price_' . $x['id']] !== '') $x['price'] = (int)$p['price_' . $x['id']];
      foreach ((array)($x['modes'] ?? []) as $m) if (isset($p['price_' . $x['id'] . '_' . $m]) && $p['price_' . $x['id'] . '_' . $m] !== '') {
        $x['prices'][$m] = (int)$p['price_' . $x['id'] . '_' . $m];
        if ($m === 'online' || !in_array('online', $x['modes'], true)) $x['price'] = $x['prices'][$m];
      }
      if (!empty($p['duration_' . $x['id']])) $x['duration'] = (int)$p['duration_' . $x['id']];
      if (!empty($p['short_' . $x['id']])) $x['short'] = (string)$p['short_' . $x['id']];
      return $x;
    }, $l));
    later([Translate::class, 'syncNow']);
    redirect('/admin/hizmetler', 303); break;
  case $route === 'GET /admin/sohbetler': if (need_admin()) html(admin_sohbetler($_GET)); break;
  /* ---------- Instagram otomasyonu (@aynurtumen, Aşama 36) ---------- */
  case $route === 'GET /admin/instagram': if (need_admin()) html(admin_instagram()); break;
  case $route === 'POST /admin/instagram/tara':
    if (!need_admin()) break;
    $_SESSION['ig_sonuc'] = ['yorum' => IgOto::tara(), 'dm' => IgOto::dmTara()]; redirect('/admin/instagram', 303); break;
  case $route === 'POST /admin/instagram/parca':
    if (!admin_ok()) { json_out(['hata' => 'Oturum kapandı, sayfayı yenileyip tekrar giriş yapın.'], 401); break; }
    if (($_SERVER['HTTP_X_IG'] ?? '') !== '1') { json_out(['hata' => 'Geçersiz istek.'], 400); break; }
    $e = IgYayin::parca((string)($_GET['y'] ?? ''), (int)($_GET['n'] ?? -1), (string)file_get_contents('php://input'));
    $e ? json_out(['hata' => $e], 400) : json_out(['ok' => true]); break;
  case $route === 'POST /admin/instagram/ekle':
    if (!need_admin()) break;
    $r = IgYayin::ekle((array)(json_decode((string)($_POST['dosyalar'] ?? ''), true) ?: []), $_FILES['kapak'] ?? null, $_POST);
    $_SESSION['ig_yayin_not'] = !empty($r['ok']) ? '✅ Takvime eklendi. Zamanı gelince paylaşılacak.' : '⚠️ ' . $r['hata'];
    redirect('/admin/instagram#takvim', 303); break;
  case $route === 'POST /admin/instagram/gonderi':
    if (!need_admin()) break;
    $id = (string)($_POST['id'] ?? ''); $is = (string)($_POST['islem'] ?? '');
    if ($is === 'sil') { IgYayin::sil($id); $_SESSION['ig_yayin_not'] = '✅ Silindi.'; }
    else {
      $e = IgYayin::guncelle($id, $_POST);
      if ($e) $_SESSION['ig_yayin_not'] = '⚠️ ' . $e;
      elseif ($is === 'simdi') { $s = IgYayin::tara($id)['sonuc'][$id] ?? 'kapalı'; $_SESSION['ig_yayin_not'] = ($s === 'yayinda' ? '✅ Paylaşıldı.' : ($s === 'işleniyor' ? '✅ Instagram videoyu işliyor; birkaç dakika içinde paylaşılacak.' : '⚠️ ' . $s)); }
      else $_SESSION['ig_yayin_not'] = '✅ Kaydedildi.';
    }
    redirect('/admin/instagram#takvim', 303); break;
  case $route === 'GET /api/ig-tara':
    $k = env('IG_TARAMA_ANAHTARI');
    if (strlen($k) < 16 || !hash_equals($k, (string)($_GET['k'] ?? ''))) { http_response_code(403); echo 'yetki yok'; break; }
    json_out(['yorum' => IgOto::tara(), 'dm' => IgOto::dmTara(), 'yayin' => IgYayin::tara()]); break;
  case $method === 'GET' && (bool)preg_match('#^/admin/sohbetler/([wk]_[a-f0-9]{16,40})$#', $path, $m):
    if (!need_admin()) break;
    $h = admin_sohbet($m[1]); $h === null ? html(admin_shell('<p>Sohbet bulunamadı.</p>', 'sohbetler'), 404) : html($h); break;
  case $route === 'GET /admin/mesajlar':
    if (!need_admin()) break;
    $out = admin_messages();
    Store::update('messages', [], fn($l) => array_map(fn($x) => array_merge($x, ['read' => true]), $l));
    html($out); break;

  /* ---------- Randevuların Google Takvim'e akışı (gizli adres) ---------- */
  case $route === 'GET /takvim/randevular.ics':
    if (($_GET['anahtar'] ?? '') !== Calendar::feedKey()) { http_response_code(404); echo 'Not Found'; break; }
    $f = fn($t) => gmdate('Ymd\THis\Z', $t);
    $txt = fn($s) => preg_replace('/([,;])/', '\\\\$1', str_replace(["\r\n", "\n"], '\\n', str_replace('\\', '\\\\', (string)$s)));
    $since = time() - 60 * 86400;
    $lines = ['BEGIN:VCALENDAR', 'VERSION:2.0', 'PRODID:-//Aynur Tumen//Randevular//TR', 'X-WR-CALNAME:Site randevuları', 'X-WR-TIMEZONE:Europe/Istanbul', 'REFRESH-INTERVAL;VALUE=DURATION:PT1H'];
    foreach (Store::read('bookings', []) as $b) {
      if ($b['status'] !== 'confirmed' || strtotime($b['start']) <= $since) continue;
      $st = strtotime($b['start']);
      $room = !empty($b['meeting']) ? "$base/gorusme/{$b['id']}?k={$b['key']}" : '';
      $desc = array_filter([$b['mode'] === 'online' ? 'Online' : 'Yüz yüze', $b['phone'], $b['email'], !empty($b['lang']) && $b['lang'] !== 'tr' ? 'Dil: ' . I18n::NAMES[$b['lang']] : '', $b['note'] ? 'Not: ' . $b['note'] : '', $room ? 'Görüşme odası: ' . $room : '']);
      array_push($lines, 'BEGIN:VEVENT', "UID:{$b['id']}@aynurtumen-randevu", 'DTSTAMP:' . $f(strtotime($b['confirmedAt'] ?? $b['createdAt'])), 'DTSTART:' . $f($st), 'DTEND:' . $f($st + $b['duration'] * 60),
        'SUMMARY:' . $txt("{$b['name']} · {$b['itemName']}"), 'DESCRIPTION:' . $txt(implode("\n", $desc)), $room ? "URL:$room" : '', 'END:VEVENT');
    }
    $lines[] = 'END:VCALENDAR';
    header('Content-Type: text/calendar; charset=utf-8');
    echo implode("\r\n", array_filter($lines)); break;

  /* ---------- SEO dosyaları ---------- */
  case $route === 'GET /robots.txt':
    header('Content-Type: text/plain; charset=utf-8');
    echo "User-agent: *\nDisallow: /admin\nDisallow: /randevu/\nDisallow: /gorusme/\nDisallow: /odeme/\nDisallow: /uye/\nDisallow: /hesap\nDisallow: /takvim/\nSitemap: $base/sitemap.xml\n"; break;
  case $route === 'GET /' . (include APP_DIR . '/indexnow-key.php') . '.txt':
    // IndexNow doğrulama dosyası (Bing, Yandex vb. bu anahtarla bildirimleri doğrular)
    header('Content-Type: text/plain; charset=utf-8'); echo include APP_DIR . '/indexnow-key.php'; break;
  case $route === 'GET /llms.txt':
    // Yapay zekâ arama araçları için kısa site özeti (llmstxt.org biçimi)
    $s = settings(); $svc = Store::read('services', []);
    $o = "# Aynur Tümen\n\n> " . ($s['roles'] ?? '') . ". Aile dizimi (konstelasyon) ile ilişki, ebeveyn, para ve kayıp konularında bireysel, çift ve grup çalışmaları; online ve yüz yüze (" . ($s['city'] ?? '') . "). Kitabı: " . ($s['book']['title'] ?? '') . ".\n\n"
       . "Family constellation facilitator and life coach based in Istanbul, Turkey. Individual, couple and group sessions online and in person. Site languages: Turkish, English, Russian, German.\n\n"
       . "Randevu ve iletişim: WhatsApp " . ($s['phoneDisplay'] ?? '') . " ($base/iletisim)\n\n## Sayfalar\n\n"
       . "- [Aile dizimi nedir]($base/aile-dizimi)\n- [Çalışmalar]($base/hizmetler)\n- [Etkinlikler]($base/etkinlikler)\n- [Kitap]($base/kitap)\n- [Videolar]($base/videolar)\n- [Hakkında]($base/hakkinda)\n- [İletişim]($base/iletisim)\n- [English]($base/en) · [Русский]($base/ru) · [Deutsch]($base/de)\n\n## Çalışmalar\n\n";
    foreach ($svc as $v) $o .= "- " . ($v['name'] ?? '') . ": " . ($v['short'] ?? '') . "\n";
    $o .= "\n## Yazılar\n\n";
    foreach (posts() as $p) $o .= "- [" . $p['title'] . "]($base/yazilar/" . $p['slug'] . ")\n";
    header('Content-Type: text/plain; charset=utf-8'); echo $o; break;
  case $route === 'GET /sitemap.xml':
    $urls = ['/', '/aile-dizimi', '/hizmetler', '/etkinlikler', '/videolar', '/kitap', '/yazilar', '/hakkinda', '/galeri', '/iletisim'];
    $alt = fn($u) => join_map(I18n::LANGS, fn($l) => '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . $base . I18n::prefix($u, $l) . '"/>');
    $x = '';
    foreach ($urls as $u) foreach (I18n::LANGS as $l) $x .= '<url><loc>' . $base . I18n::prefix($u, $l) . '</loc>' . $alt($u) . '</url>';
    // Yazılar: Türkçe + çevirisi tamamlanmış diller
    foreach (posts() as $p) {
      $u = '/yazilar/' . $p['slug']; $ls = YaziCeviri::langsFor($p);
      $a = count($ls) > 1 ? join_map($ls, fn($l) => '<xhtml:link rel="alternate" hreflang="' . $l . '" href="' . $base . esc(I18n::prefix($u, $l)) . '"/>') : '';
      foreach ($ls as $l) $x .= '<url><loc>' . $base . esc(I18n::prefix($u, $l)) . '</loc>' . $a . '</url>';
    }
    header('Content-Type: application/xml; charset=utf-8');
    echo "<?xml version=\"1.0\" encoding=\"UTF-8\"?>\n<urlset xmlns=\"http://www.sitemaps.org/schemas/sitemap/0.9\" xmlns:xhtml=\"http://www.w3.org/1999/xhtml\">$x</urlset>"; break;

  default: html(page_notFound(), 404);
}
