import {openPdf,pageImage} from './pdf-util.mjs';
import {componer} from './hoja-alineada.mjs?v=mueble1';

const studio=document.querySelector('#studio');
const form=document.querySelector('#sheet-form');
const brand=document.querySelector('#brand-form');
const f=form.elements, b=brand.elements;
const selector=document.querySelector('#sheet-select');
const lienzo=document.querySelector('#lienzo');
const status=document.querySelector('#preview-status');
const feedback=document.querySelector('#studio-feedback');
const preview=document.querySelector('#pdf-preview');
const prev=document.querySelector('#prev-sheet'), next=document.querySelector('#next-sheet');
const datos=window.datosEstudio;
const pdf=Boolean(studio.dataset.pdf);
const palettes={original:'#fffdf8',arena:'#f2e5cf',bosque:'#d9e9df',claro:'#faf8f0'};
let doc, hoja=1, tab='page', dirty=false, busy=false, listo=false, revision=0, timer;
let cached, urlPrevia, marca=datos.marca;
let escenarioGuardado=b.escenario.value;
let tituloGuardado=b.titulo.value, fondoGuardado=b.fondo.value;
const urls=new Map();
function local(file){
    if(!file)return null;
    if(!urls.has(file))urls.set(file,URL.createObjectURL(file));
    return urls.get(file);
}
function limpiarLocales(){
    for(const url of urls.values())URL.revokeObjectURL(url);
    urls.clear();
}
function estado(){return pdf ? datos.diseno.hojas[hoja] || {} : datos.muebles[hoja-1] || {};}
function cantidad(){return pdf ? doc?.numPages || 0 : datos.muebles.length+1;}
function opciones(){
    selector.replaceChildren();
    for(let i=1;i<=cantidad();i++){
        const label=pdf?'Hoja '+i : datos.muebles[i-1]?.nombre || '+ Agregar mueble';
        selector.add(new Option(label,i));
    }
    selector.value=hoja;
    mostrarMiniaturas();
    prev.disabled=hoja<=1;next.disabled=hoja>=cantidad();
}
function opcionesHoja(){
    const guardado=estado();
    const estilos=guardado.estilo || {};
    form.reset();
    if(pdf){
        f['estilo[encaje]'].value=estilos.encaje || 'normal';
        f.numero.value=hoja; f.rotulo.value=guardado.rotulo || '';
        f.plantilla.value=guardado.plantilla || '';
    }else{
        f.nombre.value=guardado.nombre || '';
        for(const clave of ['actual','propuesta'])f[clave].required=!guardado.id;
    }
    for(const campo of ['precio_1','precio_2','motivo']) f[campo].value=guardado[campo] ?? '';
    f.precio.value=guardado.precio ?? '';
    const defaults={color:'',tinta:'#243f34',banda:pdf?'abajo':'arriba',fuente:'serif',margen:pdf?3:4,letra:4};
    for(const [key,val] of Object.entries(defaults)) f['estilo['+key+']'].value=estilos[key] ?? val;
    document.querySelector('#paper-color').value=estilos.color || palettes[f.plantilla?.value || b.plantilla.value];
}
function opcionesMarca(){
    brand.reset();b.escenario.value=escenarioGuardado;b.titulo.value=tituloGuardado;b.fondo.value=fondoGuardado;b.plantilla.value=datos.diseno.plantilla;
}
function style(){
    const obj={};
    if(pdf)obj.encaje=f['estilo[encaje]'].value;
    for(const key of ['color','tinta','banda','fuente','margen','letra']) obj[key]=f['estilo['+key+']'].value;
    // Retain the original composition until a page actually gets styled.
    return tab==='brand' || (!dirty && !Object.keys(estado().estilo || {}).length) ? estado().estilo || {} : obj;
}
function manualPreview(diseno,estilo){
    const papel=document.querySelector('#manual-preview');
    const sheet=papel.querySelector('.sheet');
    sheet.classList.toggle('sheet-styled',!!Object.keys(estilo).length);
    sheet.dataset.banda=estilo.banda || 'arriba';
    sheet.style.setProperty('--margen',(estilo.margen??4)+'%');
    sheet.style.setProperty('--letra',(estilo.letra??4)+'cqi');
    sheet.style.setProperty('--tipo',estilo.fuente==='sans'?'Arial,sans-serif':'Georgia,serif');
    sheet.style.setProperty('--tinta',estilo.tinta || '#243f34');
    sheet.dataset.motivo=f.motivo.value || datos.diseno.motivo || 'liso';
    sheet.style.backgroundColor=estilo.color || palettes[diseno.plantilla];
    sheet.querySelector('h2').textContent=f.nombre.value || 'Nombre del mueble';
    const price=sheet.querySelector('b');
    price.hidden=f.precio.value==='';
    price.textContent=price.hidden?'':Number(f.precio.value).toLocaleString('es-BO',{minimumFractionDigits:2})+' Bs';
    const fotos=sheet.querySelector('.photos');fotos.replaceChildren();
    for(const [key,label] of Object.entries({actual:'Estado actual',propuesta:'Propuesta 1',alternativa:'Propuesta 2'})){
        const url=local(f[key].files[0]) || estado().fotos?.[key];
        if(!url && key==='alternativa')continue;
        const fig=document.createElement('figure');
        if(url){const img=new Image();img.src=url;img.alt=label;fig.append(img);}
        const caption=document.createElement('figcaption');caption.textContent=label;fig.append(caption);const importe=key==='propuesta' ? f.precio_1.value : key==='alternativa' ? f.precio_2.value : '';
        if(importe!==''){
            const badge=document.createElement('b');badge.className='importe-flotante';
            badge.textContent=Number(importe).toLocaleString('es-BO',{minimumFractionDigits:2})+' Bs';
            fig.append(badge);
        }
        fotos.append(fig);
    }
    fotos.className='photos count-'+fotos.children.length;
    const logo=sheet.querySelector('.sheet-logo');logo.hidden=!diseno.logo;
    if(diseno.logo)logo.src=diseno.logo;
}
async function dibujar(){
    if(!listo)return;
    const gen=++revision;
    const diseno={...datos.diseno, plantilla:b.plantilla.value,
        logo:local(b.logo.files[0]) || (b.usar_marca.checked ? marca : datos.diseno.logo)};
    lienzo.dataset.exterior=b.escenario.value;
    lienzo.style.setProperty('--mesa',b.fondo.value);
    document.querySelector('#studio-title').textContent=b.titulo.value || 'Catálogo';
    if(!pdf){manualPreview(diseno,style());status.textContent='';return;}
    let original;
    try{
        const pagina=await doc.getPage(hoja);
        if(gen!==revision)return;
        if(cached?.page!==hoja)cached={page:hoja,blob:pageImage(pagina,1000)};
        original=URL.createObjectURL(await cached.blob);
        if(gen!==revision)return;
        const edit={motivo:f.motivo.value,precio_1:f.precio_1.value,precio_2:f.precio_2.value,rotulo:f.rotulo.value,precio:f.precio.value,estilo:style(),plantilla:f.plantilla.value,
            imagen:local(f.imagen.files[0]) || (!f.original.checked && estado().imagen)};
        const blob=await componer(pagina,diseno,edit,1000,original);
        if(gen!==revision)return;
        const old=urlPrevia;preview.src=urlPrevia=URL.createObjectURL(blob);
        preview.hidden=false;status.textContent='';
        if(old)URL.revokeObjectURL(old);
    }catch{if(gen===revision)status.textContent='No se pudo dibujar la hoja. Revisa el archivo de imagen.';}
    finally{if(original)URL.revokeObjectURL(original);}
}
function refrescar(){revision++;clearTimeout(timer);timer=setTimeout(dibujar,90);}
function cambio(){
    dirty=true;feedback.textContent='Cambios sin guardar';refrescar();
}
b.fondo.addEventListener('input',()=>{b.escenario.value='libre';});
brand.querySelectorAll('[data-color]').forEach(btn=>{
    btn.onclick=()=>{b.escenario.value='libre';b.fondo.value=btn.dataset.color;cambio();};
});
function restaurar(){
    dirty=false;limpiarLocales();opcionesMarca();opcionesHoja();feedback.textContent='';refrescar();
}
function salirDeEdicion(){
    return !busy && (!dirty || confirm('¿Descartar los cambios sin guardar?'));
}
function elegir(n){
    if(!salirDeEdicion()){selector.value=hoja;return;}
    if(pdf){preview.hidden=true;status.textContent='Cargando hoja '+n+'…';}
    hoja=n;opciones();restaurar();
}
selector.onchange=()=>elegir(Number(selector.value));
prev.onclick=()=>elegir(hoja-1);next.onclick=()=>elegir(hoja+1);
for(const tipo of ['page','brand']){
    document.querySelector('#tab-'+tipo).onclick=()=>{
        if(tipo===tab || !salirDeEdicion())return;
        tab=tipo;form.hidden=tipo!=='page';brand.hidden=tipo!=='brand';
        for(const k of ['page','brand'])document.querySelector('#tab-'+k).setAttribute('aria-pressed',k===tipo);
        restaurar();
    };
}
const color=document.querySelector('#paper-color');
color.oninput=()=>{f['estilo[color]'].value=color.value;};
document.querySelector('#inherit-color').onclick=()=>{
    f['estilo[color]'].value='';color.value=palettes[f.plantilla?.value||b.plantilla.value];cambio();
};
document.querySelector('#zoom').onclick=e=>{
    const grande=lienzo.classList.toggle('grande');
    e.currentTarget.textContent=grande?'Ajustar':'Ampliar';e.currentTarget.setAttribute('aria-pressed',grande);
};
for(const node of [form,brand]){
    node.addEventListener('input',cambio);
    node.querySelector('.reset').onclick=restaurar;
    node.addEventListener('submit',async e=>{
        e.preventDefault();if(busy || !listo)return;
        if(!dirty && (node===brand || pdf || estado().id)){feedback.textContent='Todos los cambios están guardados.';return;}
        const data=new FormData(node);
        const url=node===brand?brand.action:pdf?form.action:(estado().guardar||studio.dataset.nueva);
        busy=true;studio.inert=true;feedback.textContent='Guardando…';
        try{
            const response=await fetch(url,{method:'POST',headers:{Accept:'application/json'},body:data});
            if(!response.ok){
                const err=await response.json().catch(()=>({}));
                throw Error(Object.values(err.errors||{}).flat().join(' ') || 'No se pudo guardar. Revisa la sesión y los campos.');
            }
            const result=await response.json();
            if(node===brand){escenarioGuardado=b.escenario.value;
                datos.diseno=result;
                if(b.predeterminado.checked && result.logo)marca=result.logo.replace(/\/archivo\/[^/]+\/logo/, '/marca/predeterminada');
                tituloGuardado=b.titulo.value;fondoGuardado=b.fondo.value;
            }else if(pdf)datos.diseno=result;
            else {
                if(data.get('alcance')==='todas'){
                    datos.diseno.motivo=data.get('motivo') || datos.diseno.motivo;
                    datos.muebles.forEach(mueble=>mueble.motivo=null);
                }
                datos.muebles[hoja-1]=result;
            }
            opciones();restaurar();
            feedback.textContent=node===brand?'Catálogo guardado':'Hoja guardada';
        }catch(error){feedback.textContent=error.message;}
        finally{busy=false;studio.inert=false;}
    });
}
window.addEventListener('beforeunload',e=>{if(dirty){e.preventDefault();e.returnValue='';}});
const strip=document.querySelector('#page-strip'), toggle=document.querySelector('#toggle-pages');
let stripVersion=0;
let miniaturas=new Map();
function mostrarMiniaturas(){
    if(strip.hidden)return;
    const rev=++stripVersion;
    strip.replaceChildren();
    const start=Math.max(1,Math.min(hoja-2,cantidad()-4));
    for(let num=start;num<=Math.min(cantidad(),start+4);num++){
        const boton=document.createElement('button');boton.type='button';
        boton.setAttribute('aria-current',num===hoja?'page':'false');
        const label=pdf?'Hoja '+num : datos.muebles[num-1]?.nombre || '+ Nuevo mueble';
        boton.textContent=label;boton.onclick=()=>elegir(num);
        const pic=new Image();pic.alt='';boton.prepend(pic);strip.append(boton);
        if(pdf){
            if(!miniaturas.has(num))miniaturas.set(num,doc.getPage(num).then(page=>pageImage(page,160)).then(URL.createObjectURL.bind(URL)));
            miniaturas.get(num).then(url=>{if(rev===stripVersion)pic.src=url;}).catch(()=>pic.remove());
        }else if(datos.muebles[num-1]?.fotos?.actual)pic.src=datos.muebles[num-1].fotos.actual;
        else pic.remove();
    }
    for(const [n,task] of miniaturas)if(Math.abs(n-hoja)>7){
        miniaturas.delete(n);task.then(url=>URL.revokeObjectURL(url)).catch(()=>{});
    }
}
toggle.onclick=()=>{if(!listo)return;strip.hidden=!strip.hidden;toggle.setAttribute('aria-expanded',!strip.hidden);mostrarMiniaturas();};
async function iniciar(){
    if(pdf)doc=await openPdf({url:studio.dataset.pdf});
    hoja=Math.min(cantidad(),Number(studio.dataset.inicial)||1);
    opciones();listo=true;opcionesHoja();
    document.querySelector('.inspector').inert=false;
    form.querySelector('[type=submit]').disabled=false;
    await dibujar();
}
iniciar().catch(()=>status.textContent='No se pudo abrir el catálogo. Recarga la página para volver a intentarlo.');
