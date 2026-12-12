@extends('base')
@section('titulo','Nuevo catálogo')
@section('contenido')
<header class="workspace-head"><div><a href="{{ route('panel') }}">← Mis catálogos</a><h1>Nuevo catálogo</h1></div></header>
<div class="creation"><form method="post" action="{{ route('crear') }}" enctype="multipart/form-data" id="crear" class="create-form">@csrf
<label>Título de la obra<input id="titulo-nuevo" name="titulo" required maxlength="150" value="{{ old('titulo') }}" placeholder="Ej. Muebles de melamina"></label>
<fieldset class="format"><legend>¿Cómo quieres empezar?</legend><label><input type="radio" name="modo" value="pdf" checked><span><strong>Importar PDF</strong><small>Convertir en revista</small></span></label><label><input type="radio" name="modo" value="manual"><span><strong>Crear con fotos</strong><small>Diseñar hoja por hoja</small></span></label></fieldset>
<div id="pdf-zone"><label class="upload-area"><span>Seleccionar PDF</span><small>Hasta 30 MB</small><input name="pdf" type="file" accept="application/pdf,.pdf" id="pdf" required></label></div>
<input type="file" name="portada" hidden id="portada" accept="image/jpeg">
<details class="branding"><summary>Logotipo de la obra</summary><label>Logo alternativo (hasta 2 MB)<input type="file" name="logo" accept="image/jpeg,image/png,image/webp"></label>
<label class="check"><input type="checkbox" name="predeterminado" value="1"> Usar en próximos catálogos</label></details>
<output id="mensaje" role="status"></output><button class="primary" id="guardar">Crear borrador <span>→</span></button></form>
<aside class="cover-preview"><div class="mock-book"><img id="cover-file" alt="" hidden><strong id="cover-title">Tu catálogo</strong></div><p>Vista previa de portada</p></aside></div>
@endsection
@push('scripts')<script type="module" src="{{ asset('assets/coleccion/crear.mjs') }}"></script>@endpush
