@extends('base')
@section('titulo','Mis catálogos')
@section('contenido')
<header class="workspace-head"><div><small>Estudio Ludeño</small><h1>Mis catálogos</h1></div><a class="lima" href="{{ route('nuevo') }}">Crear catálogo <b>＋</b></a></header>
<nav class="metrics" aria-label="Estado de mis catálogos">
@foreach(['todos'=>'Todos','publicados'=>'Publicados','borradores'=>'Borradores','papelera'=>'Papelera'] as $k=>$label)
<a href="{{ route('panel',['estado'=>$k,'q'=>$q,'orden'=>$orden]) }}" class="metric m-{{ $k }}" @if($estado===$k) aria-current="page" @endif><span>{{ $label }}</span><b>{{ $totales[$k] }}</b></a>
@endforeach</nav>
<form class="toolsbar" method="get" action="{{ route('panel') }}"><input type="hidden" name="estado" value="{{ $estado }}">
<label class="buscar"><span aria-hidden="true">⌕</span><input name="q" maxlength="120" value="{{ $q }}" aria-label="Buscar por título" placeholder="Buscar por título…"></label>
<select name="orden" aria-label="Ordenar catálogos" onchange="this.form.requestSubmit()"><option value="recientes" @selected($orden==='recientes')>Más recientes</option><option value="nombre" @selected($orden==='nombre')>Título A–Z</option></select><button>Buscar</button></form>
<div class="shelf">@forelse($catalogos as $c)<article class="folio">
@if($c->deleted_at)<div class="folio-art"><span>{{ $c->titulo }}</span></div>@else<a href="{{ route('editar',$c->id) }}" aria-label="Editar {{ $c->titulo }}" class="folio-art">
@if($c->portada)<img loading="lazy" alt="" src="{{ route('archivo',[$c->id,'portada']) }}">@else<span>{{ $c->titulo }}</span>@endif</a>@endif
<div class="folio-body"><div class="folio-info"><span class="status {{ $c->publicado?'activo':'' }}">{{ $c->deleted_at?'En papelera':($c->publicado?'Publicado':'Borrador') }}</span><time>{{ date('d/m/Y',strtotime($c->created_at)) }}</time></div><h2>{{ $c->titulo }}</h2>
@if($c->deleted_at)<form method="post" action="{{ route('recuperar',$c->id) }}">@csrf<button>Recuperar</button></form>@else<div class="folio-actions"><a href="{{ route('editar',$c->id) }}">Editar</a><a href="{{ route('ver',$c->id) }}">Ver catálogo ↗</a>
<form method="post" action="{{ route('eliminar',$c->id) }}" onsubmit="return confirm('¿Mover este catálogo a la papelera? Su enlace dejará de estar disponible.')">@csrf<button>Eliminar</button></form></div>@endif</div></article>
@empty<div class="shelf-empty"><h2>{{ $q!==''?'Sin resultados':'Aún no hay catálogos aquí' }}</h2>@if($q!=='')<a href="{{ route('panel',['estado'=>$estado]) }}">Quitar búsqueda</a>@else<a href="{{ route('nuevo') }}">Crear un catálogo →</a>@endif</div>@endforelse</div>
<nav class="pager">@if($catalogos->previousPageUrl())<a href="{{ $catalogos->previousPageUrl() }}">← Anteriores</a>@endif @if($catalogos->nextPageUrl())<a href="{{ $catalogos->nextPageUrl() }}">Siguientes →</a>@endif</nav>
@endsection
