<?php
// Aşama 30: Üye alanı dijital kitap okuyucusu ve yönetim paneli kitap yükleme sayfası

// Okuyucu arayüz metinleri (okuyucu sayfası çeviri katmanından geçmez; dil burada seçilir)
function okuyucu_metin(): array {
  $m = [
    'tr' => ['yukleniyor' => 'Kitap açılıyor', 'geri' => 'Üye alanına dön', 'onceki' => 'Önceki sayfa', 'sonraki' => 'Sonraki sayfa', 'bas' => 'Başa dön', 'buyut' => 'Büyüt', 'tam' => 'Tam ekran', 'git' => 'Sayfaya git',
      'devam' => 'Kaldığınız yerden devam ediyorsunuz: sayfa {s}', 'bastan' => 'Baştan başla', 'perde' => 'Okumaya devam etmek için dokunun', 'hizli' => 'Sayfalar biraz yavaş açılıyor, birkaç saniye bekleyin.',
      'oturum' => 'Oturumunuz kapandı (hesap başka bir cihazda açılmış olabilir). Yeniden giriş yapın.', 'hata' => 'Sayfa açılamadı. İnternet bağlantınızı kontrol edin.', 'kapat' => 'Kapat', 'ipucu' => 'Köşeden çekerek ya da oklarla sayfa çevirin', 'kisisel' => 'Kişisel kullanım içindir · indirilemez, paylaşılamaz'],
    'en' => ['yukleniyor' => 'Opening the book', 'geri' => 'Back to members area', 'onceki' => 'Previous page', 'sonraki' => 'Next page', 'bas' => 'Back to start', 'buyut' => 'Zoom', 'tam' => 'Full screen', 'git' => 'Go to page',
      'devam' => 'Continuing where you left off: page {s}', 'bastan' => 'Start over', 'perde' => 'Tap to continue reading', 'hizli' => 'Pages are opening a little slowly, please wait a few seconds.',
      'oturum' => 'Your session has ended (the account may have been opened on another device). Please sign in again.', 'hata' => 'The page could not be opened. Please check your connection.', 'kapat' => 'Close', 'ipucu' => 'Drag a corner or use the arrows to turn pages', 'kisisel' => 'For personal use only · cannot be downloaded or shared'],
    'ru' => ['yukleniyor' => 'Книга открывается', 'geri' => 'Назад в раздел участника', 'onceki' => 'Предыдущая страница', 'sonraki' => 'Следующая страница', 'bas' => 'В начало', 'buyut' => 'Увеличить', 'tam' => 'Во весь экран', 'git' => 'Перейти к странице',
      'devam' => 'Вы продолжаете с того места, где остановились: страница {s}', 'bastan' => 'Начать сначала', 'perde' => 'Нажмите, чтобы продолжить чтение', 'hizli' => 'Страницы открываются медленнее, подождите несколько секунд.',
      'oturum' => 'Сеанс завершён (аккаунт мог быть открыт на другом устройстве). Войдите снова.', 'hata' => 'Не удалось открыть страницу. Проверьте подключение.', 'kapat' => 'Закрыть', 'ipucu' => 'Перелистывайте, потянув за угол, или стрелками', 'kisisel' => 'Только для личного использования · скачивание и распространение запрещены'],
    'de' => ['yukleniyor' => 'Das Buch wird geöffnet', 'geri' => 'Zurück zum Mitgliederbereich', 'onceki' => 'Vorherige Seite', 'sonraki' => 'Nächste Seite', 'bas' => 'Zum Anfang', 'buyut' => 'Vergrößern', 'tam' => 'Vollbild', 'git' => 'Zur Seite',
      'devam' => 'Sie lesen dort weiter, wo Sie aufgehört haben: Seite {s}', 'bastan' => 'Von vorn beginnen', 'perde' => 'Tippen, um weiterzulesen', 'hizli' => 'Die Seiten öffnen sich etwas langsamer, bitte warten Sie einige Sekunden.',
      'oturum' => 'Ihre Sitzung wurde beendet (das Konto wurde evtl. auf einem anderen Gerät geöffnet). Bitte melden Sie sich erneut an.', 'hata' => 'Die Seite konnte nicht geöffnet werden. Bitte prüfen Sie Ihre Verbindung.', 'kapat' => 'Schließen', 'ipucu' => 'Ecke ziehen oder Pfeile nutzen, um umzublättern', 'kisisel' => 'Nur zum persönlichen Gebrauch · kein Download, keine Weitergabe'],
  ];
  return $m[I18n::lang()] ?? $m['tr'];
}

