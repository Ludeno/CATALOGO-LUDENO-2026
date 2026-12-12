import {openPdf,pageImage} from './pdf-util.mjs';
const form = document.querySelector('#crear');
form.addEventListener('submit', async event => {
    const file = form.pdf.files[0];
    if (!file) return;
    event.preventDefault();
    const status = document.querySelector('#mensaje');
    const submit = document.querySelector('#guardar');
    if (submit.disabled) return;
    if (file.size>30*1024*1024) {status.textContent='El PDF supera los 30 MB.';return;}
    submit.disabled=true;
    form.pdf.style.pointerEvents='none';
    status.textContent='Preparando portada…';
    try {
        const doc = await openPdf({data:await file.arrayBuffer()});
        const blob = await pageImage(await doc.getPage(1),480);
        await doc.destroy();
        const files = new DataTransfer();
        files.items.add(new File([blob],'portada.jpg',{type:'image/jpeg'}));
        document.querySelector('#portada').files=files.files;
        if (file !== form.pdf.files[0]) throw Error();
        status.textContent='Subiendo catálogo…';
        form.submit();
    } catch {
        status.textContent='No se pudo leer el PDF. Comprueba que abra correctamente y esté sin contraseña.';
        submit.disabled=false;
        form.pdf.style.pointerEvents='';
    }
});
