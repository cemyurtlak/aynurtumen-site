<?php
// Ödeme, üyelik ve üye alanı sayfaları + sözleşme metinleri
const SOZLESME_SURUM = '2026-12-21b';

function satici_satir(): string {
  $s = Odeme::satici();
  $vd = $s['vergiNo'] !== '' ? ' · ' . esc($s['vergiDairesi']) . ' V.D. ' . esc($s['vergiNo']) : '';
  return esc($s['unvan']) . ' · ' . esc($s['adres']) . $vd . ($s['mersis'] ? ' · MERSİS ' . esc($s['mersis']) : '') . ' · ' . esc($s['telefon']) . ($s['eposta'] ? ' · ' . esc($s['eposta']) : '');
}

/* ---------- Ödeme sayfası (PayTR iFrame) ---------- */
function page_odeme(array $s, ?string $token, ?string $hata = null): string {
  $_ = fn($x) => $x;
  $tutar = tl($s['kurus'] / 100);
  $icerik = $token
    ? '<div class="pay-frame"><iframe src="https://www.paytr.com/odeme/guvenli/' . esc($token) . '" id="paytriframe" frameborder="0" scrolling="no" style="width:100%;" title="Güvenli ödeme"></iframe></div>'
    : '<p class="form-error">' . esc($hata ?: 'Ödeme sayfası açılamadı.') . '</p><div class="btn-row"><a class="btn btn-line" href="/randevu">Geri dön</a><a class="btn btn-wa" href="' . wa('Merhaba, sitede ödeme yaparken sorun yaşadım. Sipariş no: ' . $s['id']) . '" target="_blank" rel="noopener">' . WA_ICON . ' WhatsApp’tan yazın</a></div>';
  $test = Odeme::test() === '1' ? '<p class="pay-test">Deneme modu: gerçek para çekilmez.</p>' : '';
  $body = <<<HTML

  {$_(pageHead('Güvenli ödeme', '', 'Ödeme'))}
  <section class="pay-sec"><div class="wrap pay-grid">
    <aside class="sum-box pay-sum">
      <h2>Sipariş özeti</h2>
      <dl class="summary"><dt>Ürün / hizmet</dt><dd>{$_(OFF . esc($s['urun']) . ON)}</dd><dt>Ad soyad</dt><dd>{$_(OFF . esc($s['ad']) . ON)}</dd><dt>Tutar</dt><dd class="total">{$_(OFF . $tutar . ON)}</dd></dl>
      <p class="small muted">Fiyatlara KDV dahildir. Sipariş no: {$_(OFF . esc($s['id']) . ON)}</p>
      <div class="trust"><span>3D Secure</span><span>256-bit SSL</span><span>Visa · Mastercard · Troy</span></div>
      <p class="small muted">Kart bilgileriniz bu siteye gelmez; ödeme, TCMB lisanslı ödeme kuruluşu PayTR’nin güvenli sayfasında yapılır.</p>
      $test
    </aside>
    <div class="pay-main">$icerik</div>
  </div></section>
HTML;
  $js = $token ? '<script src="https://www.paytr.com/js/iframeResizer.min.js"></script><script>iFrameResize({},"#paytriframe");</script>' : '';
  return layout(['title' => 'Güvenli ödeme', 'path' => '/odeme', 'body' => $body, 'noindex' => true, 'noDuyuru' => true, 'scripts' => $js]);
}

