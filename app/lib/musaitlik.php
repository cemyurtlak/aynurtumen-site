<?php
// Aynur Hanım'ın müsaitlik takvimi (Aşama 22).
// "hafta": haftanın her günü için varsayılan açık saatler ve şehir; "gunler": tarihe özel ayarlar (haftalık düzeni o gün için ezer).
// Saatler tam saat başlangıçlarıyla tutulur: 10 → 10:00–11:00 açık. Şehir: '' belirtilmedi, 'Antalya', 'İstanbul', 'online' (yalnız online).
// Dosya (app/data/musaitlik.json) yalnız sunucuda tutulur; yoksa haftalık düzen settings.json'daki çalışma saatlerinden türetilir.
final class Musaitlik {
  const ILK = 7, SON = 22; // düzenlenebilen saat aralığı: 07:00 – 23:00
  const SEHIRLER = ['', 'Antalya', 'İstanbul', 'online'];

  static function oku(): array {
    $d = Store::read('musaitlik', null);
    if (!is_array($d) || empty($d['hafta'])) $d = ['hafta' => self::varsayilanHafta(), 'gunler' => []];
    $d['gunler'] = (array)($d['gunler'] ?? []);
    return $d;
  }

  private static function varsayilanHafta(): array {
    $hours = Store::read('settings', [])['hours'] ?? [];
    $out = [];
    for ($w = 0; $w < 7; $w++) {
      $h = $hours[(string)$w] ?? null; $s = [];
      if ($h) for ($x = (int)substr($h[0], 0, 2); $x < (int)substr($h[1], 0, 2); $x++) $s[] = $x;
      $out[(string)$w] = ['saatler' => $s, 'sehir' => ''];
    }
    return $out;
  }

  static function temizSaatler($l): array {
    $s = array_values(array_unique(array_filter(array_map('intval', (array)$l), fn($h) => $h >= self::ILK && $h <= self::SON)));
    sort($s); return $s;
  }
  static function temizSehir($s): string { return in_array($s, self::SEHIRLER, true) ? $s : ''; }

  static function dow(string $date): int { return (int)gmdate('w', strtotime("{$date}T12:00:00+03:00")); }

  // O günün geçerli ayarı: ['saatler' => [...], 'sehir' => '', 'ozel' => bool]
  static function gun(string $date, ?array $d = null): array {
    $d ??= self::oku();
    return self::gunAyar($date, $d) + ['notlar' => (object)array_map('strval', (array)($d['notlar'][$date]['saat'] ?? [])), 'gunNotu' => (string)($d['notlar'][$date]['gun'] ?? '')];
  }
  private static function gunAyar(string $date, array $d): array {
    if (isset($d['gunler'][$date])) return ['saatler' => self::temizSaatler($d['gunler'][$date]['saatler'] ?? []), 'sehir' => self::temizSehir($d['gunler'][$date]['sehir'] ?? ''), 'ozel' => true];
    $h = $d['hafta'][(string)self::dow($date)] ?? ['saatler' => [], 'sehir' => ''];
    return ['saatler' => self::temizSaatler($h['saatler'] ?? []), 'sehir' => self::temizSehir($h['sehir'] ?? ''), 'ozel' => false];
  }

  private static function kaydet(callable $fn): array {
    return Store::update('musaitlik', null, function ($d) use ($fn) {
      if (!is_array($d) || empty($d['hafta'])) $d = ['hafta' => self::varsayilanHafta(), 'gunler' => []];
      $d['gunler'] = (array)($d['gunler'] ?? []); $d['notlar'] = (array)($d['notlar'] ?? []);
      $d = $fn($d);
      $bugun = gmdate('Y-m-d', time() + 3 * 3600);
      foreach (array_keys($d['gunler']) as $k) if ($k < $bugun) unset($d['gunler'][$k]); // geçmiş günleri temizle
      foreach (array_keys($d['notlar']) as $k) if ($k < $bugun) unset($d['notlar'][$k]);
      ksort($d['gunler']); ksort($d['notlar']);
      $d['guncellendi'] = gmdate('Y-m-d\TH:i:s\Z');
      return $d;
    });
  }

