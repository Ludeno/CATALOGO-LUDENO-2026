@if(request()->routeIs('ver'))
<div class="lupa-controles" role="group" aria-label="Acercamiento del catálogo" hidden>
<button type="button" data-lupa="mas" aria-label="Acercar la hoja"><span aria-hidden="true">⊕</span> Acercar</button>
<button type="button" data-lupa="menos" aria-label="Alejar la hoja" hidden>−</button>
<button type="button" data-lupa="volver" hidden>Vista completa</button>
<output data-lupa="nivel" aria-live="polite"></output>
</div>
<style>
body.zona-lectura.cliente main:has(.lupa-controles){max-width:1500px;padding-inline:clamp(4px,1.5vw,22px)}
.galeria:has(.lupa-controles),#revista.galeria:has(.lupa-controles){max-width:1360px}
.galeria:has(.lupa-controles) #stage{padding:clamp(3px,.8vw,12px)}
.lupa-marco{overflow:hidden;min-width:0}
.lupa-marco.activa{overflow:auto;cursor:grab;overscroll-behavior:contain;scrollbar-width:thin}
.lupa-marco.activa #stage{transform-origin:top left;transform:scale(var(--aumento));pointer-events:none;user-select:none}
.lupa-marco.arrastrando{cursor:grabbing}
.galeria .lupa-controles{display:flex;align-items:center;gap:5px;flex-wrap:wrap}
.galeria .lupa-controles [hidden],.galeria .lupa-controles[hidden]{display:none}
.galeria .lupa-controles button{background:#ffe09a;color:#182433;padding:7px 11px;min-height:42px;border-radius:8px}
.galeria .lupa-controles button:disabled{opacity:.55}
.galeria .lupa-controles output{font-variant-numeric:tabular-nums}
</style>
<script type="module">
const controls=document.querySelector('.lupa-controles');
const reader=controls.closest('.galeria');
const stage=reader.querySelector('#stage');
const frame=document.createElement('div');
frame.className='lupa-marco';
stage.before(frame);
frame.append(stage);
const more=controls.querySelector('[data-lupa=mas]');
const less=controls.querySelector('[data-lupa=menos]');
const reset=controls.querySelector('[data-lupa=volver]');
const level=controls.querySelector('output');
const scales=[1,1.5,2,3];
let index=0;
function zoom(next){
    const previous=scales[index];
    const centerX=(frame.scrollLeft+frame.clientWidth/2)/previous;
    const centerY=(frame.scrollTop+frame.clientHeight/2)/previous;
    index=next;
    const scale=scales[index];
    frame.style.setProperty('--aumento',scale);
    frame.classList.toggle('activa',index>0);
    frame.scrollLeft=centerX*scale-frame.clientWidth/2;
    frame.scrollTop=centerY*scale-frame.clientHeight/2;
    less.hidden=reset.hidden=index===0;
    more.disabled=index===scales.length-1;
    level.textContent=index ? scale*100+' %' : '';
}
more.onclick=()=>zoom(Math.min(index+1,scales.length-1));
less.onclick=()=>zoom(Math.max(0,index-1));
reset.onclick=()=>{zoom(0);more.focus()};
document.addEventListener('keydown',e=>{if(index && e.key==='Escape')reset.click()});
let drag;
frame.addEventListener('pointerdown',e=>{
    if(!index || e.pointerType!=='mouse' || e.button!==0)return;
    drag={x:e.clientX,y:e.clientY,left:frame.scrollLeft,top:frame.scrollTop};
    frame.setPointerCapture(e.pointerId);
    frame.classList.add('arrastrando');
    e.preventDefault();
});
frame.addEventListener('pointermove',e=>{
    if(!drag)return;
    frame.scrollLeft=drag.left+drag.x-e.clientX;
    frame.scrollTop=drag.top+drag.y-e.clientY;
});
frame.addEventListener('lostpointercapture',()=>{
    drag=null;
    frame.classList.remove('arrastrando');
});
new MutationObserver(()=>{if(index)zoom(0)}).observe(reader.querySelector('#position'),{childList:true,characterData:true,subtree:true});
controls.hidden=false;
</script>
@endif
