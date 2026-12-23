<?php
// Üye alanındaki dijital kitaplar (Aşama 30): sayfa çevirmeli, indirilemez okuyucu.
// - Kitap sayfaları yalnız sunucuda durur: app/data/kitaplar/<id>/s001.webp … (GitHub'a gitmez, güncellemeyle silinmez).
// - Sayfalar yönetim panelinden PDF seçilerek yüklenir: PDF tarayıcıda sayfa görsellerine çevrilir, sunucuya görsel olarak gider.
// - Okuyucuya her sayfa, oturuma bağlı günlük anahtarla karıştırılmış (XOR) olarak gider; tarayıcı çözüp tuvale (canvas) çizer.
//   Ağ sekmesinden kaydedilen dosya görsel olarak açılmaz; sayfanın üstüne okuyucunun adı ve e-postası filigran olarak basılır.
// - Hız sınırı: dakikada KITAP_DAKIKA_SAYFA, günde KITAP_GUN_SAYFA sayfadan fazlası verilmez (toplu kopyalamaya karşı).
// - Kaldığı yer: her okuyucu için son sayfa app/data/kitap-ilerleme.json'da tutulur.
final class Kitap {
  const DAKIKA = 90;   // bir okuyucuya dakikada en çok bu kadar sayfa
  const GUN = 1500;    // günde en çok bu kadar sayfa
  const EN_BUYUK = 3 * 1024 * 1024; // yüklenen tek sayfa görseli en çok 3 MB

  static function kok(): string { return DATA_DIR . '/kitaplar'; }
  static function gecerliId(string $id): bool { return (bool)preg_match('/^[a-z0-9][a-z0-9-]{1,48}$/', $id); }
  static function dizin(string $id): string { return self::kok() . '/' . $id; }

  /* ---------- Kitap bilgileri ---------- */
  static function meta(string $id): ?array {
    if (!self::gecerliId($id)) return null;
    $f = self::dizin($id) . '/meta.json';
    $j = is_file($f) ? json_decode((string)file_get_contents($f), true) : null;
    return is_array($j) ? $j : null;
  }
  static function metaYaz(string $id, array $m): array {
    if (!is_dir(self::dizin($id))) @mkdir(self::dizin($id), 0755, true);
    self::koruma();
    $m['id'] = $id;
    file_put_contents(self::dizin($id) . '/meta.json', json_encode($m, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), LOCK_EX);
    return $m;
  }
  // Klasöre doğrudan erişim olmasın (app/ zaten kapalı; yine de ikinci kilit)
  private static function koruma(): void {
    if (!is_dir(self::kok())) @mkdir(self::kok(), 0755, true);
    $h = self::kok() . '/.htaccess';
    if (!is_file($h)) @file_put_contents($h, "Require all denied\nDeny from all\n");
  }

  // Listede görünen kitaplar: app/icerik/kitaplar.json sırası + panelden eklenenler.
  // durum: yayinda (sayfaları yüklü, açık), gizli (yüklü ama üyelere kapalı), yakinda (henüz yüklenmedi)
  static function liste(): array {
    $out = []; $gor = [];
    foreach (Uye::icerik('kitaplar') as $k) {
      $id = (string)($k['id'] ?? '');
      if (!self::gecerliId($id)) continue;
      $out[] = self::birlestir($k, self::meta($id)); $gor[$id] = true;
    }
    foreach (is_dir(self::kok()) ? (glob(self::kok() . '/*/meta.json') ?: []) : [] as $f) {
      $id = basename(dirname($f));
      if (isset($gor[$id])) continue;
      $m = self::meta($id);
      if ($m) $out[] = self::birlestir(['id' => $id, 'baslik' => $m['baslik'] ?? $id], $m);
    }
    return $out;
  }
  private static function birlestir(array $k, ?array $m): array {
    $sayfa = (int)($m['sayfa'] ?? 0);
    $durum = $sayfa > 0 && ($m['durum'] ?? '') !== 'yukleniyor' ? (($m['durum'] ?? 'yayinda') === 'gizli' ? 'gizli' : 'yayinda') : 'yakinda';
    return ['id' => $k['id'], 'baslik' => (string)($m['baslik'] ?? $k['baslik'] ?? $k['id']), 'sayfa' => $sayfa, 'durum' => $durum,
      'en' => (int)($m['en'] ?? 0), 'boy' => (int)($m['boy'] ?? 0), 'yuklendi' => $m['yuklendi'] ?? null];
  }
  static function bul(string $id): ?array { foreach (self::liste() as $k) if ($k['id'] === $id) return $k; return null; }

