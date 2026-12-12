@extends('base')
@section('titulo','Editar · '.$catalogo->titulo)
@section('contenido')
<div id="studio" data-pdf="{{ $catalogo->pdf ? route('archivo',[$catalogo->id,'pdf']) : '' }}" data-inicial="{{ max(1,(int)request('hoja',1)) }}" data-nueva="{{ route('agregar',$catalogo->id) }}">
<div class="studio-heading"><div><small class="mode-label">Mesa de edición</small><a class="back" href="{{ route('panel') }}">← Mis catálogos</a><h1 id="studio-title">{{ $catalogo->titulo }}</h1></div>
<div class="studio-actions"><a class="outline" href="{{ route('ver',$catalogo->id) }}" target="_blank" rel="noopener">Abrir visor ↗</a>
<form method="post" action="{{ route($catalogo->publicado?'retirar':'publicar',$catalogo->id) }}">@csrf<button>{{ $catalogo->publicado?'Volver a borrador':'Publicar catálogo' }}</button></form></div></div>
<div class="studio-grid">
<section class="preview-pane" aria-label="Vista previa">
<header><strong><i class="live-dot"></i> Vista previa</strong><span class="state-pill">{{ $catalogo->publicado?'Publicado':'Borrador' }}</span></header>
<div id="lienzo"><img id="pdf-preview" hidden alt="Vista previa de la hoja seleccionada">
@if(!$catalogo->pdf)
<div class="manual-paper" id="manual-preview"><div class="sheet"><div class="sheet-head"><h2></h2><b></b></div><div class="photos"></div><img class="sheet-logo" hidden alt="Logo"></div></div>
@endif
</div>
<div class="page-tools"><button id="toggle-pages" class="outline" aria-expanded="false" type="button">Miniaturas</button><button type="button" id="prev-sheet" aria-label="Hoja anterior" disabled>← Anterior</button><select id="sheet-select" aria-label="Seleccionar hoja"></select><button type="button" id="next-sheet" aria-label="Hoja siguiente" disabled>Siguiente →</button>
<button id="zoom" type="button" class="outline" aria-pressed="false">Ampliar</button></div>
<div id="page-strip" aria-label="Miniaturas de hojas" hidden></div><p id="preview-status" role="status">Preparando vista previa…</p></section>
<section class="inspector" inert><div class="switcher"><button id="tab-page" type="button" aria-pressed="true">Editar hoja</button><button id="tab-brand" type="button" aria-pressed="false">Catálogo y marca</button></div>
<form id="sheet-form" method="post" enctype="multipart/form-data" action="{{ $catalogo->pdf?route('guardarHoja',$catalogo->id):route('agregar',$catalogo->id) }}">@csrf
<h2>Contenido de la hoja</h2>
@if($catalogo->pdf)<input type="hidden" name="numero">
<label>Tamaño de los muebles<select name="estilo[encaje]">
<option value="normal">Tamaño actual</option>
<option value="amplio">Un poco más grande</option>
<option value="maximo">Aprovechar el espacio</option>
</select></label><label>Título visible<input name="rotulo" maxlength="100" placeholder="Ej. Cocina americana"></label>
@else<label>Nombre del mueble<input name="nombre" required maxlength="150" placeholder="Ej. Cocina americana"></label>@endif
<label>Precio general de la hoja (opcional)<input name="precio" type="number" min="0" step=".01" max="9999999999.99" placeholder="Sin precio"></label>
<fieldset class="propuestas"><legend>Precios de las propuestas</legend>
<div class="field-pair">@foreach([1,2] as $n)<label>Propuesta {{ $n }} · Bs<input type="number" name="precio_{{ $n }}" min="0" max="9999999999.99" step=".01" placeholder="Sin precio"></label>@endforeach</div></fieldset>
<fieldset class="propuestas"><legend>Diseño interior de la hoja</legend>
<h3>Fondos de página completa</h3><div class="muestras fondos-interiores">@foreach(['laton-marfil'=>'Marfil y latón','niebla-azul'=>'Acero y niebla','salvia'=>'Travertino y salvia','arcilla-luz'=>'Arcilla y lino','cristal'=>'Cristal polar','grafito-ambar'=>'Grafito y ámbar','ambar-nogal'=>'Nogal y miel','azul-tinta'=>'Tinta y aluminio','alabastro'=>'Alabastro y bronce','jade-lago'=>'Jade lacustre','duna-cobre'=>'Dunas de cobre','amatista'=>'Piedra amatista','cotas'=>'Relieve topográfico','sol-laton'=>'Abanico de latón','listones'=>'Listones de fresno','portico'=>'Pórtico de arcilla','trama-indigo'=>'Tejido índigo','litografia'=>'Litografía coral','ventanal'=>'Ventanal de taller','bauhaus'=>'Mosaico Bauhaus'] as $k=>$nombre)
<label><input type="radio" name="motivo" value="{{ $k }}"><i data-motivo="{{ $k }}"></i><span>{{ $nombre }}</span></label>@endforeach</div>
<div class="muestras">@foreach([''=>'Del catálogo','liso'=>'Liso','plano'=>'Plano técnico','diagonal'=>'Acero y oro','terrazo'=>'Terrazo','doble-oro'=>'Doble oro','esquinas'=>'Esquinas Ludeño','roble'=>'Veta de roble','vidrio'=>'Vidrio esmerilado','escuadra'=>'Escuadra técnica','arcos'=>'Arcos terracota','junquillo'=>'Junquillo de nogal','laton'=>'Latón art déco','bisel'=>'Aluminio biselado','cobalto'=>'Cobalto modular','botanico'=>'Rama de olivo','puntada'=>'Costura de cuero','onix-oro'=>'Ónix y oro','prisma-jade'=>'Prisma de jade','taracea'=>'Taracea de nogal','cobre-seda'=>'Cobre satinado'] as $k=>$nombre)
<label><input type="radio" name="motivo" value="{{ $k }}" @checked($k==='')><i data-motivo="{{ $k }}"></i><span>{{ $nombre }}</span></label>@endforeach</div>
<label>Aplicar diseño a<select name="alcance"><option value="una">Solo esta hoja</option><option value="todas">Todas las hojas del catálogo</option></select></label>
</fieldset>
<details open><summary>Composición</summary>
<div class="field-pair"><label>Banda de texto<select name="estilo[banda]"><option value="abajo">Inferior</option><option value="arriba">Superior</option></select></label>
<label>Tipografía<select name="estilo[fuente]"><option value="serif">Editorial</option><option value="sans">Moderna</option></select></label></div>
<label>Margen <input name="estilo[margen]" type="range" min="0" max="12" step="1"></label>
<label>Tamaño del título <input name="estilo[letra]" type="range" min="2" max="7" step="1"></label>
@if($catalogo->pdf)<label>Color base de la hoja<select name="plantilla"><option value="">Del catálogo</option><option value="original">Original</option><option value="arena">Arena</option><option value="bosque">Bosque</option><option value="claro">Marfil</option></select></label>@endif
<div class="field-pair"><label>Color de fondo<input type="color" id="paper-color"></label><label>Color de texto<input type="color" name="estilo[tinta]"></label></div>
<input type="hidden" name="estilo[color]"><button class="text-button" id="inherit-color" type="button">Restablecer color base</button></details>
<details><summary>Fotografías</summary>
@if($catalogo->pdf)<label>Sustituir hoja por una foto<input type="file" accept="image/jpeg,image/png,image/webp" name="imagen"></label><label class="check"><input type="checkbox" name="original" value="1"> Recuperar la imagen original</label>
@else
@foreach(['actual'=>'Estado actual','propuesta'=>'Propuesta 1','alternativa'=>'Propuesta 2 (opcional)'] as $key=>$label)<label>{{ $label }}<input type="file" name="{{ $key }}" accept="image/jpeg,image/png,image/webp"></label>@endforeach
@endif<p class="hint">JPG, PNG o WebP · hasta 4 MB por foto.</p></details>
<div class="save-row"><button type="submit" disabled>Guardar hoja</button><button type="button" class="text-button reset">Deshacer cambios</button></div>
</form>
<form id="brand-form" method="post" action="{{ route('diseno',$catalogo->id) }}" enctype="multipart/form-data" hidden>@csrf
<h2>Catálogo y marca</h2><label>Título del catálogo<input name="titulo" maxlength="150" required value="{{ $catalogo->titulo }}"></label>
<div class="color-row" aria-label="Paleta del visor">@foreach(['#4f368c'=>'Amatista','#457f7b'=>'Laguna','#ba7658'=>'Arcilla','#879981'=>'Salvia'] as $hex=>$nombre)<button type="button" data-color="{{ $hex }}" style="--swatch:{{ $hex }}">{{ $nombre }}</button>@endforeach</div>
<fieldset class="propuestas"><legend>Escenario exterior</legend><div class="exterior-opciones">
@foreach(['grafito'=>'Grafito geométrico','plano'=>'Plano de taller','nogal'=>'Nogal tallado','laton'=>'Latón y carbón','jade'=>'Jade facetado','arcilla'=>'Arcilla grabada','espiga'=>'Parqué en espiga','fuelle'=>'Pliegues de titanio','umbra'=>'Celosía solar','estratos'=>'Estratos minerales','radial'=>'Disco de bronce','pizarra'=>'Pizarra partida','quinque'=>'Arquería adobe','panal'=>'Panal de cobre','lino'=>'Lino azul noche','isobatas'=>'Mapa lacustre','terrazo'=>'Terrazo basalto','biombo'=>'Biombo de bambú','damero'=>'Damero de humo','puno'=>'Greca andina','boveda'=>'Bóveda de acero','tinta'=>'Aguada de petróleo','orbital'=>'Órbitas de níquel','liston'=>'Listones escalonados','marmol'=>'Mármol verde','roseton'=>'Rosetón de taller','libre'=>'Mi color'] as $clave=>$nombre)
<label><input type="radio" name="escenario" value="{{ $clave }}" @checked(($catalogo->escenario ?? 'grafito')===$clave)><i data-exterior="{{ $clave }}"></i><span>{{ $nombre }}</span></label>
@endforeach</div></fieldset> <label>Fondo del visor<input type="color" name="fondo" value="{{ $catalogo->fondo }}"></label>
<label>Plantilla de las hojas<select name="plantilla">@foreach(['original'=>'Original','arena'=>'Arena','bosque'=>'Bosque','claro'=>'Marfil'] as $k=>$v)<option value="{{ $k }}" @selected($catalogo->plantilla===$k)>{{ $v }}</option>@endforeach</select></label>
<label>Subir logotipo<input type="file" name="logo" accept="image/png,image/jpeg,image/webp"></label>
<p class="hint">PNG, JPG o WebP · hasta 2 MB.</p>
<label class="check"><input type="checkbox" name="usar_marca" value="1"> Aplicar el logo predeterminado</label>
<label class="check"><input type="checkbox" name="predeterminado" value="1"> Guardar como logo para próximos catálogos</label>
<div class="save-row"><button>Guardar catálogo</button><button type="button" class="text-button reset">Deshacer cambios</button></div></form>
<p id="studio-feedback" aria-live="polite"></p>
</section></div>
@if($catalogo->publicado)<section class="share-line"><b>Enlace publicado</b><input readonly aria-label="Enlace público" value="{{ route('ver',$catalogo->id) }}" onclick="this.select()"><a class="outline" href="https://wa.me/?text={{ rawurlencode($catalogo->titulo.' '.route('ver',$catalogo->id)) }}" target="_blank" rel="noopener">WhatsApp ↗</a></section>@endif
</div>
@endsection
@push('scripts')
<link rel="stylesheet" href="{{ asset('assets/escenarios-20.css') }}">
<link rel="stylesheet" href="{{ asset('assets/alineacion-hojas.css') }}">

<link rel="stylesheet" href="{{ asset('assets/propuestas/editor.css') }}?v=fondos20">

<script>window.datosEstudio={{ Illuminate\Support\Js::from(['diseno'=>$diseno,'marca'=>$marca,'muebles'=>$muebles]) }};</script>
<script type="module" src="{{ asset('assets/estudio-coleccion.mjs') }}?v=mueble1"></script>
@endpush
