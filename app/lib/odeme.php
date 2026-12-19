<?php
// Kartla ödeme (PayTR). Kart bilgisi bu siteye hiç uğramaz: tek seferlik ödemeler PayTR'nin güvenli
// iFrame sayfasında, aylık üyeliğin ilk ödemesi Direkt API formuyla doğrudan PayTR'ye gönderilir (kart PayTR'de saklanır),
// sonraki aylar sunucudan "kayıtlı karttan tekrarlayan ödeme" ile çekilir.
//
// Ayarlar (app/ayarlar.env):
//   PAYTR_MERCHANT_ID, PAYTR_MERCHANT_KEY, PAYTR_MERCHANT_SALT   PayTR Mağaza Paneli > Destek & Kurulum > Entegrasyon Bilgileri
//   PAYTR_TEST_MODE=1    canlı mağazada deneme ödemesi (gerçek para çekilmez)
//   ODEME_KAPALI=1       ödemeyi tamamen kapatır (randevular eskisi gibi WhatsApp talebiyle alınır)
//   ODEME_TAKSIT=1       tek seferlik ödemelerde taksit seçeneklerini gösterir (vade farkı PayTR panelindeki ayara göre)
//   UYELIK_OTOMATIK=1    aylık üyelikte kart saklama + otomatik yenileme (PayTR'den Direkt API, Kart Saklama ve Non3D izni gerekir)
// PayTR Mağaza Paneli > Bildirim URL: https://www.aynurtumen.com.tr/odeme/bildirim
final class Odeme {
  const API_TOKEN = 'https://www.paytr.com/odeme/api/get-token';
  const API_ODEME = 'https://www.paytr.com/odeme';
  const API_IADE = 'https://www.paytr.com/odeme/iade';
  const API_KARTLAR = 'https://www.paytr.com/odeme/capi/list';

  static function anahtarVar(): bool { return env('PAYTR_MERCHANT_ID') !== '' && env('PAYTR_MERCHANT_KEY') !== '' && env('PAYTR_MERCHANT_SALT') !== ''; }
  // Satıcı bilgileri (sözleşmeler için) eksikse ödeme açılmaz
  // Satıcı bireysel (GVK mük. 20/B istisna belgeli, vergi levhasız) ya da şirket olabilir; şirkette vergi dairesi/no zorunlu.
  static function saticiTamam(): bool { $s = self::satici(); return $s['unvan'] !== '' && $s['adres'] !== '' && ($s['tip'] !== 'sirket' || ($s['vergiNo'] !== '' && $s['vergiDairesi'] !== '')); }
  static function on(): bool { return self::anahtarVar() && self::saticiTamam() && env('ODEME_KAPALI') !== '1'; }

