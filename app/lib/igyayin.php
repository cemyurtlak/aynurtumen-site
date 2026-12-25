<?php
// Instagram otomatik paylaşım (@aynurtumen, Aşama 38) — alfalen.com'daki IgYayin'in uyarlaması.
// Fark: içerik bir dosyadan değil, yönetim panelinden gelir. Aynur Hanım / ekip videoyu (ya da fotoğrafları) telefondan
// /admin/instagram sayfasına yükler, açıklamayı ve paylaşım zamanını yazar; zamanı gelince sistem paylaşır.
//  - Takvim: app/data/ig-plan.json (yalnız sunucuda). Dosyalar: /ig-medya/<rastgele kimlik>/ (Instagram'ın indirebilmesi için
//    herkese açık ama tahmin edilemez adres; klasör listesi kapalı). Yayınlandıktan 3 gün sonra dosyalar silinir.
//  - Türler: reels (video), resim (tek fotoğraf), carousel (2–10 fotoğraf), hikaye (video ya da fotoğraf).
//  - Büyük videolar 4 MB'lık parçalar hâlinde yüklenir (PHP yükleme sınırına takılmaz).
//  - Zamanı 20 saatten fazla geçmiş gönderi kendiliğinden paylaşılmaz; ekibe bildirilir, panelden "Şimdi paylaş" ile paylaşılır.
//  - Bildirimler IgOto::uyar ile (Cem, Meryem, Aynur).
final class IgYayin {
  const GEC_KALMA_SAAT = 20;
  const MAKS_MB = 300;
  const TURLER = ['reels' => 'Reels (video)', 'resim' => 'Gönderi (fotoğraf)', 'carousel' => 'Kaydırmalı gönderi (2–10 fotoğraf)', 'hikaye' => 'Hikâye'];

  static function on(): bool { return IgOto::on() && env('IG_YAYIN') !== '0'; }
  static function dir(): string { return PUBLIC_DIR . '/ig-medya'; }
  static function plan(): array { $p = Store::read('ig-plan', []); usort($p, fn($a, $b) => strcmp((string)$a['zaman'], (string)$b['zaman'])); return $p; }
  static function bul(string $id): ?array { foreach (self::plan() as $g) if ($g['id'] === $id) return $g; return null; }
  private static function set(string $id, array $v): void {
    Store::update('ig-plan', [], function ($l) use ($id, $v) { foreach ($l as &$g) if ($g['id'] === $id) $g = $v + $g; return $l; });
  }
  static function site(): string { return rtrim(env('SITE_URL') ?: 'https://www.aynurtumen.com.tr', '/'); }
  static function yol(array $g, string $f): string { return '/ig-medya/' . rawurlencode($g['id']) . '/' . rawurlencode($f); }
  static function url(array $g, string $f): string { return self::site() . self::yol($g, $f); }

