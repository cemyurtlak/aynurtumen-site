<?php
// Ücretli üyelik: hesap (e-posta + şifre), aylık üyelik, üye alanı (eğitim videoları, dijital kitaplar).
// Kayıtlar data/uyeler.json'da tutulur (sunucuya güncellemeyle yazılmaz, GitHub'a gitmez).
// Aynı hesap aynı anda tek cihazda açık kalır: yeni girişte eski oturum kapanır (hesap paylaşımına karşı).
final class Uye {
  const DENEME_SAYISI = 3;          // otomatik yenileme kaç gün üst üste denensin
  const HATIRLAT_GUN = 3;           // otomatik olmayan üyelikte bitişten kaç gün önce hatırlatılsın

  static function ayar(): array {
    $u = (array)(settings()['uyelik'] ?? []);
    return ['ucret' => (float)($u['ucret'] ?? 10000), 'gun' => (int)($u['gun'] ?? 30), 'ad' => (string)($u['ad'] ?? 'Aylık üyelik'), 'acik' => !empty($u['acik'])];
  }
  // Üyelik satışı: ödeme açık ve settings.json > uyelik.acik true ise
  static function satista(): bool { return Odeme::odenebilir('online', 'uyelik') && self::ayar()['acik']; }

  private static function nowIso(): string { return gmdate('Y-m-d\TH:i:s\Z'); }
  static function hepsi(): array { return Store::read('uyeler', []); }
  static function bul(string $id): ?array { foreach (self::hepsi() as $u) if ($u['id'] === $id) return $u; return null; }
  static function epostaIle(string $e): ?array { $e = mb_strtolower(trim($e)); foreach (self::hepsi() as $u) if ($u['email'] === $e) return $u; return null; }
  static function guncelle(string $id, callable $fn): ?array {
    $out = null;
    Store::update('uyeler', [], function ($l) use ($id, $fn, &$out) { foreach ($l as &$u) if ($u['id'] === $id) { $u = $fn($u); $out = $u; } return $l; });
    return $out;
  }

  /* ---------- Oturum ---------- */
  private static function oturumBaslat(): void {
    if (session_status() === PHP_SESSION_ACTIVE) return;
    session_name('at_uye');
    session_set_cookie_params(['lifetime' => 30 * 86400, 'path' => '/', 'httponly' => true, 'samesite' => 'Lax', 'secure' => (bool)($GLOBALS['https'] ?? false)]);
    session_start();
  }
  // Giriş yapmış üye (oturum anahtarı hesabın son oturumuyla eşleşmiyorsa başka cihazdan girilmiş demektir)
  static function aktif(): ?array {
    if (!isset($_COOKIE['at_uye']) && session_status() !== PHP_SESSION_ACTIVE) return null;
    self::oturumBaslat();
    $id = (string)($_SESSION['uye'] ?? ''); $tok = (string)($_SESSION['tok'] ?? '');
    if ($id === '' || $tok === '') return null;
    $u = self::bul($id);
    if (!$u || !hash_equals((string)($u['oturum'] ?? ''), hash('sha256', $tok))) { $_SESSION = []; return null; }
    return $u;
  }
  static function girisYap(array $u): void {
    self::oturumBaslat(); session_regenerate_id(true);
    $tok = rand_hex(16);
    $_SESSION['uye'] = $u['id']; $_SESSION['tok'] = $tok;
    self::guncelle($u['id'], fn($x) => array_merge($x, ['oturum' => hash('sha256', $tok), 'sonGiris' => self::nowIso()]));
  }
  static function cikis(): void { self::oturumBaslat(); $_SESSION = []; session_destroy(); }

