(function () {
'use strict';
const L=window.LOTUS||{wa:'',project:'',flats:[]};
const A=L.flats,$=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const on=(sel,ev,fn)=>{const e=$(sel);if(e)e['on'+ev]=fn};
const esc=s=>String(s).replace(/[&<>"']/g,c=>'&#'+c.charCodeAt(0)+';');
let lang='sq';const f={b:'',r:'',f:''};let cur;
const t=(sq,en)=>lang==='sq'?sq:en;
const num=n=>lang==='sq'?String(n).replace('.',','):String(n);
const name=a=>(a.ph?'Penthouse ':t('Tipi ','Type '))+a.code;
const beds=a=>a.r?a.r+t(a.r>1?' dhoma gjumi':' dhomë gjumi',a.r>1?' bedrooms':' bedroom'):'';
const floor=a=>!a.from?'':a.from===a.to?t('Kati ','Floor ')+a.from:t('Katet ','Floors ')+a.from+'–'+a.to;
const building=a=>a.b?t('Objekti ','Building ')+a.b:'';
const extra=a=>[a.terrace&&t('Tarracë ','Terrace ')+num(a.terrace)+' m²',a.green&&t('gjelbërim ','greenery ')+num(a.green)+' m²'].filter(Boolean).join(', ');
const state=a=>a.status==='sold'?t('E shitur','Sold'):a.status==='reserved'?t('E rezervuar','Reserved'):'';
const link=text=>'https://wa.me/'+L.wa+'?text='+encodeURIComponent(text);
const wa=a=>{const d=a&&[num(a.area)+' m²',building(a),floor(a).toLowerCase()].filter(Boolean).join(', ');
  return link(a?t(`Përshëndetje, sa është çmimi për ${name(a)} (${d}) në ${L.project}?`,`Hello, what is the price of ${name(a)} (${d}) at ${L.project}?`)
  :L.project?t(`Përshëndetje, dua informata për projektin ${L.project}.`,`Hello, I would like information about ${L.project}.`)
  :t('Përshëndetje, dua informata për projektet e Lotus Invest Group.','Hello, I would like information about Lotus Invest Group projects.'))};
const floorKey=a=>a.ph?'ph':a.from+'-'+a.to;
function render(){
  if(!$('#grid'))return;
  const list=A.filter(a=>(!f.b||a.b===f.b)&&(!f.r||String(a.r)===f.r)&&(!f.f||floorKey(a)===f.f));
  $('#count').textContent=list.length?list.length+t(' tipe',' layouts'):t('Asnjë tip nuk përputhet. Hiqni një filtër.','No layout matches. Remove a filter.');
  $('#grid').innerHTML=list.map(a=>`<article class="card ${esc(a.status)}" data-id="${a.id}"><button class="open">${a.thumb?`<img src="${esc(a.thumb)}" alt="${esc(name(a))}" loading="lazy">`:''}<div><b>${num(a.area)} m²</b><span>${esc(name(a))}<br>${esc(building(a))}</span></div><p>${[beds(a),floor(a).toLowerCase()].filter(Boolean).join(', ')}${extra(a)?'<br>'+extra(a):''}</p></button>${state(a)?`<span class="badge-st">${state(a)}</span>`:''}${a.status==='sold'?'':`<a class="wa" href="${esc(wa(a))}" target="_blank" rel="noopener">${t('Çmimi në WhatsApp','Price on WhatsApp')}</a>`}</article>`).join('');
}
function options(){
  const s=$('#apt');if(!s)return;const v=s.value;
  s.innerHTML=`<option value="">${t('Ende nuk e di','Not sure yet')}</option>`+A.filter(a=>a.status!=='sold').map(a=>`<option value="${a.id}">${esc([name(a),num(a.area)+' m²',building(a)].filter(Boolean).join(', '))}</option>`).join('');
  s.value=v;
}
$$('[data-en]').forEach(e=>e.dataset.sq=e.textContent);
function setLang(l){lang=l;document.documentElement.lang=l;$$('[data-en]').forEach(e=>e.textContent=e.dataset[l]);$$('[data-lang]').forEach(b=>b.setAttribute('aria-pressed',b.dataset.lang===l));if($('#sent'))$('#sent').textContent='';render();options();$('#float').href=$('#hwa').href=wa();try{localStorage.setItem('ll-lang',l)}catch(e){}}
$$('[data-lang]').forEach(b=>b.onclick=()=>setLang(b.dataset.lang));
on('#filters','click',e=>{const b=e.target.closest('button');if(!b)return;const s=b.parentNode;f[s.dataset.f]=b.dataset.v;s.querySelectorAll('button').forEach(x=>x.setAttribute('aria-pressed',x===b));render()});
on('#grid','click',e=>{const o=e.target.closest('.open');if(!o)return;const c=o.parentNode;cur=A.find(a=>String(a.id)===c.dataset.id);
  $('#dt').textContent=name(cur)+', '+num(cur.area)+' m²';$('#dd').textContent=[building(cur),floor(cur),beds(cur),extra(cur),state(cur)].filter(Boolean).join(', ');
  $('#dn').textContent=cur.plan?t('Preke planin për ta zmadhuar.','Tap the plan to zoom.'):'';$('#planbox').className='';$('#planbox').hidden=!cur.plan;$('#plan').src=cur.plan;$('#plan').alt=name(cur);$('#ask').href=wa(cur);$('#ask').hidden=cur.status==='sold';$('#dlg').showModal()});
on('#plan','click',()=>$('#planbox').classList.toggle('zoom'));
on('#close','click',()=>$('#dlg').close());
on('#dlg','click',e=>{if(e.target===$('#dlg'))$('#dlg').close()});
if($('#rail')){
const step=d=>$('#rail').scrollBy({left:d*($('#rail figure').offsetWidth+16),behavior:'smooth'});
$('#prev').onclick=()=>step(-1);$('#next').onclick=()=>step(1);
const rail=$('#rail'),th=$$('#thumbs button'),figs=$$('#rail figure');let at=-1;
function mark(){const end=rail.scrollLeft+rail.clientWidth>=rail.scrollWidth-4;const i=end?figs.length-1:Math.round(rail.scrollLeft/(figs[0].offsetWidth+16));if(i===at||!th[i])return;at=i;th.forEach((b,k)=>b.setAttribute('aria-current',k===i));const s=$('#thumbs');s.scrollTo({left:th[i].offsetLeft-th[0].offsetLeft-s.clientWidth/2+46,behavior:'smooth'})}
rail.onscroll=mark;mark();
th.forEach((b,i)=>b.onclick=()=>rail.scrollTo({left:figs[i].offsetLeft-figs[0].offsetLeft,behavior:'smooth'}));
}
const up=$('#up');const show=()=>{up.hidden=$('#float').hidden=scrollY<600;$('header').classList.toggle('small',scrollY>40)};addEventListener('scroll',show,{passive:true});show();
up.onclick=()=>scrollTo({top:0,behavior:'smooth'});
$('#menu').onclick=()=>{const o=$('#nav').classList.toggle('open');$('#menu').setAttribute('aria-expanded',o)};
$('#nav').onclick=()=>{$('#nav').classList.remove('open');$('#menu').setAttribute('aria-expanded',false)};
let sending=false;
on('#form','submit',e=>{e.preventDefault();if(sending)return;
const o=$('#apt').value?$('#apt').selectedOptions[0].text:'';
const txt=[t('Përshëndetje, jam ','Hello, I am ')+$('#name').value,t('Telefoni: ','Phone: ')+$('#phone').value,o&&t('Banesa: ','Apartment: ')+o+(L.project?' ('+L.project+')':''),$('#msg').value].filter(Boolean).join('\n');
$('#send').href=link(txt);
const btn=$('#form button[type=submit]');sending=true;btn.disabled=true;$('#sent').textContent=t('Po dërgohet…','Sending…');
fetch(L.rest,{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({name:$('#name').value,phone:$('#phone').value,email:$('#email').value,apartment:o,message:$('#msg').value,project:L.project,website:$('#website').value,tok:L.tok,cf:(document.querySelector('[name=cf-turnstile-response]')||{}).value||''})})
.then(r=>r.json().catch(()=>({ok:false})).then(j=>({ok:r.ok&&j.ok,err:j.error})))
.catch(()=>({ok:false}))
.then(res=>{sending=false;btn.disabled=false;
 if(res.ok){$('#sent').textContent=t('Faleminderit! Kërkesa u dërgua. Do t’ju kontaktojmë së shpejti.','Thank you! Your request was sent. We will contact you soon.');$('#form').reset();$('#send').hidden=true;if(window.turnstile)try{turnstile.reset()}catch(e){}}
 else{$('#sent').textContent=res.err==='email'?t('Email-i nuk duket i saktë.','That email address does not look right.'):res.err==='captcha'?t('Konfirmoni që nuk jeni robot dhe provoni përsëri.','Please confirm you are not a robot and try again.'):t('Nuk u dërgua. Provoni përsëri ose dërgojeni në WhatsApp.','It was not sent. Try again, or send it on WhatsApp.');$('#send').hidden=false}})});
on('#form','input',()=>{if(!sending){$('#send').hidden=true;$('#sent').textContent=''}});
let s='sq';try{s=localStorage.getItem('ll-lang')||'sq'}catch(e){}
setLang(s==='en'?'en':'sq');
if('IntersectionObserver' in window&&!matchMedia('(prefers-reduced-motion: reduce)').matches){
const io=new IntersectionObserver(es=>es.forEach(e=>{if(!e.isIntersecting)return;const el=e.target;io.unobserve(el);el.classList.add('in');setTimeout(()=>el.classList.remove('reveal','in'),900)}),{rootMargin:'0px 0px -8% 0px'});
$$('.head,.proj,.services div,.intro h2,.intro>p,.facts div,.materials>div,.am,.loc>*,.ct>*,.rail').forEach(el=>{el.classList.add('reveal');io.observe(el)})}
})();