  /* ---------- Hangi satışlar kartla alınır, yıllık sınır ---------- */
  // settings.json "odeme": {"kartlaSekiller": ["online"], "yillikEsik": 4500000}
  // 20/B istisnası yalnız internet üzerinden verilen hizmetleri kapsar: yüz yüze seans ve fiziksel etkinlik kartla alınmaz (WhatsApp'la yürür).
  static function ayar(): array {
    $o = (array)(settings()['odeme'] ?? []);
    return ['kartlaSekiller' => array_values((array)($o['kartlaSekiller'] ?? ['online'])), 'yillikEsik' => (float)($o['yillikEsik'] ?? 4500000)];
  }
  static function yilToplam(?string $yil = null): float {
    $yil ??= date('Y'); $t = 0;
    foreach (Store::read('siparisler', []) as $x) {
      if (!in_array($x['durum'], ['odendi', 'iade'], true) || (($x['bildirim']['test_mode'] ?? '0') === '1')) continue;
      if (date('Y', strtotime($x['paidAt'] ?? $x['createdAt'])) !== $yil) continue;
      $t += ($x['tahsil'] ?? $x['kurus']) / 100 - (float)($x['iade']['tutar'] ?? 0);
    }
    return $t;
  }
  static function esikAsildi(): bool { return self::yilToplam() >= self::ayar()['yillikEsik']; }
  // Bu biçimdeki (online / yuzyuze) satış şu an kartla alınabilir mi?
  static function odenebilir(?string $sekil): bool { return self::on() && !self::esikAsildi() && in_array($sekil ?? 'online', self::ayar()['kartlaSekiller'], true); }
  // Yıllık toplam eşiğin %90'ına ve eşiğe gelince ekibe bir kez haber verir.
  static function esikKontrol(): void {
    $esik = self::ayar()['yillikEsik']; $t = self::yilToplam(); $f = DATA_DIR . '/odeme-esik-' . date('Y') . '.txt';
    $durum = $t >= $esik ? 'asildi' : ($t >= $esik * 0.9 ? 'yaklasti' : '');
    if (!$durum || trim((string)@file_get_contents($f)) === $durum) return;
    @file_put_contents($f, $durum);
    $msg = $durum === 'asildi'
      ? 'Bu yıl kartla tahsilat ' . tl($t) . ' oldu ve ' . tl($esik) . ' eşiğine ulaştı. Sitede kartla ödeme yıl sonuna kadar kapatıldı (randevular WhatsApp ile alınır). Şirket mağazası hazırsa geçiş yapılmalı.'
      : 'Bu yıl kartla tahsilat ' . tl($t) . ' oldu; ' . tl($esik) . ' eşiğinin %90’ına geldi (20/B yıllık sınırı yaklaşıyor).';
    self::log('ESIK ' . $durum . ' ' . $t);
    try { Asistan::team('Kartla ödeme yıllık sınırı', 'aynurtumen.com.tr', $msg); } catch (Throwable $e) {}
    try { Mailer::send(env('SPAM_BILDIRIM_EPOSTA') ?: 'cemyurtlak@gmail.com', 'aynurtumen.com.tr: kartla ödeme yıllık sınırı', '<p style="font-family:Arial,sans-serif">' . htmlspecialchars($msg) . '</p>', true); } catch (Throwable $e) {}
  }
  static function test(): string { return env('PAYTR_TEST_MODE') === '1' ? '1' : '0'; }
  static function otomatik(): bool { return self::on() && env('UYELIK_OTOMATIK') === '1'; }
  static function satici(): array {
    $s = (array)(settings()['satici'] ?? []);
    return ['tip' => ($s['tip'] ?? 'bireysel') === 'sirket' ? 'sirket' : 'bireysel', 'unvan' => trim((string)($s['unvan'] ?? '')), 'adres' => trim((string)($s['adres'] ?? '')), 'vergiDairesi' => trim((string)($s['vergiDairesi'] ?? '')),
      'vergiNo' => trim((string)($s['vergiNo'] ?? '')), 'eposta' => trim((string)($s['eposta'] ?? '')), 'telefon' => trim((string)($s['telefon'] ?? (settings()['phoneDisplay'] ?? ''))),
      'mersis' => trim((string)($s['mersis'] ?? '')), 'kep' => trim((string)($s['kep'] ?? ''))];
  }

  private static function mid(): string { return env('PAYTR_MERCHANT_ID'); }
  private static function imza(string $s): string { return base64_encode(hash_hmac('sha256', $s . env('PAYTR_MERCHANT_SALT'), env('PAYTR_MERCHANT_KEY'), true)); }
  private static function nowIso(): string { return gmdate('Y-m-d\TH:i:s\Z'); }
  static function log(string $s): void { @file_put_contents(DATA_DIR . '/odeme-log.txt', date('Y-m-d H:i:s') . " $s\n", FILE_APPEND | LOCK_EX); }