/* ---------- Ödeme sayfası (Shopier ürün sayfasına yönlendirme) ---------- */
// Danışan Shopier'de öder; Shopier siteye OSB gönderir. Bu sayfa durumu 5 sn'de bir kontrol eder, ödeme gelince sonuç sayfasına geçer.
function page_odemeShopier(array $s, string $link): string {
  $_ = fn($x) => $x;
  $tutar = tl($s['kurus'] / 100);
  $kod = esc($s['id']);
  $durumUrl = "/odeme/durum/{$s['id']}?k={$s['key']}"; // id ve anahtar yalnız harf/rakam
  $sonucUrl = "/odeme/sonuc/{$s['id']}?k={$s['key']}";
  $body = <<<HTML

  {$_(pageHead('Güvenli ödeme', '', 'Ödeme'))}
  <section class="pay-sec"><div class="wrap pay-grid">
    <aside class="sum-box pay-sum">
      <h2>Sipariş özeti</h2>
      <dl class="summary"><dt>Ürün / hizmet</dt><dd>{$_(OFF . esc($s['urun']) . ON)}</dd><dt>Ad soyad</dt><dd>{$_(OFF . esc($s['ad']) . ON)}</dd><dt>E-posta</dt><dd>{$_(OFF . esc($s['email']) . ON)}</dd><dt>Tutar</dt><dd class="total">{$_(OFF . $tutar . ON)}</dd></dl>
      <p class="small muted">Fiyatlara KDV dahildir.</p>
      <div class="trust"><span>3D Secure</span><span>256-bit SSL</span><span>Shopier</span></div>
      <p class="small muted">Kart bilgileriniz bu siteye gelmez; ödeme Shopier’in güvenli ödeme sayfasında yapılır.</p>
    </aside>
    <div class="pay-main shopier-pay">
      <ol class="shopier-steps">
        <li><b>Ödeme kodunuzu kopyalayın</b><div class="pay-code"><code data-kod>{$_(OFF . $kod . ON)}</code><button type="button" class="btn btn-line" data-kopyala>Kopyala</button></div></li>
        <li><b>Shopier’de ödemeyi yapın.</b> Açılan sayfada e-posta olarak <b>{$_(OFF . esc($s['email']) . ON)}</b> adresini yazın ve ödeme kodunu “sipariş notu” alanına yapıştırın.</li>
        <li><b>Bu sayfaya geri dönün.</b> Ödemeniz bize ulaştığında bu sayfa kendiliğinden yenilenir. Ekibimiz sizi telefonla arayıp saati netleştirecek.</li>
      </ol>
      <div class="btn-row"><a class="btn btn-gold btn-lg" href="{$_(esc($link))}" target="_blank" rel="noopener" data-odeme-git>Shopier’de öde · {$_(OFF . $tutar . ON)}</a></div>
      <p class="small muted" data-bekle hidden>Ödemeniz bekleniyor… Ödemeyi tamamladıysanız bu sayfa birkaç saniye içinde yenilenecek.</p>
      <p class="small">Sorun olursa <a href="{$_(wa('Merhaba, sitede ödeme yaparken sorun yaşadım. Ödeme kodu: ' . $s['id']))}" target="_blank" rel="noopener">WhatsApp’tan yazın</a>.</p>
    </div>
  </div></section>
HTML;
  $js = <<<JS
<script>
(()=>{const kod=document.querySelector('[data-kod]').textContent.trim();
document.querySelector('[data-kopyala]').addEventListener('click',e=>{navigator.clipboard&&navigator.clipboard.writeText(kod);e.target.textContent='Kopyalandı ✓';});
document.querySelector('[data-odeme-git]').addEventListener('click',()=>{navigator.clipboard&&navigator.clipboard.writeText(kod).catch(()=>{});document.querySelector('[data-bekle]').hidden=false;});
const kontrol=()=>fetch('$durumUrl',{cache:'no-store'}).then(r=>r.json()).then(j=>{if(j.durum&&j.durum!=='bekliyor')location.href='$sonucUrl';}).catch(()=>{});
setInterval(kontrol,5000);document.addEventListener('visibilitychange',()=>{if(!document.hidden)kontrol();});})();
</script>
JS;
  return layout(['title' => 'Güvenli ödeme', 'path' => '/odeme', 'body' => $body, 'noindex' => true, 'noDuyuru' => true, 'scripts' => $js]);
}