function page_okuyucu(array $k, array $okur, string $tok, int $bas): string {
  $j = JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_HEX_AMP;
  $t = okuyucu_metin();
  $ayar = json_encode([
    'id' => $k['id'], 'n' => $k['sayfa'], 'en' => $k['en'] ?: 1000, 'boy' => $k['boy'] ?: 1553, 'tok' => $tok, 'bas' => max(1, min($k['sayfa'], $bas)),
    'filigran' => trim($okur['ad'] . ($okur['email'] !== '' ? ' · ' . $okur['email'] : '')),
    'marka' => 'aynurtumen.com.tr · @aynurtumen', 'giris' => I18n::prefix('/uye/giris?sonra=/uye'), 't' => $t,
  ], $j);
  $geri = esc(I18n::prefix('/uye'));
  $baslik = esc($k['baslik']);
  $lang = esc(I18n::lang());
  // Okuyucu dosyaları değişince telefon önbelleği eski sürümü kullanmasın: sürüm bu dosyaların tarihinden
  $v = base_convert((string)max((int)@filemtime(PUBLIC_DIR . '/js/okuyucu.js'), (int)@filemtime(PUBLIC_DIR . '/js/vendor/page-flip-2.0.7.browser.js'), (int)@filemtime(__FILE__)), 10, 36);
  return <<<HTML
<!doctype html>
<html lang="$lang">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
<meta name="robots" content="noindex, nofollow, noarchive">
<title>$baslik · Aynur Tümen</title>
<link rel="icon" href="/favicon.svg">
<style>
@font-face{font-family:'Fraunces';font-weight:100 900;font-display:swap;src:url(/fonts/fraunces-latin-ext-wght-normal.woff2) format('woff2');unicode-range:U+0100-02BA,U+1E00-1EFF}
@font-face{font-family:'Fraunces';font-weight:100 900;font-display:swap;src:url(/fonts/fraunces-latin-wght-normal.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+2000-206F}
@font-face{font-family:'Manrope';font-weight:200 800;font-display:swap;src:url(/fonts/manrope-latin-ext-wght-normal.woff2) format('woff2');unicode-range:U+0100-02BA,U+1E00-1EFF}
@font-face{font-family:'Manrope';font-weight:200 800;font-display:swap;src:url(/fonts/manrope-latin-wght-normal.woff2) format('woff2');unicode-range:U+0000-00FF,U+0131,U+0152-0153,U+2000-206F}
:root{--night:#1E1446;--night2:#2D1D63;--violet:#6B3FA0;--gold:#F0C26A;--ink:#22183F;--bar:rgba(255,255,255,.96)}
*{box-sizing:border-box}
html,body{margin:0;height:100%;overflow:hidden;background:radial-gradient(120% 90% at 50% 0%,#3a2780 0%,var(--night2) 42%,#140c33 100%) fixed;background-color:var(--night);font-family:Manrope,system-ui,-apple-system,"Segoe UI",sans-serif;color:#fff;-webkit-tap-highlight-color:transparent;
  -webkit-user-select:none;user-select:none;-webkit-touch-callout:none}
#ust{position:fixed;left:0;right:0;top:0;height:56px;display:flex;align-items:center;gap:10px;padding:0 14px;z-index:6}
#ust a{color:#fff;text-decoration:none;display:flex;align-items:center;gap:8px;font-size:14px;opacity:.85;padding:8px 10px;border-radius:10px}
#ust a:hover{opacity:1;background:rgba(255,255,255,.1)}
#ust h1{margin:0 auto;font:400 19px/1.2 Fraunces,Georgia,serif;letter-spacing:.01em;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;max-width:60vw;padding-right:90px}
#stage{position:fixed;inset:56px 0 76px 0;overflow:hidden;display:flex;align-items:center;justify-content:center;padding:10px 70px}
#zw{transform-origin:0 0;flex:none}#zw.anim{transition:transform .25s ease}#stage.zoomed{cursor:grab}#stage.zoomed.drag{cursor:grabbing}
#book{margin:0 auto;transition:transform .6s ease}
.page{background:#fffdf8;overflow:hidden}
.page canvas{position:absolute;inset:0;width:100%;height:100%;display:block;pointer-events:none}
.page .yuk{position:absolute;inset:0;display:grid;place-items:center;color:#b9b0cf;font-size:12px;letter-spacing:.2em}
.nav{position:fixed;top:50%;transform:translateY(-50%);width:50px;height:50px;border-radius:50%;border:0;display:flex;align-items:center;justify-content:center;background:rgba(255,255,255,.12);color:#fff;cursor:pointer;z-index:5;transition:background .2s,opacity .2s}
.nav:hover{background:rgba(255,255,255,.24)}.nav[disabled]{opacity:.15;cursor:default}
#prev{left:12px}#next{right:12px}
#bar{position:fixed;left:50%;bottom:14px;transform:translateX(-50%);display:flex;align-items:center;gap:4px;background:var(--bar);color:var(--ink);border-radius:14px;padding:6px 8px;box-shadow:0 10px 30px rgba(0,0,0,.35);z-index:6}
#bar button{border:0;background:transparent;color:var(--ink);width:40px;height:40px;border-radius:10px;cursor:pointer;display:grid;place-items:center}
#bar button:hover{background:#efeafa}
#bar svg{width:21px;height:21px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round}
#num{min-width:92px;text-align:center;font-size:14px;font-weight:700;font-variant-numeric:tabular-nums;border:0;background:transparent;color:var(--ink);cursor:pointer;border-radius:10px;height:40px}
#num:hover{background:#efeafa}
#bar .sep{width:1px;height:24px;background:#e2dcef;margin:0 4px}
#git{position:fixed;left:50%;bottom:78px;transform:translateX(-50%);background:#fff;color:var(--ink);border-radius:14px;padding:12px 14px;display:none;gap:10px;align-items:center;z-index:8;box-shadow:0 10px 30px rgba(0,0,0,.35);font-size:14px}
#git.on{display:flex}#git input[type=range]{width:min(52vw,320px);accent-color:var(--violet)}#git b{min-width:40px;text-align:center}
#loading{position:fixed;inset:0;display:grid;place-items:center;z-index:20;background:var(--night);transition:opacity .5s}
#loading .in{display:flex;flex-direction:column;align-items:center;gap:16px;font-size:13px;letter-spacing:.18em;text-transform:uppercase;color:rgba(255,255,255,.8)}
#loading .sp{width:38px;height:38px;border:3px solid rgba(255,255,255,.2);border-top-color:var(--gold);border-radius:50%;animation:r 1s linear infinite}@keyframes r{to{transform:rotate(360deg)}}
#toast{position:fixed;left:50%;top:66px;transform:translateX(-50%);width:max-content;background:#fff;color:var(--ink);font-size:14px;font-weight:600;padding:10px 12px 10px 16px;border-radius:12px;z-index:30;opacity:0;transition:opacity .3s;pointer-events:none;display:flex;gap:12px;align-items:center;max-width:92vw;box-shadow:0 10px 30px rgba(0,0,0,.3)}
#toast.on{opacity:1;pointer-events:auto}#toast button{border:0;background:#efeafa;color:#4B2A7B;font:inherit;font-weight:700;padding:6px 10px;border-radius:8px;cursor:pointer}
#perde{position:fixed;inset:0;z-index:40;background:rgba(20,12,51,.985);display:none;place-items:center;text-align:center;color:#fff;font:400 20px/1.4 Fraunces,Georgia,serif;padding:24px;cursor:pointer}
#perde.on{display:grid}#perde small{display:block;font:500 13px Manrope,sans-serif;opacity:.6;margin-top:10px}
#zoom{position:fixed;inset:0;z-index:25;background:rgba(14,8,36,.97);display:none;overflow:auto;-webkit-overflow-scrolling:touch}
#zoom.on{display:block}#zoom canvas{display:block;margin:70px auto 40px;max-width:none;box-shadow:0 10px 40px rgba(0,0,0,.5)}
#zoomBar{position:fixed;top:14px;right:14px;display:flex;gap:6px;z-index:26}
#zoomBar button{border:0;background:#fff;color:var(--ink);width:42px;height:42px;border-radius:10px;font-size:20px;font-weight:700;cursor:pointer}
#not{position:fixed;left:0;right:0;bottom:0;text-align:center;font-size:10.5px;opacity:.4;padding:2px;pointer-events:none}
@media (max-width:760px){#stage{inset:52px 0 72px 0;padding:6px 6px}.nav{display:none}#ust{height:52px}#ust a span{display:none}#ust h1{font-size:16px;padding-right:40px}#bar{bottom:12px;gap:2px;padding:5px 6px}#bar button{width:38px;height:38px}#not{display:none}}
@media print{body *{display:none!important}body:after{content:"Bu içerik yazdırılamaz.";display:block;color:#000;font:20px sans-serif;padding:40px}}
</style>
</head>
<body oncontextmenu="return false">
<div id="loading"><div class="in"><div class="sp"></div>{$t['yukleniyor']}</div></div>
<div id="ust"><a href="$geri"><svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M15 18l-6-6 6-6"/></svg><span>{$t['geri']}</span></a><h1>$baslik</h1></div>
<div id="stage"><div id="zw"><div id="book"></div></div></div>
<button class="nav" id="prev" aria-label="{$t['onceki']}" disabled><svg viewBox="0 0 24 24" width="22" height="22"><path d="M15 5l-7 7 7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
<button class="nav" id="next" aria-label="{$t['sonraki']}"><svg viewBox="0 0 24 24" width="22" height="22"><path d="M9 5l7 7-7 7" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round"/></svg></button>
<div id="toast"></div>
<div id="git"><input type="range" id="gitR" min="1" max="2" value="1"><b id="gitN">1</b><button id="gitOk" style="border:0;background:#6B3FA0;color:#fff;border-radius:8px;padding:7px 12px;font-weight:700;cursor:pointer">{$t['git']}</button></div>
<div id="bar" role="toolbar"><button id="bFirst" aria-label="{$t['bas']}" title="{$t['bas']}"><svg viewBox="0 0 24 24"><path d="M18 18l-6-6 6-6"/><path d="M11 18l-6-6 6-6"/></svg></button><button id="bPrev" aria-label="{$t['onceki']}" title="{$t['onceki']}"><svg viewBox="0 0 24 24"><path d="M15 18l-6-6 6-6"/></svg></button><button id="num" title="{$t['git']}">1 / 1</button><button id="bNext" aria-label="{$t['sonraki']}" title="{$t['sonraki']}"><svg viewBox="0 0 24 24"><path d="M9 6l6 6-6 6"/></svg></button><span class="sep"></span><button id="bZoom" aria-label="{$t['buyut']}" title="{$t['buyut']}"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="7"/><path d="M21 21l-4.3-4.3M11 8v6M8 11h6"/></svg></button><button id="bFull" aria-label="{$t['tam']}" title="{$t['tam']}"><svg viewBox="0 0 24 24"><path d="M4 9V4h5M20 9V4h-5M4 15v5h5M20 15v5h-5"/></svg></button></div>
<div id="zoom"><div id="zoomBar"><button id="zIn">+</button><button id="zOut">−</button><button id="zClose" aria-label="{$t['kapat']}">×</button></div><canvas id="zc"></canvas></div>
<div id="perde">{$t['perde']}<small>{$t['kisisel']}</small></div>
<div id="not">{$t['kisisel']}</div>
<script src="/js/vendor/page-flip-2.0.7.browser.js?v=$v"></script>
<script>window.__OKU=$ayar;</script>
<script src="/js/okuyucu.js?v=$v"></script>
</body>
</html>
HTML;
}

/* ---------- Yönetim paneli: kitaplar ---------- */
function admin_kitaplar(): string {
  $l = Kitap::liste();
  $satir = join_map($l, function ($k) {
    $durum = ['yayinda' => '<span class="status status-confirmed">Yayında</span>', 'gizli' => '<span class="status status-cancelled">Üyelere kapalı</span>', 'yakinda' => '<span class="status status-pending">Sayfalar yüklenmedi</span>'][$k['durum']];
    $id = esc($k['id']);
    $dugme = $k['sayfa'] > 0
      ? '<a class="btn btn-violet btn-xs" href="/uye/oku/' . $id . '" target="_blank">Okuyucuda aç</a>'
        . '<form method="post" action="/admin/kitaplar/' . $id . '/durum" style="display:inline"><input type="hidden" name="d" value="' . ($k['durum'] === 'gizli' ? 'yayinda' : 'gizli') . '"><button class="btn btn-line btn-xs">' . ($k['durum'] === 'gizli' ? 'Üyelere aç' : 'Üyelere kapat') . '</button></form>'
      : '';
    return '<tr data-id="' . $id . '" data-baslik="' . esc($k['baslik']) . '"><td><b>' . esc($k['baslik']) . '</b><br><small>' . $id . '</small></td><td>' . ($k['sayfa'] ?: '—') . '</td><td>' . $durum . ($k['yuklendi'] ? '<br><small>' . esc(admin_when($k['yuklendi'])) . '</small>' : '') . '</td>
      <td><div class="actions">' . $dugme . '<label class="btn btn-line btn-xs" style="cursor:pointer">PDF yükle<input type="file" accept="application/pdf" class="pdf-sec" hidden></label></div><div class="ilerleme" hidden><progress max="1" value="0" style="width:100%"></progress><small></small></div></td></tr>';
  });
  $body = <<<HTML
  <h1>Dijital kitaplar</h1>
  <p class="muted">Üye alanındaki kitaplar. <b>PDF yükle</b> ile kitabın iç sayfalarını içeren PDF'yi seçin: PDF bu bilgisayarda sayfa sayfa görsele çevrilir ve yalnız sunucuya yüklenir (GitHub'a gitmez, indirilemez). Yeni PDF eskisinin yerini alır. Okuyucuda her sayfanın üstüne okuyan üyenin adı ve e-postası silik filigran olarak basılır.</p>
  <div class="table-wrap"><table class="admin-table"><thead><tr><th>Kitap</th><th>Sayfa</th><th>Durum</th><th></th></tr></thead><tbody>$satir</tbody></table></div>
  <h2 class="about-h">Yeni kitap ekle</h2>
  <form class="form" id="yeniKitap" style="max-width:520px"><label>Kitap adı<input name="baslik" required placeholder="Örn. Cinsel Kodlar"></label><label>Kısa adres (yalnız küçük harf, rakam, tire)<input name="kid" required pattern="[a-z0-9][a-z0-9-]{1,48}" placeholder="cinsel-kodlar"></label><label>PDF<input type="file" accept="application/pdf" name="pdf" required></label><button class="btn btn-violet">Ekle ve yükle</button><div class="ilerleme" hidden><progress max="1" value="0" style="width:100%"></progress><small></small></div></form>
  <script src="https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.min.js"></script>
  <script>
  (function(){
    var GEN=1100; // sayfa görseli genişliği (px)
    pdfjsLib.GlobalWorkerOptions.workerSrc='https://cdnjs.cloudflare.com/ajax/libs/pdf.js/3.11.174/pdf.worker.min.js';
    function blobAl(c){return new Promise(function(ok){c.toBlob(function(b){ if(b&&b.type==='image/webp') ok(b); else c.toBlob(ok,'image/jpeg',.86); },'image/webp',.82);});}
    async function post(url,body,tip){ for(var d=0;d<3;d++){ try{ var r=await fetch(url,{method:'POST',body:body,headers:{'Content-Type':tip||'application/octet-stream'},credentials:'same-origin'}); if(r.ok) return r; if(r.status<500) throw new Error(await r.text()); }catch(e){ if(d===2) throw e; } await new Promise(function(z){setTimeout(z,1500);}); } }
    async function yukle(id,baslik,dosya,kutu){
      var bar=kutu.querySelector('progress'), yaz=kutu.querySelector('small'); kutu.hidden=false;
      yaz.textContent='PDF okunuyor…';
      var pdf=await pdfjsLib.getDocument({data:await dosya.arrayBuffer()}).promise, N=pdf.numPages, en=0, boy=0;
      await post('/admin/kitaplar/'+id+'/basla',JSON.stringify({baslik:baslik}),'application/json');
      bar.max=N;
      for(var i=1;i<=N;i++){
        var p=await pdf.getPage(i), v1=p.getViewport({scale:1}), sc=GEN/v1.width, vp=p.getViewport({scale:sc});
        var c=document.createElement('canvas'); c.width=Math.round(vp.width); c.height=Math.round(vp.height);
        var x=c.getContext('2d'); x.fillStyle='#fff'; x.fillRect(0,0,c.width,c.height);
        await p.render({canvasContext:x,viewport:vp}).promise; if(i===1){en=c.width;boy=c.height;}
        await post('/admin/kitaplar/'+id+'/sayfa/'+i, await blobAl(c));
        p.cleanup(); bar.value=i; yaz.textContent=i+' / '+N+' sayfa yüklendi';
      }
      await post('/admin/kitaplar/'+id+'/bitti',JSON.stringify({sayfa:N,en:en,boy:boy}),'application/json');
      yaz.textContent='Tamamlandı: '+N+' sayfa. Sayfa yenileniyor…'; setTimeout(function(){location.reload();},1200);
    }
    document.querySelectorAll('.pdf-sec').forEach(function(inp){ inp.addEventListener('change',function(){
      var tr=inp.closest('tr'); if(!inp.files[0]) return;
      if(!confirm('“'+tr.dataset.baslik+'” için seçtiğiniz PDF yüklensin mi? Varsa eski sayfalar silinir.')) { inp.value=''; return; }
      yukle(tr.dataset.id,tr.dataset.baslik,inp.files[0],tr.querySelector('.ilerleme')).catch(function(e){ alert('Yükleme yarıda kaldı: '+e.message+'\\nPDF\'yi yeniden seçerek tekrar deneyin.'); });
    }); });
    document.getElementById('yeniKitap').addEventListener('submit',function(e){ e.preventDefault(); var f=e.target;
      yukle(f.kid.value.trim(),f.baslik.value.trim(),f.pdf.files[0],f.querySelector('.ilerleme')).catch(function(er){ alert('Yükleme yarıda kaldı: '+er.message); });
    });
  })();
  </script>
HTML;
  return admin_shell($body, 'kitaplar');
}
