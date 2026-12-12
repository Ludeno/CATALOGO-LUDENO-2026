@extends('base')
@section('titulo','Acceso al estudio')
@section('contenido')
<div class="login-layout"><div class="login-photo"><p>Estudio de catálogos</p></div>
<section class="login-form"><a class="back" href="{{ route('inicio') }}">← Portada</a><h1>Ingresar al estudio</h1>
<form method="post">@csrf<label>Clave de administrador<span class="secret"><input type="password" name="clave" autocomplete="current-password" required autofocus><button type="button" aria-pressed="false" onclick="const i=this.previousElementSibling;const ver=i.type==='password';i.type=ver?'text':'password';this.textContent=ver?'Ocultar':'Mostrar';this.setAttribute('aria-pressed',ver)">Mostrar</button></span></label><button class="primary">Ingresar <span>→</span></button></form></section></div>
@endsection
