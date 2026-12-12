<?php
declare(strict_types=1);
chdir(dirname(__DIR__));
$rules=json_decode(file_get_contents(__DIR__.'/cambios.json'),true,512,JSON_THROW_ON_ERROR);
$updates=[];
foreach($rules as $path=>$changes){
    $source=file_get_contents($path);
    if($source===false)throw new RuntimeException("Falta $path");
    $result=$source;
    foreach($changes as [$old,$new]){
        if(str_contains($result,$new))continue;
        if(substr_count($result,$old)!==1)throw new RuntimeException("Versión diferente en $path. Revisa los archivos antes de instalar.");
        $result=str_replace($old,$new,$result);
    }
    if($source!==$result)$updates[$path]=$result;
}
if(!$updates)exit("Ajuste ya instalado.\n");
$backup='storage/app/private/respaldo-encaje-'.bin2hex(random_bytes(5));
foreach($updates as $path=>$data){
    $copy=$backup.'/'.str_replace('../','externo/',$path);
    if(!is_dir(dirname($copy)) && !mkdir(dirname($copy),0750,true))throw new RuntimeException("No se pudo crear el respaldo");
    if(!copy($path,$copy))throw new RuntimeException("No se pudo respaldar $path");
}
foreach($updates as $path=>$data){
    $tmp=tempnam(dirname($path),'encaje-');
    if(!$tmp || file_put_contents($tmp,$data)!==strlen($data) || !chmod($tmp,fileperms($path)&0777) || !rename($tmp,$path))throw new RuntimeException("No se pudo actualizar $path");
}
echo "Ajuste instalado. Respaldo: $backup\n";
