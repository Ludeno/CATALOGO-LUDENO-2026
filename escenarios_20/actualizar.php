<?php
chdir(dirname(__DIR__));
if(!file_exists('artisan') || !is_dir('../public_html/assets'))throw new RuntimeException('Extrae la actualización junto a artisan.');
$origen=__DIR__; $files=[];
$ctrl='app/Http/Controllers/CatalogoController.php';
$vista='resources/views/editar.blade.php';
foreach([$ctrl,$vista] as $p)$files[$p]=file_get_contents($p);
function insertar(&$texto,$antes,$despues){
 if(str_contains($texto,$despues))return;
 if(substr_count($texto,$antes)!==1)throw new RuntimeException('Se necesita la actualización de escenarios y alineación.');
 $texto=str_replace($antes,$despues,$texto);
}
insertar($files[$ctrl],'laton,jade,arcilla,libre','laton,jade,arcilla,espiga,fuelle,umbra,estratos,radial,pizarra,quinque,panal,lino,isobatas,terrazo,biombo,damero,puno,boveda,tinta,orbital,liston,marmol,roseton,libre');
insertar($files[$vista],"'libre'=>'Mi color'","'espiga'=>'Parqué en espiga','fuelle'=>'Pliegues de titanio','umbra'=>'Celosía solar','estratos'=>'Estratos minerales','radial'=>'Disco de bronce','pizarra'=>'Pizarra partida','quinque'=>'Arquería adobe','panal'=>'Panal de cobre','lino'=>'Lino azul noche','isobatas'=>'Mapa lacustre','terrazo'=>'Terrazo basalto','biombo'=>'Biombo de bambú','damero'=>'Damero de humo','puno'=>'Greca andina','boveda'=>'Bóveda de acero','tinta'=>'Aguada de petróleo','orbital'=>'Órbitas de níquel','liston'=>'Listones escalonados','marmol'=>'Mármol verde','roseton'=>'Rosetón de taller','libre'=>'Mi color'");
foreach(['editar','visor','revista'] as $v){
 $p='resources/views/'.$v.'.blade.php';
 $s=$files[$p]??file_get_contents($p);
 insertar($s,"@push('scripts')","@push('scripts')\n<link rel=\"stylesheet\" href=\"{{ asset('assets/escenarios-20.css') }}\">");
 $files[$p]=$s;
}
foreach(['public/assets/','../public_html/assets/'] as $dir){
 foreach(glob($origen.'/assets/*') as $p)$files[$dir.basename($p)]=file_get_contents($p);
}
$backup='storage/app/private/respaldo-escenarios-'.bin2hex(random_bytes(5));
foreach($files as $p=>$bytes){
 if(is_file($p) && file_get_contents($p)===$bytes)continue;
 if(is_file($p)){
  $copia=$backup.'/'.str_replace('../public_html/','hosting/',$p);
  if(!is_dir(dirname($copia)))mkdir(dirname($copia),0755,true);
  if(!copy($p,$copia))throw new RuntimeException($p);
 }
 $tmp=tempnam(dirname($p),'escena-');
 if(file_put_contents($tmp,$bytes)!==strlen($bytes)||!chmod($tmp,0644)||!rename($tmp,$p))throw new RuntimeException($p);
}
