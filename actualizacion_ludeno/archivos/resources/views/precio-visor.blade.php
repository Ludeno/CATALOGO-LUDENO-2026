@if(isset($catalogo) && session('catalogo_admin'))
<details id="precio-editor" hidden>
<summary>Editar precio</summary>
<form method="post" action="{{ route('precioHoja',$catalogo->id) }}">@csrf
<label>Hoja<select name="numero" aria-label="Hoja para editar precio"></select></label>
<input type="hidden" name="mueble">
<label>Precio en Bs (opcional)<input type="number" name="precio" min="0" max="9999999999.99" step=".01" placeholder="Sin precio"></label>
<button>Guardar precio</button>
<button type="submit" class="quitar" onclick="this.form.elements.precio.value=''">Quitar precio</button>
</form></details>
@endif