/* ---------- Üyeliğin ilk ödemesi: kart formu (doğrudan PayTR'ye gönderilir, kart saklanır) ---------- */
function page_odemeKart(array $s, array $f): string {
  $_ = fn($x) => $x;
  $gizli = join_map(array_keys($f), fn($k) => '<input type="hidden" name="' . esc($k) . '" value="' . esc($f[$k]) . '">');
  $yil = (int)date('y');
  $yillar = join_map(range($yil, $yil + 12), fn($y) => '<option value="' . $y . '">20' . $y . '</option>');
  $aylar = join_map(range(1, 12), fn($m) => '<option value="' . $m . '">' . sprintf('%02d', $m) . '</option>');
  $tutar = tl($s['kurus'] / 100);
  $test = Odeme::test() === '1' ? '<p class="pay-test">Deneme modu: gerçek para çekilmez.</p>' : '';
  $body = <<<HTML

  {$_(pageHead('Üyelik ödemesi', '', 'Ödeme'))}
  <section class="pay-sec"><div class="wrap pay-grid">
    <aside class="sum-box pay-sum">
      <h2>Sipariş özeti</h2>
      <dl class="summary"><dt>Ürün</dt><dd>{$_(OFF . esc($s['urun']) . ON)}</dd><dt>Tutar</dt><dd class="total">{$_(OFF . $tutar . ON)}</dd><dt>Yenileme</dt><dd>Her ay otomatik</dd></dl>
      <p class="small muted">Kartınız, sonraki aylarda üyelik ücretinin alınabilmesi için PayTR’de güvenle saklanır; bu sitede saklanmaz. Otomatik yenilemeyi hesabınızdan istediğiniz zaman kapatabilirsiniz.</p>
      <div class="trust"><span>3D Secure</span><span>256-bit SSL</span><span>PayTR</span></div>
      $test
    </aside>
    <div class="pay-main">
      <form class="form card-form" method="post" action="https://www.paytr.com/odeme" autocomplete="on" data-card-form>
        $gizli
        <label>Kart üzerindeki ad soyad<input name="cc_owner" autocomplete="cc-name" maxlength="50" required></label>
        <label>Kart numarası<input name="card_number" inputmode="numeric" autocomplete="cc-number" maxlength="19" placeholder="0000 0000 0000 0000" required></label>
        <div class="row row-3">
          <label>Ay<select name="expiry_month" autocomplete="cc-exp-month" required>$aylar</select></label>
          <label>Yıl<select name="expiry_year" autocomplete="cc-exp-year" required>$yillar</select></label>
          <label>CVV<input name="cvv" inputmode="numeric" autocomplete="cc-csc" maxlength="4" required></label>
        </div>
        <button class="btn btn-gold btn-lg">{$_(OFF . $tutar . ON)} öde</button>
        <p class="small muted">Ödeme bankanızın 3D Secure doğrulamasıyla tamamlanır.</p>
      </form>
    </div>
  </div></section>
HTML;
  $js = '<script>document.querySelector("[data-card-form]")?.addEventListener("submit",e=>{const n=e.target.card_number;n.value=n.value.replace(/\\D/g,"");});</script>';
  return layout(['title' => 'Üyelik ödemesi', 'path' => '/odeme', 'body' => $body, 'noindex' => true, 'noDuyuru' => true, 'scripts' => $js]);
}

/* ---------- Ödeme sonucu ---------- */
function page_odemeSonuc(array $s, bool $hataDondu): string {
  $_ = fn($x) => $x;
  $durum = $s['durum'];
  if ($durum === 'odendi') {
    $git = in_array($s['tur'], ['uyelik', 'uyelik-yenileme'], true) ? '<a class="btn btn-gold" href="/uye">Üye alanına git</a>' : '';
    if ($s['tur'] === 'randevu' && ($b = Booking::find($s['ref']))) return $b['status'] === 'paid' ? page_odendi($b) : page_onay($b);
    return layout(['title' => 'Ödeme alındı', 'path' => '/odeme', 'noindex' => true, 'body' => okHero('Ödemeniz alındı.', OFF . esc($s['urun']) . ' · ' . tl($s['kurus'] / 100) . ON,
      "\n      <div class=\"btn-row load-in\" style=\"--d:350ms\">$git<a class=\"btn btn-line-light\" href=\"/\">Ana sayfa</a></div>")]);
  }
  if ($durum === 'bekliyor' && !$hataDondu) {
    // Bildirim birkaç saniye içinde gelir; sayfa kendini yeniler
    $body = okHero('Ödemeniz doğrulanıyor…', 'Bu sayfa birkaç saniye içinde kendiliğinden yenilenecek.', '');
    return layout(['title' => 'Ödeme doğrulanıyor', 'path' => '/odeme', 'noindex' => true, 'body' => $body, 'head' => '<meta http-equiv="refresh" content="4">']);
  }
  $geri = $s['tur'] === 'randevu' ? '/randevu' : '/uyelik';
  $body = <<<HTML

  {$_(pageHead('Ödeme tamamlanamadı', 'Kartınızdan çekim yapılmadı. Bilgileri kontrol edip tekrar deneyebilir ya da başka bir kart kullanabilirsiniz.', 'Ödeme'))}
  <section><div class="wrap narrow">
    <div class="btn-row"><a class="btn btn-violet" href="$geri">Tekrar dene</a><a class="btn btn-wa" href="{$_(wa('Merhaba, sitede ödeme yaparken sorun yaşadım. Sipariş no: ' . $s['id']))}" target="_blank" rel="noopener">{$_(WA_ICON)} WhatsApp’tan yazın</a></div>
  </div></section>
HTML;
  return layout(['title' => 'Ödeme tamamlanamadı', 'path' => '/odeme', 'noindex' => true, 'body' => $body]);
}

