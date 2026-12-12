import {getDocument, GlobalWorkerOptions} from './pdfjs/pdf.min.mjs';
GlobalWorkerOptions.workerSrc = new URL('./pdfjs/pdf.worker.min.mjs', import.meta.url).href;
export function openPdf(source) {
    return getDocument({...source, isEvalSupported:false, cMapPacked:true,
        cMapUrl:new URL('./pdfjs/cmaps/',import.meta.url).href,
        standardFontDataUrl:new URL('./pdfjs/standard_fonts/',import.meta.url).href}).promise;
}
export async function pageImage(page, maxSide) {
    const original = page.getViewport({scale:1});
    const viewport = page.getViewport({scale:maxSide/Math.max(original.width,original.height)});
    const canvas = document.createElement('canvas');
    canvas.width = Math.ceil(viewport.width);
    canvas.height = Math.ceil(viewport.height);
    await page.render({canvasContext:canvas.getContext('2d'), viewport}).promise;
    const blob = await new Promise(resolve=>canvas.toBlob(resolve,'image/jpeg',0.9));
    if (!blob) throw Error('Error al generar la imagen.');
    return blob;
}
