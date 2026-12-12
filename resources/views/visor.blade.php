@extends('base')
@section('titulo',$titulo)
@section('contenido')
<div class="reader-return">@if(session('catalogo_admin'))<a href="{{ route('panel') }}">← Mis catálogos</a>@else<a href="{{ route('inicio') }}">← Portada</a>@endif
 @if(isset($catalogo) && session('catalogo_admin'))<a href="{{ route('editar',$catalogo->id) }}">Editar catálogo ↗</a>@endif</div><div class="gallery-title"><h1>{{ $titulo }}</h1></div><section class="reader galeria" style="--tinte:{{ $fondo ?? '#75897a' }}" aria-label="{{ $titulo }}"><div id="stage" data-exterior="{{ $catalogo->escenario ?? 'grafito' }}"><div id="book">
<article class="leaf cover"><div class="cover-inner">@if(isset($catalogo) && $catalogo->logo)<img alt="Logotipo" style="width:24%;height:10%;object-fit:contain;background:white" src="{{ route('archivo',[$catalogo->id,'logo']) }}">@endif<p class="eyebrow">Obras & Muebles</p><h1>{{ $titulo }}</h1><p>Catálogo de mobiliario</p></div></article>
@foreach($hojas as $hoja)
@php($e=$hoja['estilo'] ?? [])
<article class="leaf" data-mueble="{{ $hoja['id'] ?? '' }}" data-precio="{{ $hoja['precio'] }}"><div data-motivo="{{ $hoja['motivo'] ?? $catalogo->motivo ?? 'liso' }}" class="sheet {{ $e ? 'sheet-styled' : '' }}" data-banda="{{ $e['banda'] ?? 'arriba' }}" style="--margen:{{ $e['margen'] ?? 4 }}%;--letra:{{ $e['letra'] ?? 4 }}cqi;--tinta:{{ $e['tinta'] ?? '#243f34' }};--tipo:{{ ($e['fuente'] ?? '')==='sans'?'Arial,sans-serif':'Georgia,serif' }};background-color:{{ $e['color'] ?? ['original'=>'#fffdf8','claro'=>'#f4f6f6','arena'=>'#f2e5cf','bosque'=>'#d9e9df'][$catalogo->plantilla ?? 'original'] }}"><div class="sheet-head"><h2>{{ $hoja['nombre'] }}</h2>@if($hoja['precio'] !== null)<b>{{ number_format($hoja['precio'],2,',','.') }} Bs</b>@endif</div>
<div class="photos count-{{ count($hoja['fotos']) }}">@foreach($hoja['fotos'] as $nombre=>$url)<figure><img src="{{ $url }}" alt="{{ $nombre }} de {{ $hoja['nombre'] }}"><figcaption>{{ $nombre }}</figcaption>
@php($precioPropuesta = match($nombre) { 'Propuesta 01' => $hoja['precio_1'] ?? null, 'Propuesta 02' => $hoja['precio_2'] ?? null, default => null })
@if($precioPropuesta !== null)<b class="importe-flotante">{{ number_format($precioPropuesta,2,',','.') }} Bs</b>@endif</figure>@endforeach</div>@if(isset($catalogo) && $catalogo->logo)<img alt="Logotipo" style="align-self:flex-end;height:9%;max-width:28%;object-fit:contain" src="{{ route('archivo',[$catalogo->id,'logo']) }}">@endif</div></article>
@endforeach
</div></div><div class="bar"><div class="controls"><button id="prev" disabled aria-label="Página anterior">←</button>@include('lectura-navegador')<output id="position" aria-live="polite"></output><button id="next" disabled aria-label="Página siguiente">→</button><button id="full">Pantalla completa</button></div>@include('precio-visor')</div></section>
@endsection
@push('scripts')
<link rel="stylesheet" href="{{ asset('assets/escenarios-20.css') }}">
<link rel="stylesheet" href="{{ asset('assets/alineacion-hojas.css') }}">

<link rel="stylesheet" href="{{ asset('assets/propuestas/editor.css') }}?v=fondos20">
<script src="{{ asset('assets/page-flip.js') }}"></script><script type="module" src="{{ asset('assets/muebles-galeria-coleccion.mjs') }}"></script>@endpush
