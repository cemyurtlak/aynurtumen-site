<?php
// Instagram otomasyonu (@aynurtumen, Aşama 36) — Alfalen'deki sistemin (alfalen.com Aşama 24-26) uyarlaması.
//  1) Yorum → DM: gönderinin altına anahtar kelime (ör. KİTAP) yazana Instagram "özel yanıt" ile tek DM (7 gün içinde)
//     + yorumun altına kısa cevap. Kurallar: app/ig-kurallar.json.
//  2) DM asistanı: gelen DM'lere sitedeki asistan (Asistan::claude, aynı BİLGİ ve kurallar) + aşağıdaki Instagram kuralları ile
//     cevap verir. Devir/acil durumda Asistan::team ile bildirim (ASISTAN_BILDIRIM_NUMARASI + ASISTAN_BILDIRIM_HEDEF: Cem, Meryem, Aynur).
//     Ekip DM'ye Instagram'dan elle yazarsa asistan o konuşmada 12 saat susar. Yalnız son 24 saatteki mesajlara cevap verilir.
//  Yorumlara yapay zekâ ile herkese açık cevap YOK (konu hassas; yalnız kural cevapları).
// Ayarlar (app/ayarlar.env): IG_TOKEN, IG_USER_ID, IG_KULLANICI_ADI (aynurtumen), IG_TARAMA_ANAHTARI (≥16 karakter),
//   IG_DM_ASISTAN=0 → DM asistanı kapalı. (IG_ACCESS_TOKEN yalnız ana sayfadaki gönderi akışı içindir, bundan ayrıdır.)
final class IgOto {
  const HOST = 'https://graph.instagram.com';
  const PENCERE_GUN = 7;
  const MEDYA_GUN = 45;
  const ARALIK_SN = 110;
  const INSAN_SAAT = 12;
  const TANITIM = "Merhaba, ben Aynur Tümen'in dijital asistanıyım. Sorularınızı ben cevaplıyorum; gerektiğinde konuşmayı Aynur Hanım'ın ekibine aktarıyorum.";

  static function on(): bool { return self::token() !== '' && env('IG_USER_ID') !== ''; }
  static function dmOn(): bool { return self::on() && env('IG_DM_ASISTAN') !== '0' && env('ANTHROPIC_API_KEY') !== ''; }

  static function token(): string {
    $t = Store::read('ig-token', []);
    return (string)($t['token'] ?? '') ?: env('IG_TOKEN');
  }
  static function kurallar(): array {
    $j = json_decode((string)@file_get_contents(APP_DIR . '/ig-kurallar.json'), true);
    return array_values(array_filter($j['kurallar'] ?? [], fn($k) => empty($k['kapali']) && (empty($k['bitis']) || strtotime((string)$k['bitis']) > time())));
  }
  static function normal(string $s): string {
    $s = strtr($s, ['i' => 'I', 'ı' => 'I', 'İ' => 'I', 'ş' => 'S', 'Ş' => 'S', 'ğ' => 'G', 'Ğ' => 'G', 'ü' => 'U', 'Ü' => 'U', 'ö' => 'O', 'Ö' => 'O', 'ç' => 'C', 'Ç' => 'C', 'â' => 'A', 'Â' => 'A']);
    return trim(preg_replace('/[^A-Z0-9]+/u', ' ', mb_strtoupper($s)));
  }
  static function eslesen(string $yorum, ?string $medya = null): ?array {
    $n = ' ' . self::normal($yorum) . ' ';
    foreach (self::kurallar() as $k) {
      if (!empty($k['medya']) && $medya !== null && !in_array($medya, (array)$k['medya'], true)) continue;
      if (!empty($k['medya']) && $medya === null) continue;
      foreach ((array)($k['kelimeler'] ?? []) as $w) { $w = self::normal((string)$w); if ($w !== '' && str_contains($n, " $w ")) return $k; }
    }
    return null;
  }