/* ---------- Üyelik tanıtım sayfası ---------- */
function page_uyelik(?array $u, ?string $hata = null): string {
  $_ = fn($x) => $x;
  $a = Uye::ayar();
  $fiyat = OFF . tl($a['ucret']) . ON;
  $egitim = count(Uye::icerik('egitimler')); $kitap = count(array_filter(Kitap::liste(), fn($k) => $k['durum'] === 'yayinda'));
  $otomatik = Odeme::otomatik();
  if (!Uye::satista()) {
    $cta = '<p class="muted">Üyelik çok yakında açılıyor. Haber almak için WhatsApp’tan yazabilirsiniz.</p><div class="btn-row"><a class="btn btn-wa" href="' . wa('Merhaba, aylık üyelik açılınca haber almak istiyorum.') . '" target="_blank" rel="noopener">' . WA_ICON . ' Haber ver</a></div>';
  } elseif (Uye::erisim($u)) {
    $cta = '<p>Üyeliğiniz <b>' . OFF . date('d.m.Y', Uye::bitis($u)) . ON . '</b> tarihine kadar aktif.</p><div class="btn-row"><a class="btn btn-gold" href="/uye">Üye alanına git</a><a class="btn btn-line" href="/hesap">Hesabım</a></div>';
  } elseif (!$u) {
    $cta = '<div class="btn-row"><a class="btn btn-gold btn-lg" href="/uye/kayit?sonra=/uyelik">Üye ol</a><a class="btn btn-line" href="/uye/giris?sonra=/uyelik">Hesabım var, giriş yap</a></div>';
  } else {
    $yen = $otomatik ? 'Üyeliğiniz her ay aynı karttan otomatik yenilenir; yenilemeyi hesabınızdan istediğiniz zaman kapatabilirsiniz. ' : '';
    $cta = '<form class="form uyelik-form" method="post" action="/uyelik/basla">' . ($hata ? '<p class="form-error">' . esc($hata) . '</p>' : '') . '
      <label class="check"><input type="checkbox" name="agree" required><span>Okudum ve kabul ediyorum: <a href="/yasal#onbilgi" target="_blank">Ön bilgilendirme formu</a>, <a href="/yasal#mesafeli" target="_blank">mesafeli satış sözleşmesi</a>, <a href="/yasal#uyelik" target="_blank">üyelik koşulları</a>.</span></label>
      <label class="check"><input type="checkbox" name="dijital" required><span>Dijital içeriğe ödemeden hemen sonra erişim sağlanacağını ve bu nedenle cayma hakkımın bulunmadığını kabul ediyorum.</span></label>
      <p class="small muted">' . $yen . '</p>
      <button class="btn btn-gold btn-lg">' . $fiyat . ' öde ve başla</button></form>';
  }
  $body = <<<HTML

  {$_(pageHead('Aylık üyelik', 'Aynur Tümen’in eğitim videolarına ve dijital kitaplarına bir ay boyunca sınırsız erişim.', 'Üyelik'))}
  <section><div class="wrap uyelik-grid">
    <div class="uyelik-kart reveal">
      <p class="uyelik-fiyat"><b>$fiyat</b><span>/ {$_(OFF . $a['gun'] . ON)} gün</span></p>
      <ul class="uyelik-liste">
        <li>Tüm eğitim videoları</li>
        <li>Dijital kitaplar: Aşk Kodları, Para Kodları, Cinsel Kodlar</li>
        <li>Yeni eklenen içerikler üyelik süresince otomatik açılır</li>
        <li>Telefon, tablet ve bilgisayardan izleme ve okuma</li>
      </ul>
      $cta
    </div>
    <div class="prose reveal">
      <h2>Nasıl çalışır?</h2>
      <ol class="how"><li><b>Hesap oluşturun.</b> E-posta adresiniz ve bir şifreyle.</li><li><b>Ödemeyi yapın.</b> Kartla, güvenli ödeme sayfasında.</li><li><b>Hemen başlayın.</b> Üye alanında tüm videolar ve kitaplar açılır.</li></ol>
      <p class="small muted">İçerikler kişisel kullanım içindir: indirilemez, kopyalanamaz ve paylaşılamaz. Hesabınız aynı anda tek cihazda açık kalır.</p>
    </div>
  </div></section>
HTML;
  return layout(['title' => 'Aylık Üyelik: Eğitim Videoları ve Dijital Kitaplar', 'path' => '/uyelik', 'body' => $body, 'description' => 'Aynur Tümen’in eğitim videolarına ve dijital kitaplarına bir ay boyunca sınırsız erişim.']);
}