  /* ---------- yükleme ---------- */
  // Parçalı yükleme: her parça POST gövdesi olarak gelir. Kimlik tarayıcıda üretilir (yalnız harf/rakam).
  static function parca(string $yid, int $no, string $govde): ?string {
    if (!preg_match('/^[a-z0-9]{16,40}$/', $yid) || $no < 0 || $no > 200) return 'Geçersiz yükleme.';
    $d = DATA_DIR . '/ig-yukleme'; if (!is_dir($d)) @mkdir($d, 0755, true);
    $f = "$d/$yid.part";
    if ($no === 0) @unlink($f);
    elseif (!is_file($f)) return 'Yükleme yarıda kesildi, tekrar deneyin.';
    if ((is_file($f) ? filesize($f) : 0) + strlen($govde) > self::MAKS_MB * 1048576) { @unlink($f); return 'Dosya ' . self::MAKS_MB . ' MB’tan büyük olamaz.'; }
    file_put_contents($f, $govde, FILE_APPEND | LOCK_EX);
    return null;
  }
  // Formdaki dosyalar: [['yid'=>..., 'ad'=>...], ...] ve isteğe bağlı kapak. Gönderiyi takvime ekler.
  static function ekle(array $dosyalar, ?array $kapak, array $p): array {
    $tur = (string)($p['tur'] ?? ''); if (!isset(self::TURLER[$tur])) return ['hata' => 'Paylaşım türünü seçin.'];
    $zaman = strtotime((string)($p['zaman'] ?? '')); if (!$zaman) return ['hata' => 'Paylaşım tarihini ve saatini seçin.'];
    $aciklama = trim((string)($p['aciklama'] ?? ''));
    if (mb_strlen($aciklama) > 2200) return ['hata' => 'Açıklama en fazla 2.200 karakter olabilir.'];
    if (substr_count($aciklama, '#') > 30) return ['hata' => 'Instagram en fazla 30 etiket (#) kabul eder.'];
    $video = '/\.(mp4|mov)$/i'; $foto = '/\.jpe?g$/i';
    $say = count($dosyalar);
    if ($say === 0) return ['hata' => 'Dosya seçin.'];
    foreach ($dosyalar as $x) if (!preg_match('/^[a-z0-9]{16,40}$/', (string)($x['yid'] ?? '')) || !is_file(DATA_DIR . '/ig-yukleme/' . $x['yid'] . '.part')) return ['hata' => 'Dosya yüklenemedi, tekrar deneyin.'];
    $hepsi = fn($re) => count(array_filter($dosyalar, fn($x) => preg_match($re, (string)$x['ad']))) === $say;
    if ($tur === 'reels' && !($say === 1 && $hepsi($video))) return ['hata' => 'Reels için tek bir video (MP4 ya da MOV) seçin.'];
    if ($tur === 'resim' && !($say === 1 && $hepsi($foto))) return ['hata' => 'Tek fotoğraf (JPG) seçin; PNG’yi Instagram kabul etmez. Birden çok fotoğraf için “Kaydırmalı gönderi”yi seçin.'];
    if ($tur === 'carousel' && !($say >= 2 && $say <= 10 && $hepsi($foto))) return ['hata' => 'Kaydırmalı gönderi için 2–10 fotoğraf (JPG) seçin.'];
    if ($tur === 'hikaye' && !($say === 1 && ($hepsi($video) || $hepsi($foto)))) return ['hata' => 'Hikâye için tek video ya da tek fotoğraf seçin.'];
    $id = date('Ymd', $zaman) . '-' . bin2hex(random_bytes(8));
    $hedef = self::dir() . "/$id"; @mkdir($hedef, 0755, true);
    $medya = [];
    foreach (array_values($dosyalar) as $i => $x) {
      $uz = strtolower(pathinfo((string)$x['ad'], PATHINFO_EXTENSION)); if ($uz === 'jpeg') $uz = 'jpg';
      $ad = ($i + 1) . ".$uz";
      rename(DATA_DIR . '/ig-yukleme/' . $x['yid'] . '.part', "$hedef/$ad"); $medya[] = $ad;
    }
    $kap = '';
    if ($kapak && ($kapak['error'] ?? 1) === UPLOAD_ERR_OK && preg_match('/\.jpe?g$/i', (string)$kapak['name']) && in_array($tur, ['reels'], true)) {
      if (move_uploaded_file((string)$kapak['tmp_name'], "$hedef/kapak.jpg")) $kap = 'kapak.jpg';
    }
    $g = ['id' => $id, 'zaman' => date('c', $zaman), 'tur' => $tur, 'aciklama' => $aciklama, 'medya' => $medya, 'kapak' => $kap,
      'feed' => $tur === 'reels' ? empty($p['sadece_reels']) : true, 'durum' => 'bekliyor', 'ekleyen' => 'panel', 'eklendi' => time()];
    Store::update('ig-plan', [], function ($l) use ($g) { $l[] = $g; return $l; });
    return ['ok' => true, 'id' => $id];
  }
  static function guncelle(string $id, array $p): ?string {
    $g = self::bul($id); if (!$g) return 'Gönderi bulunamadı.';
    if (in_array($g['durum'], ['yayinda', 'konteyner'], true)) return 'Paylaşılan gönderi değiştirilemez.';
    $zaman = strtotime((string)($p['zaman'] ?? '')); $a = trim((string)($p['aciklama'] ?? ''));
    if (!$zaman) return 'Tarih ve saat geçersiz.';
    if (mb_strlen($a) > 2200) return 'Açıklama en fazla 2.200 karakter olabilir.';
    self::set($id, ['zaman' => date('c', $zaman), 'aciklama' => $a, 'durum' => 'bekliyor', 'hata' => '', 'deneme' => 0]);
    return null;
  }
  static function sil(string $id): void {
    $g = self::bul($id); if (!$g || $g['durum'] === 'konteyner') return;
    self::dosyaSil($id);
    Store::update('ig-plan', [], fn($l) => array_values(array_filter($l, fn($x) => $x['id'] !== $id)));
  }
  private static function dosyaSil(string $id): void {
    if (!preg_match('/^[0-9]{8}-[a-f0-9]{16}$/', $id)) return;
    foreach ((array)glob(self::dir() . "/$id/*") as $f) @unlink($f); @rmdir(self::dir() . "/$id");
  }
  // Panelde önerilen zaman: bugünden itibaren, takvimde gönderi olmayan ilk gün 20:00
  static function onerilenZaman(): string {
    $dolu = []; foreach (self::plan() as $g) if ($g['tur'] !== 'hikaye') $dolu[date('Y-m-d', strtotime((string)$g['zaman']))] = 1;
    for ($i = 0; $i < 60; $i++) { $t = strtotime("today +$i day 20:00"); if ($t > time() + 600 && empty($dolu[date('Y-m-d', $t)])) return date('Y-m-d\TH:i', $t); }
    return date('Y-m-d\TH:i', strtotime('tomorrow 20:00'));
  }

