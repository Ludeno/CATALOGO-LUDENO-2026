<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

class CatalogoController extends Controller
{
    private function admin(): void
    {
        abort_unless(session('catalogo_admin'), 403, 'Ingresa al panel para continuar.');
    }

    private function catalogo(string $id): object
    {
        return DB::table('catalogos')->where('id', $id)->whereNull('deleted_at')->firstOrFail();
    }

    private function paginas(string $id)
    {
        return DB::table('paginas')->where('catalogo_id', $id)->orderBy('id')->get();
    }

    public function login(Request $request)
    {
        $request->validate(['clave' => 'required|string|max:1024']);
        $hash = Storage::disk('local')->get('clave-admin');
        if (!$hash || !Hash::check($request->input('clave'), $hash)) {
            return back()->withErrors(['clave' => 'No se pudo ingresar. Verifica tu clave.']);
        }
        $request->session()->regenerate();
        session(['catalogo_admin' => true]);
        return to_route('panel');
    }

    public function logout(Request $request)
    {
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return to_route('inicio');
    }

    public function panel(Request $request)
    {
        if (!session('catalogo_admin')) return to_route('login');
        $estado = $request->query('estado', 'todos');
        $query = DB::table('catalogos');
        if ($estado === 'papelera') $query->whereNotNull('deleted_at');
        else $query->whereNull('deleted_at');
        if (in_array($estado, ['publicados', 'borradores'], true)) {
            $query->where('publicado', $estado === 'publicados');
        }
        $catalogos = $query->latest()->paginate(18)->withQueryString();
        return view('panel', compact('catalogos', 'estado'));
    }

