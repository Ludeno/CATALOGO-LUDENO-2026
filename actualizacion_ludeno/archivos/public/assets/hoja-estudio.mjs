import {pageImage} from './pdf-util.mjs';

const fondos={original:'#ffffff',arena:'#f2e5cf',bosque:'#d9e9df',claro:'#faf8f0'};
function cargarImagen(url) {
    return new Promise((resolve,reject)=>{
        const img=new Image();
        img.onload=()=>resolve(img);
        img.onerror=()=>reject(Error('No se pudo abrir la imagen de la hoja.'));
        img.src=url;
    });
}
function ajustar(ctx,img,x,y,w,h) {
    const escala=Math.min(w/img.naturalWidth,h/img.naturalHeight);
    const ancho=img.naturalWidth*escala, alto=img.naturalHeight*escala;
    ctx.drawImage(img,x+(w-ancho)/2,y+(h-alto)/2,ancho,alto);
}
export async function componer(page,diseno,edicion={},lado=1500, fuentePrevia=null) {
    const estilo=edicion.estilo || {};
    const plantilla=edicion.plantilla || diseno.plantilla;
    const tienePrecio=edicion.precio!=null && edicion.precio!=='';
    if (!edicion.imagen && !edicion.rotulo && !tienePrecio && !diseno.logo && !Object.keys(estilo).length && plantilla==='original') {
        return pageImage(page,lado);
    }
    const box=page.getViewport({scale:1});
    const scale=lado/Math.max(box.width,box.height);
    const canvas=document.createElement('canvas');
    const w=canvas.width=Math.max(1,Math.round(box.width*scale));
    const h=canvas.height=Math.max(1,Math.round(box.height*scale));
    const ctx=canvas.getContext('2d');
    const unidad=Math.min(w,h);
    const margen=unidad*(estilo.margen ?? 3.3)/100, pie=unidad*(Object.keys(estilo).length ? .12 : .10);
    const arriba=estilo.banda==="arriba";
    ctx.fillStyle=estilo.color||fondos[plantilla]||fondos.original;
    ctx.fillRect(0,0,w,h);
    const url=edicion.imagen || fuentePrevia || URL.createObjectURL(await pageImage(page,lado));
    try {
        ajustar(ctx,await cargarImagen(url),margen,margen+(arriba?pie:0),w-2*margen,h-2*margen-pie);
    } finally {
        if (!edicion.imagen && !fuentePrevia) URL.revokeObjectURL(url);
    }
    const y=arriba?margen:h-margen-pie;
    ctx.fillStyle=estilo.tinta || '#243f34';
    ctx.fillRect(margen,arriba?y+pie:y,w-2*margen,Math.max(1,unidad*.002));
    ctx.textBaseline='middle';
    ctx.font='600 '+unidad*(estilo.letra ?? 3.4)/100+'px '+(estilo.fuente==='sans'?'Arial,sans-serif':'Georgia,serif');
    const precio=tienePrecio ? Number(edicion.precio).toLocaleString('es-BO',{minimumFractionDigits:2})+' Bs':'';
    const izq=diseno.logo ? w*.22 : margen;
    if(diseno.logo) ajustar(ctx,await cargarImagen(diseno.logo),margen,y+pie*.12,w*.14,pie*.82);
    ctx.fillText(edicion.rotulo || (diseno.logo?'':'Obras & Muebles'),izq,y+pie*.56,Math.max(1,w-izq-margen-(precio?w*.29:0)));
    ctx.textAlign='right';
    if(precio)ctx.fillText(precio,w-margen,y+pie*.56,w*.27);
    return new Promise((resolve,reject)=>canvas.toBlob(blob=>blob?resolve(blob):reject(Error('No se pudo generar la hoja.')),'image/jpeg',.92));
}
