<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
$root='';$section='reportes';$pageTitle='Reportes';
$db=connection();$tiendas=(new Tienda($db))->getAll();$titulos=(new Titulo($db))->getAll();$editoriales=(new Editorial($db))->getAll();
$sectionData=[
 'tiendas'=>['Tiendas',$tiendas,['id_tienda'=>'Código','nombre_tienda'=>'Nombre','ciudad'=>'Ciudad','pais'=>'País']],
 'titulos'=>['Títulos',$titulos,['id_titulo'=>'Código','titulo'=>'Título','nombre_pub'=>'Editorial','precio'=>'Precio','total_ventas'=>'Ventas']],
 'editoriales'=>['Editoriales',$editoriales,['id_pub'=>'Código','nombre_pub'=>'Editorial','ciudad'=>'Ciudad','estado'=>'Estado']]
];
$type=$_GET['type']??'titulos';
if(!is_string($type)||!isset($sectionData[$type])){http_response_code(400);exit('Reporte inválido.');}
[$label,$rows,$cols]=$sectionData[$type];
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Reportes</div><h1>Reportes de catálogo</h1><p class="sub">Imprime o guarda el informe como PDF desde el navegador.</p></div><button type="button" class="btn btn-primary" data-print>Imprimir / PDF</button></div>
<form class="panel mb-3 report-controls" method="get"><div class="d-flex gap-2 align-items-end"><div><label class="form-label" for="report-type">Tipo de informe</label><select id="report-type" class="form-select" name="type"><?php foreach($sectionData as $key=>$group): ?><option value="<?=e($key)?>" <?=$type===$key?'selected':''?>><?=e($group[0])?></option><?php endforeach; ?></select></div><button class="btn btn-outline-secondary">Generar</button><a class="btn btn-outline-secondary" href="views/<?=e($type)?>/exportar.php">CSV para Excel</a></div></form>
<section class="panel print-report"><h2>BookManager — <?=e($label)?></h2><p><?=count($rows)?> registros · <?=e(date('Y-m-d'))?></p><div class="table-responsive"><table class="table"><thead><tr><?php foreach($cols as $col): ?><th><?=e($col)?></th><?php endforeach; ?></tr></thead><tbody><?php foreach($rows as $r): ?><tr><?php foreach($cols as $key=>$col): ?><td><?=e($key==='precio'?formatPrice($r[$key]):($r[$key]??'—'))?></td><?php endforeach; ?></tr><?php endforeach; ?></tbody></table></div></section>
<?php require __DIR__.'/includes/footer.php'; ?>