  /* ---------- Sipariş kaydı (data/siparisler.json) ---------- */
  // $o: tur (randevu|uyelik|uyelik-yenileme|kitap), ref, ad, email, tel, adres, urun (ad), tutar (TL, tam sayı ya da ondalık)
  static function olustur(array $o): array {
    $id = 'AT' . gmdate('ymdHis') . strtoupper(rand_hex(3)); // PayTR: en fazla 64 karakter, yalnız harf ve rakam
    $s = [
      'id' => $id, 'key' => rand_hex(12), 'tur' => $o['tur'], 'ref' => (string)($o['ref'] ?? ''),
      'ad' => mb_substr(trim((string)$o['ad']), 0, 60), 'email' => mb_substr(trim((string)$o['email']), 0, 100),
      'tel' => mb_substr(preg_replace('/[^\d+]/', '', (string)$o['tel']), 0, 20), 'adres' => mb_substr(trim((string)($o['adres'] ?? '')), 0, 400) ?: 'Türkiye',
      'urun' => (string)$o['urun'], 'kurus' => (int)round((float)$o['tutar'] * 100), 'lang' => (string)($o['lang'] ?? 'tr'),
      'durum' => 'bekliyor', 'api' => (string)($o['api'] ?? 'iframe'), 'createdAt' => self::nowIso(),
      'onay' => $o['onay'] ?? null, // sözleşme onayı: zaman, IP, sözleşme sürümü
    ];
    Store::update('siparisler', [], function ($l) use ($s) { $l[] = $s; return $l; });
    return $s;
  }
  static function bul(string $id, ?string $key = null): ?array {
    foreach (Store::read('siparisler', []) as $s) if ($s['id'] === $id) return ($key !== null && !hash_equals($s['key'], $key)) ? null : $s;
    return null;
  }
  private static function guncelle(string $id, callable $fn): ?array {
    $out = null;
    Store::update('siparisler', [], function ($l) use ($id, $fn, &$out) {
      foreach ($l as &$s) if ($s['id'] === $id) { $s = $fn($s); $out = $s; }
      return $l;
    });
    return $out;
  }
  private static function sepet(array $s): array { return [[$s['urun'], number_format($s['kurus'] / 100, 2, '.', ''), 1]]; }

  /* ---------- 1) Tek seferlik ödeme: iFrame ---------- */
  static function iframeToken(array $s, string $ip): array {
    $base = rtrim(env('SITE_URL') ?: I18n::$base, '/');
    $sepet = base64_encode(json_encode(self::sepet($s), JSON_UNESCAPED_UNICODE));
    $f = ['merchant_id' => self::mid(), 'user_ip' => $ip, 'merchant_oid' => $s['id'], 'email' => $s['email'], 'payment_amount' => (string)$s['kurus'],
      'user_basket' => $sepet, 'no_installment' => env('ODEME_TAKSIT') === '1' ? '0' : '1', 'max_installment' => '0', 'currency' => 'TL', 'test_mode' => self::test()];
    $f['paytr_token'] = self::imza($f['merchant_id'] . $f['user_ip'] . $f['merchant_oid'] . $f['email'] . $f['payment_amount'] . $f['user_basket'] . $f['no_installment'] . $f['max_installment'] . $f['currency'] . $f['test_mode']);
    $f += ['user_name' => $s['ad'], 'user_address' => $s['adres'], 'user_phone' => $s['tel'], 'debug_on' => self::test(), 'timeout_limit' => '30',
      'lang' => $s['lang'] === 'tr' ? 'tr' : 'en',
      'merchant_ok_url' => $base . "/odeme/sonuc/{$s['id']}?k={$s['key']}", 'merchant_fail_url' => $base . "/odeme/sonuc/{$s['id']}?k={$s['key']}&h=1"];
    [$code, $res, $err] = self::post(self::API_TOKEN, $f);
    $j = json_decode((string)$res, true);
    if (($j['status'] ?? '') === 'success' && !empty($j['token'])) return ['token' => $j['token']];
    self::log("TOKEN HATA {$s['id']} http=$code " . ($j['reason'] ?? $err ?: substr((string)$res, 0, 200)));
    return ['hata' => (string)($j['reason'] ?? 'Ödeme sayfası açılamadı')];
  }

  /* ---------- 2) Üyeliğin ilk ödemesi: Direkt API formu (kart saklanır) ---------- */
  // Form alanları; kart bilgileri tarayıcıdan doğrudan PayTR'ye gider (bu siteye gelmez)
  static function direktForm(array $s, string $ip, ?string $utoken = null): array {
    $base = rtrim(env('SITE_URL') ?: I18n::$base, '/');
    $tutar = number_format($s['kurus'] / 100, 2, '.', '');
    $f = ['merchant_id' => self::mid(), 'user_ip' => $ip, 'merchant_oid' => $s['id'], 'email' => $s['email'], 'payment_type' => 'card', 'payment_amount' => $tutar,
      'currency' => 'TL', 'test_mode' => self::test(), 'non_3d' => '0', 'installment_count' => '0'];
    $f['paytr_token'] = self::imza($f['merchant_id'] . $f['user_ip'] . $f['merchant_oid'] . $f['email'] . $f['payment_amount'] . $f['payment_type'] . $f['installment_count'] . $f['currency'] . $f['test_mode'] . $f['non_3d']);
    $f += ['user_name' => $s['ad'], 'user_address' => $s['adres'], 'user_phone' => $s['tel'], 'client_lang' => $s['lang'] === 'tr' ? 'tr' : 'en',
      'user_basket' => json_encode(self::sepet($s), JSON_UNESCAPED_UNICODE), 'debug_on' => self::test(), 'store_card' => '1',
      'merchant_ok_url' => $base . "/odeme/sonuc/{$s['id']}?k={$s['key']}", 'merchant_fail_url' => $base . "/odeme/sonuc/{$s['id']}?k={$s['key']}&h=1"];
    if ($utoken) $f['utoken'] = $utoken;
    return $f;
  }

