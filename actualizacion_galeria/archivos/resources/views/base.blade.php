<!doctype html>
<html lang="es"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<title>@yield('titulo','Catálogos') · Obras y Muebles</title>
<link rel="stylesheet" href="{{ asset('assets/catalogo.css') }}"><link rel="stylesheet" href="{{ asset('assets/galeria.css') }}"></head>
<body><header class="top"><a class="brand" href="{{ route('inicio') }}">Obras <i>&</i> Muebles</a><nav>
@if(session('catalogo_admin'))<a href="{{ route('panel') }}">Mis catálogos</a><form action="{{ route('logout') }}" method="post">@csrf<button class="link">Salir</button></form>
@else<a href="{{ route('login') }}">Administrar</a>@endif
</nav></header><main>
@if($errors->any())<div class="alert" role="alert">@foreach($errors->all() as $error)<div>{{ $error }}</div>@endforeach</div>@endif
@if(session('mensaje'))<p class="notice" role="status">{{ session('mensaje') }}</p>@endif
@yield('contenido')</main>@stack('scripts')</body></html>
