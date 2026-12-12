<section class="box"><h2>Diseño de las hojas</h2>
<form method="post" action="{{ route('diseno',$catalogo->id) }}" enctype="multipart/form-data">@csrf
<label>Fondo interior<select name="plantilla">@foreach(['original'=>'Original','arena'=>'Arena','bosque'=>'Bosque','claro'=>'Marfil'] as $k=>$v)<option value="{{ $k }}" @selected($catalogo->plantilla===$k)>{{ $v }}</option>@endforeach</select></label>
@if($catalogo->logo)<p><img src="{{ $diseno['logo'] }}" width="100" alt="Logo actual"></p>@endif
<label>Subir logotipo (PNG, JPG o WebP · 2 MB)<input name="logo" type="file" accept="image/png,image/jpeg,image/webp"></label>
<label><span><input type="checkbox" style="width:auto" name="usar_marca" value="1"> Aplicar el logo predeterminado guardado</span></label>
<label><span><input type="checkbox" style="width:auto" name="predeterminado" value="1"> Usar este logo en próximos catálogos</span></label>
<button>Guardar diseño</button></form></section>
@if($catalogo->pdf)
<section class="box" id="editor-hoja" data-pdf="{{ route('archivo',[$catalogo->id,'pdf']) }}" data-inicial="{{ (int)request('hoja',1) }}">
<h2>Editar una hoja</h2>
<form action="{{ route('guardarHoja',$catalogo->id) }}" method="post" enctype="multipart/form-data">@csrf
<label>Hoja<select name="numero" required></select></label>
<img id="muestra-hoja" style="width:100%;max-height:340px;object-fit:contain" alt="Vista previa de la hoja" hidden>
<p id="estado-editor" role="status">Cargando páginas…</p>
<label>Fondo de esta hoja<select name="plantilla"><option value="">Heredar del catálogo</option><option value="original">Original</option><option value="arena">Arena</option><option value="bosque">Bosque</option><option value="claro">Marfil</option></select></label>
<label>Título de la hoja<input name="rotulo" maxlength="100" placeholder="Ej. Cocina americana"></label>
<label>Precio en Bs (opcional)<input type="number" name="precio" min="0" step=".01"></label>
<label>Sustituir el contenido de esta hoja por una foto (hasta 4 MB)<input name="imagen" type="file" accept="image/jpeg,image/png,image/webp"></label>
<label><span><input type="checkbox" style="width:auto" name="original" value="1"> Recuperar imagen original de esta hoja</span></label>
<button disabled>Guardar hoja</button></form></section>
@push('scripts')<script>window.disenoCatalogo={{ Illuminate\Support\Js::from($diseno) }};</script><script type="module" src="{{ asset('assets/editor-hoja.mjs') }}"></script>@endpush
@endif