  /* ---------- 3) Sonraki aylar: kayıtlı karttan tekrarlayan ödeme (sunucudan) ---------- */
  static function tekrarla(array $s, string $utoken, string $ctoken): array {
    $tutar = number_format($s['kurus'] / 100, 2, '.', '');
    $ip = env('SUNUCU_IP') ?: (gethostbyname((string)parse_url(env('SITE_URL') ?: 'https://www.aynurtumen.com.tr', PHP_URL_HOST)) ?: '127.0.0.1');
    $f = ['merchant_id' => self::mid(), 'user_ip' => $ip, 'merchant_oid' => $s['id'], 'email' => $s['email'], 'payment_type' => 'card', 'payment_amount' => $tutar,
      'currency' => 'TL', 'test_mode' => self::test(), 'non_3d' => '1', 'installment_count' => '0'];
    $f['paytr_token'] = self::imza($f['merchant_id'] . $f['user_ip'] . $f['merchant_oid'] . $f['email'] . $f['payment_amount'] . $f['payment_type'] . $f['installment_count'] . $f['currency'] . $f['test_mode'] . $f['non_3d']);
    $base = rtrim(env('SITE_URL') ?: 'https://www.aynurtumen.com.tr', '/');
    $f += ['user_name' => $s['ad'], 'user_address' => $s['adres'], 'user_phone' => $s['tel'], 'user_basket' => json_encode(self::sepet($s), JSON_UNESCAPED_UNICODE),
      'utoken' => $utoken, 'ctoken' => $ctoken, 'recurring_payment' => '1', 'debug_on' => '0',
      'merchant_ok_url' => $base . '/hesap', 'merchant_fail_url' => $base . '/hesap'];
    [$code, $res, $err] = self::post(self::API_ODEME, $f);
    $j = json_decode((string)$res, true) ?: [];
    self::log("TEKRAR {$s['id']} http=$code durum=" . ($j['status'] ?? '?') . ' ' . ($j['msg'] ?? $err));
    return $j ?: ['status' => 'failed', 'msg' => $err ?: 'Yanıt alınamadı', 'try_again' => true];
  }

  // Kullanıcının PayTR'de kayıtlı kartları (ctoken, son 4 hane)
  static function kartlar(string $utoken): array {
    [, $res] = self::post(self::API_KARTLAR, ['merchant_id' => self::mid(), 'utoken' => $utoken, 'paytr_token' => self::imza($utoken)]);
    $j = json_decode((string)$res, true);
    return is_array($j) && array_is_list($j) ? $j : [];
  }

