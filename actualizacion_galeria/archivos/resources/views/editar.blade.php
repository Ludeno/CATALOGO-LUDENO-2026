@extends('base')
@section('contenido')
<a href="{{ route('panel') }}">← Mis catálogos</a><h1>{{ $catalogo->titulo }}</h1><div class="columns">
<section class="box"><h2>Presentación</h2><form method="post" action="{{ route('estilo',$catalogo->id) }}">@csrf
<label>Título<input name="titulo" required maxlength="150" value="{{ $catalogo->titulo }}"></label>
<fieldset class="paleta"><legend>Paleta del visor</legend>
@foreach(['#75897a'=>'Salvia','#bba88a'=>'Arena','#587279'=>'Petróleo','#b77860'=>'Terracota'] as $color=>$nombre)<button type="button" style="border-left:12px solid {{ $color }}" onclick="this.form.elements.fondo.value='{{ $color }}'">{{ $nombre }}</button>@endforeach
</fieldset><label>Color personalizado<input type="color" name="fondo" value="{{ $catalogo->fondo }}"></label><button>Guardar cambios</button></form></section>
@include('diseno-catalogo')
@if(!$catalogo->pdf)<section class="box"><h2>Agregar mueble</h2><form method="post" action="{{ route('agregar',$catalogo->id) }}" enctype="multipart/form-data">@csrf
<label>Nombre del mueble<input name="nombre" required maxlength="150" value="{{ old('nombre') }}"></label><label>Precio en Bs (opcional)<input type="number" name="precio" min="0" step=".01" value="{{ old('precio') }}"></label>
<p>Fotos JPG, PNG o WebP de hasta 4 MB cada una.</p>
@foreach(['actual'=>'Estado actual','propuesta'=>'Propuesta 1','alternativa'=>'Propuesta 2 (opcional)'] as $campo=>$etiqueta)
<label>{{ $etiqueta }}<input type="file" name="{{ $campo }}" accept="image/jpeg,image/png,image/webp" @required($campo !== 'alternativa')></label>
@endforeach<button>Agregar página</button></form></section>@endif
<section class="box"><h2>{{ $catalogo->publicado ? 'Catálogo publicado' : 'Borrador' }}</h2>@if($catalogo->pdf)<p>Revista creada a partir de tu PDF.</p>@else<ol><li>Portada</li>@foreach($paginas as $p)<li><details><summary>Modificar {{ $p->nombre }}</summary>
<form action="{{ route('modificarMueble',[$catalogo->id,$p->id]) }}" method="post" enctype="multipart/form-data">@csrf
<label>Nombre<input required name="nombre" maxlength="150" value="{{ $p->nombre }}"></label>
<label>Precio en Bs (opcional)<input type="number" name="precio" step=".01" min="0" value="{{ $p->precio }}"></label>
@foreach(['actual'=>'Estado actual','propuesta'=>'Propuesta 1','alternativa'=>'Propuesta 2'] as $campo=>$texto)
<label>Cambiar foto · {{ $texto }}<input name="{{ $campo }}" type="file" accept="image/jpeg,image/png,image/webp"></label>@endforeach
<button>Guardar mueble</button></form></details></li>@endforeach</ol>@endif
@if($catalogo->pdf || $paginas->isNotEmpty())<p><a href="{{ route('ver',$catalogo->id) }}">Abrir visor →</a></p>@endif
@if($catalogo->publicado)<label>Enlace para compartir<input readonly value="{{ route('ver',$catalogo->id) }}" onclick="this.select()"></label><p><a href="https://wa.me/?text={{ rawurlencode($catalogo->titulo.' '.route('ver',$catalogo->id)) }}" target="_blank" rel="noopener">Compartir por WhatsApp</a></p><form method="post" action="{{ route('retirar',$catalogo->id) }}">@csrf<button>Volver a borrador</button></form>
@elseif($catalogo->pdf || $paginas->isNotEmpty())<form method="post" action="{{ route('publicar',$catalogo->id) }}">@csrf<button>Publicar catálogo</button></form>@endif</section></div>
@endsection