  /* ---------- Sayfa dosyaları ---------- */
  static function sayfaDosyasi(string $id, int $n): ?string {
    if (!self::gecerliId($id) || $n < 1 || $n > 2000) return null;
    foreach (['webp', 'jpg', 'png'] as $e) { $f = sprintf('%s/s%03d.%s', self::dizin($id), $n, $e); if (is_file($f)) return $f; }
    return null;
  }
  // Panelden gelen sayfa görselini kaydeder (yalnız webp/jpeg/png kabul edilir)
  static function sayfaKaydet(string $id, int $n, string $veri): ?string {
    if (!self::gecerliId($id) || $n < 1 || $n > 2000) return 'Geçersiz kitap ya da sayfa.';
    $len = strlen($veri);
    if ($len < 200 || $len > self::EN_BUYUK) return 'Sayfa görseli boş ya da çok büyük.';
    $ext = str_starts_with($veri, 'RIFF') && substr($veri, 8, 4) === 'WEBP' ? 'webp'
      : (str_starts_with($veri, "\xFF\xD8\xFF") ? 'jpg' : (str_starts_with($veri, "\x89PNG") ? 'png' : null));
    if (!$ext) return 'Görsel biçimi tanınmadı.';
    if (!is_dir(self::dizin($id))) @mkdir(self::dizin($id), 0755, true);
    self::koruma();
    foreach (['webp', 'jpg', 'png'] as $e) @unlink(sprintf('%s/s%03d.%s', self::dizin($id), $n, $e));
    $f = sprintf('%s/s%03d.%s', self::dizin($id), $n, $ext);
    return file_put_contents($f, $veri, LOCK_EX) === $len ? null : 'Sayfa kaydedilemedi.';
  }
  // Yeni PDF yüklenmeden önce eski sayfalar silinir
  static function sayfalariSil(string $id): void {
    if (!self::gecerliId($id)) return;
    foreach (glob(self::dizin($id) . '/s[0-9][0-9][0-9].*') ?: [] as $f) @unlink($f);
  }

  /* ---------- Okuyucu anahtarı ---------- */
  private static function gizli(): string {
    self::koruma();
    $f = self::kok() . '/_anahtar.txt';
    $k = is_file($f) ? trim((string)file_get_contents($f)) : '';
    if (strlen($k) < 32) { $k = bin2hex(random_bytes(32)); file_put_contents($f, $k, LOCK_EX); }
    return $k;
  }
  static function anahtar(string $okur, string $id, ?int $gun = null): string {
    return substr(hash_hmac('sha256', $okur . '|' . $id . '|' . date('Ymd', $gun ?? time()), self::gizli()), 0, 40);
  }
  // Gece yarısını geçen açık okuyucular için dünün anahtarı da kabul edilir
  static function anahtarGecerli(string $okur, string $id, string $tok): bool {
    if ($tok === '') return false;
    return hash_equals(self::anahtar($okur, $id), $tok) || hash_equals(self::anahtar($okur, $id, time() - 86400), $tok);
  }
  // Sayfa baytları anahtar + sayfa no'dan türetilen 32 baytlık diziyle XOR'lanır (tarayıcı aynı diziyle çözer)
  static function karistir(string $veri, string $tok, int $n): string {
    $k = hash('sha256', $tok . '|' . $n, true);
    return $veri ^ str_repeat($k, intdiv(strlen($veri), 32) + 1);
  }

  /* ---------- Hız sınırı ---------- */
  // true: sayfa verilebilir; false: sınır aşıldı
  static function hiz(string $okur): bool {
    if ($okur === 'admin') return true;
    $ok = true; $now = time(); $gun = date('Ymd');
    Store::update('kitap-hiz', [], function ($h) use ($okur, $now, $gun, &$ok) {
      foreach ($h as $k => $v) if (($v['g'] ?? '') !== $gun) unset($h[$k]); // önceki günler silinir
      $v = $h[$okur] ?? ['g' => $gun, 'n' => 0, 'd' => []];
      $v['d'] = array_values(array_filter($v['d'], fn($t) => $t > $now - 60));
      if (count($v['d']) >= self::DAKIKA || $v['n'] >= self::GUN) { $ok = false; $v['asim'] = ($v['asim'] ?? 0) + 1; }
      else { $v['d'][] = $now; $v['n']++; }
      $h[$okur] = $v;
      return $h;
    });
    return $ok;
  }

  /* ---------- Kaldığı yer ---------- */
  static function yer(string $okur, string $id): int { return (int)(Store::read('kitap-ilerleme', [])[$okur][$id]['s'] ?? 1); }
  static function yerYaz(string $okur, string $id, int $s): void {
    Store::update('kitap-ilerleme', [], function ($l) use ($okur, $id, $s) { $l[$okur][$id] = ['s' => $s, 't' => gmdate('Y-m-d\TH:i:s\Z')]; return $l; });
  }
}
