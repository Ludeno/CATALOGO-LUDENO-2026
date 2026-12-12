<?php
$dir=__DIR__; $root=dirname($dir);
chdir($root);
if(!is_file('artisan') || !is_dir('../public_html/assets')) throw new RuntimeException('Extrae el ZIP junto a artisan.');
$backup='storage/app/private/alineacion-'.date('Ymd-His').'-'.bin2hex(random_bytes(3));
function saveFile($path,$bytes){
    global $backup;
    if(is_file($path) && file_get_contents($path)===$bytes)return;
    $copy=$backup.'/'.str_replace('../public_html/','hosting/',$path);
    if(!is_dir(dirname($copy)))mkdir(dirname($copy),0755,true);
    if(is_file($path) && !copy($path,$copy))throw new RuntimeException($path);
    $tmp=tempnam(dirname($path),'alinear-');
    if(file_put_contents($tmp,$bytes)!==strlen($bytes) || !chmod($tmp,0644) || !rename($tmp,$path))throw new RuntimeException($path);
}
$files=[];
foreach(['public/assets/','../public_html/assets/'] as $assets){
    $files[$assets.'hoja-alineada.mjs']=file_get_contents($dir.'/hoja-alineada.mjs');
    foreach(['estudio-coleccion.mjs','revista-estudio-coleccion.mjs'] as $js){
        $p=$assets.$js;
        $files[$p]=preg_replace("~'\./hoja-(?:propuestas|alineada)\.mjs(?:\?[^']*)?'~","'./hoja-alineada.mjs?v=escena2'",file_get_contents($p),1,$n);
        if(!$n)throw new RuntimeException("Versión de editor no reconocida en $p");
    }
    $files[$assets.'alineacion-hojas.css']=file_get_contents($dir.'/alineacion-hojas.css');
}
foreach(['editar','revista','visor'] as $view){
    $p='resources/views/'.$view.'.blade.php';
    $s=file_get_contents($p);
    if(!str_contains($s,'alineacion-hojas.css'))$s=str_replace("@push('scripts')","@push('scripts')
<link rel=\"stylesheet\" href=\"{{ asset('assets/alineacion-hojas.css') }}\">
",$s);
    $files[$p]=preg_replace("~(assets/(?:estudio-coleccion|revista-estudio-coleccion)\.mjs'\) \}\})(?:\?v=[\w-]+)?~",'$1?v=escena2',$s);
}

function inject($content,$old,$new) {
    if(str_contains($content,$new))return $content;
    if(!str_contains($content,$old))throw new RuntimeException("No se reconoce la versión de este archivo: ".$old);
    return str_replace($old,$new,$content);
}
$p='app/Http/Controllers/CatalogoController.php';$s=file_get_contents($p);
$s=inject($s,"\$r->validate(['titulo'=>'sometimes", "\$r->validate(['escenario'=>'sometimes|in:grafito,plano,nogal,laton,jade,arcilla,libre','titulo'=>'sometimes");
$files[$p]=inject($s,"\$r->only('titulo','fondo')","\$r->only('titulo','fondo','escenario')");
foreach(['public/assets/','../public_html/assets/'] as $assets){
    foreach(glob($dir.'/escena-*') as $asset)$files[$assets.basename($asset)]=file_get_contents($asset);
    $p=$assets.'estudio-coleccion.mjs';$s=$files[$p];
    $s=inject($s,'let tituloGuardado=',"let escenarioGuardado=b.escenario.value;\nlet tituloGuardado=");
    $s=inject($s,'brand.reset();','brand.reset();b.escenario.value=escenarioGuardado;');
    $s=inject($s,"lienzo.style.setProperty('--mesa'","lienzo.dataset.exterior=b.escenario.value;\n    lienzo.style.setProperty('--mesa'");
    $s=inject($s,'btn.onclick=()=>{b.fondo.value=',"btn.onclick=()=>{b.escenario.value='libre';b.fondo.value=");
    $s=inject($s,"brand.querySelectorAll('[data-color]')","b.fondo.addEventListener('input',()=>{b.escenario.value='libre';});\nbrand.querySelectorAll('[data-color]')");
    $files[$p]=inject($s,'datos.diseno=result;', 'datos.diseno=result;'); // response also used for sheet saves
    $files[$p]=inject($s,'if(node===brand){','if(node===brand){escenarioGuardado=b.escenario.value;');
}
$p='resources/views/editar.blade.php';
if(!str_contains($files[$p],'name="escenario"'))$files[$p]=inject($files[$p],'<label>Fondo del visor',file_get_contents($dir.'/selector.txt').' <label>Fondo del visor');
foreach(['visor','revista'] as $v){
    $p="resources/views/$v.blade.php";
    $files[$p]=inject($files[$p],'<div id="stage">','<div id="stage" data-exterior="{{ $catalogo->escenario ?? \'grafito\' }}">');
}
$m='database/migrations/2026_12_06_201000_escenario_catalogo.php';
saveFile($m,file_get_contents($dir.'/migracion.php'));
passthru('php artisan migrate --force --path='.escapeshellarg($m),$status);if($status)exit($status);

foreach($files as $p=>$bytes)saveFile($p,$bytes);
passthru('php artisan view:clear',$status);
if($status)exit($status);
echo "Escenarios y alineación instalados. Respaldo: $backup
";
