// Müsaitlik takvimi (Aşama 22–24): Aynur Hanım günleri ve saatleri açar/kapatır, şehir seçer, kapalı saatlere not yazar,
// randevuları takvimde ve sıralı listede görür. Her değişiklik kendiliğinden kaydedilir.
(() => {
  const kok = document.querySelector('[data-musait]'); if (!kok) return;
  const $ = s => kok.querySelector(s);
  const durumEl = $('[data-durum]');
  const AY = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const GUN = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
  const KISA = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
  const SEHIR = [['', 'Antalya ve İstanbul'], ['Antalya', 'Yalnız Antalya'], ['İstanbul', 'Yalnız İstanbul'], ['online', 'Yüz yüze yok, yalnız online']];
  const SEHIR_KISA = { Antalya: 'ANT', 'İstanbul': 'İST', online: 'ONL' };
  const DURUM = { confirmed: 'Onaylı', paid: 'Ödendi · arama bekliyor', pending: 'Ödeme bekleniyor', request: 'WhatsApp talebi' };
  const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const hh = h => String(h).padStart(2, '0') + ':00';
  const ilkAd = ad => String(ad || '').trim().split(/\s+/)[0];
  const telLink = t => { const d = String(t || '').replace(/\D/g, ''); return d.length === 10 && d[0] === '5' ? '90' + d : d.length === 11 && d[0] === '0' ? '9' + d : d; };
  let V = null, secili = null, zaman = null, bekleyen = false, notSaat = null;

  const durum = (t, cls = '') => { durumEl.textContent = t; durumEl.className = 'musait-durum ' + cls; };
  async function yukle() {
    const r = await fetch('/musaitlik/veri', { cache: 'no-store' });
    if (r.status === 401) { location.reload(); return; }
    V = await r.json();
    if (!secili) secili = V.gunler[0].tarih;
    ciz();
  }
  const gunBul = t => V.gunler.find(g => g.tarih === t);
  const dow = t => new Date(t + 'T12:00:00').getDay();
  const gunAdi = t => { const d = new Date(t + 'T12:00:00'); return `${d.getDate()} ${AY[d.getMonth()]} ${GUN[d.getDay()]}`; };

  // Randevunun kapladığı saatler (o saatlerde kutu "dolu" görünür)
  function doluSaatler(g) {
    const m = {};
    for (const r of g.randevular) {
      const [h, dk] = r.bas.split(':').map(Number); const bas = h * 60 + dk;
      for (let x = bas; x < bas + r.sure; x += 30) m[Math.floor(x / 60)] = r;
    }
    return m;
  }

  // Kaydetme: kısa bekleme ile toplu; aynı gün/saat için son değer gönderilir, farklı işlemler sırayla
  const kuyruk = [];
  function kaydet(veri) {
    const anahtar = veri.tur + '|' + (veri.tarih ?? veri.gun) + '|' + (veri.saat ?? '');
    const i = kuyruk.findIndex(k => k.anahtar === anahtar);
    if (i >= 0) kuyruk[i].veri = veri; else kuyruk.push({ anahtar, veri });
    bekleyen = true; durum('Kaydediliyor…');
    clearTimeout(zaman);
    zaman = setTimeout(gonder, 450);
  }
  async function gonder() {
    while (kuyruk.length) {
      const { veri } = kuyruk.shift();
      try {
        const r = await fetch('/musaitlik/kaydet', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(veri) });
        const j = await r.json();
        if (!r.ok) throw new Error(j.hata || 'Kaydedilemedi.');
        if (!kuyruk.length) { V = j; bekleyen = false; ciz(); durum('Kaydedildi ✓', 'ok'); }
      } catch (e) { bekleyen = false; kuyruk.length = 0; durum(e.message + ' Tekrar deneyin.', 'hata'); return; }
    }
  }

  function takvim() {
    const ilk = V.gunler[0].tarih;
    const bos = (dow(ilk) + 6) % 7;
    let h = KISA.map(k => `<span class="m-dow">${k}</span>`).join('') + '<span></span>'.repeat(bos);
    let ay = -1;
    for (const g of V.gunler) {
      const d = new Date(g.tarih + 'T12:00:00');
      const acik = g.saatler.length, rand = g.randevular;
      const notVar = g.gunNotu || Object.keys(g.notlar || {}).length;
      const ayEtiket = d.getMonth() !== ay ? ` <span class="m-ay">${AY[d.getMonth()].slice(0, 3)}</span>` : ''; ay = d.getMonth();
      const kisiler = rand.slice(0, 2).map(r => `<span class="m-kisi">${r.bas.slice(0, 2)} ${esc(ilkAd(r.ad))}</span>`).join('') + (rand.length > 2 ? `<span class="m-kisi">+${rand.length - 2}</span>` : '');
      h += `<button type="button" data-t="${g.tarih}" class="m-kutu ${acik ? 'acik' : 'kapali'} ${g.tarih === secili ? 'sec' : ''} ${g.ozel ? 'ozel' : ''}" aria-label="${gunAdi(g.tarih)}: ${acik ? acik + ' saat açık' : 'kapalı'}${rand.length ? ', randevular: ' + esc(rand.map(r => r.bas + ' ' + r.ad).join(', ')) : ''}">
        <b>${d.getDate()}${ayEtiket}</b><small>${acik ? acik + ' sa' : 'Kapalı'}${g.sehir ? ' · ' + SEHIR_KISA[g.sehir] : ''}</small>${kisiler}${notVar ? '<span class="m-notisaret" title="Not var">✎</span>' : ''}</button>`;
    }
    return h;
  }

  function saatKutulari(saatler, dolu, notlar, gunluk) {
    let h = '';
    for (let x = V.ilk; x <= V.son; x++) {
      const r = dolu[x];
      const on = saatler.includes(x);
      const not = notlar[x] || '';
      const alt = r ? `${esc(r.ad)} · ${esc(r.is)}<br>${esc(r.sekil)} · ${esc(DURUM[r.durum] || r.durum)}` : not ? '✎ ' + esc(not) : on ? 'Açık' : 'Kapalı';
      h += `<div class="m-saat ${r ? 'dolu' : on ? 'acik' : 'kapali'}">
        <button type="button" class="m-saat-ana" data-h="${x}" aria-pressed="${on}"><b>${hh(x)}–${hh(x + 1)}</b><small>${alt}</small></button>
        ${gunluk && !r ? `<button type="button" class="m-saat-not" data-not="${x}" aria-label="${hh(x)} için not yaz" title="Not yaz">✎</button>` : ''}</div>`;
    }
    return h;
  }
  const sehirSec = (ad, deger) => `<div class="m-sehir" role="radiogroup" aria-label="Şehir">${SEHIR.map(([v, t]) => `<label><input type="radio" name="${ad}" value="${v}" ${v === deger ? 'checked' : ''}><span>${t}</span></label>`).join('')}</div>`;

  function randevuSatir(r) {
    const tel = telLink(r.tel);
    return `<li class="m-rsatir m-d-${esc(r.durum)}">
      <div class="m-rzaman"><b>${r.bas}–${r.bit}</b></div>
      <div class="m-rbilgi"><b>${esc(r.ad)}</b> · ${esc(r.is)}<br><small>${esc(r.sekil)}${r.etkinlik ? ' · etkinlik' : ''} · ${esc(r.tel)}</small>${r.not ? `<br><small class="m-rnot">“${esc(r.not)}”</small>` : ''}</div>
      <div class="m-rson"><span class="m-durum">${esc(DURUM[r.durum] || r.durum)}</span>
        ${tel ? `<a href="tel:+${tel}">Ara</a><a href="https://wa.me/${tel}" target="_blank" rel="noopener">WhatsApp</a>` : ''}</div></li>`;
  }

  function gunPaneli() {
    const g = gunBul(secili); if (!g) return '';
    const dolu = doluSaatler(g);
    const notlar = g.notlar || {};
    const notKutusu = notSaat !== null ? `<div class="m-notkutu"><label><span>${hh(notSaat)}–${hh(notSaat + 1)} için not <small class="muted">(yalnız siz görürsünüz)</small></span>
        <input type="text" maxlength="200" data-notmetin value="${esc(notlar[notSaat] || '')}" placeholder="Örn. diş randevusu, yoldayım"></label>
        <div class="m-hizli"><button type="button" class="btn btn-violet btn-xs" data-notkaydet>Notu kaydet</button>${notlar[notSaat] ? '<button type="button" class="btn btn-line btn-xs" data-notsil>Notu sil</button>' : ''}<button type="button" class="btn btn-line btn-xs" data-notkapat>Vazgeç</button></div></div>` : '';
    return `<h2>${gunAdi(g.tarih)}</h2>
      <p class="muted small">${g.ozel ? 'Bu güne özel ayar.' : `${GUN[dow(g.tarih)]} günlerinin haftalık düzeni uygulanıyor. Değiştirirseniz yalnız bu gün değişir.`}</p>
      <p class="m-etiket">Bu gün yüz yüze seans hangi şehirde alınabilir?</p><p class="muted small m-acikla">Filtre değildir; danışanın randevu ekranını belirler. Örneğin o gün Antalya'daysanız “Yalnız Antalya” seçin, İstanbul'u seçen danışana o gün görünmez. Online seanslar her seçenekte açıktır.</p>${sehirSec('gsehir', g.sehir)}
      <p class="m-etiket">Saatler <small class="muted">(dokunarak açın / kapatın · ✎ ile neden kapalı olduğunu yazın)</small></p>
      <div class="m-saatler" data-gsaat>${saatKutulari(g.saatler, dolu, notlar, true)}</div>
      ${notKutusu}
      <div class="m-hizli">
        <button type="button" class="btn btn-line btn-xs" data-hizli="kapat">Bütün günü kapat</button>
        <button type="button" class="btn btn-line btn-xs" data-hizli="ac">10:00–20:00 aç</button>
        ${g.ozel ? '<button type="button" class="btn btn-line btn-xs" data-hizli="sifirla">Haftalık düzene döndür</button>' : ''}
      </div>
      <label class="m-etiket m-gunnot"><span>Bu güne not <small class="muted">(yalnız siz görürsünüz)</small></span><textarea rows="2" maxlength="200" data-gunnotu placeholder="Örn. İstanbul'a gidiyorum, öğleden sonra seminer">${esc(g.gunNotu || '')}</textarea></label>
      <p class="m-etiket">Bu günkü randevular</p>
      ${g.randevular.length ? `<ul class="m-rliste">${g.randevular.map(randevuSatir).join('')}</ul><p class="small muted">Saati kapatmak mevcut randevuyu iptal etmez; onay ve iptal yönetim paneli > Randevular'dan yapılır.</p>` : '<p class="muted small">Bu gün randevu yok.</p>'}`;
  }

  // Randevular sekmesi filtreleri (tarayıcıda hatırlanır)
  const F_DURUM = [['', 'Tümü'], ['paid', 'Arama bekliyor'], ['confirmed', 'Onaylı'], ['pending', 'Ödeme bekleniyor'], ['request', 'WhatsApp talebi']];
  const F_TIP = [['', 'Tümü'], ['online', 'Online'], ['Antalya', 'Yüz yüze · Antalya'], ['İstanbul', 'Yüz yüze · İstanbul'], ['etkinlik', 'Etkinlik']];
  let F = { durum: '', tip: '', ara: '' };
  try { F = { ...F, ...JSON.parse(localStorage.getItem('musait-filtre') || '{}'), ara: '' }; } catch (e) {}
  const filtreSakla = () => { try { localStorage.setItem('musait-filtre', JSON.stringify({ durum: F.durum, tip: F.tip })); } catch (e) {} };
  const kucuk = t => String(t || '').toLocaleLowerCase('tr');
  const uyar = r => (!F.durum || r.durum === F.durum) && (!F.tip || r.tip === F.tip || (F.tip !== 'online' && F.tip !== 'etkinlik' && r.tip === 'yuzyuze'))
    && (!F.ara || kucuk(r.ad + ' ' + r.tel + ' ' + r.is).includes(kucuk(F.ara)) || String(r.tel).replace(/\D/g, '').includes(F.ara.replace(/\D/g, '') || '§'));
  const cipler = (ad, liste, deger) => `<div class="m-filtre" role="group" aria-label="${ad}">${liste.map(([v, t]) => {
    const n = V.liste.filter(r => ad === 'durum' ? (!v || r.durum === v) : (!v || r.tip === v)).length;
    return `<button type="button" data-f="${ad}" data-v="${esc(v)}" class="${v === deger ? 'on' : ''}">${t} <small>${n}</small></button>`; }).join('')}</div>`;
  function listePaneli() {
    if (!V.liste.length) return '<p class="muted">Yaklaşan randevu yok.</p>';
    const ust = `<div class="m-filtreler"><input type="search" data-ara placeholder="Ad, telefon ya da hizmet ara" value="${esc(F.ara)}" aria-label="Randevularda ara">
      <p class="m-etiket">Durum</p>${cipler('durum', F_DURUM, F.durum)}<p class="m-etiket">Şekil</p>${cipler('tip', F_TIP, F.tip)}</div>`;
    const sec = V.liste.filter(uyar);
    if (!sec.length) return ust + '<p class="muted">Bu filtrelere uyan randevu yok.</p>';
    let h = `<p class="small muted">${sec.length} randevu gösteriliyor.</p>`, son = '';
    for (const r of sec) {
      if (r.tarih !== son) { if (son) h += '</ul>'; h += `<h3 class="m-lbaslik"><button type="button" data-git="${r.tarih}">${gunAdi(r.tarih)} ›</button></h3><ul class="m-rliste">`; son = r.tarih; }
      h += randevuSatir(r);
    }
    return ust + h + '</ul>';
  }
  function listeYenile() { const odak = document.activeElement?.matches?.('[data-ara]'); const poz = odak ? document.activeElement.selectionStart : 0; $('[data-liste]').innerHTML = listePaneli(); if (odak) { const i = $('[data-ara]'); i.focus(); i.setSelectionRange(poz, poz); } }

  function gunKaydet(g, saatler, sehir) {
    g.saatler = saatler; g.sehir = sehir; g.ozel = true;
    kaydet({ tur: 'gun', tarih: g.tarih, saatler, sehir });
    ciz();
  }

  function haftaPaneli() {
    return [1, 2, 3, 4, 5, 6, 0].map(w => {
      const h = V.hafta[w] || { saatler: [], sehir: '' };
      return `<div class="m-hafta" data-w="${w}"><h3>${GUN[w]}</h3>${sehirSec('hs' + w, h.sehir || '')}<div class="m-saatler">${saatKutulari(h.saatler || [], {}, {}, false)}</div></div>`;
    }).join('');
  }

  const sekme = () => kok.querySelector('[data-sekme].on')?.dataset.sekme || 'gunler';
  function ciz() {
    if (document.activeElement?.matches?.('[data-gunnotu],[data-notmetin]')) return; // yazı yazarken ekranı yeniden çizme
    const sayi = kok.querySelector('[data-liste-sayi]'); if (sayi) sayi.textContent = V.liste.length ? ` (${V.liste.length})` : '';
    const s = sekme();
    if (s === 'gunler') { $('[data-takvim]').innerHTML = takvim(); $('[data-gun]').innerHTML = gunPaneli(); }
    if (s === 'liste') listeYenile();
    if (s === 'hafta') $('[data-hafta]').innerHTML = haftaPaneli();
  }
  function sekmeAc(ad) {
    kok.querySelectorAll('[data-sekme]').forEach(b => b.classList.toggle('on', b.dataset.sekme === ad));
    kok.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== ad);
    ciz();
  }
  function notKaydet(metin) {
    const g = gunBul(secili), x = notSaat;
    g.notlar = { ...(g.notlar || {}) }; if (metin) g.notlar[x] = metin; else delete g.notlar[x];
    notSaat = null;
    document.activeElement?.blur?.();
    kaydet({ tur: 'not', tarih: g.tarih, saat: x, metin });
    ciz();
  }

  kok.addEventListener('click', e => {
    const sek = e.target.closest('[data-sekme]');
    if (sek) { sekmeAc(sek.dataset.sekme); return; }
    const fb = e.target.closest('[data-f]');
    if (fb) { F[fb.dataset.f] = fb.dataset.v; filtreSakla(); listeYenile(); return; }
    const git = e.target.closest('[data-git]');
    if (git) { secili = git.dataset.git; notSaat = null; sekmeAc('gunler'); $('[data-gun]').scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    const kutu = e.target.closest('[data-t]');
    if (kutu) { secili = kutu.dataset.t; notSaat = null; ciz(); if (innerWidth < 800) $('[data-gun]').scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    const notBtn = e.target.closest('[data-not]');
    if (notBtn) { notSaat = +notBtn.dataset.not; ciz(); kok.querySelector('[data-notmetin]')?.focus(); return; }
    if (e.target.closest('[data-notkaydet]')) { notKaydet(kok.querySelector('[data-notmetin]').value.trim()); return; }
    if (e.target.closest('[data-notsil]')) { notKaydet(''); return; }
    if (e.target.closest('[data-notkapat]')) { notSaat = null; document.activeElement?.blur?.(); ciz(); return; }
    const saat = e.target.closest('.m-saat-ana');
    if (saat) {
      const x = +saat.dataset.h;
      const hafta = saat.closest('[data-w]');
      if (hafta) {
        const w = hafta.dataset.w, h = V.hafta[w] || (V.hafta[w] = { saatler: [], sehir: '' });
        h.saatler = h.saatler.includes(x) ? h.saatler.filter(y => y !== x) : [...h.saatler, x].sort((a, b) => a - b);
        kaydet({ tur: 'hafta', gun: +w, saatler: h.saatler, sehir: h.sehir || '' });
        ciz(); return;
      }
      const g = gunBul(secili);
      if (doluSaatler(g)[x]) return; // randevulu saat dokunmayla değişmez
      const s = g.saatler.includes(x) ? g.saatler.filter(y => y !== x) : [...g.saatler, x].sort((a, b) => a - b);
      notSaat = null;
      gunKaydet(g, s, g.sehir); return;
    }
    const hz = e.target.closest('[data-hizli]');
    if (hz) {
      const g = gunBul(secili);
      if (hz.dataset.hizli === 'kapat') gunKaydet(g, [], g.sehir);
      else if (hz.dataset.hizli === 'ac') gunKaydet(g, [10, 11, 12, 13, 14, 15, 16, 17, 18, 19], g.sehir);
      else kaydet({ tur: 'sifirla', tarih: g.tarih });
    }
  });
  kok.addEventListener('keydown', e => { if (e.key === 'Enter' && e.target.matches('[data-notmetin]')) { e.preventDefault(); notKaydet(e.target.value.trim()); } });
  kok.addEventListener('change', e => {
    if (e.target.name === 'gsehir') { const g = gunBul(secili); gunKaydet(g, g.saatler, e.target.value); }
    const m = /^hs(\d)$/.exec(e.target.name);
    if (m) { const h = V.hafta[m[1]] || (V.hafta[m[1]] = { saatler: [], sehir: '' }); h.sehir = e.target.value; kaydet({ tur: 'hafta', gun: +m[1], saatler: h.saatler || [], sehir: h.sehir }); }
  });
  // Gün notu: yazmayı bırakınca kaydedilir
  let notZaman = null;
  kok.addEventListener('input', e => {
    if (e.target.matches('[data-ara]')) { F.ara = e.target.value; listeYenile(); return; }
    if (!e.target.matches('[data-gunnotu]')) return;
    const g = gunBul(secili), metin = e.target.value;
    clearTimeout(notZaman); bekleyen = true; durum('Yazılıyor…');
    notZaman = setTimeout(() => { g.gunNotu = metin.trim(); kaydet({ tur: 'not', tarih: g.tarih, saat: null, metin: g.gunNotu }); }, 900);
  });
  window.addEventListener('beforeunload', e => { if (bekleyen) { e.preventDefault(); e.returnValue = ''; } });
  setInterval(() => { if (!bekleyen && !document.hidden && !document.activeElement?.matches?.('textarea,input')) yukle().catch(() => {}); }, 120000); // yeni randevular 2 dk'da bir görünür
  yukle().catch(() => durum('Takvim yüklenemedi. Sayfayı yenileyin.', 'hata'));
})();
