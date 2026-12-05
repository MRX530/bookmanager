<?php
require_once __DIR__.'/includes/bootstrap.php';
$q=filterText('q'); $root=''; $section=''; $pageTitle='Búsqueda global'; $groups=[];
if($q!==''){
    $db=connection();
    $groups=[
        ['Tiendas',(new Tienda($db))->getPage($q,'',1,5),'id_tienda','nombre_tienda','tiendas'],
        ['Títulos',(new Titulo($db))->getPage($q,'','',1,5),'id_titulo','titulo','titulos'],
        ['Editoriales',(new Editorial($db))->getPage($q,'',1,5),'id_pub','nombre_pub','editoriales']
    ];
}
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Catálogo</div><h1>Búsqueda global</h1><p class="sub"><?=$q===''?'Escribe un código o nombre para buscar.':'Resultados para: '.e($q)?></p></div></div>
<?php foreach($groups as [$label,$result,$idKey,$nameKey,$path]): ?><section class="panel mb-3"><div class="d-flex justify-content-between align-items-center mb-2"><h2 class="h5 mb-0"><?=e($label)?> (<?=e($result['total'])?>)</h2><a href="views/<?=e($path)?>/index.php?q=<?=e(rawurlencode($q))?>">Ver todos</a></div><?php if(!$result['rows']): ?><p class="sub">Sin coincidencias.</p><?php endif; ?><div class="list-group list-group-flush"><?php foreach($result['rows'] as $row): ?><a class="list-group-item list-group-item-action d-flex justify-content-between gap-2" href="views/<?=e($path)?>/detalle.php?id=<?=e(rawurlencode($row[$idKey]))?>"><span><?=e($row[$nameKey])?></span><small><?=e($row[$idKey])?></small></a><?php endforeach; ?></div></section><?php endforeach; ?>
<?php require __DIR__.'/includes/footer.php'; ?>
