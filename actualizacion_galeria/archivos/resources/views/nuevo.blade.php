@extends('base')
@section('contenido')
<a href="{{ route('panel') }}">← Mis catálogos</a><h1>Nuevo catálogo</h1>
<form method="post" action="{{ route('crear') }}" enctype="multipart/form-data" class="box upload" id="crear">@csrf
<label>Título<input name="titulo" required maxlength="150" value="{{ old('titulo') }}" placeholder="Ej. Muebles de melamina"></label>
<label>Archivo PDF<input name="pdf" type="file" accept="application/pdf,.pdf" id="pdf"></label>
<p>Selecciona un PDF para convertirlo en revista. También puedes crear un catálogo vacío y agregar muebles con fotos. Tamaño máximo del PDF: 30 MB.</p>
<input type="file" name="portada" hidden id="portada" accept="image/jpeg"><output id="mensaje" role="status"></output>
<label>Logotipo para las hojas (opcional)<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
<label><span><input type="checkbox" style="width:auto" name="predeterminado" value="1"> Usar este logo en los próximos catálogos</span></label>
<p>Si dejas el campo vacío, se aplicará tu logo guardado. Tamaño máximo: 2 MB.</p><button id="guardar">Crear borrador</button></form>
@endsection
@push('scripts')<script type="module" src="{{ asset('assets/importar.mjs') }}"></script>@endpush