/* ---------- Üye girişi / kayıt ---------- */
function page_uyeForm(string $tur, array $deger = [], array $hatalar = [], string $sonra = '/uye'): string {
  $_ = fn($x) => $x;
  $h = $hatalar ? '<p class="form-error">' . join_map($hatalar, fn($x) => esc($x) . ' ') . '</p>' : '';
  $v = fn($k) => esc($deger[$k] ?? '');
  $sn = esc($sonra);
  if ($tur === 'kayit') {
    $form = <<<HTML
<form class="form uye-form" method="post" action="/uye/kayit">$h
      <input type="hidden" name="sonra" value="$sn">
      <label>Ad soyad<input name="ad" autocomplete="name" value="{$v('ad')}" required></label>
      <label>E-posta<input name="email" type="email" autocomplete="email" value="{$v('email')}" required></label>
      <label>Telefon (WhatsApp)<input name="tel" type="tel" autocomplete="tel" placeholder="05xx xxx xx xx" value="{$v('tel')}" required></label>
      <label>Şifre <span class="muted">(en az 8 karakter)</span><input name="sifre" type="password" autocomplete="new-password" minlength="8" required></label>
      <label class="check"><input type="checkbox" name="kvkk" required><span>Kişisel verilerimin üyeliğin yürütülmesi için işlenmesini onaylıyorum. <a href="/yasal#kvkk" target="_blank">KVKK aydınlatma metni</a></span></label>
      <label class="check"><input type="checkbox" name="izin"><span>Yeni içerik ve etkinliklerden e-posta ve WhatsApp ile haberdar olmak istiyorum.</span></label>
      <button class="btn btn-violet">Hesap oluştur</button>
      <p class="small">Hesabınız var mı? <a href="/uye/giris?sonra=$sn">Giriş yapın</a></p>
    </form>
HTML;
    $baslik = 'Hesap oluştur';
  } else {
    $unuttum = mail_on() ? '<a href="/uye/sifre-unuttum">Şifremi unuttum</a>' : '<a href="' . wa('Merhaba, üyelik hesabımın şifresini unuttum.') . '" target="_blank" rel="noopener">Şifremi unuttum</a>';
    $form = <<<HTML
<form class="form uye-form" method="post" action="/uye/giris">$h
      <input type="hidden" name="sonra" value="$sn">
      <label>E-posta ya da kullanıcı adı<input name="email" type="text" inputmode="email" autocomplete="username" autocapitalize="none" spellcheck="false" value="{$v('email')}" required autofocus></label>
      <label>Şifre<input name="sifre" type="password" autocomplete="current-password" required></label>
      <button class="btn btn-violet">Giriş yap</button>
      <p class="small">$unuttum · Hesabınız yok mu? <a href="/uye/kayit?sonra=$sn">Üye olun</a></p>
    </form>
HTML;
    $baslik = 'Üye girişi';
  }
  $body = "\n  " . pageHead($baslik, '', 'Üyelik') . "\n  <section><div class=\"wrap narrow\">$form</div></section>";
  return layout(['title' => $baslik, 'path' => '/uye/' . $tur, 'body' => $body, 'noindex' => true]);
}

function page_sifre(string $mod, array $o = []): string {
  $_ = fn($x) => $x;
  $h = !empty($o['hata']) ? '<p class="form-error">' . esc($o['hata']) . '</p>' : '';
  if ($mod === 'unuttum') {
    $form = !empty($o['gonderildi']) ? '<p>Bu e-postaya kayıtlı bir hesap varsa şifre yenileme bağlantısı gönderildi. Gelen kutunuzu (ve istenmeyen klasörünü) kontrol edin.</p>'
      : '<form class="form uye-form" method="post" action="/uye/sifre-unuttum">' . $h . '<label>E-posta<input name="email" type="email" required></label><button class="btn btn-violet">Bağlantı gönder</button></form>';
    $t = 'Şifremi unuttum';
  } else {
    $form = '<form class="form uye-form" method="post" action="/uye/sifre">' . $h . '<input type="hidden" name="u" value="' . esc($o['u'] ?? '') . '"><input type="hidden" name="t" value="' . esc($o['t'] ?? '') . '"><label>Yeni şifre <span class="muted">(en az 8 karakter)</span><input name="sifre" type="password" minlength="8" autocomplete="new-password" required></label><button class="btn btn-violet">Şifreyi kaydet</button></form>';
    $t = 'Yeni şifre';
  }
  return layout(['title' => $t, 'path' => '/uye/sifre', 'noindex' => true, 'body' => "\n  " . pageHead($t, '', 'Üyelik') . "\n  <section><div class=\"wrap narrow\">$form</div></section>"]);
}

