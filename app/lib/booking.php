<?php
// Randevu mantığı: uygun saatler, kayıt oluşturma, WhatsApp mesajı, onay.
// Ödeme kapalıysa kayıt "talep" olarak tutulur, bilgiler WhatsApp'a gider. Ödeme açıksa (Odeme::on) kayıt 30 dk "pending" ayrılır,
// PayTR'de ödeme başarılı olunca kendiliğinden onaylanır (Odeme::isle → Booking::confirm).
final class Booking {
  const TZ = '+03:00'; // Türkiye yaz/kış saati uygulamıyor
  const HOLD_MINUTES = 60;
  const SEHIRLER = ['Antalya', 'İstanbul']; // yüz yüze bireysel seansların yapıldığı şehirler (Aşama 21)
  // "Online" / "Yüz yüze · Antalya" / etkinlikte yer
  static function sekil(array $b, ?callable $tt = null): string {
    $tt ??= fn($x) => $x;
    $ev = !empty($b['eventId']) ? Events::find($b['eventId']) : null;
    if ($ev) return $ev['type'] === 'online' ? 'Online' : $tt($ev['location']);
    return $b['mode'] === 'online' ? 'Online' : $tt('Yüz yüze') . (!empty($b['sehir']) ? ' · ' . $b['sehir'] : '');
  } // ödeme beklerken saat ayrılı kalır (Shopier'de danışan ayrı sayfada ödediği için 60 dk)
  const REQUEST_HOURS = 72; // talep, Aynur Hanım dönene kadar saati bu süre tutar

  private static function nowMs(): int { return (int)floor(microtime(true) * 1000); }
  private static function ms($iso): int { return strtotime((string)$iso) * 1000; }
  private static function nowIso(): string { $t = microtime(true); return gmdate('Y-m-d\TH:i:s', (int)$t) . sprintf('.%03dZ', (int)(($t - floor($t)) * 1000)); }

  // Kayıt saati tutuyor mu (onaylı, ödenmiş, ödeme bekleyen 60 dk, WhatsApp talebi 72 saat)
  static function tutuyor(array $b): bool {
    $now = self::nowMs();
    return $b['status'] === 'confirmed' || $b['status'] === 'paid'
      || ($b['status'] === 'pending' && $now - self::ms($b['createdAt']) < self::HOLD_MINUTES * 60000)
      || ($b['status'] === 'request' && $now - self::ms($b['createdAt']) < self::REQUEST_HOURS * 3600000);
  }
  static function active(): array {
    return array_values(array_filter(Store::read('bookings', []), fn($b) => self::tutuyor($b)));
  }

  private static function toMin(string $hm): int { [$h, $m] = array_map('intval', explode(':', $hm)); return $h * 60 + $m; }

  // Uygun saatler: Aynur Hanım'ın müsaitlik takvimindeki açık saatler (Musaitlik) − mevcut kayıtlar − Google Takvim'deki dolu saatler.
  // Yüz yüze seçildiyse o gün yalnız online çalışıyorsa ya da başka şehirdeyse saat verilmez.
  static function slotsFor(string $date, string $serviceId, ?string $mode = null, ?string $sehir = null): array {
    $settings = Store::read('settings', []);
    $service = null;
    foreach (Store::read('services', []) as $s) if ($s['id'] === $serviceId && !empty($s['bookable'])) $service = $s;
    if (!$service || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) return [];
    $gun = Musaitlik::gun($date);
    if (!$gun['saatler']) return [];
    if ($mode === 'yuzyuze') {
      if ($gun['sehir'] === 'online') return [];
      if ($sehir && $gun['sehir'] !== '' && $gun['sehir'] !== $sehir) return [];
    }
    $acik = array_flip($gun['saatler']);
    [$open, $close] = [min($gun['saatler']) * 60, (max($gun['saatler']) + 1) * 60];
    $buffer = (int)($settings['bufferMinutes'] ?? 0) * 60000;
    $dayStart = strtotime("{$date}T00:00:00" . self::TZ) * 1000; $dayEnd = $dayStart + 86400000;
    $busy = [];
    foreach (self::active() as $b) if (!empty($b['start']) && str_starts_with($b['start'], $date)) { $s = self::ms($b['start']); $busy[] = [$s - $buffer, $s + $b['duration'] * 60000 + $buffer]; }
    foreach (Calendar::busy() as [$s, $e]) if ($s < $dayEnd && $e > $dayStart) $busy[] = [$s - $buffer, $e + $buffer]; // Google Takvim'deki dolu saatler
    $minStart = self::nowMs() + (int)($settings['enAzSaatOnce'] ?? 48) * 3600 * 1000; // en erken bu kadar saat sonrası (settings.json enAzSaatOnce, Aşama 23: 48)
    $out = [];
    for ($m = $open; $m + $service['duration'] <= $close; $m += 30) {
      $ici = true; // seansın kapladığı her yarım saat açık bir saatin içinde olmalı
      for ($x = $m; $x < $m + $service['duration']; $x += 30) if (!isset($acik[intdiv($x, 60)])) { $ici = false; break; }
      if (!$ici) continue;
      $hm = sprintf('%02d:%02d', intdiv($m, 60), $m % 60);
      $iso = "{$date}T{$hm}:00" . self::TZ;
      $s = self::ms($iso); $e = $s + $service['duration'] * 60000;
      $free = $s >= $minStart;
      if ($free) foreach ($busy as [$bs, $be]) if ($s < $be && $e > $bs) { $free = false; break; }
      $out[] = ['time' => $hm, 'start' => $iso, 'free' => $free];
    }
    return $out;
  }