    public function crear(Request $request)
    {
        $this->admin();
        $request->validate([
            'titulo' => 'required|string|max:150',
            'pdf' => 'nullable|file|mimes:pdf|max:30720',
            'logo' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
            'portada' => 'nullable|image|mimes:jpeg,png,webp|max:2048',
        ]);
        $id = (string) Str::uuid();
        $archivos = [];
        try {
            foreach (['pdf', 'portada', 'logo'] as $tipo) {
                if ($request->hasFile($tipo)) {
                    $ruta = $request->file($tipo)->store("catalogos/$id", 'local');
                    if (!$ruta) throw new \RuntimeException('No se pudo guardar el archivo.');
                    $archivos[$tipo] = $ruta;
                }
            }
            DB::transaction(function () use ($archivos,$id,$request) {
                if (isset($archivos['logo']) && $request->boolean('predeterminado')) {
                    DB::table('marca_catalogos')->upsert([['id'=>1,'logo'=>$archivos['logo']]], ['id'], ['logo']);
                }
                DB::table('catalogos')->insert($archivos + [
                'plantilla' => 'arena', 'logo' => DB::table('marca_catalogos')->where('id',1)->value('logo'),
                'id' => $id, 'titulo' => $request->input('titulo'),
                'created_at' => now(), 'updated_at' => now(),
            ]);
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete(array_values($archivos));
            throw $error;
        }
        return to_route('editar', $id);
    }

    public function editar(string $id)
    {
        $this->admin();
        return view('editar', ['catalogo' => $this->catalogo($id), 'paginas' => $this->paginas($id), 'diseno'=>$this->datosDiseno($this->catalogo($id))]);
    }

    public function agregar(Request $request, string $id, ?int $pagina = null)
    {
        $this->admin();
        abort_if($this->catalogo($id)->pdf, 422);
        $fila = DB::table('paginas')->where('catalogo_id',$id)->where('id',$pagina);
        if ($pagina !== null) $fila->firstOrFail();
        $obligatorio = $pagina === null ? 'required' : 'nullable';
        $imagen = 'image|mimes:jpeg,png,webp|max:4096';
        $datos = $request->validate([
            'nombre' => 'required|string|max:150', 'precio' => 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2',
            'actual' => "$obligatorio|$imagen", 'propuesta' => "$obligatorio|$imagen", 'alternativa' => "nullable|$imagen",
        ]);
        $archivos = [];
        try {
            foreach (['actual', 'propuesta', 'alternativa'] as $campo) {
                if ($request->hasFile($campo)) {
                    $ruta = $request->file($campo)->store("catalogos/$id", 'local');
                    if (!$ruta) throw new \RuntimeException('Error al guardar la foto.');
                    $archivos[$campo] = $ruta;
                }
            }
            $valores = ['nombre' => $datos['nombre'], 'precio' => $datos['precio'] ?? null] + $archivos;
            if ($pagina === null) DB::table('paginas')->insert(['catalogo_id'=>$id] + $valores);
            else $fila->update($valores);
        } catch (\Throwable $error) {
            Storage::disk('local')->delete(array_values($archivos));
            throw $error;
        }
        return back()->with('mensaje', 'Página guardada.');
    }

    public function publicar(string $id)
    {
        $this->admin();
        $catalogo = $this->catalogo($id);
        if (!$catalogo->pdf && !DB::table('paginas')->where('catalogo_id', $id)->exists()) {
            return back()->withErrors(['paginas' => 'Agrega una página antes de publicar.']);
        }
        DB::table('catalogos')->where('id', $id)->whereNull('deleted_at')->update(['publicado' => true, 'updated_at' => now()]);
        return back()->with('mensaje', 'Catálogo publicado.');
    }

    public function foto(int $id, string $campo)
    {
        $pagina = DB::table('paginas')->find($id);
        abort_unless($pagina && $pagina->$campo, 404);
        abort_unless($this->catalogo($pagina->catalogo_id)->publicado || session('catalogo_admin'), 404);
        return response()->file(Storage::disk('local')->path($pagina->$campo));
    }

    public function ver(string $id)
    {
        $catalogo = $this->catalogo($id);
        abort_unless($catalogo->publicado || session('catalogo_admin'), 404);
        if ($catalogo->pdf) return view('revista', ['catalogo'=>$catalogo, 'diseno'=>$this->datosDiseno($catalogo)]);
        $hojas = $this->paginas($id)->map(function ($p) {
            $fotos = [];
            foreach (['actual' => 'Estado actual', 'propuesta' => 'Propuesta 01', 'alternativa' => 'Propuesta 02'] as $campo => $nombre) {
                if ($p->$campo) $fotos[$nombre] = route('foto', [$p->id, $campo]);
            }
            return ['id' => $p->id, 'nombre' => $p->nombre, 'precio' => $p->precio, 'fotos' => $fotos];
        });
        return view('visor', ['titulo' => $catalogo->titulo, 'hojas' => $hojas, 'fondo' => $catalogo->fondo, 'catalogo'=>$catalogo]);
    }

    public function archivo(string $id, string $tipo)
    {
        $catalogo = $this->catalogo($id);
        abort_unless(($catalogo->publicado || session('catalogo_admin')) && $catalogo->$tipo, 404);
        return response()->file(Storage::disk('local')->path($catalogo->$tipo), [
            'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function estilo(Request $request, string $id)
    {
        $this->admin();
        $this->catalogo($id);
        $datos = $request->validate(['titulo' => 'required|string|max:150', 'fondo' => ['required','regex:/^#[a-fA-F0-9]{6}$/']]);
        DB::table('catalogos')->where('id', $id)->update($datos + ['updated_at' => now()]);
        return back()->with('mensaje', 'Presentación guardada.');
    }

    public function retirar(string $id)
    {
        $this->admin();
        $this->catalogo($id);
        DB::table('catalogos')->where('id', $id)->update(['publicado' => false, 'updated_at' => now()]);
        return back()->with('mensaje', 'El catálogo volvió a borradores.');
    }

    public function eliminar(string $id)
    {
        $this->admin();
        DB::table('catalogos')->where('id',$id)->whereNull('deleted_at')
            ->update(['deleted_at'=>now(),'publicado'=>false,'updated_at'=>now()]);
        return to_route('panel')->with('mensaje','Catálogo enviado a la papelera.');
    }

    public function recuperar(string $id)
    {
        $this->admin();
        DB::table('catalogos')->where('id',$id)->whereNotNull('deleted_at')
            ->update(['deleted_at'=>null,'publicado'=>false,'updated_at'=>now()]);
        return to_route('panel',['estado'=>'borradores'])->with('mensaje','Catálogo recuperado como borrador.');
    }

    private function datosDiseno(object $c): array
    {
        $hojas = [];
        if ($c->pdf) {
            foreach (DB::table('ediciones_pdf')->where('catalogo_id',$c->id)->get() as $h) {
                $hojas[$h->numero] = ['rotulo'=>$h->rotulo, 'precio'=>$h->precio, 'plantilla'=>$h->plantilla,
                    'imagen'=>$h->imagen ? route('imagenHoja',[$c->id,$h->numero]).'?v='.substr(sha1($h->imagen),0,12) : null];
            }
        }
        return ['plantilla'=>$c->plantilla, 'logo'=>$c->logo ? route('archivo',[$c->id,'logo']).'?v='.substr(sha1($c->logo),0,12) : null,
            'hojas'=>(object)$hojas];
    }

    public function diseno(Request $r,string $id)
    {
        $this->admin();
        $this->catalogo($id);
        $r->validate(['plantilla'=>'required|in:original,arena,bosque,claro','logo'=>'nullable|image|mimes:jpeg,png,webp|max:2048']);
        $ruta = $r->hasFile('logo') ? $r->file('logo')->store('logos','local') : null;
        if ($ruta === false) abort(500);
        try {
            DB::transaction(function () use ($id,$r,$ruta) {
                $c = DB::table('catalogos')->where('id',$id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
                $logo = $ruta ?: $c->logo;
                if (!$ruta && $r->boolean('usar_marca')) $logo = DB::table('marca_catalogos')->where('id',1)->value('logo');
                DB::table('catalogos')->where('id',$id)->update(['logo'=>$logo,'plantilla'=>$r->input('plantilla'),'updated_at'=>now()]);
                if ($logo && $r->boolean('predeterminado')) DB::table('marca_catalogos')->upsert([['id'=>1,'logo'=>$logo]],['id'],['logo']);
            });
        } catch (\Throwable $e) {
            if ($ruta) Storage::disk('local')->delete($ruta);
            throw $e;
        }
        return back()->with('mensaje','Diseño de las hojas guardado.');
    }

    public function guardarHoja(Request $r, string $id)
    {
        $this->admin();
        abort_unless($this->catalogo($id)->pdf,404);
        $datos=$r->validate(['numero'=>'required|integer|min:1|max:100000','rotulo'=>'nullable|string|max:100',
            'precio'=>'nullable|numeric|min:0|max:9999999999.99|decimal:0,2','plantilla'=>'nullable|in:original,arena,bosque,claro',
            'imagen'=>'nullable|image|mimes:jpeg,png,webp|max:4096']);
        $key=['catalogo_id'=>$id,'numero'=>$datos['numero']];
        $fila=['rotulo'=>$datos['rotulo'] ?? null,'precio'=>$datos['precio'] ?? null,'plantilla'=>$datos['plantilla'] ?? null];
        $ruta=null;
        if ($r->hasFile('imagen')) {
            $ruta=$r->file('imagen')->store("catalogos/$id",'local');
            if (!$ruta) abort(500);
            $fila['imagen']=$ruta;
        } elseif ($r->boolean('original')) $fila['imagen']=null;
        try {
            DB::table('ediciones_pdf')->upsert([$key+$fila],array_keys($key),array_keys($fila));
        } catch (\Throwable $e) {
            if ($ruta) Storage::disk('local')->delete($ruta);
            throw $e;
        }
        return to_route('editar',['id'=>$id,'hoja'=>$datos['numero']])->with('mensaje','Hoja guardada.');
    }

    public function precioHoja(Request $r, string $id)
    {
        $this->admin();
        $catalogo = $this->catalogo($id);
        $datos = $r->validate([
            'numero'=>'required|integer|min:1|max:100000',
            'precio'=>'present|nullable|numeric|min:0|max:9999999999.99|decimal:0,2',
        ]);
        $numero = (int) $datos['numero'];
        if ($catalogo->pdf) {
            DB::table('ediciones_pdf')->upsert([[
                'catalogo_id'=>$id, 'numero'=>$numero, 'precio'=>$datos['precio'],
            ]], ['catalogo_id','numero'], ['precio']);
        } else {
            $r->validate(['mueble'=>'required|integer|min:1']);
            $fila = DB::table('paginas')->where('catalogo_id',$id)->where('id',$r->input('mueble'));
            $fila->firstOrFail();
            $fila->update(['precio'=>$datos['precio']]);
        }
        return redirect(route('ver',$id).'#page/'.$numero)->with('mensaje','Precio actualizado.');
    }

    public function imagenHoja(string $id,int $numero)
    {
        $c=$this->catalogo($id);
        abort_unless($c->publicado || session('catalogo_admin'),404);
        $ruta=DB::table('ediciones_pdf')->where(['catalogo_id'=>$id,'numero'=>$numero])->value('imagen');
        abort_unless($ruta,404);
        return response()->file(Storage::disk('local')->path($ruta),['Cache-Control'=>'private, no-store']);
    }

    public function demo()
    {
        $hojas = [
            ['nombre' => 'Cocina integral', 'precio' => 7380, 'fotos' => ['Referencia de cocina' => asset('assets/cocina.jpg')]],
            ['nombre' => 'Sala de estar', 'precio' => 2950, 'fotos' => ['Referencia de sala' => asset('assets/sala.jpg')]],
        ];
        return view('visor', ['titulo' => 'Interiores de planta baja', 'hojas' => $hojas]);
    }
}