  static function api(string $method, string $path, array $q = [], ?array $json = null): array {
    $url = self::HOST . '/' . (env('IG_API_VERSION') ?: 'v23.0') . '/' . ltrim($path, '/') . ($q ? '?' . http_build_query($q) : '');
    $ch = curl_init($url); $h = ['Authorization: Bearer ' . self::token()];
    $o = [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20, CURLOPT_CUSTOMREQUEST => $method];
    if ($json !== null) { $h[] = 'Content-Type: application/json'; $o[CURLOPT_POSTFIELDS] = json_encode($json, JSON_UNESCAPED_UNICODE); }
    $o[CURLOPT_HTTPHEADER] = $h; curl_setopt_array($ch, $o);
    $raw = (string)curl_exec($ch); $code = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE); $err = curl_error($ch); curl_close($ch);
    $d = json_decode($raw, true) ?: [];
    if ($code >= 200 && $code < 300 && empty($d['error'])) return ['ok' => true, 'data' => $d];
    return ['ok' => false, 'error' => (string)($d['error']['message'] ?? $err ?: "HTTP $code")];
  }

  // Token 60 gün geçerli; 30 günde bir yenilenir. ayarlar.env'ye yeni token yazılırsa o devralınır.
  static function tokenYenile(): void {
    $t = Store::read('ig-token', []); $env = env('IG_TOKEN');
    if ($env !== '' && (empty($t['token']) || ($t['kaynak'] ?? '') !== sha1($env))) Store::write('ig-token', $t = ['token' => $env, 'at' => time(), 'bitis' => time() + 60 * 86400, 'kaynak' => sha1($env)]);
    if ((int)($t['at'] ?? 0) > time() - 30 * 86400) return;
    $ch = curl_init(self::HOST . '/refresh_access_token?' . http_build_query(['grant_type' => 'ig_refresh_token', 'access_token' => self::token()]));
    curl_setopt_array($ch, [CURLOPT_RETURNTRANSFER => true, CURLOPT_TIMEOUT => 20]);
    $d = json_decode((string)curl_exec($ch), true) ?: []; curl_close($ch);
    if (!empty($d['access_token'])) Store::write('ig-token', ['token' => $d['access_token'], 'at' => time(), 'bitis' => time() + (int)($d['expires_in'] ?? 5184000), 'kaynak' => $t['kaynak'] ?? '']);
    else self::uyar('⚠️ Instagram token yenilenemedi (@aynurtumen)', ($d['error']['message'] ?? 'bilinmiyor') . "\nSüre dolmadan yeni token gerekir.");
  }

  static function tick(): void {
    if (!self::on()) return;
    $f = DATA_DIR . '/.ig-tick';
    if (is_file($f) && time() - (int)filemtime($f) < self::ARALIK_SN) return;
    @touch($f);
    later(function () { self::tara(); if (self::dmOn()) self::dmTara(); IgYayin::tara(); });
  }

  /* ---------- yorum → DM ---------- */
  static function tara(): array {
    if (!self::on()) return ['ok' => false, 'hata' => 'ayarlı değil'];
    $kilit = fopen(DATA_DIR . '/.ig-tara.lock', 'c');
    if (!flock($kilit, LOCK_EX | LOCK_NB)) return ['ok' => true, 'not' => 'zaten taranıyor'];
    try {
      @touch(DATA_DIR . '/.ig-tick');
      self::tokenYenile();
      $r = self::api('GET', env('IG_USER_ID') . '/media', ['fields' => 'id,timestamp,comments_count,permalink', 'limit' => 25]);
      $durum = Store::read('ig-durum', []); $durum['son_tarama'] = time();
      if (!$r['ok']) {
        $durum['son_hata'] = $r['error'];
        if ((int)($durum['uyari_at'] ?? 0) < time() - 86400) { $durum['uyari_at'] = time(); self::uyar('⚠️ Instagram yorumları okunamıyor (@aynurtumen)', $r['error']); }
        Store::write('ig-durum', $durum); return ['ok' => false, 'hata' => $r['error']];
      }
      unset($durum['son_hata']);
      $sayac = $durum['sayac'] ?? []; $islenen = Store::read('ig-islenen', []); $yeni = 0; $yanit = 0;
      foreach ($r['data']['data'] ?? [] as $m) {
        $mid = (string)$m['id'];
        if (strtotime((string)($m['timestamp'] ?? '')) < time() - self::MEDYA_GUN * 86400) continue;
        $cc = (int)($m['comments_count'] ?? 0);
        if (($sayac[$mid] ?? -1) === $cc) continue;
        $c = self::api('GET', "$mid/comments", ['fields' => 'id,text,timestamp,from,username', 'limit' => 50]);
        if (!$c['ok']) continue;
        foreach ($c['data']['data'] ?? [] as $y) { $yeni++; if (self::isle($y, $mid, (string)($m['permalink'] ?? ''), $islenen)) $yanit++; }
        $sayac[$mid] = $cc;
      }
      $durum['sayac'] = $sayac; Store::write('ig-durum', $durum);
      Store::write('ig-islenen', array_slice($islenen, -5000, null, true));
      return ['ok' => true, 'yorum' => $yeni, 'yanit' => $yanit];
    } finally { flock($kilit, LOCK_UN); fclose($kilit); }
  }

  static function isle(array $y, string $mid, string $link, array &$islenen): bool {
    $cid = (string)($y['id'] ?? '');
    if ($cid === '' || isset($islenen[$cid])) return false;
    $islenen[$cid] = time();
    $kadi = (string)($y['from']['username'] ?? $y['username'] ?? '');
    if ((string)($y['from']['id'] ?? '') === env('IG_USER_ID') || strcasecmp($kadi, env('IG_KULLANICI_ADI') ?: 'aynurtumen') === 0) return false;
    if (strtotime((string)($y['timestamp'] ?? '')) < time() - self::PENCERE_GUN * 86400 + 3600) return false;
    $k = self::eslesen((string)($y['text'] ?? ''), $mid);
    if (!$k) return false;
    $dm = strtr((string)$k['dm'], ['{kullanici}' => $kadi !== '' ? '@' . $kadi : '']);
    $d = self::api('POST', env('IG_USER_ID') . '/messages', [], ['recipient' => ['comment_id' => $cid], 'message' => ['text' => $dm]]);
    $cev = (array)($k['yorum_cevaplari'] ?? []);
    if ($cev) self::api('POST', "$cid/replies", [], ['message' => $cev[array_rand($cev)]]);
    self::kaydet(['tur' => 'yorum', 'kural' => $k['ad'] ?? '', 'kullanici' => $kadi, 'yorum' => mb_substr((string)($y['text'] ?? ''), 0, 200), 'medya' => $link, 'ok' => $d['ok'], 'not' => $d['ok'] ? 'DM gönderildi' : 'DM gönderilemedi: ' . $d['error']]);
    if (!$d['ok']) self::uyar('⚠️ Instagram DM gönderilemedi (@aynurtumen)', '@' . $kadi . ' · ' . ($k['ad'] ?? '') . "\n" . $d['error']);
    return $d['ok'];
  }

  /* ---------- DM asistanı ---------- */
  static function dmTara(): array {
    if (!self::dmOn()) return ['ok' => false, 'not' => 'kapalı'];
    $kilit = fopen(DATA_DIR . '/.ig-dm.lock', 'c');
    if (!flock($kilit, LOCK_EX | LOCK_NB)) return ['ok' => true, 'not' => 'zaten taranıyor'];
    try {
      $d = Store::read('ig-dm', []) + ['baslangic' => time(), 'konusma' => [], 'bot' => []];
      $r = self::api('GET', env('IG_USER_ID') . '/conversations', ['platform' => 'instagram', 'fields' => 'id,updated_time', 'limit' => 20]);
      if (!$r['ok']) { Store::write('ig-dm', $d); return ['ok' => false, 'hata' => $r['error']]; }
      $n = 0;
      foreach ($r['data']['data'] ?? [] as $k) {
        $cid = (string)$k['id']; $u = strtotime((string)($k['updated_time'] ?? '')) ?: 0;
        if ($u < $d['baslangic'] || ($d['konusma'][$cid]['u'] ?? 0) >= $u) continue;
        $m = self::api('GET', $cid, ['fields' => 'messages.limit(12){id,created_time,from,to,message}']);
        if (!$m['ok']) continue;
        if (self::dmIsle($cid, array_reverse($m['data']['messages']['data'] ?? []), $d)) $n++;
        $d['konusma'][$cid]['u'] = $u;
      }
      $d['bot'] = array_slice($d['bot'], -500, null, true);
      if (count($d['konusma']) > 600) $d['konusma'] = array_slice($d['konusma'], -400, null, true);
      $d['son'] = time(); Store::write('ig-dm', $d);
      return ['ok' => true, 'cevap' => $n];
    } finally { flock($kilit, LOCK_UN); fclose($kilit); }
  }

  private static function dmIsle(string $cid, array $msgs, array &$d): bool {
    $me = env('IG_USER_ID'); $kisi = ''; $kadi = ''; $bek = []; $insan = 0;
    foreach ($msgs as $x) {
      $from = (string)($x['from']['id'] ?? ''); $t = strtotime((string)($x['created_time'] ?? '')) ?: 0;
      if ($from === $me) { $bek = []; if (!isset($d['bot'][(string)$x['id']])) $insan = max($insan, $t); continue; }
      $kisi = $from; $kadi = (string)($x['from']['username'] ?? $kadi);
      if ($t >= $d['baslangic'] && !isset($d['konusma'][$cid]['islenen'][(string)$x['id']])) $bek[] = $x;
    }
    if (!$bek || $kisi === '') return false;
    foreach ($bek as $x) $d['konusma'][$cid]['islenen'][(string)$x['id']] = 1;
    $d['konusma'][$cid]['islenen'] = array_slice($d['konusma'][$cid]['islenen'], -40, null, true);
    $son = end($bek);
    if ((strtotime((string)$son['created_time']) ?: 0) < time() - 86400 + 600) return false;
    if ($insan > time() - self::INSAN_SAAT * 3600) return false;
    $metin = trim(implode("\n", array_map(fn($x) => (string)($x['message'] ?? ''), $bek)));
    $ad = $kadi !== '' ? '@' . $kadi : 'Biri';
    if ($metin === '') { self::uyar('📷 Instagram DM (@aynurtumen): ' . $ad . ' medya gönderdi', 'Instagram gelen kutusundan bakın.'); return false; }
    $k = mb_strlen($metin) <= 40 ? self::eslesen($metin) : null;
    if ($k) { $yanit = strtr((string)$k['dm'], ['{kullanici}' => $ad]); $o = ['devret' => false]; }
    else { $o = self::asistan($msgs); $yanit = trim((string)($o['cevap'] ?? '')); }
    if ($yanit === '') { if (!empty($o['devret'])) self::bildir($o, $ad, $kadi, $metin, true); return false; }
    // Meta kuralı: konuşmanın başında (ve 7 günden uzun aradan sonra) otomatik olduğunu söyle
    if (!$k && (int)($d['konusma'][$cid]['tanitim'] ?? 0) < time() - 7 * 86400) { $yanit = self::TANITIM . "\n\n" . $yanit; $d['konusma'][$cid]['tanitim'] = time(); }
    $s = self::api('POST', "$me/messages", [], ['recipient' => ['id' => $kisi], 'message' => ['text' => mb_substr($yanit, 0, 950)]]);
    if ($s['ok'] && !empty($s['data']['message_id'])) $d['bot'][(string)$s['data']['message_id']] = time();
    self::kaydet(['tur' => 'dm', 'kural' => $k['ad'] ?? ('asistan' . (!empty($o['neden']) ? ' · ' . $o['neden'] : '')), 'kullanici' => $kadi, 'yorum' => mb_substr($metin, 0, 200), 'ok' => $s['ok'], 'not' => $s['ok'] ? 'Cevap: ' . mb_substr($yanit, 0, 160) : 'Gönderilemedi: ' . $s['error']]);
    if (!empty($o['devret']) || !$s['ok']) self::bildir($o, $ad, $kadi, $metin, $s['ok'], $s['error'] ?? '');
    return $s['ok'];
  }

  private static function bildir(array $o, string $ad, string $kadi, string $metin, bool $ok, string $hata = ''): void {
    $neden = (string)($o['neden'] ?? '');
    $etiket = ['acil' => '⚠️ ACİL', 'kişisel' => 'Kişisel konu', 'kisisel' => 'Kişisel konu', 'kayıt' => 'Kayıt / randevu', 'kayit' => 'Kayıt / randevu', 'dekont' => 'Ödeme / dekont', 'bilinmiyor' => 'Cevabı bilinmeyen soru'][$neden] ?? 'Dönüş bekliyor';
    self::uyar("🔔 Instagram DM · $etiket", $ad . "\nMesaj: " . mb_substr($metin, 0, 300) . (!empty($o['ozet']) ? "\n📝 Özet: " . mb_substr((string)$o['ozet'], 0, 400) : '')
      . (!empty($o['telefon']) ? "\n📞 " . $o['telefon'] : '') . ($kadi !== '' ? "\n👉 instagram.com/$kadi" : '') . ($ok ? '' : "\n⚠️ Cevap gönderilemedi" . ($hata ? ": $hata" : '')));
  }

  private static function asistan(array $msgs): array {
    if (Asistan::overBudget()) return ['cevap' => '', 'devret' => true, 'neden' => 'bilinmiyor', 'ozet' => 'Asistan aylık bütçesi doldu; DM elle cevaplanmalı.'];
    $me = env('IG_USER_ID'); $hist = [];
    foreach (array_slice($msgs, -12) as $x) {
      $t = trim((string)($x['message'] ?? '')); if ($t === '') continue;
      $role = ((string)($x['from']['id'] ?? '')) === $me ? 'assistant' : 'user';
      if ($hist && end($hist)['role'] === $role) { $hist[count($hist) - 1]['content'] .= "\n" . $t; continue; }
      if (!$hist && $role === 'assistant') continue;
      $hist[] = ['role' => $role, 'content' => $t];
    }
    if (!$hist || end($hist)['role'] !== 'user') return ['cevap' => ''];
    try { return Asistan::claude($hist, self::durum()); }
    catch (Throwable $e) { Asistan::log('IG DM HATA ' . $e->getMessage()); return ['cevap' => '', 'devret' => true, 'neden' => 'bilinmiyor', 'ozet' => 'Asistan hata verdi.']; }
  }

  // Instagram kanalına özel ek talimat (sitedeki asistanın kurallarının ÜSTÜNE eklenir). Kaynak: Cem'in onayladığı kurallar, 25.12.2026.
  static function durum(): string {
    $site = rtrim(env('SITE_URL') ?: 'https://www.aynurtumen.com.tr', '/');
    return <<<TXT
KANAL: Instagram DM (@aynurtumen). Kişinin telefon numarasını bilmiyoruz. Konuşmanın başındaki tanıtım satırını sistem ekler; sen kendini yeniden tanıtma.
INSTAGRAM KURALLARI (yukarıdaki kurallarla birlikte uygula; çelişirse bunlar geçerli):
- Hitap "siz". En fazla 3-4 kısa cümle, tek mesajda en fazla bir soru. Emoji en fazla bir (🤍 ya da 🙏); acı anlatan mesajda emoji yok. Kısa bilgi cevaplarının sonuna "Sevgiyle, Aynur Tümen ekibi" yazabilirsin; acil ve yas mesajlarında imza yok.
- Randevu ve ödeme: kartla online ödemek isteyene {$site}/randevu bağlantısını ver (devretme); havale isteyene IBAN için ekibin WhatsApp'tan (0530 730 77 61) döneceğini söyle ve devret (neden: kayıt). Kişi telefonunu yazarsa "telefon" alanına yaz.
- Seansları Aynur Hanım kendisi yapar. Seanslar Türkçe dışındaki dillerde de yapılabilir. Ekip her zaman cevap verebiliyor; "mesai saati" deme.
- Bağlantı verirken yalnız {$site} adreslerini kullan: /randevu, /etkinlikler, /kitap, /aile-dizimi, /yazilar, /videolar, /hizmetler#akademi, /bilgi; yabancı dilde yazana /en, /ru ya da /de.
- Kullanma: tedavi, iyileştirir, garanti, kesin çözüm, lanet, büyü, nazar, kısmet, karma, "annen/baban yüzünden", kampanya, kaçırma, son fırsat, ücretsiz; "psikolog", "terapist", "doktor" unvanları.
- Danışmanlık yapma, kişinin anlattığını yorumlama, sağlık iddiası ya da sonuç vaadi kurma, hayat kararı (ayrıl, boşan, görüşme) önerme, ilaç/doktor/tedavi konusunda yönlendirme yapma, kimseyi suçlama; fal, burç, rüya yorumu, dinî hüküm verme; başka danışanlardan ya da başka uzmanlardan söz etme; Aynur Hanım'mış gibi yazma; kart bilgisi, kimlik ya da sağlık geçmişi isteme.
- 18 yaşından küçük olduğu anlaşılan kişiye yalnız genel bilgi ver, randevu alma; devret (neden: diğer).
- ACİL (kendine zarar, intihar, şiddet, tehlike): YALNIZ şunu yaz, bağlantı ve satış yok: "Bunu yazdığınız için teşekkür ederim, yalnız değilsiniz. Ben bir dijital asistanım ve bu hat anlık izlenmiyor. Şu an kendinizi güvende hissetmiyorsanız lütfen hemen 112'yi arayın ya da en yakın acil servise gidin. Yanınızda güvendiğiniz biri varsa ona haber verin. Mesajınızı ekibimize iletiyorum." Şiddet ya da bir çocuğun tehlikede olması durumunda şu satırı ekle: "Şiddet ve istismar için 183 Sosyal Destek Hattı günün her saati açık." devret=true, neden=acil. Kişi yeniden yazarsa konuyu konuşma; kısa, sıcak bir cümleyle 112'yi tekrarla.
- YAS, KAYIP, AĞIR AİLE SORUNU anlatan mesaj: "Başınız sağ olsun. Yazdıklarınızı okudum; bunu buradan birkaç satırla cevaplamak size haksızlık olur. Mesajınızı ekibe iletiyorum, size dönecekler. İsterseniz 0530 730 77 61'e WhatsApp'tan da yazabilirsiniz." (Kayıp yoksa ilk cümle: "Bunu paylaştığınız için teşekkür ederim.") Yorum, öneri, emoji yok. devret=true, neden=kişisel.
- "Bu sorunu aile dizimi çözer mi?" gibi sorulara: "Yaşadığınızı buradan değerlendirmem doğru olmaz. Konunuzu ekibimize iletiyorum; size dönecekler." devret=true, neden=kişisel.
- Şikâyet, iade, iptal, basın, röportaj, iş birliği, reklam, kurumsal seminer: kısa ve nazik cevap ver ("Hemen ekibe iletiyorum."), devret=true, neden=diğer.
- "Gerçek biriyle konuşmak istiyorum" diyene: "Tabii. Mesajınızı ekibe iletiyorum; size buradan ya da WhatsApp'tan (0530 730 77 61) dönecekler." devret=true, neden=diğer.
- Üyelik soran: "Hazırlığı sürüyor, açıldığında buradan duyuracağız."
- Kampın, 31 Aralık niyet gecesinin ve Akademi eğitimlerinin ücreti/tarihi BİLGİ'de yoksa: "Ekibimiz WhatsApp'tan iletiyor: 0530 730 77 61."
TXT;
  }

  // Instagram takipçi sayısı (bin olarak, aşağı yuvarlanmış) — sitede "213 bin" yazan yerler buradan (Aşama 37).
  // 6 saatte bir arka planda Instagram'dan yenilenir: önce IG_TOKEN (otomasyon), yoksa IG_ACCESS_TOKEN (gönderi akışı).
  // Hiç okunamazsa settings.json "instagramTakipciBin" ya da TAKIPCI_VARSAYILAN kullanılır.
  const TAKIPCI_VARSAYILAN = 213;
  static function takipciBin(): int {
    $c = Store::read('ig-takipci', []);
    if ((int)($c['at'] ?? 0) < time() - 6 * 3600 && empty($GLOBALS['__ig_takipci'])) { $GLOBALS['__ig_takipci'] = 1; later([self::class, 'takipciYenile']); }
    $n = (int)($c['n'] ?? 0);
    if ($n >= 1000) return intdiv($n, 1000);
    return (int)((settings()['instagramTakipciBin'] ?? 0) ?: self::TAKIPCI_VARSAYILAN);
  }
  static function takipciYenile(): void {
    $c = Store::read('ig-takipci', []); $n = 0;
    if (self::on()) { $r = self::api('GET', env('IG_USER_ID'), ['fields' => 'followers_count']); $n = (int)($r['data']['followers_count'] ?? 0); }
    if ($n < 1000 && env('IG_ACCESS_TOKEN') !== '') {
      [$code, $body] = http_get('https://graph.instagram.com/me?fields=followers_count&access_token=' . rawurlencode(env('IG_ACCESS_TOKEN')), 8);
      $n = (int)((json_decode((string)$body, true) ?: [])['followers_count'] ?? 0);
    }
    Store::write('ig-takipci', $n >= 1000 ? ['n' => $n, 'at' => time()] : ['n' => (int)($c['n'] ?? 0), 'at' => time(), 'hata' => 'okunamadı']);
  }

  static function kaydet(array $e): void { $e = ['at' => time()] + $e; Store::update('ig-kayit', [], function ($l) use ($e) { $l[] = $e; return array_slice($l, -400); }); }
  static function uyar(string $baslik, string $detay): void { if (WhatsApp::on()) Asistan::team($baslik, 'Instagram @aynurtumen', $detay); }
  static function durumBilgi(): array {
    $d = Store::read('ig-durum', []); $t = Store::read('ig-token', []);
    return ['on' => self::on(), 'dm' => self::dmOn(), 'son_tarama' => (int)($d['son_tarama'] ?? 0), 'son_hata' => (string)($d['son_hata'] ?? ''), 'token_bitis' => (int)($t['bitis'] ?? 0), 'kayit' => array_reverse(Store::read('ig-kayit', []))];
  }
}