  // $in: {tur: 'gun'|'sifirla'|'hafta', tarih|gun, saatler, sehir}
  static function guncelle(array $in): ?string {
    $tur = (string)($in['tur'] ?? '');
    if ($tur === 'gun' || $tur === 'sifirla') {
      $t = (string)($in['tarih'] ?? '');
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) || !strtotime($t)) return 'Tarih okunamadı.';
      self::kaydet(function ($d) use ($tur, $t, $in) {
        if ($tur === 'sifirla') unset($d['gunler'][$t]);
        else $d['gunler'][$t] = ['saatler' => self::temizSaatler($in['saatler'] ?? []), 'sehir' => self::temizSehir($in['sehir'] ?? '')];
        return $d;
      });
      return null;
    }
    if ($tur === 'not') { // kapalı saatin ya da günün notu (yalnız Aynur Hanım görür); boş metin notu siler
      $t = (string)($in['tarih'] ?? '');
      if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $t) || !strtotime($t)) return 'Tarih okunamadı.';
      $saat = ($in['saat'] ?? null) === null || $in['saat'] === '' ? null : (int)$in['saat'];
      if ($saat !== null && ($saat < self::ILK || $saat > self::SON)) return 'Saat okunamadı.';
      $metin = trim(preg_replace('/\s+/u', ' ', mb_substr((string)($in['metin'] ?? ''), 0, 200)));
      self::kaydet(function ($d) use ($t, $saat, $metin) {
        $n = (array)($d['notlar'][$t] ?? []); $n['saat'] = (array)($n['saat'] ?? []);
        if ($saat === null) { if ($metin === '') unset($n['gun']); else $n['gun'] = $metin; }
        else { if ($metin === '') unset($n['saat'][(string)$saat]); else $n['saat'][(string)$saat] = $metin; }
        if (!$n['saat']) unset($n['saat']);
        if ($n) $d['notlar'][$t] = $n; else unset($d['notlar'][$t]);
        return $d;
      });
      return null;
    }
    if ($tur === 'hafta') {
      $w = (int)($in['gun'] ?? -1);
      if ($w < 0 || $w > 6) return 'Gün okunamadı.';
      self::kaydet(function ($d) use ($w, $in) { $d['hafta'][(string)$w] = ['saatler' => self::temizSaatler($in['saatler'] ?? []), 'sehir' => self::temizSehir($in['sehir'] ?? '')]; return $d; });
      return null;
    }
    return 'Bilinmeyen işlem.';
  }

  // Sayfa için: önümüzdeki günler + o günlerdeki randevular + sıralı randevu listesi (yalnız şifreli sayfada, kişisel veri içerir)
  static function veri(): array {
    $d = self::oku();
    $gunSay = (int)(Store::read('settings', [])['bookingDaysAhead'] ?? 60);
    $kayitlar = []; $liste = [];
    $simdi = time();
    $aktif = Booking::active();
    usort($aktif, fn($a, $b) => strtotime((string)$a['start']) <=> strtotime((string)$b['start']));
    foreach ($aktif as $b) {
      if (empty($b['start'])) continue;
      $t = strtotime($b['start']);
      if ($t + (int)$b['duration'] * 60 < $simdi) continue; // bitmiş randevular listede yok
      $tarih = gmdate('Y-m-d', $t + 3 * 3600);
      $r = ['id' => $b['id'], 'tarih' => $tarih, 'bas' => gmdate('H:i', $t + 3 * 3600), 'bit' => gmdate('H:i', $t + 3 * 3600 + (int)$b['duration'] * 60), 'sure' => (int)$b['duration'],
        'ad' => $b['name'], 'tel' => $b['phone'], 'is' => $b['itemName'], 'sekil' => Booking::sekil($b), 'durum' => $b['status'], 'tip' => !empty($b['eventId']) ? 'etkinlik' : ($b['mode'] === 'online' ? 'online' : ((string)($b['sehir'] ?? '') ?: 'yuzyuze')), 'not' => mb_substr((string)($b['note'] ?? ''), 0, 300), 'etkinlik' => !empty($b['eventId'])];
      $liste[] = $r;
      if (!$r['etkinlik']) $kayitlar[$tarih][] = $r; // etkinlikler saat ızgarasını doldurmaz, listede görünür
    }
    $gunler = []; $gunNotlari = [];
    for ($i = 0; $i <= $gunSay; $i++) {
      $t = gmdate('Y-m-d', time() + 3 * 3600 + $i * 86400);
      $g = ['tarih' => $t] + self::gun($t, $d) + ['randevular' => $kayitlar[$t] ?? []];
      $gunler[] = $g;
      if ($g['gunNotu'] !== '') $gunNotlari[$t] = $g['gunNotu'];
      // Aynur Hanım'ın kapattığı saatler (haftalık düzende açık olup o gün kapatılanlar + notlu kapalı saatler) listede de görünür
      $haftalik = self::temizSaatler($d['hafta'][(string)self::dow($t)]['saatler'] ?? []);
      $notlar = (array)$g['notlar'];
      $kapali = [];
      foreach ($haftalik as $h) if (!in_array($h, $g['saatler'], true)) $kapali[$h] = true;
      foreach ($notlar as $h => $n) if (!in_array((int)$h, $g['saatler'], true)) $kapali[(int)$h] = true;
      $kapali = array_keys($kapali); sort($kapali);
      $bloklar = [];
      foreach ($kapali as $h) { $n = count($bloklar); if ($n && $bloklar[$n - 1][1] === $h) $bloklar[$n - 1][1] = $h + 1; else $bloklar[] = [$h, $h + 1]; }
      foreach ($bloklar as [$a, $b]) {
        if (strtotime(sprintf('%sT%02d:00:00+03:00', $t, $b)) < $simdi) continue;
        $ns = []; for ($h = $a; $h < $b; $h++) if (isset($notlar[(string)$h]) && $notlar[(string)$h] !== '') $ns[] = $notlar[(string)$h];
        $liste[] = ['id' => '', 'tarih' => $t, 'bas' => sprintf('%02d:00', $a), 'bit' => sprintf('%02d:00', $b), 'sure' => ($b - $a) * 60, 'ad' => 'Kapalı', 'tel' => '', 'is' => '', 'sekil' => '', 'durum' => 'kapali', 'tip' => 'kapali', 'not' => implode(' · ', array_unique($ns)), 'etkinlik' => false];
      }
    }
    usort($liste, fn($x, $y) => strcmp($x['tarih'] . $x['bas'], $y['tarih'] . $y['bas']));
    return ['gunler' => $gunler, 'hafta' => $d['hafta'], 'liste' => $liste, 'gunNotlari' => (object)$gunNotlari, 'ilk' => self::ILK, 'son' => self::SON, 'guncellendi' => $d['guncellendi'] ?? null];
  }

  /* ---------- Giriş (ayarlar.env: MUSAITLIK_SIFRE) ---------- */
  const CEREZ = 'at_musait';
  private static function imza(int $bitis): string { return hash_hmac('sha256', 'musait|' . $bitis, 'musaitlik:' . env('MUSAITLIK_SIFRE')); }
  static function sifreVar(): bool { return mb_strlen(env('MUSAITLIK_SIFRE')) >= 6; }
  static function girisli(): bool {
    if (admin_ok()) return true; // yönetim paneline girmiş olan da kullanabilir
    if (!self::sifreVar()) return false;
    $c = (string)($_COOKIE[self::CEREZ] ?? '');
    if (!preg_match('/^(\d+)\.([a-f0-9]{64})$/', $c, $m)) return false;
    return (int)$m[1] > time() && hash_equals(self::imza((int)$m[1]), $m[2]);
  }
  static function girisYap(): void {
    $bitis = time() + 60 * 86400; // 60 gün hatırla
    setcookie(self::CEREZ, $bitis . '.' . self::imza($bitis), ['expires' => $bitis, 'path' => '/musaitlik', 'httponly' => true, 'samesite' => 'Strict', 'secure' => (bool)$GLOBALS['https']]);
  }
  static function cikis(): void { setcookie(self::CEREZ, '', ['expires' => 1, 'path' => '/musaitlik', 'httponly' => true, 'samesite' => 'Strict', 'secure' => (bool)$GLOBALS['https']]); }
}
