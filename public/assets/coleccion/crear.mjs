import {openPdf,pageImage} from '../pdf-util.mjs';
const form=document.querySelector('#crear'), file=form.pdf, title=document.querySelector('#cover-title'), img=document.querySelector('#cover-file'), msg=document.querySelector('#mensaje'), submit=form.querySelector('#guardar');
let generation=0, pending=Promise.resolve(), cover=null, url=null;
function titleView(){title.textContent=form.titulo.value.trim() || 'Tu catálogo';}
titleView();form.titulo.oninput=titleView;
async function prepare(){
    const rev=++generation;
    img.hidden=true;title.hidden=false;cover=null;msg.textContent='';submit.disabled=false;
    if(url)URL.revokeObjectURL(url);url=null;
    const input=file.files[0];
    if(form.modo.value==='manual' || !input)return;
    submit.disabled=true;
    if(input.size>30*1024*1024){msg.textContent='El PDF supera los 30 MB.';return;}
    msg.textContent='Preparando la portada…';
    let doc;
    try{
        doc=await openPdf({data:await input.arrayBuffer()});
        const blob=await pageImage(await doc.getPage(1),680);
        if(rev!==generation)return;
        cover=blob;img.src=url=URL.createObjectURL(blob);img.hidden=false;title.hidden=true;
        msg.textContent=doc.numPages+(doc.numPages===1?' página lista':' páginas listas');
        submit.disabled=false;
    }catch{if(rev===generation)msg.textContent='No se pudo leer el PDF. Selecciona un archivo sin contraseña.';}
    finally{if(doc)await doc.destroy();}
}
form.querySelectorAll('[name=modo]').forEach(radio=>radio.onchange=()=>{
    const manual=form.modo.value==='manual';
    file.disabled=manual;file.required=!manual;document.querySelector('#pdf-zone').hidden=manual;
    pending=prepare();
});
file.onchange=()=>{pending=prepare();};
form.onsubmit=async e=>{
    e.preventDefault();await pending;
    if(form.modo.value!=='manual' && !cover)return;
    if(!form.reportValidity())return;
    const transfer=new DataTransfer();
    if(cover)transfer.items.add(new File([cover],'portada.jpg',{type:'image/jpeg'}));
    form.portada.files=transfer.files;
    submit.disabled=true;msg.textContent='Creando catálogo…';form.submit();
};
