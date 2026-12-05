<?php
declare(strict_types=1);
function catalogUrl(array $filters,int $page=1,string $path='index.php'): string {
    return $path.'?'.http_build_query(array_merge($filters,['page'=>$page]));
}
function catalogFilters(array $filters,array $options,string $section='tiendas'): void {
$sorts=match($section){'titulos'=>['name'=>'Título','code'=>'Código','type'=>'Tipo','publisher'=>'Editorial','price'=>'Precio','sales'=>'Ventas'],'editoriales'=>['name'=>'Editorial','code'=>'Código','city'=>'Ciudad','state'=>'Estado'],default=>['name'=>'Nombre','code'=>'Código','city'=>'Ciudad','country'=>'País']}; ?>
<form method="get" class="row g-2 align-items-end mb-3 catalog-toolbar">
<div class="col-md-4"><label for="q" class="form-label">Buscar por código o nombre</label><input class="form-control" id="q" name="q" maxlength="60" value="<?=e($filters['q'])?>" placeholder="Buscar…"></div>
<?php foreach($options as $key=>$opt): ?>
<div class="col-md-3"><label class="form-label" for="<?=e($key)?>"><?=e($opt['label'])?></label><select class="form-select" id="<?=e($key)?>" name="<?=e($key)?>"><option value="">Todos</option>
<?php foreach($opt['values'] as $value=>$label): ?><option value="<?=e($value)?>" <?=(string)$value===($filters[$key]??'')?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></div>
<?php endforeach; ?>
<div class="col-auto"><label class="form-label" for="size">Por página</label><select name="size" id="size" class="form-select"><?php foreach([10,25,50] as $size): ?><option value="<?=$size?>" <?=$size===$filters['size']?'selected':''?>><?=$size?></option><?php endforeach; ?></select></div>
<div class="col-6 col-md-auto"><label class="form-label" for="sort">Ordenar por</label><select id="sort" name="sort" class="form-select"><?php foreach($sorts as $key=>$label): ?><option value="<?=e($key)?>" <?=$filters['sort']===$key?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></div>
<div class="col-6 col-md-auto"><label class="form-label" for="dir">Dirección</label><select id="dir" name="dir" class="form-select"><option value="asc" <?=$filters['dir']==='asc'?'selected':''?>>Ascendente</option><option value="desc" <?=$filters['dir']==='desc'?'selected':''?>>Descendente</option></select></div>
<?php if(isset($filters['contract'])): ?>
<div class="col-12"><details class="advanced-filters" <?=implode('',array_intersect_key($filters,array_flip(['min_price','max_price','from','to','contract'])))!==''?'open':''?>><summary>Filtros avanzados</summary><div class="row g-2 mt-1">
<div class="col-sm-6 col-lg-2"><label class="form-label" for="min_price">Precio mínimo</label><input class="form-control" type="number" name="min_price" id="min_price" min="0" step=".01" max="99999999.99" value="<?=e($filters['min_price'])?>"></div>
<div class="col-sm-6 col-lg-2"><label class="form-label" for="max_price">Precio máximo</label><input class="form-control" type="number" name="max_price" id="max_price" min="0" step=".01" max="99999999.99" value="<?=e($filters['max_price'])?>"></div>
<div class="col-sm-6 col-lg-3"><label class="form-label" for="from">Publicado desde</label><input class="form-control" type="date" name="from" id="from" value="<?=e($filters['from'])?>"></div>
<div class="col-sm-6 col-lg-3"><label class="form-label" for="to">Publicado hasta</label><input class="form-control" type="date" name="to" id="to" value="<?=e($filters['to'])?>"></div>
<div class="col-sm-6 col-lg-2"><label class="form-label" for="contract">Contrato</label><select class="form-select" name="contract" id="contract"><option value="">Todos</option><option value="1" <?=$filters['contract']==='1'?'selected':''?>>Con contrato</option><option value="0" <?=$filters['contract']==='0'?'selected':''?>>Sin contrato</option></select></div>
</div></details></div><?php endif; ?>
<div class="col-auto d-flex gap-2 flex-wrap"><button class="btn btn-primary" type="submit">Buscar</button><a href="index.php" class="btn btn-outline-secondary">Limpiar</a></div>
</form>
<div class="d-flex justify-content-end mb-3"><a class="btn btn-sm btn-outline-secondary" href="<?=e(catalogUrl($filters,1,'exportar.php'))?>"><?=bmIcon('download')?> Exportar CSV</a></div>
<?php }
function catalogPagination(array $result,array $filters): void { ?>
<div class="d-flex justify-content-between align-items-center flex-wrap gap-2 mt-3">
<p class="sub" role="status">Página <?=e($result['page'])?> de <?=e($result['pages'])?> · <?=e($result['total'])?> registros</p>
<nav aria-label="Paginación"><div class="btn-group">
<?php if($result['page']>1): ?><a class="btn btn-outline-secondary btn-sm" href="<?=e(catalogUrl($filters,$result['page']-1))?>">Anterior</a><?php endif; ?>
<?php if($result['page']<$result['pages']): ?><a class="btn btn-outline-secondary btn-sm" href="<?=e(catalogUrl($filters,$result['page']+1))?>">Siguiente</a><?php endif; ?>
</div></nav></div>
<?php }
function sortHeading(string $label,string $key,array $filters): void {
    $active=$filters['sort']===$key;
    $direction=$active&&$filters['dir']==='asc'?'desc':'asc';
    $url=catalogUrl(array_replace($filters,['sort'=>$key,'dir'=>$direction]));
    echo '<th scope="col"'.($active?' aria-sort="'.($filters['dir']==='asc'?'ascending':'descending').'"':'').'><a class="sort-heading" href="'.e($url).'">'.e($label).'<span aria-hidden="true">'.($active?($filters['dir']==='asc'?'↑':'↓'):'↕').'</span></a></th>';
}
function csvCell(mixed $value): string {
    $text=(string)($value??'');
    // Neutralizar fórmulas de hoja de cálculo, incluso con espacios o controles previos.
    return preg_match('/^[\x00-\x20]*[=+@-]/',$text)||preg_match('/^[\t\r\n]/',$text) ? "'".$text : $text;
}
function exportCatalog(string $filename,array $columns,callable $load): never {
    header('Content-Type: text/csv; charset=UTF-8');
    header('Content-Disposition: attachment; filename="'.$filename.'"');
    header('Cache-Control: no-store');
    $out=fopen('php://output','wb');
    fwrite($out,"\xEF\xBB\xBF");
    fputcsv($out,array_values($columns),',','"','');
    for($page=1;;$page++){
        $result=$load($page);
        // Evitar repetir la última página si se eliminan registros durante la exportación.
        if ($result['page']!==$page) break;
        foreach($result['rows'] as $row) fputcsv($out,array_map(fn($key)=>csvCell($row[$key]??null),array_keys($columns)),',','"','');
        if($page >= $result['pages'])break;
    }
    fclose($out); exit;
}
function commonFilters(): array {
    $size=$_GET['size']??'10';
    return ['q'=>filterText('q'),'sort'=>filterText('sort',12)?:'name','dir'=>($_GET['dir']??'asc')==='desc'?'desc':'asc','size'=>is_string($size)&&in_array($size,['10','25','50'],true)?(int)$size:10];
}
function storeFilters(): array { return commonFilters()+['city'=>filterText('city',15)]; }
function bookFilters(): array {
    $f=commonFilters()+['publisher'=>filterText('publisher',4),'type'=>filterText('type',15),'min_price'=>filterText('min_price',11),'max_price'=>filterText('max_price',11),'from'=>filterText('from',10),'to'=>filterText('to',10),'contract'=>filterText('contract',1)];
    foreach(['min_price','max_price'] as $key)if($f[$key]!==''&&!preg_match('/^\d{1,8}(?:\.\d{1,2})?$/D',$f[$key])){http_response_code(400);exit('Precio de filtro inválido.');}
    foreach(['from','to'] as $key)if($f[$key]!==''){
        $date=DateTimeImmutable::createFromFormat('!Y-m-d',$f[$key]);
        if(!$date||$date->format('Y-m-d')!==$f[$key]||$f[$key]<'1000-01-01'){http_response_code(400);exit('Fecha de filtro inválida.');}
    }
    if(($f['min_price']!==''&&$f['max_price']!==''&&(float)$f['min_price']>(float)$f['max_price'])||($f['from']!==''&&$f['to']!==''&&$f['from']>$f['to'])||!in_array($f['contract'],['','0','1'],true)){http_response_code(400);exit('Intervalo o contrato inválido.');}
    return $f;
}
