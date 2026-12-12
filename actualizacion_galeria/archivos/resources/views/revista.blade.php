@extends('base')
@section('titulo',$catalogo->titulo)
@section('contenido')
<div class="gallery-title"><h1 class="pdf-title">{{ $catalogo->titulo }}</h1></div>
<section id="revista" data-pdf="{{ route('archivo',[$catalogo->id,'pdf']) }}" class="galeria" style="--tinte:{{ $catalogo->fondo }}">
<div id="stage"><div id="book"></div></div>
<p id="estado" role="status">Cargando catálogo…</p>
<div class="bar"><div class="controls"><button id="prev" aria-label="Página anterior" disabled>←</button><output id="position" aria-live="polite"></output><button id="next" aria-label="Página siguiente" disabled>→</button><button id="full">Pantalla completa</button></div>
@include('precio-visor')</div><div class="descargas"><p class="original"><button id="exportar" disabled>Descargar PDF editado</button></p><p class="original"><a href="{{ route('archivo',[$catalogo->id,'pdf']) }}" target="_blank" rel="noopener">Abrir PDF original</a></p></div></section>
@endsection
@push('scripts')<script>window.disenoCatalogo={{ Illuminate\Support\Js::from($diseno) }};</script><script src="{{ asset('assets/page-flip.js') }}"></script><script type="module" src="{{ asset('assets/revista-galeria.mjs') }}"></script>@endpush