  /* ---------- Kayıt ve giriş ---------- */
  static function kaydol(array $in): array {
    $e = [];
    $ad = trim((string)($in['ad'] ?? '')); $email = mb_strtolower(trim((string)($in['email'] ?? ''))); $tel = preg_replace('/[^\d+]/', '', (string)($in['tel'] ?? '')); $sifre = (string)($in['sifre'] ?? '');
    if (mb_strlen($ad) < 3) $e[] = 'Ad ve soyadınızı yazın.';
    if (!preg_match('/^[^\s@]+@[^\s@]+\.[^\s@]+$/u', $email)) $e[] = 'Geçerli bir e-posta adresi yazın.';
    if (strlen(preg_replace('/\D/', '', $tel)) < 10) $e[] = 'Telefon numaranızı 05xx xxx xx xx biçiminde yazın.';
    if (mb_strlen($sifre) < 8) $e[] = 'Şifre en az 8 karakter olmalı.';
    if (empty($in['kvkk'])) $e[] = 'Devam etmek için KVKK aydınlatma metnini onaylayın.';
    if (!$e && self::epostaIle($email)) $e[] = 'Bu e-posta ile zaten bir hesap var. Giriş yapın.';
    if ($e) return ['hata' => $e];
    $u = ['id' => rand_hex(6), 'email' => $email, 'ad' => $ad, 'tel' => $tel, 'sifre' => password_hash($sifre, PASSWORD_DEFAULT), 'createdAt' => self::nowIso(),
      'kvkk' => self::nowIso(), 'izin' => !empty($in['izin']), 'abonelik' => null, 'kitaplar' => []];
    Store::update('uyeler', [], function ($l) use ($u) { $l[] = $u; return $l; });
    return ['uye' => $u];
  }
  // Giriş: e-posta ya da (tanıtım hesapları gibi) kullanıcı adı ("kadi" alanı) ile
  static function dogrula(string $email, string $sifre): ?array {
    $u = self::epostaIle($email);
    if (!$u) { $k = mb_strtolower(trim($email)); foreach (self::hepsi() as $x) if ($k !== '' && mb_strtolower((string)($x['kadi'] ?? '')) === $k) { $u = $x; break; } }
    return $u && password_verify($sifre, $u['sifre']) ? $u : null;
  }
  // Şifre yenileme bağlantısı (e-posta açıksa e-postayla gider; değilse yönetim panelinden kopyalanıp WhatsApp'tan iletilir)
  static function yenilemeLinki(string $id): ?string {
    $tok = rand_hex(16);
    $u = self::guncelle($id, fn($x) => array_merge($x, ['yenile' => ['h' => hash('sha256', $tok), 'son' => time() + 2 * 86400]]));
    return $u ? rtrim(env('SITE_URL') ?: I18n::$base, '/') . "/uye/sifre?u={$u['id']}&t=$tok" : null;
  }
  static function yenilemeGecerli(string $id, string $tok): ?array {
    $u = self::bul($id);
    if (!$u || empty($u['yenile']) || $u['yenile']['son'] < time() || !hash_equals($u['yenile']['h'], hash('sha256', $tok))) return null;
    return $u;
  }
  static function sifreDegistir(string $id, string $sifre): void {
    self::guncelle($id, fn($x) => array_merge(array_diff_key($x, ['yenile' => 1]), ['sifre' => password_hash($sifre, PASSWORD_DEFAULT), 'oturum' => '']));
  }

  /* ---------- Üyelik durumu ---------- */
  static function erisim(?array $u): bool { return $u && !empty($u['abonelik']['bitis']) && strtotime($u['abonelik']['bitis']) > time(); }
  static function bitis(?array $u): ?int { return !empty($u['abonelik']['bitis']) ? strtotime($u['abonelik']['bitis']) : null; }

  // Üyelik ödemesi için sipariş
  static function siparis(array $u, string $onayIp, string $lang): array {
    $a = self::ayar();
    return Odeme::olustur(['tur' => 'uyelik', 'ref' => $u['id'], 'ad' => $u['ad'], 'email' => $u['email'], 'tel' => $u['tel'], 'urun' => $a['ad'] . ' (' . $a['gun'] . ' gün)',
      'tutar' => $a['ucret'], 'lang' => $lang, 'api' => Odeme::otomatik() ? 'direkt' : 'iframe', 'shopierUrun' => 'uyelik',
      'onay' => ['at' => self::nowIso(), 'ip' => $onayIp, 'surum' => SOZLESME_SURUM, 'otomatik' => Odeme::otomatik()]]);
  }

