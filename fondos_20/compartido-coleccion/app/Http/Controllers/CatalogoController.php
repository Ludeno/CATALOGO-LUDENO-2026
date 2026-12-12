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

    private const LOGO_EMPRESA = 'empresa:ludeno';

    private function marcaPredeterminada(): string
    {
        return DB::table('marca_catalogos')->where('id', 1)->value('logo') ?: self::LOGO_EMPRESA;
    }

    private function rutaLogo(string $logo): string
    {
        return $logo === self::LOGO_EMPRESA
            ? public_path('assets/coleccion/ludeno.png')
            : Storage::disk('local')->path($logo);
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
        $q = trim(mb_substr((string) $request->string('q'), 0, 120));
        $orden = $request->query('orden') === 'nombre' ? 'nombre' : 'recientes';
        if ($q !== '') $query->where('titulo','like','%'.$q.'%');
        $orden === 'nombre' ? $query->orderBy('titulo') : $query->latest();
        $catalogos = $query->orderBy('id')->paginate(18)->withQueryString();
        $activos = DB::table('catalogos')->whereNull('deleted_at');
        $todos = (clone $activos)->count();
        $publicados = (clone $activos)->where('publicado',true)->count();
        $totales = ['todos'=>$todos,'publicados'=>$publicados,'borradores'=>$todos-$publicados,
            'papelera'=>DB::table('catalogos')->whereNotNull('deleted_at')->count()];
        return view('panel', compact('catalogos','estado','q','orden','totales'));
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
                'plantilla' => 'arena', 'logo' => $this->marcaPredeterminada(),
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
        $catalogo = $this->catalogo($id);
        $muebles = $this->paginas($id)->map(fn ($p) => $this->muebleEditor($p));
        $marca = $this->marcaPredeterminada();
        return view('editar', ['marca'=>$marca ? route('logoPredeterminado').'?v='.substr(sha1($marca),0,12) : null, 'catalogo'=>$catalogo, 'muebles'=>$muebles, 'diseno'=>$this->datosDiseno($catalogo)]);
    }

    private function muebleEditor(object $p): array
    {
        $fotos = [];
        foreach (['actual','propuesta','alternativa'] as $campo) {
            if ($p->$campo) $fotos[$campo] = route('foto',[$p->id,$campo]).'?v='.substr(sha1($p->$campo),0,12);
        }
        return ['id'=>$p->id,'nombre'=>$p->nombre,'precio'=>$p->precio,'precio_1'=>$p->precio_1,'precio_2'=>$p->precio_2,'motivo'=>$p->motivo,'fotos'=>(object)$fotos,
            'estilo'=>json_decode($p->estilo ?? '{}',true) ?: (object)[],
            'guardar'=>route('modificarMueble',[$p->catalogo_id,$p->id])];
    }

    private function reglasEstilo(): array
    {
        $precio = 'nullable|numeric|min:0|max:9999999999.99|decimal:0,2';
        return ['precio_1'=>$precio, 'precio_2'=>$precio,
            'motivo'=>'nullable|in:liso,plano,diagonal,terrazo,doble-oro,esquinas,roble,vidrio,escuadra,arcos,junquillo,laton,bisel,cobalto,botanico,puntada,onix-oro,prisma-jade,taracea,cobre-seda,laton-marfil,niebla-azul,salvia,arcilla-luz,cristal,grafito-ambar,ambar-nogal,azul-tinta,alabastro,jade-lago,duna-cobre,amatista,cotas,sol-laton,listones,portico,trama-indigo,litografia,ventanal,bauhaus,atelier,galeria-noche,arcilla',
            'alcance'=>'sometimes|in:una,todas',
            'estilo'=>'sometimes|array:color,tinta,banda,fuente,margen,letra',
            'estilo.color'=>['nullable','regex:/^#[0-9a-fA-F]{6}$/'],
            'estilo.tinta'=>['nullable','regex:/^#[0-9a-fA-F]{6}$/'],
            'estilo.banda'=>'in:arriba,abajo', 'estilo.fuente'=>'in:serif,sans',
            'estilo.margen'=>'integer|min:0|max:12', 'estilo.letra'=>'integer|min:2|max:7'];
    }

    private function propuesta(string $id, string $tabla, array $datos): array
    {
        $catalogo = DB::table('catalogos')->where('id', $id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
        $campos = array_intersect_key($datos, array_flip(['precio_1', 'precio_2', 'motivo']));
        if (($datos['alcance'] ?? 'una') === 'todas') {
            $motivo = $datos['motivo'] ?? $catalogo->motivo;
            DB::table('catalogos')->where('id', $id)->update(['motivo'=>$motivo, 'updated_at'=>now()]);
            DB::table($tabla)->where('catalogo_id', $id)->whereNotNull('motivo')->update(['motivo'=>null]);
            $campos['motivo'] = null;
        }
        return $campos;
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
        ] + $this->reglasEstilo());
        if (isset($datos['precio_2']) && !$request->hasFile('alternativa') && !($pagina && $fila->value('alternativa'))) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'precio_2'=>'Añade la fotografía de la propuesta 2 o deja su precio vacío.',
            ]);
        }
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
            if (isset($datos['estilo'])) $valores['estilo'] = json_encode($datos['estilo']);
            $pagina = DB::transaction(function () use ($id, $pagina, $fila, $datos, $valores) {
                $valores += $this->propuesta($id, 'paginas', $datos);
                if ($pagina === null) return DB::table('paginas')->insertGetId(['catalogo_id'=>$id] + $valores);
                $fila->update($valores);
                return $pagina;
            });
        } catch (\Throwable $error) {
            Storage::disk('local')->delete(array_values($archivos));
            throw $error;
        }
        if ($request->expectsJson()) return response()->json($this->muebleEditor(DB::table('paginas')->where('id',$pagina)->firstOrFail()));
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

    public function vistaInterna(string $id)
    {
        $this->admin();
        return $this->mostrarCatalogo($this->catalogo($id));
    }

    public function ver(string $id)
    {
        $catalogo = $this->catalogo($id);
        abort_unless($catalogo->publicado, 404);
        return $this->mostrarCatalogo($catalogo);
    }

    private function mostrarCatalogo(object $catalogo)
    {
        $id = $catalogo->id;
        if ($catalogo->pdf) return view('revista', ['catalogo'=>$catalogo, 'diseno'=>$this->datosDiseno($catalogo)]);
        $hojas = $this->paginas($id)->map(function ($p) {
            $fotos = [];
            foreach (['actual' => 'Estado actual', 'propuesta' => 'Propuesta 01', 'alternativa' => 'Propuesta 02'] as $campo => $nombre) {
                if ($p->$campo) $fotos[$nombre] = route('foto', [$p->id, $campo]);
            }
            return ['id' => $p->id, 'nombre' => $p->nombre, 'precio' => $p->precio, 'precio_1'=>$p->precio_1, 'precio_2'=>$p->precio_2, 'motivo'=>$p->motivo, 'fotos' => $fotos, 'estilo'=>json_decode($p->estilo ?? '{}',true) ?: []];
        });
        return view('visor', ['titulo' => $catalogo->titulo, 'hojas' => $hojas, 'fondo' => $catalogo->fondo, 'catalogo'=>$catalogo]);
    }

    public function archivo(string $id, string $tipo)
    {
        $catalogo = $this->catalogo($id);
        abort_unless(($catalogo->publicado || session('catalogo_admin')) && $catalogo->$tipo, 404);
        return response()->file($tipo === 'logo' ? $this->rutaLogo($catalogo->logo) : Storage::disk('local')->path($catalogo->$tipo), [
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
                $hojas[$h->numero] = ['estilo'=>json_decode($h->estilo ?? '{}',true) ?: (object)[], 'rotulo'=>$h->rotulo, 'precio'=>$h->precio, 'precio_1'=>$h->precio_1, 'precio_2'=>$h->precio_2, 'motivo'=>$h->motivo, 'plantilla'=>$h->plantilla,
                    'imagen'=>$h->imagen ? route('imagenHoja',[$c->id,$h->numero]).'?v='.substr(sha1($h->imagen),0,12) : null];
            }
        }
        return ['titulo'=>$c->titulo, 'motivo'=>$c->motivo, 'plantilla'=>$c->plantilla, 'logo'=>$c->logo ? route('archivo',[$c->id,'logo']).'?v='.substr(sha1($c->logo),0,12) : null,
            'hojas'=>(object)$hojas];
    }

    public function diseno(Request $r,string $id)
    {
        $this->admin();
        $this->catalogo($id);
        $r->validate(['titulo'=>'sometimes|required|string|max:150','fondo'=>['sometimes','required','regex:/^#[a-fA-F0-9]{6}$/'],'plantilla'=>'required|in:original,arena,bosque,claro','logo'=>'nullable|image|mimes:jpeg,png,webp|max:2048']);
        $ruta = $r->hasFile('logo') ? $r->file('logo')->store('logos','local') : null;
        if ($ruta === false) abort(500);
        try {
            DB::transaction(function () use ($id,$r,$ruta) {
                $c = DB::table('catalogos')->where('id',$id)->whereNull('deleted_at')->lockForUpdate()->firstOrFail();
                $logo = $ruta ?: $c->logo;
                if (!$ruta && $r->boolean('usar_marca')) $logo = $this->marcaPredeterminada();
                DB::table('catalogos')->where('id',$id)->update(['logo'=>$logo,'plantilla'=>$r->input('plantilla'),'updated_at'=>now()]+$r->only('titulo','fondo'));
                if ($logo && $r->boolean('predeterminado')) DB::table('marca_catalogos')->upsert([['id'=>1,'logo'=>$logo]],['id'],['logo']);
            });
        } catch (\Throwable $e) {
            if ($ruta) Storage::disk('local')->delete($ruta);
            throw $e;
        }
        if ($r->expectsJson()) return response()->json($this->datosDiseno($this->catalogo($id)));
        return back()->with('mensaje','Diseño de las hojas guardado.');
    }

    public function guardarHoja(Request $r, string $id)
    {
        $this->admin();
        abort_unless($this->catalogo($id)->pdf,404);
        $datos=$r->validate(['numero'=>'required|integer|min:1|max:100000','rotulo'=>'nullable|string|max:100',
            'precio'=>'nullable|numeric|min:0|max:9999999999.99|decimal:0,2','plantilla'=>'nullable|in:original,arena,bosque,claro',
            'imagen'=>'nullable|image|mimes:jpeg,png,webp|max:4096'] + $this->reglasEstilo());
        $key=['catalogo_id'=>$id,'numero'=>$datos['numero']];
        $fila=['rotulo'=>$datos['rotulo'] ?? null,'precio'=>$datos['precio'] ?? null,'plantilla'=>$datos['plantilla'] ?? null];
        if (isset($datos['estilo'])) $fila['estilo']=json_encode($datos['estilo']);
        $ruta=null;
        if ($r->hasFile('imagen')) {
            $ruta=$r->file('imagen')->store("catalogos/$id",'local');
            if (!$ruta) abort(500);
            $fila['imagen']=$ruta;
        } elseif ($r->boolean('original')) $fila['imagen']=null;
        try {
            DB::transaction(function () use ($id, $key, $fila, $datos) {
                $fila += $this->propuesta($id, 'ediciones_pdf', $datos);
                DB::table('ediciones_pdf')->upsert([$key+$fila],array_keys($key),array_keys($fila));
            });
        } catch (\Throwable $e) {
            if ($ruta) Storage::disk('local')->delete($ruta);
            throw $e;
        }
        if ($r->expectsJson()) return response()->json($this->datosDiseno($this->catalogo($id)));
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
        return redirect(route('vistaInterna',$id).'#page/'.$numero)->with('mensaje','Precio actualizado.');
    }

    public function logoPredeterminado()
    {
        $this->admin();
        $ruta = $this->marcaPredeterminada();
        return response()->file($this->rutaLogo($ruta),['Cache-Control'=>'private, no-store']);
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
