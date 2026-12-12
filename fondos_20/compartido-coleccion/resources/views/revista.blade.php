@extends('base')
@section('titulo',$catalogo->titulo)
@section('contenido')
@unless(request()->routeIs('ver'))
<div class="reader-return">@if(session('catalogo_admin'))<a href="{{ route('panel') }}">← Mis catálogos</a>@else<a href="{{ route('inicio') }}">← Portada</a>@endif
 @if(isset($catalogo) && session('catalogo_admin'))<a href="{{ route('editar',$catalogo->id) }}">Editar catálogo ↗</a>@endif</div>
@endunless
<div class="gallery-title"><h1 class="pdf-title">{{ $catalogo->titulo }}</h1></div>
<section id="revista" data-pdf="{{ route('archivo',[$catalogo->id,'pdf']) }}" class="galeria" style="--tinte:{{ $catalogo->fondo }}">
<div id="stage"><div id="book"></div></div>
<p id="estado" role="status">Cargando catálogo…</p>
<div class="bar"><div class="controls"><button id="prev" aria-label="Página anterior" disabled>←</button>@include('lectura-navegador')<output id="position" aria-live="polite"></output><button id="next" aria-label="Página siguiente" disabled>→</button>@unless(request()->routeIs('ver'))<button id="full">Pantalla completa</button>@endunless</div>
@unless(request()->routeIs('ver')) @include('precio-visor') @endunless</div>@unless(request()->routeIs('ver'))<div class="descargas"><p class="original"><button id="exportar" disabled>Descargar PDF editado</button></p><p class="original"><a href="{{ route('archivo',[$catalogo->id,'pdf']) }}" target="_blank" rel="noopener">Abrir PDF original</a></p></div>@endunless
</section>
@endsection
@push('scripts')
<link rel="stylesheet" href="{{ asset('assets/propuestas/editor.css') }}?v=fondos20">
<script>window.disenoCatalogo={{ Illuminate\Support\Js::from($diseno) }};</script><script src="{{ asset('assets/page-flip.js') }}"></script><script type="module" src="{{ asset('assets/revista-estudio-coleccion.mjs') }}?v=fondos20"></script>@endpush
