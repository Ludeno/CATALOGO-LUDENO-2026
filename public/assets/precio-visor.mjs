export function controlesHoja(primera, ultima, consultar, portadaCentrada) {
    const galeria = document.querySelector('.galeria');
    galeria.classList.toggle('portada-centrada',portadaCentrada);
    const editor = document.querySelector('#precio-editor');
    if (!editor) return;
    const form = editor.querySelector('form');
    const clave = primera + '-' + ultima;
    if (editor.dataset.hojas === clave) return;
    editor.dataset.hojas = clave;
    editor.open = false;
    const selector = form.elements.numero;
    selector.replaceChildren();
    for (let pagina = primera; pagina <= ultima; pagina++) {
        const datos = consultar(pagina);
        if (!datos) continue;
        const opcion = new Option('Página ' + pagina, pagina);
        opcion.dataset.precio = datos.precio ?? '';
        opcion.dataset.mueble = datos.id ?? '';
        selector.add(opcion);
    }
    editor.hidden = !selector.options.length;
    function cargarPrecio() {
        const opcion = selector.selectedOptions[0];
        form.elements.precio.value = opcion?.dataset.precio ?? '';
        form.elements.mueble.value = opcion?.dataset.mueble ?? '';
    }
    selector.onchange = cargarPrecio;
    cargarPrecio();
}
