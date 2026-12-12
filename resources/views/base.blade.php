<!doctype html><html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('titulo','Catálogos') · Ludeño</title>
@foreach(['catalogo.css','galeria.css','estudio.css','coleccion/tipos.css','coleccion/atlas.css','coleccion/ludeno.css','propuestas/editor.css'] as $css)<link rel="stylesheet" href="{{ asset('assets/'.$css) }}">@endforeach
</head>
@php($zona= request()->routeIs('panel','nuevo') ? 'trabajo' : (request()->routeIs('inicio') ? 'portada' : (request()->routeIs('login') ? 'acceso' : (request()->routeIs('editar') ? 'edicion':'lectura'))))
<body class="zona-{{ $zona }}"><a class="skip" href="#principal">Saltar al contenido</a>
<header class="mast"><a class="wordmark" href="{{ route('inicio') }}"><img class="marca-ludeno" src="{{ asset('assets/coleccion/ludeno.png') }}" alt="Ludeño, Ingeniería en Vidrio y Aluminio"><span class="division-marca">Obras y muebles</span></a>
<nav aria-label="Navegación principal"><a class="home-nav" href="{{ route('inicio') }}#ambientes">Ambientes</a>
@if(session('catalogo_admin'))<a class="nav-cta" href="{{ route('panel') }}">Mi estudio ↗</a><form action="{{ route('logout') }}" method="post">@csrf<button class="logout">Salir</button></form>
@else<a class="nav-cta" href="{{ route('login') }}">Acceso al estudio ↗</a>@endif</nav></header>
<div class="shell">
@if($zona==='trabajo')<aside class="rail"><p>Espacio de trabajo</p>
<a href="{{ route('panel') }}" @if(request()->routeIs('panel') && request('estado')!=='papelera') aria-current="page" @endif>▦ <span>Mis catálogos</span></a>
<a href="{{ route('nuevo') }}" @if(request()->routeIs('nuevo')) aria-current="page" @endif>＋ <span>Nuevo catálogo</span></a>
<a href="{{ route('panel',['estado'=>'papelera']) }}" @if(request('estado')==='papelera') aria-current="page" @endif>↶ <span>Papelera</span></a>
<div><a href="{{ route('inicio') }}">↗ <span>Ver portada</span></a></div></aside>@endif
<main id="principal">
@if($errors->any())<div class="alert" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@if(session('mensaje'))<p class="notice" role="status">{{ session('mensaje') }}</p>@endif
@yield('contenido')</main></div>@stack('scripts')</body></html>