  /* ---------- paylaşım ---------- */
  static function tara(?string $zorla = null): array {
    if (!self::on()) return ['ok' => false, 'not' => 'kapalı'];
    $kilit = fopen(DATA_DIR . '/.ig-yayin.lock', 'c');
    if (!flock($kilit, LOCK_EX | LOCK_NB)) return ['ok' => true, 'not' => 'zaten çalışıyor'];
    $sonuc = [];
    try {
      foreach (self::plan() as $g) {
        $id = $g['id'];
        if ($g['durum'] === 'yayinda') { if ((int)($g['at'] ?? 0) < time() - 3 * 86400 && empty($g['temiz'])) { self::dosyaSil($id); self::set($id, ['temiz' => 1]); } continue; }
        if ($g['durum'] === 'hata' && $zorla !== $id) continue;
        $zaman = strtotime((string)$g['zaman']);
        if ($zorla !== $id) {
          if ($zaman > time()) continue;
          if ($zaman < time() - self::GEC_KALMA_SAAT * 3600 && $g['durum'] !== 'konteyner') {
            if ($g['durum'] !== 'gecikti') { self::set($id, ['durum' => 'gecikti', 'at' => time()]); IgOto::uyar('⏰ Instagram paylaşımı zamanında yapılamadı', self::ozet($g) . "\nPanelden “Şimdi paylaş” ile paylaşılabilir: " . self::site() . '/admin/instagram'); }
            continue;
          }
        }
        $sonuc[$id] = self::yayinla($g);
      }
      // 2 günden eski yarım yüklemeler
      foreach ((array)glob(DATA_DIR . '/ig-yukleme/*.part') as $f) if (filemtime($f) < time() - 2 * 86400) @unlink($f);
    } finally { flock($kilit, LOCK_UN); fclose($kilit); }
    return ['ok' => true, 'sonuc' => $sonuc];
  }
  static function ozet(array $g): string {
    $a = trim(preg_replace('/\s+/', ' ', (string)$g['aciklama']));
    return (self::TURLER[$g['tur']] ?? $g['tur']) . ' · ' . date('d.m.Y H:i', strtotime((string)$g['zaman'])) . ($a !== '' ? ' · “' . mb_substr($a, 0, 60) . (mb_strlen($a) > 60 ? '…' : '') . '”' : '');
  }

