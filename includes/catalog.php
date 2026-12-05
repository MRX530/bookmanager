<?php
declare(strict_types=1);
function catalogUrl(array $filters,int $page=1,string $path='index.php'): string {
    return $path.'?'.http_build_query(array_merge($filters,['page'=>$page]));
}
function catalogFilters(array $filters,array $options): void { ?>
<form method="get" class="row g-2 align-items-end mb-3 catalog-toolbar"><input type="hidden" name="sort" value="<?=e($filters['sort'])?>"><input type="hidden" name="dir" value="<?=e($filters['dir'])?>">
<div class="col-md-4"><label for="q" class="form-label">Buscar por código o nombre</label><input class="form-control" id="q" name="q" maxlength="60" value="<?=e($filters['q'])?>" placeholder="Buscar…"></div>
<?php foreach($options as $key=>$opt): ?>
<div class="col-md-3"><label class="form-label" for="<?=e($key)?>"><?=e($opt['label'])?></label><select class="form-select" id="<?=e($key)?>" name="<?=e($key)?>"><option value="">Todos</option>
<?php foreach($opt['values'] as $value=>$label): ?><option value="<?=e($value)?>" <?=(string)$value===($filters[$key]??'')?'selected':''?>><?=e($label)?></option><?php endforeach; ?></select></div>
<?php endforeach; ?>
<div class="col-auto"><label class="form-label" for="size">Por página</label><select name="size" id="size" class="form-select"><?php foreach([10,25,50] as $size): ?><option value="<?=$size?>" <?=$size===$filters['size']?'selected':''?>><?=$size?></option><?php endforeach; ?></select></div>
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
function bookFilters(): array { return commonFilters()+['publisher'=>filterText('publisher',4),'type'=>filterText('type',15)]; }
