<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
require_once __DIR__.'/models/Importador.php';
requireAdmin('');header('Cache-Control: no-store');
$root='';$section='importar';$pageTitle='Importar CSV';$error=null;$preview=null;$results=null;
$entity=$_GET['entity']??'tiendas';
if(!is_string($entity)||!isset(Importador::COLUMNS[$entity]))$entity='tiendas';
if(($_GET['template']??'')==='1'){
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="plantilla-'.$entity.'.csv"');
    $out=fopen('php://output','wb');fputcsv($out,Importador::COLUMNS[$entity],',','"','');fclose($out);exit;
}
if(isPost()){
    verifyCsrf();
    try{
        if(($_POST['action']??'')==='preview'){
            unset($_SESSION['bm_import']);
            $entity=$_POST['entity']??'';
            if(!is_string($entity)||!isset(Importador::COLUMNS[$entity]))throw new InvalidArgumentException('Módulo inválido.');
            $file=$_FILES['csv']??null;
            if(!is_array($file)||($file['error']??null)!==UPLOAD_ERR_OK||!is_string($file['tmp_name']??null)||!is_uploaded_file($file['tmp_name'])||($file['size']??0)>65536)throw new InvalidArgumentException('Selecciona un archivo CSV de hasta 64 KB.');
            $stream=fopen($file['tmp_name'],'rb');if(!$stream)throw new InvalidArgumentException('No se pudo leer el archivo.');
            try{$rows=Importador::parse($entity,$stream);}finally{fclose($stream);}
            $preview=['entity'=>$entity,'rows'=>$rows,'time'=>time(),'nonce'=>bin2hex(random_bytes(16))];
            $_SESSION['bm_import']=$preview;
        }elseif(($_POST['action']??'')==='apply'){
            $batch=$_SESSION['bm_import']??null;unset($_SESSION['bm_import']);
            $nonce=$_POST['nonce']??null;
            if(!is_array($batch)||!is_string($nonce)||!hash_equals($batch['nonce'],$nonce)||time()-$batch['time']>600)throw new InvalidArgumentException('La vista previa expiró o no es válida. Carga el archivo nuevamente.');
            $entity=$batch['entity'];$results=Importador::execute(connection(),$entity,$batch['rows']);
        }else throw new InvalidArgumentException('Operación inválida.');
    }catch(RecordConflict $ex){$error=$ex->getMessage();http_response_code(409);}
     catch(InvalidArgumentException $ex){$error=$ex->getMessage();http_response_code(422);}
}
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Administración</div><h1>Importar registros CSV</h1><p class="sub">Altas masivas de hasta 100 registros. No actualiza ni elimina datos existentes.</p></div></div>
<?php if($error): ?><div class="alert alert-danger"><?=e($error)?></div><?php endif; ?>
<section class="panel mb-3"><h2 class="h5">1. Descargar plantilla</h2><div class="d-flex flex-wrap gap-2"><?php foreach(Importador::COLUMNS as $key=>$cols): ?><a class="btn btn-outline-secondary" href="importar.php?entity=<?=e($key)?>&amp;template=1"><?=e(ucfirst($key))?></a><?php endforeach; ?></div><p class="sub mt-3">Usa UTF-8, coma como separador y conserva los encabezados. Los títulos requieren un id_pub existente.</p></section>
<section class="panel mb-3"><h2 class="h5">2. Cargar archivo</h2><form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="preview"><div class="row g-3 align-items-end"><div class="col-md-4"><label class="form-label" for="entity">Módulo</label><select name="entity" id="entity" class="form-select"><?php foreach(Importador::COLUMNS as $key=>$cols): ?><option value="<?=e($key)?>" <?=$entity===$key?'selected':''?>><?=e(ucfirst($key))?></option><?php endforeach; ?></select></div><div class="col-md-5"><label class="form-label" for="csv">Archivo CSV</label><input class="form-control" type="file" name="csv" id="csv" accept=".csv,text/csv" required></div><div class="col-auto"><button class="btn btn-primary">Previsualizar</button></div></div></form></section>
<?php if($preview): ?><section class="panel mb-3"><h2 class="h5">3. Confirmar <?=count($preview['rows'])?> registros</h2><p class="sub mb-3">Vista previa estructural. Se aplicarán las validaciones de cada modelo al importar; los errores de fila no detienen las demás altas. MyISAM no ofrece rollback del lote.</p><div class="table-responsive"><table class="table"><thead><tr><?php foreach(Importador::COLUMNS[$entity] as $key): ?><th><?=e($key)?></th><?php endforeach; ?></tr></thead><tbody><?php foreach(array_slice($preview['rows'],0,10) as $row): ?><tr><?php foreach($row as $value): ?><td><?=e($value)?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div><p class="sub mb-2">Se muestran como máximo 10 filas.</p><form method="post" class="record-form"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><input type="hidden" name="action" value="apply"><input type="hidden" name="nonce" value="<?=e($preview['nonce'])?>"><button class="btn btn-primary" type="submit">Importar registros</button><a class="btn btn-outline-secondary" href="importar.php">Cancelar</a></form></section><?php endif; ?>
<?php if($results!==null): ?><section class="panel"><h2 class="h5">Resultado de importación</h2><p><?=count(array_filter($results,fn($r)=>$r['ok']))?> creados de <?=count($results)?> registros.</p><div class="table-responsive"><table class="table"><thead><tr><th>Código</th><th>Resultado</th></tr></thead><tbody><?php foreach($results as $r): ?><tr><td><?=e($r['id'])?></td><td class="<?=$r['ok']?'text-success':'text-danger'?>"><?=e($r['message'])?></td></tr><?php endforeach; ?></tbody></table></div></section><?php endif; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