  private static function yayinla(array $g): string {
    $id = $g['id']; $me = env('IG_USER_ID');
    foreach ((array)$g['medya'] as $f) if (!is_file(self::dir() . "/$id/$f")) { self::set($id, ['durum' => 'hata', 'hata' => 'dosya sunucuda yok']); return 'dosya yok'; }
    $hata = function (string $e) use ($id, $g) {
      $n = (int)($g['deneme'] ?? 0) + 1;
      self::set($id, ['durum' => $n >= 3 ? 'hata' : 'bekliyor', 'hata' => $e, 'deneme' => $n, 'at' => time()]);
      if ($n >= 3) IgOto::uyar('⚠️ Instagram paylaşımı yapılamadı', self::ozet($g) . "\nHata: $e\n" . self::site() . '/admin/instagram');
      return 'hata: ' . $e;
    };
    $kon = (string)($g['konteyner'] ?? ''); $m = (array)$g['medya']; $kap = (string)$g['aciklama'];
    $vid = fn($f) => (bool)preg_match('/\.(mp4|mov)$/i', $f);
    if ($kon === '') {
      if ($g['tur'] === 'reels') {
        $q = ['media_type' => 'REELS', 'video_url' => self::url($g, $m[0]), 'caption' => $kap, 'share_to_feed' => ($g['feed'] ?? true) ? 'true' : 'false'];
        if (!empty($g['kapak'])) $q['cover_url'] = self::url($g, (string)$g['kapak']);
        $r = IgOto::api('POST', "$me/media", $q);
      } elseif ($g['tur'] === 'hikaye') {
        $r = IgOto::api('POST', "$me/media", ['media_type' => 'STORIES', ($vid($m[0]) ? 'video_url' : 'image_url') => self::url($g, $m[0])]);
      } elseif ($g['tur'] === 'carousel') {
        $ch = [];
        foreach (array_slice($m, 0, 10) as $f) {
          $c = IgOto::api('POST', "$me/media", ['image_url' => self::url($g, $f), 'is_carousel_item' => 'true']);
          if (!$c['ok']) return $hata('fotoğraf: ' . $c['error']);
          $ch[] = $c['data']['id'];
        }
        $r = IgOto::api('POST', "$me/media", ['media_type' => 'CAROUSEL', 'children' => implode(',', $ch), 'caption' => $kap]);
      } else {
        $r = IgOto::api('POST', "$me/media", ['image_url' => self::url($g, $m[0]), 'caption' => $kap]);
      }
      if (!$r['ok']) return $hata($r['error']);
      $kon = (string)$r['data']['id'];
      self::set($id, ['durum' => 'konteyner', 'konteyner' => $kon, 'at' => time()]);
    }
    // Instagram videoyu işlerken birkaç dakika sürebilir; bir sonraki taramada tekrar bakılır
    $c = IgOto::api('GET', $kon, ['fields' => 'status_code,status']);
    $sc = (string)($c['data']['status_code'] ?? '');
    if ($sc === 'IN_PROGRESS' || ($sc === '' && !$c['ok'])) return 'işleniyor';
    if ($sc === 'ERROR' || $sc === 'EXPIRED') { self::set($id, ['konteyner' => '']); return $hata('Instagram videoyu işleyemedi (' . $sc . '): ' . ($c['data']['status'] ?? '')); }
    $p = IgOto::api('POST', "$me/media_publish", ['creation_id' => $kon]);
    if (!$p['ok']) return $hata($p['error']);
    $mid = (string)$p['data']['id'];
    $l = IgOto::api('GET', $mid, ['fields' => 'permalink']);
    $link = (string)($l['data']['permalink'] ?? '');
    self::set($id, ['durum' => 'yayinda', 'medya_id' => $mid, 'link' => $link, 'at' => time(), 'hata' => '', 'konteyner' => '']);
    IgOto::kaydet(['tur' => 'yayin', 'kural' => self::TURLER[$g['tur']] ?? $g['tur'], 'medya' => $link, 'ok' => true, 'not' => 'Paylaşıldı']);
    IgOto::uyar('✅ Instagram’da paylaşıldı', self::ozet($g) . ($link ? "\n$link" : ''));
    return 'yayinda';
  }
}
