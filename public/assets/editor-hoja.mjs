import {openPdf} from './pdf-util.mjs';
import {componer} from './componer-hoja.mjs';
const editor=document.querySelector('#editor-hoja');
const form=editor.querySelector('form');
const f=form.elements;
const aviso=document.querySelector('#estado-editor');
const muestra=document.querySelector('#muestra-hoja');
const diseno=window.disenoCatalogo;
let version=0, fuente, actual='';
let timer;
async function actualizar(){
    const revision=++version;
    const numero=Number(f.numero.value);
    const file=f.imagen.files[0];
    const local=file?URL.createObjectURL(file):null;
    try {
        const edicion={rotulo:f.rotulo.value,precio:f.precio.value,plantilla:f.plantilla.value,
            imagen:local || (!f.original.checked && diseno.hojas[numero]?.imagen)};
        const blob=await componer(await fuente.getPage(numero),diseno,edicion,820);
        if(revision!==version)return;
        const anterior=actual;
        muestra.src=actual=URL.createObjectURL(blob);
        if(anterior)URL.revokeObjectURL(anterior);
        muestra.hidden=false;aviso.textContent='';
    }catch{if(revision===version)aviso.textContent='No se pudo generar la vista previa.';}
    finally{if(local)URL.revokeObjectURL(local);}
}
function seleccionar(){
    const guardado=diseno.hojas[f.numero.value]||{};
    for(const key of ['rotulo','precio','plantilla'])f[key].value=guardado[key]??'';
    f.imagen.value='';f.original.checked=false;actualizar();
}
async function iniciar(){
    fuente=await openPdf({url:editor.dataset.pdf});
    for(let n=1;n<=fuente.numPages;n++)f.numero.add(new Option('Página '+n,n));
    f.numero.value=Math.max(1,Math.min(fuente.numPages,Number(editor.dataset.inicial)||1));
    seleccionar();
    f.numero.onchange=seleccionar;
    form.addEventListener('input',e=>{
        if(e.target===f.numero)return;
        clearTimeout(timer);timer=setTimeout(actualizar,200);
    });
    form.querySelector('button').disabled=false;
}
iniciar().catch(()=>aviso.textContent='No se pudo abrir el PDF para editar.');
