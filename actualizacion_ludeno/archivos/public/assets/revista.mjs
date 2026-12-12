import {openPdf,pageImage} from './pdf-util.mjs';
const reader=document.querySelector('#revista');
const book=document.querySelector('#book');
const status=document.querySelector('#estado');
const prev=document.querySelector('#prev');
const next=document.querySelector('#next');
const full=document.querySelector('#full');
full.hidden=!document.fullscreenEnabled;
full.onclick=()=>document.fullscreenElement ? document.exitFullscreen() : reader.requestFullscreen();
async function start() {
    const doc=await openPdf({url:reader.dataset.pdf});
    const count=doc.numPages;
    const size=(await doc.getPage(1)).getViewport({scale:1});
    const aspect=size.width/size.height;
    const pages=[];
    for(let i=1;i<=count;i++) {
        const leaf=document.createElement('article');
        leaf.className='leaf';
        leaf.setAttribute('aria-label','Página '+i);
        const surface = document.createElement('div');
        surface.style.cssText = 'width:100%;height:100%;background-position:center;background-size:contain;background-repeat:no-repeat';
        surface.style.backgroundImage = 'var(--hoja-' + i + ')';
        leaf.append(surface);
        pages.push(leaf);
        book.append(leaf);
    }
    const cache=new Map();
    let generation=0;
    let running=false;
    let current=1;
    async function paint() {
        if(running)return;
        running=true;
        try {
            let seen;
            do {
                seen=generation;
                for(const n of [current,current+1,current-1,current+2,current-2,current+3]) {
                    if(n<1 || n>count || cache.has(n))continue;
                    const page=await doc.getPage(n);
                    const blob=await pageImage(page,1500);
                    const url=URL.createObjectURL(blob);
                    cache.set(n,url);
                    book.style.setProperty('--hoja-'+n,'url("'+url+'")');
                    page.cleanup();
                    if(seen!==generation)break;
                }
                for(const [n,url] of cache) {
                    if(Math.abs(current-n)>5) {
                        book.style.removeProperty('--hoja-'+n);
                        cache.delete(n);
                        URL.revokeObjectURL(url);
                    }
                }
            } while(seen!==generation);
            status.hidden=true;
        } catch {
            status.hidden=false;
            status.textContent='Una página no se pudo cargar. Puedes abrir el PDF original.';
        } finally {running=false;}
    }
    const w=Math.round(Math.min(560,Math.max(240,aspect*580)));
    const height=Math.round(w/aspect);
    const maxW=Math.min(720,Math.round(aspect*window.innerHeight*.72));
    const start=Number(location.hash.match(/^#page\/(\d+)$/)?.[1])||1;
    const flip=new St.PageFlip(book,{width:w,height,size:'stretch',minWidth:150,minHeight:100,
        maxWidth:Math.max(150,maxW),maxHeight:Math.max(100,Math.round(maxW/aspect)),
        usePortrait:true,showCover:true,startPage:Math.min(count,Math.max(1,start))-1,
        maxShadowOpacity:.25,mobileScrollSupport:false});
    function update() {
        current=flip.getCurrentPageIndex()+1;
        const pair=flip.getOrientation()==='landscape' && current>1 && current<count;
        const last=pair?current+1:current;
        document.querySelector('#position').textContent=(pair?'Páginas '+current+'–'+last:'Página '+current)+' de '+count;
        prev.disabled=current===1;
        next.disabled=last===count;
        history.replaceState(null,'','#page/'+current);
        generation++;
        paint();
    }
    // A narrow screen should always display one readable page.
    if(window.innerWidth<700) flip.getSettings().minWidth=Math.max(180,Math.floor(reader.clientWidth*.65));
    flip.on('init',update);
    flip.on('flip',update);
    flip.on('changeOrientation',()=>requestAnimationFrame(update));
    flip.loadFromHTML(pages);
    prev.onclick=()=>flip.flipPrev();
    next.onclick=()=>flip.flipNext();
    document.addEventListener('keydown',e=>{
        if(e.key==='ArrowLeft')prev.click();
        if(e.key==='ArrowRight')next.click();
    });
}
start().catch(()=>{status.textContent='No se pudo mostrar la revista. Puedes abrir el PDF original.';});