/* ---------- Hesabım ---------- */
function page_hesap(array $u): string {
  $_ = fn($x) => $x;
  $ab = $u['abonelik'] ?? null;
  $erisim = Uye::erisim($u);
  $bit = $ab && !empty($ab['bitis']) ? OFF . date('d.m.Y', strtotime($ab['bitis'])) . ON : '—';
  if (!$ab) $durum = '<p>Henüz üyeliğiniz yok.</p><a class="btn btn-gold" href="/uyelik">Üyeliği başlat</a>';
  elseif ($erisim) {
    $oto = !empty($ab['otomatik']);
    $durum = '<p>Üyeliğiniz <b>' . $bit . '</b> tarihine kadar aktif.</p>'
      . ($oto ? '<p>Otomatik yenileme açık' . (!empty($ab['kart']) ? ' (' . OFF . esc($ab['kart']) . ON . ')' : '') . '. Bir sonraki ücret bitiş tarihinde alınır.</p>
        <form method="post" action="/hesap/yenileme" onsubmit="return confirm(\'Otomatik yenileme kapatılsın mı? Üyeliğiniz bitiş tarihine kadar sürer.\')"><input type="hidden" name="ac" value="0"><button class="btn btn-line">Otomatik yenilemeyi kapat</button></form>'
      : '<p>Otomatik yenileme kapalı; üyeliğiniz bitiş tarihinde sona erer.</p>' . (!empty($ab['ctoken']) && Odeme::otomatik() ? '<form method="post" action="/hesap/yenileme"><input type="hidden" name="ac" value="1"><button class="btn btn-line">Otomatik yenilemeyi aç</button></form>' : '<a class="btn btn-line" href="/uyelik">Şimdi uzat</a>'))
      . '<div class="btn-row"><a class="btn btn-gold" href="/uye">Üye alanına git</a><a class="btn btn-line" href="/uye#kitaplar">Kitaplarım</a></div>';
  } else $durum = '<p>Üyeliğiniz ' . $bit . ' tarihinde sona erdi.' . (($ab['durum'] ?? '') === 'odeme-alinamadi' ? ' Kayıtlı kartınızdan ücret alınamadı.' : '') . '</p><a class="btn btn-gold" href="/uyelik">Üyeliği yenile</a>';
  $body = <<<HTML

  {$_(pageHead('Hesabım', '', 'Hesabım'))}
  <section><div class="wrap narrow hesap">
    <div class="sum-box"><h2>Üyelik</h2>$durum</div>
    <div class="sum-box"><h2>Bilgilerim</h2><dl class="summary"><dt>Ad soyad</dt><dd>{$_(OFF . esc($u['ad']) . ON)}</dd><dt>E-posta</dt><dd>{$_(OFF . esc($u['email']) . ON)}</dd><dt>Telefon</dt><dd>{$_(OFF . esc($u['tel']) . ON)}</dd></dl>
      <div class="btn-row"><a class="btn btn-line" href="/uye/cikis">Çıkış yap</a></div></div>
  </div></section>
HTML;
  return layout(['title' => 'Hesabım', 'path' => '/hesap', 'body' => $body, 'noindex' => true]);
}

/* ---------- Üye alanı ---------- */
function page_uyeAlani(?array $u): string {
  $_ = fn($x) => $x;
  $okur = $u ? 'u:' . $u['id'] : 'admin';
  $videolar = Uye::icerik('egitimler');
  $kitaplar = Kitap::liste();
  if ($u) $kitaplar = array_values(array_filter($kitaplar, fn($k) => $k['durum'] !== 'gizli'));
  $bk = []; foreach (books() as $b) $bk[$b['id']] = $b;
  $v = $videolar ? join_map($videolar, fn($x) => '<a class="uye-kart" href="/uye/izle/' . esc($x['id']) . '"><b>' . esc($x['baslik']) . '</b>' . (!empty($x['sure']) ? '<small>' . esc($x['sure']) . '</small>' : '') . '</a>')
    : '<p class="muted">Eğitim videoları hazırlanıyor. Yayına alındıkça burada görünecek.</p>';
  $k = join_map($kitaplar, function ($x) use ($bk, $okur) {
    $b = $bk[$x['id']] ?? ['id' => $x['id'], 'title' => $x['baslik'], 'colors' => ['#7B4BB5', '#2D1D63']];
    $b['title'] = $x['baslik'];
    $kapak = '<div class="kitap-kapak">' . cover($b) . '</div>';
    if ($x['durum'] === 'yakinda' || $x['sayfa'] < 1) return '<div class="kitap-kart is-soon">' . $kapak . '<div class="kitap-bilgi"><b>' . esc($x['baslik']) . '</b><small>Yakında</small></div></div>';
    $yer = Kitap::yer($okur, $x['id']); $yuzde = (int)round(100 * $yer / max(1, $x['sayfa']));
    $alt = $yer > 1 ? 'Kaldığınız sayfa: ' . OFF . $yer . ' / ' . $x['sayfa'] . ON : OFF . $x['sayfa'] . ON . ' sayfa';
    return '<a class="kitap-kart" href="/uye/oku/' . esc($x['id']) . '">' . $kapak . '<div class="kitap-bilgi"><b>' . esc($x['baslik']) . '</b><small>' . $alt . '</small>'
      . ($yer > 1 ? '<span class="kitap-ilerleme" aria-hidden="true"><i style="width:' . $yuzde . '%"></i></span>' : '') . '<span class="btn btn-violet btn-xs">' . ($yer > 1 ? 'Devam et' : 'Oku') . '</span></div></a>';
  }) ?: '<p class="muted">Dijital kitaplar hazırlanıyor.</p>';
  $ust = $u ? 'Üyeliğiniz ' . OFF . date('d.m.Y', Uye::bitis($u)) . ON . ' tarihine kadar aktif.' : 'Yönetici önizlemesi: üyelerin göreceği sayfa.';
  $body = <<<HTML

  {$_(pageHead('Üye alanı', $ust, 'Üye alanı'))}
  <section><div class="wrap">
    <h2 id="kitaplar">Dijital kitaplar</h2><div class="kitap-grid">$k</div>
    <h2 class="about-h">Eğitim videoları</h2><div class="uye-grid">$v</div>
    <p class="small muted">İçerikler kişisel kullanım içindir; indirilemez, kaydedilemez ve paylaşılamaz. Kitap sayfalarında adınız ve e-posta adresiniz silik olarak görünür.</p>
    <div class="btn-row"><a class="btn btn-line" href="/hesap">Hesabım</a><a class="btn btn-line" href="/uye/cikis">Çıkış yap</a></div>
  </div></section>
HTML;
  return layout(['title' => 'Üye alanı', 'path' => '/uye', 'body' => $body, 'noindex' => true]);
}

