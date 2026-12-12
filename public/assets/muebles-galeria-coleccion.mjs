import {controlesHoja} from './precio-visor.mjs';
(() => {
    const book = document.querySelector('#book');
    const pages = Array.from(book.children);
    const count = pages.length;
    const start = Number(location.hash.match(/^#page\/(\d+)$/)?.[1]) || 1;
    const flip = new St.PageFlip(book, {
        width: 520, height: 480, size: 'stretch', minWidth: 285, minHeight: 260,
        maxWidth: 550, maxHeight: 510, usePortrait: true, showCover: true,
        startPage: Math.min(count, Math.max(1, start)) - 1,
        maxShadowOpacity: 0.24, mobileScrollSupport: false
    });
    const prev = document.querySelector('#prev');
    const next = document.querySelector('#next');
    const position = document.querySelector('#position');
    const salto=document.querySelector('#salto');
    for(let n=1;n<=count;n++)salto.add(new Option(n,n));
    salto.onchange=()=>flip.turnToPage(Number(salto.value)-1);
    function update() {
        const page = flip.getCurrentPageIndex() + 1;
        salto.value=page;
        const spread = flip.getOrientation() === 'landscape' && page > 1 && page < count;
        position.textContent = (spread ? 'Páginas ' + page + '–' + (page + 1) : 'Página ' + page) + ' de ' + count;
        controlesHoja(page,spread ? page+1 : page,n=>n===1 ? null : pages[n-1].dataset.mueble ? {id:pages[n-1].dataset.mueble,precio:pages[n-1].dataset.precio} : null,page===1 && flip.getOrientation()==='landscape');
        prev.disabled = page <= 1;
        next.disabled = (spread ? page + 1 : page) >= count;
        history.replaceState(null, '', '#page/' + page);
    }
    flip.on('init', update);
    flip.on('flip', update);
    flip.on('changeOrientation', () => requestAnimationFrame(update));
    flip.loadFromHTML(pages);
    const full=document.querySelector('#full');
    full.hidden=!document.fullscreenEnabled;
    full.onclick=()=>document.fullscreenElement?document.exitFullscreen():document.querySelector('.galeria').requestFullscreen();
    prev.onclick = () => flip.flipPrev();
    next.onclick = () => flip.flipNext();
    document.addEventListener('keydown', event => {
        if(event.target.closest('input,select,textarea,summary,button'))return;
        if (event.key === 'ArrowLeft') prev.click();
        if (event.key === 'ArrowRight') next.click();
    });
})();