  // PayTR bildirimi geldiğinde (Odeme::bildirim çağırır)
  static function odemeSonucu(array $s, array $p): void {
    $u = self::bul($s['ref']);
    if (!$u) return;
    $a = self::ayar();
    if ($s['durum'] === 'odendi') {
      $utoken = (string)($p['utoken'] ?? ($u['abonelik']['utoken'] ?? ''));
      $ctoken = (string)($p['ctoken'] ?? ($u['abonelik']['ctoken'] ?? ''));
      $kart = $u['abonelik']['kart'] ?? '';
      if ($utoken !== '' && Odeme::otomatik() && $s['tur'] === 'uyelik') { // ilk ödemede saklanan kartın ctoken'ı
        foreach (Odeme::kartlar($utoken) as $k) { $ctoken = (string)($k['ctoken'] ?? $ctoken); $kart = isset($k['last_4']) ? '•••• ' . $k['last_4'] : $kart; }
      }
      $u = self::guncelle($u['id'], function ($x) use ($s, $a, $utoken, $ctoken, $kart) {
        $taban = max(time(), self::bitis($x) ?? 0); // erken yenilemede kalan gün kaybolmaz
        $x['abonelik'] = array_merge((array)($x['abonelik'] ?? []), [
          'durum' => 'aktif', 'bitis' => gmdate('Y-m-d\TH:i:s\Z', $taban + $a['gun'] * 86400), 'otomatik' => $s['api'] === 'direkt' || ($x['abonelik']['otomatik'] ?? false),
          'utoken' => $utoken, 'ctoken' => $ctoken, 'kart' => $kart, 'deneme' => 0, 'sonOdeme' => $s['id'], 'hatirlatildi' => null]);
        if (!$x['abonelik']['ctoken']) $x['abonelik']['otomatik'] = false; // kart saklanamadıysa otomatik yenileme yapılamaz
        return $x;
      });
      $ad = $u['ad'];
      if (form_wa_on()) Asistan::team($s['tur'] === 'uyelik' ? '⭐ Yeni üyelik' : '🔁 Üyelik yenilendi', $ad . ' · ' . $u['tel'], 'Tutar: ' . tl(($s['tahsil'] ?? $s['kurus']) / 100) . "\nBitiş: " . date('d.m.Y', self::bitis($u)) . "\nSipariş: " . $s['id']);
      Mailer::send($u['email'], 'Üyeliğiniz aktif', '<p>Merhaba ' . esc($ad) . ',</p><p>Ödemeniz alındı; üyeliğiniz <b>' . date('d.m.Y', self::bitis($u)) . '</b> tarihine kadar aktif.</p><p><a href="' . rtrim(env('SITE_URL') ?: I18n::$base, '/') . '/uye">Üye alanına git</a></p><p>Aynur Tümen</p>');
    } elseif ($s['tur'] === 'uyelik-yenileme') {
      self::guncelle($u['id'], function ($x) { $x['abonelik']['deneme'] = (int)($x['abonelik']['deneme'] ?? 0) + 1; $x['abonelik']['sonDeneme'] = time(); return $x; });
    }
  }

  // Otomatik yenilemeyi durdur (üyelik dönem sonuna kadar sürer) / yeniden başlat
  static function otomatikAyarla(string $id, bool $acik): void {
    self::guncelle($id, function ($x) use ($acik) {
      if (!$x['abonelik']) return $x;
      $x['abonelik']['otomatik'] = $acik && !empty($x['abonelik']['ctoken']);
      $x['abonelik']['durum'] = $x['abonelik']['otomatik'] ? 'aktif' : 'iptal';
      if (!$acik) $x['abonelik']['iptalAt'] = gmdate('Y-m-d\TH:i:s\Z');
      return $x;
    });
  }

