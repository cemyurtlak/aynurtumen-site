/* Aşama 30 — Üye alanı kitap okuyucusu (Aynur Tümen)
   Sayfalar sunucudan karıştırılmış (XOR) gelir, burada çözülüp tuvale çizilir; <img> ya da indirilebilir dosya yoktur.
   Her sayfaya okuyanın adı/e-postası silik filigran olarak basılır. Kaldığı sayfa sunucuya kaydedilir. */
(function bekle(d){
  if(!(window.St&&window.St.PageFlip)){ if(d<200) return setTimeout(function(){bekle(d+1);},50); return; }
  var C=window.__OKU, T=C.t, N=C.n, R=C.boy/C.en, ID=C.id;
  var book=document.getElementById('book'), stage=document.getElementById('stage'), zw=document.getElementById('zw');
  var Z={s:1,x:0,y:0}, PAGES=[], BM={}, BEK={}, dpr=Math.min(window.devicePixelRatio||1,2.5);
  var touch=window.matchMedia('(pointer:coarse)').matches||('ontouchstart' in window&&navigator.maxTouchPoints>0);

  /* ---------- sayfa iskeleti ---------- */
  for(var i=1;i<=N;i++){
    var p=document.createElement('div'); p.className='page'; p.setAttribute('data-density', (i===1||i===N)?'hard':'soft');
    var y=document.createElement('div'); y.className='yuk'; y.textContent=i;
    var c=document.createElement('canvas'); c.width=0; c.height=0;
    p.appendChild(y); p.appendChild(c); book.appendChild(p); PAGES.push(p);
  }

  /* ---------- sayfa getirme: çöz → bitmap ---------- */
  var enc=new TextEncoder();
  function bekleMs(ms){return new Promise(function(z){setTimeout(z,ms);});}
  async function getir(n,deneme){
    deneme=deneme||0;
    var r=await fetch('/uye/kitap/'+ID+'/'+n,{headers:{'X-Okur':C.tok},cache:'no-store',credentials:'same-origin'});
    if(r.status===401||r.status===403){ oturumBitti(); throw new Error('oturum'); }
    if(r.status===429){ if(deneme>5) throw new Error('hiz'); toast(T.hizli); await bekleMs(6000); return getir(n,deneme+1); }
    if(!r.ok){ if(deneme<2){ await bekleMs(1500); return getir(n,deneme+1);} throw new Error('hata'); }
    var b=new Uint8Array(await r.arrayBuffer());
    var k=new Uint8Array(await crypto.subtle.digest('SHA-256',enc.encode(C.tok+'|'+n)));
    for(var j=0;j<b.length;j++) b[j]^=k[j&31];
    var blob=new Blob([b]); var bmp;
    try{ bmp=await createImageBitmap(blob); }
    catch(e){ // eski Safari: geçici adresle çöz, hemen bırak
      bmp=await new Promise(function(ok,no){ var u=URL.createObjectURL(blob), im=new Image(); im.onload=function(){URL.revokeObjectURL(u);ok(im);}; im.onerror=function(){URL.revokeObjectURL(u);no(e);}; im.src=u; });
    }
    b.fill(0);
    return bmp;
  }
  function yukle(n){
    if(n<1||n>N||BM[n]||BEK[n]) return;
    BEK[n]=getir(n).then(function(bmp){ BM[n]=bmp; delete BEK[n]; ciz(n); gizleYukleme(); })
      .catch(function(e){ delete BEK[n]; if(e.message==='hata') toast(T.hata); });
  }
  function birak(n){
    var bmp=BM[n]; if(!bmp) return; delete BM[n];
    if(bmp.close) bmp.close();
    var c=PAGES[n-1].querySelector('canvas'); c.width=0; c.height=0;
  }

  /* ---------- çizim + filigran ---------- */
  function filigran(x,w,h){
    var t=C.filigran; if(!t) return;
    x.save();
    x.globalAlpha=.075; x.fillStyle='#3b2470';
    var fs=Math.max(10,Math.round(w/24)); x.font='600 '+fs+'px Manrope, sans-serif'; x.textAlign='center'; x.textBaseline='middle';
    x.translate(w/2,h/2); x.rotate(-Math.atan2(h,w)*.75);
    // Çapraz satırlar sırayla: site + Instagram adresi (tanıtım) ve okuyan üyenin adı/e-postası (paylaşanı belli eder)
    var adim=fs*6.5, uz=Math.hypot(w,h), m=C.marka||t;
    for(var yy=-uz/2;yy<=uz/2;yy+=adim){ var sira=Math.round(yy/adim); x.fillText(sira%2?t:m,(sira%2)*fs*3,yy); }
    x.restore();
    x.save(); x.globalAlpha=.32; x.fillStyle='#3b2470'; x.font='500 '+Math.max(8,Math.round(w/60))+'px Manrope, sans-serif'; x.textAlign='center';
    x.fillText((C.marka?C.marka+'  ·  ':'')+t,w/2,h-Math.max(8,Math.round(w/45))); x.restore();
  }
  // Görünmeyen sayfaların ölçüsü 0 olduğundan genişlik görünen bir sayfadan alınır
  function sayfaEn(){ for(var i=0;i<PAGES.length;i++){ if(PAGES[i].clientWidth>0) return PAGES[i].clientWidth; }
    try{ return pf.getOrientation()==='landscape'?book.clientWidth/2:book.clientWidth; }catch(e){ return book.clientWidth/2; } }
  function ciz(n){
    var bmp=BM[n]; if(!bmp) return;
    var c=PAGES[n-1].querySelector('canvas'); var w=Math.round(sayfaEn()*dpr*Math.max(1,Z.s)), h=Math.round(w*R);
    if(!w) return;
    var bw=bmp.width||bmp.naturalWidth; if(w>bw){ h=Math.round(h*bw/w); w=bw; }
    c.width=w; c.height=h;
    var x=c.getContext('2d'); x.imageSmoothingQuality='high'; x.drawImage(bmp,0,0,w,h); filigran(x,w,h);
  }

  /* ---------- yerleşim ---------- */
  function fit(){
    var cs=getComputedStyle(stage), W=stage.clientWidth-parseFloat(cs.paddingLeft)-parseFloat(cs.paddingRight), H=stage.clientHeight-parseFloat(cs.paddingTop)-parseFloat(cs.paddingBottom);
    var iki=W/H>1.05&&W>=700, pw=Math.min(iki?W/2:W,H/R);
    book.style.width=Math.floor(iki?pw*2:pw)+'px'; book.style.height=Math.floor(pw*R)+'px'; zw.style.width=book.style.width; zw.style.height=book.style.height;
    // Tek sayfa gösterilecekse kütüphane dikey (portrait) moda geçsin: blok genişliği < 2 × minWidth
    MINW=iki?120:Math.floor(pw)+2;
    if(typeof pf!=='undefined'&&pf){ try{ pf.getSettings().minWidth=MINW; }catch(e){} }
  }
  var MINW=120, pf=null;
  fit();
  pf=new St.PageFlip(book,{width:C.en,height:C.boy,size:'stretch',minWidth:MINW,maxWidth:2000,minHeight:280,maxHeight:3000,
    showCover:true,usePortrait:true,autoSize:true,maxShadowOpacity:.4,drawShadow:true,flippingTime:800,
    showPageCorners:true,mobileScrollSupport:false,clickEventForward:false,swipeDistance:24,useMouseEvents:!touch});
  pf.loadFromHTML(PAGES);

  var num=document.getElementById('num');
  function cur(){return pf.getCurrentPageIndex()+1;}
  var kayitZ=null, sonKayit=C.bas;
  function update(){
    var c=cur(), o=pf.getOrientation(), lab=''+c;
    if(o==='landscape'&&c>1&&c<N){ var a=(c%2===0)?c:c-1; lab=a+'–'+Math.min(N,a+1); }
    num.textContent=lab+' / '+N;
    ortala(c,o);
    for(var j=c-3;j<=c+5;j++) yukle(j);
    Object.keys(BM).forEach(function(k){ k=+k; if(k<c-8||k>c+10) birak(k); });
    document.getElementById('prev').disabled=document.getElementById('bPrev').disabled=c<=1;
    document.getElementById('next').disabled=document.getElementById('bNext').disabled=c>=N;
    clearTimeout(kayitZ); kayitZ=setTimeout(function(){ kaydet(c); },1500);
  }
  // Çift sayfa görünümünde kapak / son sayfa tek başına durur: ekranın ortasına kaydırılır
  function ortala(c,o){
    book.style.transform='';
    if(o!=='landscape'||(c!==1&&c!==N)) return;
    var r=PAGES[c-1].getBoundingClientRect(); if(!r.width) return;
    var sr=stage.getBoundingClientRect(), dx=Math.round((sr.left+sr.width/2)-(r.left+r.width/2));
    if(Math.abs(dx)>4) book.style.transform='translateX('+dx+'px)';
  }
  function kaydet(s){
    if(s===sonKayit) return; sonKayit=s;
    try{ localStorage.setItem('okuyucu:'+ID,String(s)); }catch(e){}
    fetch('/uye/kitap/'+ID+'/yer',{method:'POST',headers:{'Content-Type':'application/json','X-Okur':C.tok},credentials:'same-origin',body:JSON.stringify({s:s}),keepalive:true}).catch(function(){});
  }
  var rz=null;
  window.addEventListener('resize',function(){ clearTimeout(rz); rz=setTimeout(function(){ fit(); try{pf.update();}catch(e){} Object.keys(BM).forEach(function(k){ciz(+k);}); update(); },120); });
  pf.on('flip',update); pf.on('changeOrientation',function(){ update(); Object.keys(BM).forEach(function(k){ciz(+k);}); });

  function git(p){ p=Math.max(1,Math.min(N,p)); for(var j=p-2;j<=p+3;j++) yukle(j); pf.flip(p-1); }
  function next(){pf.flipNext();} function prev(){pf.flipPrev();}
  document.getElementById('next').onclick=next; document.getElementById('bNext').onclick=next;
  document.getElementById('prev').onclick=prev; document.getElementById('bPrev').onclick=prev;
  document.getElementById('bFirst').onclick=function(){ pf.turnToPage(0); update(); };
  document.getElementById('bFull').onclick=function(){ var e=document.documentElement; if(document.fullscreenElement){document.exitFullscreen();} else if(e.requestFullscreen){e.requestFullscreen().catch(function(){});} };

  // Yükseliş kataloğuyla aynı kullanım: fare tekerleği / çift tıklama / iki parmakla yakınlaştırma, yakınken sürükleyerek gezinme,
  // telefonda kaydırarak ya da kenara dokunarak sayfa çevirme, çift dokunarak yakınlaştırma
  function applyZ(anim){ zw.classList.toggle('anim',!!anim); stage.classList.toggle('zoomed',Z.s>1.02); zw.style.transform=(Z.s===1&&!Z.x&&!Z.y)?'':'translate('+Z.x+'px,'+Z.y+'px) scale('+Z.s+')'; netles(); }
  function clampZ(){ var w=zw.offsetWidth,h=zw.offsetHeight,m=60; Z.x=Math.min(m,Math.max(w-Z.s*w-m,Z.x)); Z.y=Math.min(m,Math.max(h-Z.s*h-m,Z.y)); if(Z.s<=1){Z.s=1;Z.x=0;Z.y=0;} }
  function resetZ(anim){ Z.s=1;Z.x=0;Z.y=0; applyZ(anim); }
  function base(){ var r=zw.getBoundingClientRect(); return {x:r.left-Z.x,y:r.top-Z.y}; }
  function zoomAt(cx,cy,ns){ var b=base(), qx=(cx-b.x-Z.x)/Z.s, qy=(cy-b.y-Z.y)/Z.s; Z.s=ns; Z.x=cx-b.x-ns*qx; Z.y=cy-b.y-ns*qy; clampZ(); }
  var nz=null, sonS=1; function netles(){ clearTimeout(nz); nz=setTimeout(function(){ if(Math.abs(Z.s-sonS)<.15) return; sonS=Z.s; Object.keys(BM).forEach(function(k){ciz(+k);}); },250); }
  pf.on('flip',function(){ if(Z.s!==1) resetZ(true); });
  window.addEventListener('resize',function(){ resetZ(false); });
  if(!touch){
    stage.addEventListener('wheel',function(e){ e.preventDefault(); var f=Math.exp(-e.deltaY*(e.deltaMode===1?0.05:0.0018)); var ns=Math.max(1,Math.min(4,Z.s*f)); if(ns<1.03){ resetZ(true); return; } zoomAt(e.clientX,e.clientY,ns); applyZ(false); },{passive:false});
    var md=null, dragged=false;
    stage.addEventListener('mousedown',function(e){ if(Z.s<=1.02||e.button!==0) return; e.stopPropagation(); e.preventDefault(); md={x:e.clientX,y:e.clientY,zx:Z.x,zy:Z.y}; dragged=false; stage.classList.add('drag'); zw.classList.remove('anim'); },true);
    window.addEventListener('mousemove',function(e){ if(!md) return; var dx=e.clientX-md.x, dy=e.clientY-md.y; if(Math.abs(dx)+Math.abs(dy)>4) dragged=true; Z.x=md.zx+dx; Z.y=md.zy+dy; clampZ(); applyZ(false); });
    window.addEventListener('mouseup',function(){ if(md){ md=null; stage.classList.remove('drag'); } });
    stage.addEventListener('click',function(e){ if(dragged){ e.preventDefault(); e.stopPropagation(); dragged=false; } },true);
    stage.addEventListener('dblclick',function(e){ if(Z.s>1.02) resetZ(true); else { zoomAt(e.clientX,e.clientY,2.2); applyZ(true); } });
  }
  if(touch){
    stage.style.touchAction='none';
    var sx=0,sy=0,moved=false,pinch=null,pan=null,wasZoom=false,lastTap=0,multi=false,tapT=null;
    function dist(a,b){return Math.hypot(a.clientX-b.clientX,a.clientY-b.clientY);}
    stage.addEventListener('touchstart',function(e){
      if(e.touches.length===2){ multi=true; pan=null; var a=e.touches[0],b=e.touches[1];
        pinch={d:dist(a,b),s:Z.s,b:base(),qx:((a.clientX+b.clientX)/2-base().x-Z.x)/Z.s,qy:((a.clientY+b.clientY)/2-base().y-Z.y)/Z.s}; zw.classList.remove('anim'); return; }
      if(e.touches.length>2) return;
      var t=e.touches[0]; sx=t.clientX; sy=t.clientY; moved=false; multi=false; wasZoom=Z.s>1.02;
      if(wasZoom){ pan={x:Z.x,y:Z.y}; zw.classList.remove('anim'); }
    },{passive:true});
    stage.addEventListener('touchmove',function(e){
      e.preventDefault();
      if(pinch && e.touches.length===2){ var a=e.touches[0],b=e.touches[1], ns=Math.max(1,Math.min(4,pinch.s*dist(a,b)/pinch.d)), mx=(a.clientX+b.clientX)/2, my=(a.clientY+b.clientY)/2;
        Z.s=ns; Z.x=mx-pinch.b.x-ns*pinch.qx; Z.y=my-pinch.b.y-ns*pinch.qy; clampZ(); applyZ(false); return; }
      if(e.touches.length!==1) return; var t=e.touches[0];
      if(Math.abs(t.clientX-sx)>8||Math.abs(t.clientY-sy)>8) moved=true;
      if(pan){ Z.x=pan.x+(t.clientX-sx); Z.y=pan.y+(t.clientY-sy); clampZ(); applyZ(false); }
    },{passive:false});
    stage.addEventListener('touchend',function(e){
      if(pinch){ if(e.touches.length<2){ pinch=null; if(Z.s<1.05) resetZ(true); } return; }
      if(multi){ if(e.touches.length===0) multi=false; return; }
      var t=e.changedTouches[0], dx=t.clientX-sx, dy=t.clientY-sy;
      if(pan){ pan=null; if(moved) return; }
      if(moved){ if(!wasZoom && Math.abs(dx)>30 && Math.abs(dx)>Math.abs(dy)*0.8){ if(dx<0) pf.flipNext('bottom'); else pf.flipPrev('bottom'); } return; }
      var now=Date.now();
      if(now-lastTap<300){ lastTap=0; clearTimeout(tapT); if(Z.s>1.02) resetZ(true); else { zoomAt(t.clientX,t.clientY,2.2); applyZ(true); } return; }
      lastTap=now;
      if(wasZoom) return;
      var cx=t.clientX; tapT=setTimeout(function(){ var w=window.innerWidth; if(cx>w*0.6) pf.flipNext('bottom'); else if(cx<w*0.4) pf.flipPrev('bottom'); },300);
    },{passive:true});
  }

  // sayfaya git
  var gk=document.getElementById('git'), gr=document.getElementById('gitR'), gn=document.getElementById('gitN');
  gr.max=N; num.onclick=function(){ gr.value=cur(); gn.textContent=gr.value; gk.classList.toggle('on'); };
  gr.oninput=function(){ gn.textContent=gr.value; };
  document.getElementById('gitOk').onclick=function(){ gk.classList.remove('on'); git(+gr.value); };

  // büyüt
  var zm=document.getElementById('zoom'), zc=document.getElementById('zc'), zs=1;
  function zCiz(){ var n=cur(), bmp=BM[n]; if(!bmp) return; var bw=bmp.width||bmp.naturalWidth, base=Math.min(window.innerWidth-32,bw);
    var w=Math.round(base*zs), h=Math.round(w*R); zc.width=Math.round(w*dpr); zc.height=Math.round(h*dpr); zc.style.width=w+'px'; zc.style.height=h+'px';
    var x=zc.getContext('2d'); x.imageSmoothingQuality='high'; x.drawImage(bmp,0,0,zc.width,zc.height); filigran(x,zc.width,zc.height); }
  document.getElementById('bZoom').onclick=function(){ zs=1; zm.classList.add('on'); zCiz(); };
  document.getElementById('zIn').onclick=function(){ zs=Math.min(3,zs+.35); zCiz(); };
  document.getElementById('zOut').onclick=function(){ zs=Math.max(.6,zs-.35); zCiz(); };
  function zKapat(){ zm.classList.remove('on'); zc.width=0; zc.height=0; }
  document.getElementById('zClose').onclick=zKapat;

  /* ---------- bildirim, yükleme ekranı, oturum ---------- */
  var tz=null, tEl=document.getElementById('toast');
  function toast(m,btn,fn,sure){ tEl.innerHTML=''; var s=document.createElement('span'); s.textContent=m; tEl.appendChild(s);
    if(btn){ var b=document.createElement('button'); b.textContent=btn; b.onclick=function(){ tEl.classList.remove('on'); fn(); }; tEl.appendChild(b); }
    tEl.classList.add('on'); clearTimeout(tz); tz=setTimeout(function(){tEl.classList.remove('on');},sure||3500); }
  var yg=false; function gizleYukleme(){ if(yg) return; yg=true; var l=document.getElementById('loading'); l.style.opacity=0; setTimeout(function(){l.remove();},500); }
  setTimeout(gizleYukleme,8000);
  var ob=false; function oturumBitti(){ if(ob) return; ob=true; alert(T.oturum); location.href=C.giris; }

  // başlangıç: kaldığı yer
  if(C.bas>1){ pf.turnToPage(C.bas-1); setTimeout(function(){ toast(T.devam.replace('{s}',C.bas),T.bastan,function(){ pf.turnToPage(0); update(); },7000); },700); }
  update();

  /* ---------- koruma: kopyalama, kaydetme, yazdırma, ekran görüntüsü caydırma ---------- */
  var perde=document.getElementById('perde');
  function perdeAc(){ perde.classList.add('on'); }
  perde.onclick=function(){ perde.classList.remove('on'); };
  ['copy','cut','dragstart','selectstart','contextmenu'].forEach(function(ev){ document.addEventListener(ev,function(e){e.preventDefault();},true); });
  document.addEventListener('keydown',function(e){
    var k=(e.key||'').toLowerCase(), m=e.ctrlKey||e.metaKey;
    if(k==='arrowright'||k==='pagedown'){ if(!zm.classList.contains('on')) next(); return; }
    if(k==='arrowleft'||k==='pageup'){ if(!zm.classList.contains('on')) prev(); return; }
    if(k==='escape'){ zKapat(); gk.classList.remove('on'); if(Z.s>1.02) resetZ(true); return; }
    if(k==='f12'||k==='printscreen'||(m&&['s','p','c','u','a','x'].indexOf(k)>=0)||(m&&e.shiftKey&&['i','j','c','s'].indexOf(k)>=0)||(e.metaKey&&e.shiftKey&&['3','4','5'].indexOf(k)>=0)){
      e.preventDefault(); e.stopPropagation(); if(k==='printscreen'||e.shiftKey) perdeAc();
    }
  },true);
  document.addEventListener('keyup',function(e){ if((e.key||'').toLowerCase()==='printscreen'){ perdeAc(); try{navigator.clipboard.writeText('');}catch(x){} } },true);
  window.addEventListener('blur',function(){ if(!touch) perdeAc(); });
  document.addEventListener('visibilitychange',function(){ if(document.hidden) perdeAc(); });
  window.addEventListener('beforeprint',perdeAc);
  window.addEventListener('pagehide',function(){ kaydet(cur()); });
})(0);