/* ---------- Sözleşme ve bilgilendirme metinleri (yasal sayfasına eklenir) ---------- */
function yasal_satis(): string {
  $s = Odeme::satici();
  $bilgi = Odeme::saticiTamam() ? satici_satir() : 'Satıcı bilgileri ödeme sistemi açılmadan önce burada yayımlanacaktır.';
  $a = Uye::ayar();
  $ucret = tl($a['ucret']);
  $shopier = Odeme::shopier();
  $odemeCumle = $shopier
    ? 'Ödeme kredi veya banka kartıyla, Shopier ödeme altyapısıyla alınır. Kart bilgileri bu sitede saklanmaz.'
    : 'Ödeme kredi veya banka kartıyla, TCMB lisanslı ödeme kuruluşu PayTR altyapısıyla alınır. Kart bilgileri bu sitede saklanmaz.';
  $uyelikMadde = $shopier
    ? "Üyelik ücreti $ucret olup her ödeme {$a['gun']} günlük erişim sağlar; üyelik otomatik olarak yenilenmez ve karttan kendiliğinden ücret alınmaz. Süre bitmeden Alıcı’ya yenileme bağlantısı gönderilir; Alıcı yenilemezse üyelik dönem sonunda sona erer. Ödenmiş dönem için kısmi iade yapılmaz."
    : "Üyelik ücreti $ucret olup her {$a['gun']} günde bir, aynı karttan otomatik olarak yenilenir. Alıcı otomatik yenilemeyi “Hesabım” sayfasından istediği zaman kapatabilir; bu durumda üyelik ödenmiş dönemin sonuna kadar sürer ve yeni ücret alınmaz. Ödenmiş dönem için kısmi iade yapılmaz. Kayıtlı karttan ücret alınamazsa üyelik dönem sonunda sona erer.";
  $yenilemeLi = $shopier
    ? 'Üyelik otomatik yenilenmez; süreniz bitmeden size yenileme bağlantısı gönderilir.'
    : 'Otomatik yenilemeyi istediğiniz zaman “Hesabım” sayfasından kapatabilirsiniz; üyeliğiniz ödenmiş dönemin sonuna kadar sürer.';
  return <<<HTML

    <h2 id="onbilgi">Ön bilgilendirme formu</h2>
    <p><b>Satıcı / hizmet sağlayıcı:</b> $bilgi</p>
    <p><b>Konu:</b> Sitede satın alınan bireysel seans, danışmanlık, eğitim ve etkinlik hizmetleri ile aylık üyelik ve dijital içerikler (eğitim videoları ve dijital kitaplar).</p>
    <p><b>Fiyat ve ödeme:</b> Ödeme sayfasında gösterilen tutar, KDV dahil toplam bedeldir; ek ücret alınmaz. $odemeCumle</p>
    <p><b>İfa:</b> Seans ve etkinlikler seçilen tarih ve saatte online ya da yüz yüze verilir. Bireysel seanslarda ödemeden sonra Alıcı telefonla aranarak saat teyit edilir; saat iki tarafın onayıyla değiştirilebilir, uygun bir saatte anlaşılamazsa ödenen bedelin tamamı iade edilir; online görüşme bağlantısı ve yüz yüze çalışmaların adresi ödemeden sonra iletilir. Üyelik ve dijital içeriklere ödeme onaylanır onaylanmaz üye alanından erişilir.</p>
    <p><b>Cayma hakkı:</b> Mesafeli Sözleşmeler Yönetmeliği’nin 15. maddesi uyarınca; elektronik ortamda anında ifa edilen hizmetlerde ve anında teslim edilen gayrimaddi mallarda (üyelik, eğitim videoları, dijital kitaplar) ve tüketicinin onayıyla cayma süresi dolmadan ifasına başlanan hizmetlerde cayma hakkı bulunmaz. Seans ve etkinliklerde iptal ve iade aşağıdaki “İptal ve iade” koşullarına göre yapılır.</p>
    <p><b>Şikâyet ve itiraz:</b> Başvurularınızı yukarıdaki iletişim bilgilerinden yapabilirsiniz. Uyuşmazlıklarda, Ticaret Bakanlığınca her yıl ilan edilen parasal sınırlar dahilinde tüketicinin yerleşim yerindeki veya işlemin yapıldığı yerdeki Tüketici Hakem Heyetleri ve Tüketici Mahkemeleri yetkilidir.</p>

    <h2 id="mesafeli">Mesafeli satış sözleşmesi</h2>
    <p><b>1. Taraflar.</b> Satıcı: $bilgi. Alıcı: Sitede sipariş veren ve sipariş sırasında ad, e-posta ve telefon bilgilerini bildiren kişi.</p>
    <p><b>2. Konu.</b> Bu sözleşme, Alıcı’nın sitede seçtiği hizmet ya da dijital içeriğin satışı ve ifasına ilişkin tarafların hak ve yükümlülüklerini 6502 sayılı Tüketicinin Korunması Hakkında Kanun ve Mesafeli Sözleşmeler Yönetmeliği’ne göre düzenler. Hizmetin adı, tarihi ve bedeli ödeme sayfasındaki sipariş özetinde yer alır ve sözleşmenin parçasıdır.</p>
    <p><b>3. Bedel ve ödeme.</b> Sipariş özetindeki tutar KDV dahildir ve kartla ödenir. Taksit seçeneği sunulursa taksit sayısı ve varsa vade farkı ödeme sayfasında, ödeme onaylanmadan önce gösterilir.</p>
    <p><b>4. İfa.</b> Seans ve etkinlikler belirlenen tarih ve saatte gerçekleştirilir. Dijital içerikler ödeme onayıyla erişime açılır. Satıcı, mücbir sebeplerle ya da sağlık nedeniyle gerçekleştirilemeyen seans ve etkinlikleri Alıcı ile birlikte belirlenecek yeni bir tarihe erteler; Alıcı ertelemeyi kabul etmezse ödenen bedel 14 gün içinde iade edilir.</p>
    <p><b>5. Aylık üyelik.</b> $uyelikMadde</p>
    <p><b>6. Cayma hakkı.</b> Ön bilgilendirme formundaki cayma hakkı istisnaları uygulanır. Alıcı, dijital içeriğin ödemeyle birlikte hemen ifa edileceğini ve cayma hakkını kaybedeceğini sipariş sırasında ayrıca onaylar.</p>
    <p><b>7. Fikrî haklar.</b> Videolar, kitaplar ve tüm içerikler 5846 sayılı Fikir ve Sanat Eserleri Kanunu kapsamında Satıcı’ya aittir. Alıcı içerikleri yalnızca kişisel olarak izleyip okuyabilir; kaydetmesi, kopyalaması, çoğaltması, paylaşması ya da hesabını başkasına kullandırması yasaktır. Bu durumda Satıcı üyeliği iade yapmaksızın sonlandırabilir ve yasal haklarını saklı tutar.</p>
    <p><b>8. Uyuşmazlık.</b> Ön bilgilendirme formundaki yetkili merciler geçerlidir. Alıcı, siparişi tamamlamadan önce bu sözleşmeyi ve ön bilgilendirme formunu okuyup elektronik ortamda onaylar; sözleşme e-posta adresine de gönderilir.</p>

    <h2 id="uyelik">Üyelik koşulları</h2>
    <ul><li>Üyelik kişiseldir. Hesap aynı anda tek cihazda açık kalır; başka bir cihazdan giriş yapıldığında önceki oturum kapanır.</li>
      <li>Videolar ve kitaplar indirilemez; yalnızca site üzerinden izlenir ve okunur. Ekran kaydı almak, içeriği çoğaltmak ya da paylaşmak yasaktır.</li>
      <li>$yenilemeLi</li>
      <li>Ücret değişikliği olursa en az 30 gün önce e-postayla bildirilir; yeni ücret bir sonraki dönemden itibaren uygulanır.</li></ul>
HTML;
}
