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
    const top=y+(h-alto)/2;
    ctx.drawImage(img,x+(w-ancho)/2,top,ancho,alto);
    return {top, alto};
}
// Fit the source into its own photo area; keep all nonblank source pixels.
function ajustarMueble(ctx,img,x,y,w,h,modo){
    if(!modo || modo==='normal')return ajustar(ctx,img,x,y,w,h);
    const width=img.naturalWidth,height=img.naturalHeight;
    const probe=document.createElement('canvas');
    // Inspect the original raster so fine lettering also contributes to the bounds.
    probe.width=width;probe.height=height;
    const sample=probe.getContext('2d',{willReadFrequently:true});
    sample.drawImage(img,0,0);
    const pixels=sample.getImageData(0,0,width,height).data;
    let left=width,right=-1,top=height,bottom=-1;
    for(let row=0;row<height;row++){
        for(let col=0;col<width;col++){
            const i=(row*width+col)*4;
            if(pixels[i+3]>0 && Math.min(pixels[i],pixels[i+1],pixels[i+2])<249){
                left=Math.min(left,col);right=Math.max(right,col);
                top=Math.min(top,row);bottom=Math.max(bottom,row);
            }
        }
    }
    if(right<left)return ajustar(ctx,img,x,y,w,h);
    const fraction=modo==='maximo'?1:.60;
    const pad=Math.ceil(Math.min(width,height)*.012);
    const sx=Math.floor(Math.max(0,left-pad)*fraction);
    const sy=Math.floor(Math.max(0,top-pad)*fraction);
    const sw=width-sx-Math.floor(Math.max(0,width-1-right-pad)*fraction);
    const sh=height-sy-Math.floor(Math.max(0,height-1-bottom-pad)*fraction);
    const scale=Math.min(w/sw,h/sh);
    const alto=sh*scale,dy=y+(h-alto)/2;
    ctx.drawImage(img,sx,sy,sw,sh,x+(w-sw*scale)/2,dy,sw*scale,alto);
    return {top:dy,alto};
}
export async function componer(page,diseno,edicion={},lado=1500, fuentePrevia=null) {
    const estilo=edicion.estilo || {};
    const plantilla=edicion.plantilla || diseno.plantilla;
    const motivo=edicion.motivo || diseno.motivo || 'liso';
    const borde=['doble-oro', 'esquinas', 'roble', 'vidrio', 'escuadra', 'arcos', 'junquillo', 'laton', 'bisel', 'cobalto', 'botanico', 'puntada', 'onix-oro', 'prisma-jade', 'taracea', 'cobre-seda'].includes(motivo);
    const editorial=['atelier','galeria-noche','arcilla'].includes(motivo);
    const decorado=editorial || borde || ['diagonal','plano','terrazo','laton-marfil','niebla-azul','salvia','arcilla-luz','cristal','grafito-ambar','ambar-nogal','azul-tinta','alabastro','jade-lago','duna-cobre','amatista','cotas','sol-laton','listones','portico','trama-indigo','litografia','ventanal','bauhaus'].includes(motivo);
    const propuestas=[edicion.precio_1, edicion.precio_2];
    const conPropuestas=propuestas.some(valor=>valor!=null && valor!=='');
    const tienePrecio=edicion.precio!=null && edicion.precio!=='';
    if (!decorado && !conPropuestas && !edicion.imagen && !edicion.rotulo && !tienePrecio && !diseno.logo && !Object.keys(estilo).length && plantilla==='original') {
        return pageImage(page,lado);
    }
    const box=page.getViewport({scale:1});
    const scale=lado/Math.max(box.width,box.height);
    const canvas=document.createElement('canvas');
    const w=canvas.width=Math.max(1,Math.round(box.width*scale));
    const h=canvas.height=Math.max(1,Math.round(box.height*scale));
    const ctx=canvas.getContext('2d');
    const unidad=Math.min(w,h);
    const margen=unidad*Math.max(borde ? 4 : 0,(estilo.margen ?? 3.3)*(estilo.encaje==='maximo'?.15:estilo.encaje==='amplio'?.55:1))/100, pie=unidad*(Object.keys(estilo).length ? .12 : .10);
    const arriba=estilo.banda==="arriba";
    ctx.fillStyle=estilo.color||fondos[plantilla]||fondos.original;
    ctx.fillRect(0,0,w,h);
    if(decorado){
        const fondo=await cargarImagen(new URL('./propuestas/'+motivo+'.svg',import.meta.url).href);
        ctx.drawImage(fondo,0,0,w,h);
    }
    let foto;
    const centroPropuesta = indice => foto.top + foto.alto * (indice === 0 ? .28 : .72);
    if(editorial){
        const posicion={
            atelier:{foto:[.10,.20,.65,.72],titulo:[.10,.115],logo:[.80,.05,.15,.11],precio:[.81,.82],tinta:'#462f24',acento:'#a75c36'},
            'galeria-noche':{foto:[.045,.23,.70,.70],titulo:[.05,.13],logo:[.79,.045,.16,.12],precio:[.80,.83],tinta:'#fff5de',acento:'#d4ae58'},
            arcilla:{foto:[.045,.055,.69,.75],titulo:[.055,.92],logo:[.79,.045,.16,.12],precio:[.76,.76],tinta:'#432d26',acento:'#995538'}
        }[motivo];
        const [x,y,ancho,alto]=posicion.foto;
        const espacio=motivo==='galeria-noche' && !conPropuestas && !tienePrecio ? .21 : 0;
        const blanco=unidad*.009;
        ctx.fillStyle='#fff';ctx.fillRect(x*w,y*h,(ancho+espacio)*w,alto*h);
        const url=edicion.imagen || fuentePrevia || URL.createObjectURL(await pageImage(page,lado));
        try {
            foto=ajustarMueble(ctx,await cargarImagen(url),x*w+blanco,y*h+blanco,(ancho+espacio)*w-2*blanco,alto*h-2*blanco,estilo.encaje);
        } finally { if(!edicion.imagen && !fuentePrevia) URL.revokeObjectURL(url); }
        const [tx,ty]=posicion.titulo;
        ctx.textBaseline='middle';ctx.fillStyle=posicion.tinta;
        ctx.font='bold '+unidad*(estilo.letra ?? 4.7)/100+'px '+(motivo==='galeria-noche'?'Georgia':'Arial');
        ctx.fillText(edicion.rotulo || diseno.titulo || '',tx*w,ty*h,w*.68);
        if(diseno.logo){
            const [lx,ly,lw,lh]=posicion.logo;
            ctx.fillStyle='#fffcf6';ctx.fillRect(lx*w,ly*h,lw*w,lh*h);
            ajustar(ctx,await cargarImagen(diseno.logo),lx*w+blanco,ly*h+blanco,lw*w-2*blanco,lh*h-2*blanco);
        }
        const importes=[...propuestas,edicion.precio];
        importes.forEach((importe,i)=>{
            if(importe==null || importe==='')return;
            const x=posicion.precio[0]*w;
            const y=i===2 ? Math.max(posicion.precio[1]*h,Math.min(h*.90,centroPropuesta(1)+h*.08)) : centroPropuesta(i)-h*.046;
            const ancho=w-x-w*.025;
            ctx.fillStyle=posicion.acento;ctx.fillRect(x,y,ancho*.34,Math.max(1,unidad*.005));
            ctx.fillStyle=posicion.tinta;ctx.font='bold '+unidad*.017+'px Arial';
            ctx.fillText(i===2?'PRECIO GENERAL':'PROPUESTA '+(i+1),x,y+h*.03,ancho);
            ctx.font='bold '+unidad*.04+'px Arial';
            ctx.fillText(Number(importe).toLocaleString('es-BO',{minimumFractionDigits:2})+' Bs',x,y+h*.08,ancho);
        });
        return jpeg(canvas);
    }
    const lateral=conPropuestas ? w*.23 : 0;
    const cabecera = diseno.logo ? unidad*.16 : 0;
    const texto = Boolean(edicion.rotulo || tienePrecio || !diseno.logo);
    const superior = Math.max(cabecera, arriba && texto ? pie : 0);
    const inferior = !arriba && texto ? pie : 0;
    const url=edicion.imagen || fuentePrevia || URL.createObjectURL(await pageImage(page,lado));
    try {
        ctx.save();
        if(decorado && !borde) ctx.globalCompositeOperation='multiply';
        foto=ajustarMueble(ctx,await cargarImagen(url),margen,margen+superior,w-2*margen-lateral,h-2*margen-superior-inferior,estilo.encaje);
        ctx.restore();
    } finally {
        if (!edicion.imagen && !fuentePrevia) URL.revokeObjectURL(url);
    }
    propuestas.forEach((valor,indice)=>{
        if(valor==null || valor==='')return;
        const ancho=lateral*.94, alto=Math.min(h*.17,ancho*.55,foto.alto*.40);
        const x=w-ancho-w*.017, y=centroPropuesta(indice)-alto/2;
        ctx.save();
        ctx.shadowColor='#18253455';ctx.shadowBlur=unidad*.013;
        ctx.fillStyle='#1c3040';ctx.fillRect(x,y,ancho,alto);
        ctx.shadowBlur=0;ctx.fillStyle='#ffca39';ctx.fillRect(x+ancho-w*.006,y,w*.006,alto);
        ctx.textBaseline='middle';ctx.textAlign='right';
        ctx.font='bold '+alto*.20+'px Arial';ctx.fillText('PROPUESTA '+(indice+1),x+ancho*.91,y+alto*.29,ancho*.83);
        ctx.fillStyle='#fff';ctx.font='bold '+alto*.32+'px Arial';
        ctx.fillText(Number(valor).toLocaleString('es-BO',{minimumFractionDigits:2})+' Bs',x+ancho*.91,y+alto*.67,ancho*.83);
        ctx.restore();
    });
    const y=arriba?margen:h-margen-pie;
    ctx.fillStyle=estilo.tinta || '#243f34';

    ctx.textBaseline='middle';
    ctx.font='600 '+unidad*(estilo.letra ?? 3.4)/100+'px '+(estilo.fuente==='sans'?'Arial,sans-serif':'Georgia,serif');
    const precio=tienePrecio ? Number(edicion.precio).toLocaleString('es-BO',{minimumFractionDigits:2})+' Bs':'';
    const izq=diseno.logo && arriba ? margen+w*.24 : margen;
    if(diseno.logo) ajustar(ctx,await cargarImagen(diseno.logo),margen,margen+cabecera*.03,w*.22,cabecera*.94);
    ctx.fillText(edicion.rotulo || (diseno.logo?'':'Obras & Muebles'),izq,y+pie*.56,Math.max(1,w-izq-margen-(precio?w*.29:0)));
    ctx.textAlign='right';
    if(precio)ctx.fillText(precio,w-margen,y+pie*.56,w*.27);
    return jpeg(canvas);
}
function jpeg(canvas){
    return new Promise((resolve,reject)=>canvas.toBlob(blob=>blob?resolve(blob):reject(Error('No se pudo generar la hoja.')),'image/jpeg',.92));
}
