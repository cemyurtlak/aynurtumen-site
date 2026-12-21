// Müsaitlik takvimi (Aşama 22): Aynur Hanım günleri ve saatleri açar/kapatır, şehir seçer. Her değişiklik kendiliğinden kaydedilir.
(() => {
  const kok = document.querySelector('[data-musait]'); if (!kok) return;
  const $ = s => kok.querySelector(s);
  const durumEl = $('[data-durum]');
  const AY = ['Ocak', 'Şubat', 'Mart', 'Nisan', 'Mayıs', 'Haziran', 'Temmuz', 'Ağustos', 'Eylül', 'Ekim', 'Kasım', 'Aralık'];
  const GUN = ['Pazar', 'Pazartesi', 'Salı', 'Çarşamba', 'Perşembe', 'Cuma', 'Cumartesi'];
  const KISA = ['Pzt', 'Sal', 'Çar', 'Per', 'Cum', 'Cmt', 'Paz'];
  const SEHIR = [['', 'Belirtilmedi'], ['Antalya', 'Antalya'], ['İstanbul', 'İstanbul'], ['online', 'Yalnız online']];
  const SEHIR_KISA = { Antalya: 'ANT', 'İstanbul': 'İST', online: 'ONL' };
  const esc = s => String(s ?? '').replace(/[&<>"]/g, c => ({ '&': '&amp;', '<': '&lt;', '>': '&gt;', '"': '&quot;' })[c]);
  const hh = h => String(h).padStart(2, '0') + ':00';
  let V = null, secili = null, zaman = null, bekleyen = null;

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

  // Kaydetme: kısa bekleme ile toplu, art arda dokunuşlarda tek istek
  function kaydet(veri) {
    bekleyen = veri; durum('Kaydediliyor…');
    clearTimeout(zaman);
    zaman = setTimeout(async () => {
      const v = bekleyen; bekleyen = null;
      try {
        const r = await fetch('/musaitlik/kaydet', { method: 'POST', headers: { 'Content-Type': 'application/json' }, body: JSON.stringify(v) });
        const j = await r.json();
        if (!r.ok) throw new Error(j.hata || 'Kaydedilemedi');
        if (!bekleyen) { V = j; ciz(); }
        durum('Kaydedildi ✓', 'ok');
      } catch (e) { durum(e.message + ' Tekrar deneyin.', 'hata'); }
    }, 450);
  }

  function takvim() {
    const ilk = V.gunler[0].tarih;
    const bos = (dow(ilk) + 6) % 7;
    let h = KISA.map(k => `<span class="m-dow">${k}</span>`).join('') + '<span></span>'.repeat(bos);
    let ay = -1;
    for (const g of V.gunler) {
      const d = new Date(g.tarih + 'T12:00:00');
      const acik = g.saatler.length, rand = g.randevular.length;
      const ayEtiket = d.getMonth() !== ay ? ` <span class="m-ay">${AY[d.getMonth()].slice(0, 3)}</span>` : ''; ay = d.getMonth();
      h += `<button type="button" data-t="${g.tarih}" class="m-kutu ${acik ? 'acik' : 'kapali'} ${g.tarih === secili ? 'sec' : ''} ${g.ozel ? 'ozel' : ''}" aria-label="${gunAdi(g.tarih)}: ${acik ? acik + ' saat açık' : 'kapalı'}${rand ? ', ' + rand + ' randevu' : ''}">
        <b>${d.getDate()}${ayEtiket}</b><small>${acik ? acik + ' sa' : 'Kapalı'}</small>${g.sehir ? `<em>${SEHIR_KISA[g.sehir]}</em>` : ''}${rand ? `<span class="m-nokta">${rand}</span>` : ''}</button>`;
    }
    return h;
  }

  function saatDugmeleri(saatler, dolu, kilit) {
    let h = '';
    for (let x = V.ilk; x <= V.son; x++) {
      const r = dolu[x];
      const on = saatler.includes(x);
      h += `<button type="button" class="m-saat ${r ? 'dolu' : on ? 'acik' : 'kapali'}" data-h="${x}" aria-pressed="${on}" ${r && kilit ? 'title="Bu saatte randevu var"' : ''}>
        <b>${hh(x)}–${hh(x + 1)}</b><small>${r ? esc(r.ad.split(' ')[0]) + ' · ' + esc(r.durum === 'paid' ? 'ödendi' : r.durum === 'confirmed' ? 'onaylı' : 'bekliyor') : on ? 'Açık' : 'Kapalı'}</small></button>`;
    }
    return h;
  }
  const sehirSec = (ad, deger) => `<div class="m-sehir" role="radiogroup" aria-label="Şehir">${SEHIR.map(([v, t]) => `<label><input type="radio" name="${ad}" value="${v}" ${v === deger ? 'checked' : ''}><span>${t}</span></label>`).join('')}</div>`;

  function gunPaneli() {
    const g = gunBul(secili); if (!g) return '';
    const dolu = doluSaatler(g);
    const liste = g.randevular.length ? `<ul class="m-randevu">${g.randevular.map(r => `<li><b>${r.bas}</b> ${esc(r.ad)} · ${esc(r.is)} · ${esc(r.sekil)}</li>`).join('')}</ul>` : '';
    return `<h2>${gunAdi(g.tarih)}</h2>
      <p class="muted small">${g.ozel ? 'Bu güne özel ayar.' : `${GUN[dow(g.tarih)]} günlerinin haftalık düzeni uygulanıyor. Değiştirirseniz yalnız bu gün değişir.`}</p>
      <p class="m-etiket">Bu gün neredesiniz?</p>${sehirSec('gsehir', g.sehir)}
      <p class="m-etiket">Saatler <small class="muted">(dokunarak açın / kapatın)</small></p>
      <div class="m-saatler" data-gsaat>${saatDugmeleri(g.saatler, dolu, true)}</div>
      <div class="m-hizli">
        <button type="button" class="btn btn-line btn-xs" data-hizli="kapat">Bütün günü kapat</button>
        <button type="button" class="btn btn-line btn-xs" data-hizli="ac">10:00–20:00 aç</button>
        ${g.ozel ? '<button type="button" class="btn btn-line btn-xs" data-hizli="sifirla">Haftalık düzene döndür</button>' : ''}
      </div>
      ${g.randevular.length ? `<p class="m-etiket">Bu günkü randevular</p>${liste}<p class="small muted">Saati kapatmak mevcut randevuyu iptal etmez; iptal için yönetim paneli > Randevular.</p>` : ''}`;
  }

  function gunKaydet(g, saatler, sehir) {
    g.saatler = saatler; g.sehir = sehir; g.ozel = true;
    kaydet({ tur: 'gun', tarih: g.tarih, saatler, sehir });
    ciz();
  }

  function haftaPaneli() {
    return [1, 2, 3, 4, 5, 6, 0].map(w => {
      const h = V.hafta[w] || { saatler: [], sehir: '' };
      return `<div class="m-hafta" data-w="${w}"><h3>${GUN[w]}</h3>${sehirSec('hs' + w, h.sehir || '')}<div class="m-saatler">${saatDugmeleri(h.saatler || [], {}, false)}</div></div>`;
    }).join('');
  }

  function ciz() {
    $('[data-takvim]').innerHTML = takvim();
    $('[data-gun]').innerHTML = gunPaneli();
    if (!kok.querySelector('[data-panel="hafta"]').hidden) $('[data-hafta]').innerHTML = haftaPaneli();
  }

  kok.addEventListener('click', e => {
    const sek = e.target.closest('[data-sekme]');
    if (sek) {
      kok.querySelectorAll('[data-sekme]').forEach(b => b.classList.toggle('on', b === sek));
      kok.querySelectorAll('[data-panel]').forEach(p => p.hidden = p.dataset.panel !== sek.dataset.sekme);
      ciz(); return;
    }
    const kutu = e.target.closest('[data-t]');
    if (kutu) { secili = kutu.dataset.t; ciz(); if (innerWidth < 800) $('[data-gun]').scrollIntoView({ behavior: 'smooth', block: 'start' }); return; }
    const saat = e.target.closest('.m-saat');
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
      const s = g.saatler.includes(x) ? g.saatler.filter(y => y !== x) : [...g.saatler, x].sort((a, b) => a - b);
      gunKaydet(g, s, g.sehir); return;
    }
    const hz = e.target.closest('[data-hizli]');
    if (hz) {
      const g = gunBul(secili);
      if (hz.dataset.hizli === 'kapat') gunKaydet(g, [], g.sehir);
      else if (hz.dataset.hizli === 'ac') gunKaydet(g, [10, 11, 12, 13, 14, 15, 16, 17, 18, 19], g.sehir);
      else { kaydet({ tur: 'sifirla', tarih: g.tarih }); }
    }
  });
  kok.addEventListener('change', e => {
    if (e.target.name === 'gsehir') { const g = gunBul(secili); gunKaydet(g, g.saatler, e.target.value); }
    const m = /^hs(\d)$/.exec(e.target.name);
    if (m) { const h = V.hafta[m[1]] || (V.hafta[m[1]] = { saatler: [], sehir: '' }); h.sehir = e.target.value; kaydet({ tur: 'hafta', gun: +m[1], saatler: h.saatler || [], sehir: h.sehir }); }
  });
  window.addEventListener('beforeunload', e => { if (bekleyen) { e.preventDefault(); e.returnValue = ''; } });
  yukle().catch(() => durum('Takvim yüklenemedi. Sayfayı yenileyin.', 'hata'));
})();