  /* ---------- PayTR bildirimi (Bildirim URL) ---------- */
  // Yalnız ilk bildirim işlenir; tekrar gelenlere de "OK" dönülür.
  static function bildirim(array $p): bool {
    $oid = (string)($p['merchant_oid'] ?? '');
    $hash = base64_encode(hash_hmac('sha256', $oid . env('PAYTR_MERCHANT_SALT') . ($p['status'] ?? '') . ($p['total_amount'] ?? ''), env('PAYTR_MERCHANT_KEY'), true));
    if ($oid === '' || !hash_equals($hash, (string)($p['hash'] ?? ''))) { self::log("BILDIRIM imza hatalı oid=$oid"); return false; }
    $kayit = array_diff_key($p, ['hash' => 1]);
    $ilk = false;
    $s = self::guncelle($oid, function ($s) use ($p, $kayit, &$ilk) {
      if ($s['durum'] !== 'bekliyor') return $s;
      $ilk = true;
      $s['durum'] = ($p['status'] ?? '') === 'success' ? 'odendi' : 'basarisiz';
      $s['bildirim'] = $kayit;
      $s[$s['durum'] === 'odendi' ? 'paidAt' : 'failedAt'] = gmdate('Y-m-d\TH:i:s\Z');
      if ($s['durum'] === 'odendi') $s['tahsil'] = (int)($p['total_amount'] ?? $s['kurus']);
      return $s;
    });
    if (!$s) { self::log("BILDIRIM bilinmeyen sipariş $oid"); return true; }
    if (!$ilk) return true;
    self::log("BILDIRIM $oid {$s['durum']} " . ($p['failed_reason_msg'] ?? ''));
    try { self::isle($s, $p); } catch (Throwable $e) { self::log("ISLE HATA $oid " . $e->getMessage()); }
    return true;
  }

  // Ödeme sonucunu ilgili kayda uygular
  private static function isle(array $s, array $p): void {
    $ok = $s['durum'] === 'odendi';
    $odeme = ['provider' => 'paytr', 'siparis' => $s['id'], 'tutar' => ($s['tahsil'] ?? $s['kurus']) / 100, 'at' => $s['paidAt'] ?? null, 'test' => ($p['test_mode'] ?? '0') === '1'];
    if ($s['tur'] === 'randevu') {
      if ($ok) {
        $b = Booking::confirm($s['ref'], $odeme);
        if (form_wa_on()) Asistan::team('💳 Ödemeli kayıt', $b['name'] . ' · ' . $b['phone'], 'Çalışma: ' . $b['itemName'] . "\nZaman: " . Booking::fmtDate($b['start']) . "\nTutar: " . tl($odeme['tutar']) . "\nSipariş: " . $s['id'] . ($odeme['test'] ? "\n(TEST ödemesi)" : ''), 'Randevu otomatik onaylandı.');
      } else {
        Store::update('bookings', [], fn($l) => array_map(fn($b) => $b['id'] === $s['ref'] && $b['status'] === 'pending' ? array_merge($b, ['status' => 'cancelled', 'cancelledAt' => gmdate('Y-m-d\TH:i:s.v\Z'), 'cancelReason' => 'ödeme başarısız']) : $b, $l));
      }
    } elseif ($s['tur'] === 'uyelik' || $s['tur'] === 'uyelik-yenileme') {
      Uye::odemeSonucu($s, $p);
    }
    if ($ok) self::esikKontrol();
  }

  /* ---------- İade (yönetim panelinden) ---------- */
  static function iade(string $id, ?float $tutar = null): array {
    $s = self::bul($id);
    if (!$s || $s['durum'] !== 'odendi') return ['ok' => false, 'msg' => 'Ödenmiş sipariş bulunamadı'];
    $miktar = number_format($tutar ?? $s['kurus'] / 100, 2, '.', '');
    [$code, $res, $err] = self::post(self::API_IADE, ['merchant_id' => self::mid(), 'merchant_oid' => $id, 'return_amount' => $miktar,
      'paytr_token' => self::imza(self::mid() . $id . $miktar)]);
    $j = json_decode((string)$res, true) ?: [];
    self::log("IADE $id $miktar http=$code " . js_json($j));
    if (($j['status'] ?? '') !== 'success') return ['ok' => false, 'msg' => (string)($j['err_msg'] ?? $j['reason'] ?? $err ?: 'İade yapılamadı')];
    self::guncelle($id, fn($x) => array_merge($x, ['durum' => 'iade', 'iade' => ['tutar' => (float)$miktar, 'at' => gmdate('Y-m-d\TH:i:s\Z')]]));
    return ['ok' => true];
  }

  private static function post(string $url, array $f): array {
    $ch = curl_init($url);
    curl_setopt_array($ch, [CURLOPT_POST => true, CURLOPT_POSTFIELDS => http_build_query($f), CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 25, CURLOPT_CONNECTTIMEOUT => 8, CURLOPT_FRESH_CONNECT => true]);
    $res = curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_RESPONSE_CODE); $err = curl_error($ch); curl_close($ch);
    return [$code, $res === false ? '' : $res, $err];
  }
}
