@extends('base')
@section('contenido')
<section id="exposicion" aria-label="Catálogo de muestra">
<div class="hero-foto" id="foto-0"></div><div class="hero-foto" id="foto-1"></div>
<div class="hero-sombra"></div>
<div class="hero-type"><span class="overline"><i></i> Colección de interiores</span>
<h1><span id="hero-a">Obras y</span><em id="hero-b">muebles.</em></h1>
<a class="lima" id="ver-hero" href="{{ route('demo') }}">Explorar catálogo <b>↗</b></a></div>
<div class="hero-nav"><span id="ubicacion" aria-live="polite">Sala de estar</span>
<button aria-label="Mostrar sala de estar" aria-pressed="true" data-slide="0"></button><button aria-label="Mostrar cocina integral" aria-pressed="false" data-slide="1"></button></div></section>
<section id="ambientes"><header class="section-title"><h2>Ambientes de la colección</h2><a href="{{ route('demo') }}">Ver catálogo completo ↗</a></header>
<div class="ambientes-grid">@foreach([['Cocina integral','cocina',2],['Sala de estar','sala',3]] as [$nombre,$foto,$n])
<a href="{{ route('demo') }}#page/{{ $n }}" class="ambiente"><img src="{{ asset('assets/coleccion/'.$foto.'.jpg') }}" alt="" loading="lazy"><div><small>Hoja {{ $n }}</small><h3>{{ $nombre }}</h3></div><b>↗</b></a>@endforeach</div></section>
@endsection
@push('scripts')<script>
document.querySelectorAll('[data-slide]').forEach(btn=>btn.onclick=()=>{
const cocina=btn.dataset.slide==='1';document.querySelector('#exposicion').classList.toggle('cocina',cocina);
document.querySelector('#hero-a').textContent=cocina?'Diseño de':'Obras y';document.querySelector('#hero-b').textContent=cocina?'cocinas.':'muebles.';
document.querySelector('#ubicacion').textContent=cocina?'Cocina integral':'Sala de estar';
document.querySelector('#ver-hero').hash=cocina?'page/2':'';
document.querySelectorAll('[data-slide]').forEach(b=>b.setAttribute('aria-pressed',b===btn));
});
</script>@endpush
