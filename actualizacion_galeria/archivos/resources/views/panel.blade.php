@extends('base')
@section('contenido')
<div class="heading"><h1>Mis catálogos</h1><a class="btn" href="{{ route('nuevo') }}">+ Nuevo catálogo</a></div>
<nav class="tabs" aria-label="Filtrar catálogos">@foreach(['todos'=>'Todos','publicados'=>'Publicados','borradores'=>'Borradores','papelera'=>'Papelera'] as $k=>$v)<a @if($estado===$k) aria-current="page" @endif href="{{ route('panel',['estado'=>$k]) }}">{{ $v }}</a>@endforeach</nav>
<div class="grid">@forelse($catalogos as $c)<article class="card">
@if($c->deleted_at)<div class="thumb"><span>{{ $c->titulo }}</span></div>@else<a href="{{ route('editar',$c->id) }}" class="thumb">@if($c->portada)<img loading="lazy" alt="{{ $c->titulo }}" src="{{ route('archivo',[$c->id,'portada']) }}">@else<span>{{ $c->titulo }}</span>@endif</a>@endif
<div class="details"><small>{{ $c->deleted_at ? 'En papelera' : ($c->publicado ? 'Publicado' : 'Borrador') }} · {{ date('d/m/Y',strtotime($c->created_at)) }}</small><h2>{{ $c->titulo }}</h2>@if($c->deleted_at)<form method="post" action="{{ route('recuperar',$c->id) }}">@csrf<button>Recuperar</button></form>@else<a href="{{ route('editar',$c->id) }}">Editar</a> · <a href="{{ route('ver',$c->id) }}">Ver catálogo</a><form method="post" action="{{ route('eliminar',$c->id) }}" onsubmit="return confirm('¿Mover este catálogo a la papelera? Su enlace dejará de estar disponible.')">@csrf<button class="link">Eliminar</button></form>@endif</div></article>
@empty<p>Todavía no hay catálogos en esta sección.</p>@endforelse</div>
<nav class="pager">@if($catalogos->previousPageUrl())<a href="{{ $catalogos->previousPageUrl() }}">← Anteriores</a>@endif @if($catalogos->nextPageUrl())<a href="{{ $catalogos->nextPageUrl() }}">Siguientes →</a>@endif</nav>
@endsection