  // Ücret: hizmette görüşme şekline göre ayrı fiyat olabilir ("prices": {"online": 6500, "yuzyuze": 15000})
  static function price(array $svc, ?string $mode): float {
    if ($mode && isset($svc['prices'][$mode]) && $svc['prices'][$mode] !== null) return (float)$svc['prices'][$mode];
    return (float)($svc['price'] ?? 0);
  }

  static function seatsLeft(array $ev): int {
    $taken = count(array_filter(self::active(), fn($b) => ($b['eventId'] ?? null) === $ev['id']));
    return max(0, (int)$ev['capacity'] - $taken);
  }

  static function create(array $in): array {
    $errors = [];
    $name = trim((string)($in['name'] ?? ''));
    $phone = preg_replace('/[^\d+]/', '', (string)($in['phone'] ?? ''));
    $email = trim((string)($in['email'] ?? ''));
    if (mb_strlen($name) < 3) $errors['name'] = 'Ad ve soyadınızı yazın.';
    if (strlen(preg_replace('/\D/', '', $phone)) < 10) $errors['phone'] = 'Telefon numaranızı 05xx xxx xx xx biçiminde yazın.';
    if ((mail_on() || Odeme::on() || $email !== '') && !preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/u', $email)) $errors['email'] = 'Geçerli bir e-posta adresi yazın.';
    if (empty($in['kvkk'])) $errors['kvkk'] = 'Devam etmek için KVKK aydınlatma metnini onaylayın.';
    $item = null; $start = $duration = $mode = $price = null; $eventId = null; $sehir = null;
    if (!empty($in['eventId'])) {
      $ev = Events::find((string)$in['eventId']);
      if (!$ev) $errors['item'] = 'Etkinlik bulunamadı.';
      elseif (strtotime($ev['start']) < time()) $errors['item'] = 'Bu etkinliğin tarihi geçti.';
      elseif (($ev['registration'] ?? true) === false) $errors['item'] = 'Bu etkinlik için online kayıt alınmıyor.';
      elseif (self::seatsLeft($ev) < 1) $errors['item'] = 'Bu etkinlikte yer kalmadı.';
      else { $item = ['id' => $ev['id'], 'name' => $ev['title']]; $start = $ev['start']; $duration = $ev['duration']; $mode = $ev['type'] === 'online' ? 'online' : 'yuzyuze'; $price = $ev['price']; $eventId = $ev['id']; }
    } else {
      $svc = null;
      foreach (Store::read('services', []) as $s) if ($s['id'] === ($in['serviceId'] ?? null) && !empty($s['bookable'])) $svc = $s;
      if (!$svc) $errors['item'] = 'Bir hizmet seçin.';
      else {
        $mode = in_array($in['mode'] ?? null, $svc['modes'], true) ? $in['mode'] : $svc['modes'][0];
        if ($mode === 'yuzyuze') { $sehir = in_array($in['sehir'] ?? null, self::SEHIRLER, true) ? $in['sehir'] : null; if (!$sehir) $errors['item'] = 'Yüz yüze görüşme için şehir seçin (Antalya ya da İstanbul).'; }
        $slot = null;
        foreach (self::slotsFor((string)($in['date'] ?? ''), $svc['id'], $mode, $sehir) as $x) if ($x['time'] === ($in['time'] ?? null) && $x['free']) $slot = $x;
        if (!$slot) $errors['time'] = 'Seçtiğiniz saat artık uygun değil, lütfen başka bir saat seçin.';
        else { $item = ['id' => $svc['id'], 'name' => $svc['name']]; $start = $slot['start']; $duration = $svc['duration']; $price = self::price($svc, $mode); }
      }
    }
    $pay = $item && Odeme::odenebilir($mode, $item['id'] . ':' . $mode) && (float)$price > 0; // ücretli ve ödeme açık: kayıt ödeme beklerken 30 dk ayrılır, ödeme gelince onaylanır
    if ($pay && empty($in['agree'])) $errors['agree'] = 'Devam etmek için ön bilgilendirme formunu ve mesafeli satış sözleşmesini onaylayın.';
    if ($errors) return ['errors' => $errors];
    $b = [
      'id' => rand_hex(5), 'key' => rand_hex(12),
      'itemId' => $item['id'], 'itemName' => $item['name'], 'eventId' => $eventId,
      'start' => $start, 'duration' => $duration, 'mode' => $mode, 'sehir' => $sehir, 'price' => $price,
      'name' => $name, 'phone' => $phone, 'email' => $email, 'note' => mb_substr((string)($in['note'] ?? ''), 0, 1000),
      'marketing' => !empty($in['marketing']),
      'lang' => in_array($in['lang'] ?? '', I18n::LANGS, true) ? $in['lang'] : 'tr',
      'status' => $pay ? 'pending' : 'request',
      'createdAt' => self::nowIso(),
    ];
    // Aynı saate aynı anda iki kayıt düşmesin: kilit altında saati yeniden denetle (etkinliklerde kontenjan ayrı)
    $cakisti = false;
    $buffer = (int)(Store::read('settings', [])['bufferMinutes'] ?? 0) * 60000;
    Store::update('bookings', [], function ($list) use ($b, $buffer, &$cakisti) {
      if (!$b['eventId']) {
        $s = self::ms($b['start']) - $buffer; $e = self::ms($b['start']) + $b['duration'] * 60000 + $buffer;
        foreach ($list as $x) if (empty($x['eventId']) && !empty($x['start']) && self::tutuyor($x)) {
          $xs = self::ms($x['start']); $xe = $xs + $x['duration'] * 60000;
          if ($xs < $e && $xe > $s) { $cakisti = true; return $list; }
        }
      }
      $list[] = $b; return $list;
    });
    if ($cakisti) return ['errors' => ['time' => 'Bu saat az önce başka biri tarafından alındı, lütfen başka bir saat seçin.']];
    return ['booking' => $b, 'item' => $item];
  }

  static function fmtDate($iso, string $l = 'tr'): string { return intl_fmt(strtotime((string)$iso), I18n::LOCALE[$l], 'dMMMMEEEEHHmm'); }
  private static function base(): string { return rtrim(env('SITE_URL') ?: I18n::$base, '/'); }

  // Kayıt alındığında: danışana ve Aynur Hanım'a e-posta
  static function requested(array $b): void {
    $L = $b['lang'] ?: 'tr'; $tt = fn($x) => t($x, $L);
    Mailer::send($b['email'], $tt('Talebiniz alındı') . ': ' . $tt($b['itemName']),
      '<p>' . $tt('Merhaba') . ' ' . esc($b['name']) . ',</p><p>' . $tt('Talebiniz alındı:') . ' <b>' . esc($tt($b['itemName'])) . '</b></p><p>' . $tt('Zaman') . ': ' . self::fmtDate($b['start'], $L) . '</p><p>' . $tt('Onay için en kısa sürede WhatsApp üzerinden size döneceğiz. Saatiniz bu sürede sizin için ayrılmıştır.') . '</p><p>Aynur Tümen</p>');
    if (env('ADMIN_EMAIL')) Mailer::send(env('ADMIN_EMAIL'), 'Yeni randevu talebi: ' . $b['itemName'] . ' · ' . $b['name'],
      '<p>' . self::fmtDate($b['start']) . ' · ' . esc($b['phone']) . ' · ' . esc($b['email']) . ($L !== 'tr' ? ' · ' . I18n::NAMES[$L] : '') . '</p><p>' . esc($b['note']) . '</p><p>Danışan bilgilerini WhatsApp\'tan da gönderecek. Görüşmeyi kesinleştirdikten sonra yönetim panelinde "Onayla" düğmesine basın; danışana onay e-postası ve (online ise) görüşme bağlantısı gider. Saat ' . self::REQUEST_HOURS . ' saat boyunca ayrılı tutulur.</p>');
  }

  static function confirm(string $id, ?array $payment = null): array {
    $list = Store::read('bookings', []);
    $b = null; foreach ($list as $x) if ($x['id'] === $id) $b = $x;
    if (!$b) throw new RuntimeException('Randevu bulunamadı');
    if ($b['status'] === 'confirmed') return $b;
    $meeting = null;
    if ($b['mode'] === 'online') {
      // Aynı etkinliğe kayıt olan herkes aynı odaya girer
      foreach ($list as $x) if ($b['eventId'] && ($x['eventId'] ?? null) === $b['eventId'] && !empty($x['meeting'])) { $meeting = $x['meeting']; break; }
      if (!$meeting) { $domain = env('JITSI_DOMAIN', 'meet.jit.si'); $room = 'AynurTumen-' . rand_hex(6); $meeting = ['provider' => 'jitsi', 'domain' => $domain, 'room' => $room, 'joinUrl' => "https://$domain/$room"]; }
    }
    $now = self::nowIso();
    $updated = Store::update('bookings', [], fn($all) => array_map(fn($x) => $x['id'] === $id ? array_merge($x, ['status' => 'confirmed', 'meeting' => $meeting, 'payment' => $payment ?? ($x['payment'] ?? null), 'confirmedAt' => $now]) : $x, $all));
    $done = null; foreach ($updated as $x) if ($x['id'] === $id) $done = $x;
    $L = $done['lang'] ?: 'tr'; $tt = fn($x) => t($x, $L);
    $room = self::base() . I18n::prefix("/gorusme/{$done['id']}?k={$done['key']}", $L);
    Mailer::send($done['email'], $tt('Randevunuz onaylandı') . ': ' . $tt($done['itemName']),
      '<p>' . $tt('Merhaba') . ' ' . esc($done['name']) . ',</p><p>' . $tt('Kaydınız onaylandı:') . ' <b>' . esc($tt($done['itemName'])) . '</b></p><p>' . $tt('Zaman') . ': ' . self::fmtDate($done['start'], $L) . '</p>' .
      ($meeting ? '<p>' . $tt('Görüşme odası') . ': <a href="' . esc($room) . '">' . esc($room) . '</a></p>' : '<p>' . $tt('Adres bilgisi WhatsApp ile iletilecek.') . '</p>') .
      '<p>' . $tt('Sorunuz olursa WhatsApp hattımızdan yazabilirsiniz.') . '</p><p>Aynur Tümen</p>');
    if (env('ADMIN_EMAIL')) Mailer::send(env('ADMIN_EMAIL'), 'Randevu onaylandı: ' . $done['itemName'] . ' · ' . $done['name'], '<p>' . self::fmtDate($done['start']) . ' · ' . esc($done['phone']) . ' · ' . esc($done['email']) . '</p>');
    return $done;
  }

  // Ödeme alındı ama saat henüz telefonda netleşmedi (Aşama 22): saat ayrılı kalır, ekip arayıp panelden onaylar ya da iptal edip iade eder
  static function odendi(string $id, array $payment): array {
    $now = self::nowIso();
    $updated = Store::update('bookings', [], fn($all) => array_map(fn($x) => $x['id'] === $id && in_array($x['status'], ['pending', 'request', 'cancelled'], true) ? array_merge($x, ['status' => 'paid', 'payment' => $payment, 'paidAt' => $now]) : $x, $all));
    $b = null; foreach ($updated as $x) if ($x['id'] === $id) $b = $x;
    if (!$b) throw new RuntimeException('Randevu bulunamadı');
    $L = $b['lang'] ?: 'tr'; $tt = fn($x) => t($x, $L);
    Mailer::send($b['email'], $tt('Ödemeniz alındı') . ': ' . $tt($b['itemName']),
      '<p>' . $tt('Merhaba') . ' ' . esc($b['name']) . ',</p><p>' . $tt('Ödemeniz alındı:') . ' <b>' . esc($tt($b['itemName'])) . '</b></p><p>' . $tt('Seçtiğiniz zaman') . ': ' . self::fmtDate($b['start'], $L) . '</p><p>' . $tt('Ekibimiz sizi telefonla arayarak saati netleştirecek. Saat kesinleşince onay e-postası alacaksınız. Görüşme yapılamazsa ödemenizin tamamı iade edilir.') . '</p><p>Aynur Tümen</p>');
    if (env('ADMIN_EMAIL')) Mailer::send(env('ADMIN_EMAIL'), 'Ödeme alındı, arama bekliyor: ' . $b['itemName'] . ' · ' . $b['name'], '<p>' . self::fmtDate($b['start']) . ' · ' . esc($b['phone']) . ' · ' . esc($b['email']) . '</p><p>Danışanı arayıp saati netleştirin, sonra yönetim panelinde Onayla (saat değiştiyse yeni saati yazın) ya da İptal.</p>');
    return $b;
  }

  // Panelden saat değiştirme (onaylarken): 'YYYY-MM-DD' + 'HH:MM'
  static function saatDegistir(string $id, string $date, string $time): bool {
    if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $date) || !preg_match('/^\d{2}:\d{2}$/', $time)) return false;
    $iso = "{$date}T{$time}:00" . self::TZ;
    if (!strtotime($iso)) return false;
    Store::update('bookings', [], fn($all) => array_map(fn($x) => $x['id'] === $id ? array_merge($x, ['start' => $iso, 'oncekiStart' => $x['oncekiStart'] ?? $x['start']]) : $x, $all));
    return true;
  }

  // Randevu bilgilerinden Aynur Hanım'ın WhatsApp hattına gidecek hazır mesaj
  static function waUrl(array $b): string {
    $L = $b['lang'] ?: 'tr'; $tt = fn($x) => t($x, $L);
    $mode = self::sekil($b, $tt);
    $lines = [
      $tt(!empty($b['eventId']) ? 'Merhaba, etkinliğe kayıt olmak istiyorum.' : 'Merhaba, randevu almak istiyorum.'), '',
      $tt('Çalışma') . ': ' . $tt($b['itemName']),
      $tt('Şekil') . ': ' . $mode,
      $tt('Zaman') . ': ' . self::fmtDate($b['start'], $L) . ' (' . $tt('Türkiye saati') . ')',
      $tt('Ad soyad') . ': ' . $b['name'],
      $tt('Telefon') . ': ' . $b['phone'],
    ];
    if ($b['email'] !== '') $lines[] = $tt('E-posta') . ': ' . $b['email'];
    if ($b['note'] !== '') $lines[] = $tt('Not') . ': ' . $b['note'];
    $lines[] = $tt('Kayıt no') . ': ' . $b['id'];
    return 'https://wa.me/' . Store::read('settings', [])['phoneIntl'] . '?text=' . js_uri(implode("\n", $lines));
  }

  // Ekibe WhatsApp bildirimi (Türkçe, kişinin girdiği tüm bilgilerle)
  static function notifyTeam(array $b): bool {
    $mode = self::sekil($b);
    $tel = preg_replace('/\D/', '', $b['phone']);
    if (strlen($tel) === 10 && $tel[0] === '5') $tel = '90' . $tel; elseif (strlen($tel) === 11 && $tel[0] === '0') $tel = '9' . $tel;
    $lines = ['Çalışma: ' . $b['itemName'], 'Şekil: ' . $mode, 'Zaman: ' . self::fmtDate($b['start']) . ' (TR saati)'];
    if ($b['email'] !== '') $lines[] = 'E-posta: ' . $b['email'];
    if ($b['note'] !== '') $lines[] = 'Not: ' . $b['note'];
    if (($b['lang'] ?? 'tr') !== 'tr') $lines[] = 'Dil: ' . I18n::NAMES[$b['lang']];
    $lines[] = 'Kayıt no: ' . $b['id'];
    $lines[] = '👉 wa.me/' . $tel;
    return Asistan::team(!empty($b['eventId']) ? '🎟️ Yeni etkinlik kaydı' : '📅 Yeni randevu talebi', $b['name'] . ' · ' . $b['phone'], implode("\n", $lines),
      'Saat ' . self::REQUEST_HOURS . ' saat ayrılı tutulur. Kesinleşince yönetim panelinden onaylayın.');
  }

  static function find(string $id, ?string $key = null): ?array {
    foreach (Store::read('bookings', []) as $b) if ($b['id'] === $id) return ($key !== null && $b['key'] !== $key) ? null : $b;
    return null;
  }
}