  /* ---------- Zamanlanmış iş: yenileme ve hatırlatma (cron ya da ziyaretçi geldikçe, saatte bir) ---------- */
  static function tick(bool $force = false): void {
    $f = DATA_DIR . '/uyelik-tick.txt';
    if (!$force && is_file($f) && time() - (int)file_get_contents($f) < 3600) return;
    @file_put_contents($f, (string)time());
    if (!Odeme::on()) return;
    $a = self::ayar();
    foreach (self::hepsi() as $u) {
      $ab = $u['abonelik'] ?? null;
      if (!$ab || empty($ab['bitis'])) continue;
      $kalan = strtotime($ab['bitis']) - time();
      // Otomatik yenileme: bitişe 1 günden az kala, günde bir deneme, en fazla 3 gün
      if (!empty($ab['otomatik']) && Odeme::otomatik() && !Odeme::esikAsildi() && $kalan < 86400 && (int)($ab['deneme'] ?? 0) < self::DENEME_SAYISI && time() - (int)($ab['sonDeneme'] ?? 0) > 20 * 3600) {
        self::guncelle($u['id'], function ($x) { $x['abonelik']['sonDeneme'] = time(); return $x; });
        $s = Odeme::olustur(['tur' => 'uyelik-yenileme', 'ref' => $u['id'], 'ad' => $u['ad'], 'email' => $u['email'], 'tel' => $u['tel'], 'urun' => $a['ad'] . ' (' . $a['gun'] . ' gün)', 'tutar' => $a['ucret'], 'api' => 'tekrar']);
        $r = Odeme::tekrarla($s, (string)$ab['utoken'], (string)$ab['ctoken']);
        if (($r['status'] ?? '') === 'failed') {
          $u2 = self::guncelle($u['id'], function ($x) { $x['abonelik']['deneme'] = (int)($x['abonelik']['deneme'] ?? 0) + 1; return $x; });
          if ((int)$u2['abonelik']['deneme'] >= self::DENEME_SAYISI) {
            self::guncelle($u['id'], function ($x) { $x['abonelik']['otomatik'] = false; $x['abonelik']['durum'] = 'odeme-alinamadi'; return $x; });
            if (form_wa_on()) Asistan::team('⚠️ Üyelik yenilenemedi', $u['ad'] . ' · ' . $u['tel'], 'Kayıtlı karttan ' . self::DENEME_SAYISI . ' kez çekim denendi, alınamadı: ' . ($r['msg'] ?? '') . "\nKişiye ulaşıp yeni kartla /uyelik sayfasından ödeme yapmasını isteyin.");
            Mailer::send($u['email'], 'Üyeliğiniz yenilenemedi', '<p>Merhaba ' . esc($u['ad']) . ',</p><p>Kayıtlı kartınızdan aylık üyelik ücreti alınamadı. Üyeliğinizi sürdürmek için <a href="' . rtrim(env('SITE_URL') ?: I18n::$base, '/') . '/uyelik">buradan</a> yeniden ödeme yapabilirsiniz.</p><p>Aynur Tümen</p>');
          }
        }
        continue;
      }
      // Otomatik değilse: bitişe 3 gün kala bir kez hatırlat
      if (empty($ab['otomatik']) && $kalan > 0 && $kalan < self::HATIRLAT_GUN * 86400 && empty($ab['hatirlatildi'])) {
        self::guncelle($u['id'], function ($x) { $x['abonelik']['hatirlatildi'] = time(); return $x; });
        Mailer::send($u['email'], 'Üyeliğiniz yakında bitiyor', '<p>Merhaba ' . esc($u['ad']) . ',</p><p>Üyeliğiniz <b>' . date('d.m.Y', strtotime($ab['bitis'])) . '</b> tarihinde bitiyor. Devam etmek için <a href="' . rtrim(env('SITE_URL') ?: I18n::$base, '/') . '/uyelik">buradan</a> yenileyebilirsiniz.</p><p>Aynur Tümen</p>');
        if (form_wa_on()) Asistan::team('⏳ Üyelik bitiyor', $u['ad'] . ' · ' . $u['tel'], 'Bitiş: ' . date('d.m.Y', strtotime($ab['bitis'])) . "\nOtomatik yenileme kapalı; kişiye hatırlatabilirsiniz.");
      }
    }
  }

  /* ---------- Üye alanı içeriği (kodla yönetilir: app/icerik/*.json) ---------- */
  static function icerik(string $ad): array {
    $f = APP_DIR . "/icerik/$ad.json";
    $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return is_array($j) ? array_values(array_filter($j['liste'] ?? [], 'is_array')) : [];
  }
}
