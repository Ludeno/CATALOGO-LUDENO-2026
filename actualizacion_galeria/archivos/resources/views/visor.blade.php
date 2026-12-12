@extends('base')
@section('titulo',$titulo)
@section('contenido')
<div class="gallery-title"><h1>{{ $titulo }}</h1></div><section class="reader galeria" style="--tinte:{{ $fondo ?? '#75897a' }}" aria-label="{{ $titulo }}"><div id="stage"><div id="book">
<article class="leaf cover"><div class="cover-inner">@if(isset($catalogo) && $catalogo->logo)<img alt="Logotipo" style="width:24%;height:10%;object-fit:contain;background:white" src="{{ route('archivo',[$catalogo->id,'logo']) }}">@endif<p class="eyebrow">Obras & Muebles</p><h1>{{ $titulo }}</h1><p>Catálogo de mobiliario</p></div></article>
@foreach($hojas as $hoja)
<article class="leaf" data-mueble="{{ $hoja['id'] ?? '' }}" data-precio="{{ $hoja['precio'] }}"><div class="sheet" style="background:{{ ['original'=>'#fffdf8','claro'=>'#f4f6f6','arena'=>'#f2e5cf','bosque'=>'#d9e9df'][$catalogo->plantilla ?? 'original'] }}"><div class="sheet-head"><h2>{{ $hoja['nombre'] }}</h2>@if($hoja['precio'] !== null)<b>{{ number_format($hoja['precio'],2,',','.') }} Bs</b>@endif</div>
<div class="photos count-{{ count($hoja['fotos']) }}">@foreach($hoja['fotos'] as $nombre=>$url)<figure><img src="{{ $url }}" alt="{{ $nombre }} de {{ $hoja['nombre'] }}"><figcaption>{{ $nombre }}</figcaption></figure>@endforeach</div>@if(isset($catalogo) && $catalogo->logo)<img alt="Logotipo" style="align-self:flex-end;height:9%;max-width:28%;object-fit:contain" src="{{ route('archivo',[$catalogo->id,'logo']) }}">@endif</div></article>
@endforeach
</div></div><div class="bar"><div class="controls"><button id="prev" disabled aria-label="Página anterior">←</button><output id="position" aria-live="polite"></output><button id="next" disabled aria-label="Página siguiente">→</button></div>@include('precio-visor')</div></section>
@endsection
@push('scripts')<script src="{{ asset('assets/page-flip.js') }}"></script><script type="module" src="{{ asset('assets/muebles-galeria.mjs') }}"></script>@endpush
