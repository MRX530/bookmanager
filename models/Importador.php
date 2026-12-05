<?php
declare(strict_types=1);
/** Importación de altas exclusivamente: nunca sobreescribe registros. */
final class Importador {
    public const COLUMNS=[
        'tiendas'=>['id_tienda','nombre_tienda','direcc_tienda','ciudad','estado','pais','cod_postal','terminos'],
        'editoriales'=>['id_pub','nombre_pub','ciudad','estado'],
        'titulos'=>['id_titulo','titulo','tipo','id_pub','precio','avance','total_ventas','notas','fecha_pub','contrato']
    ];
    /** Valida comillas antes de fgetcsv, que tolera archivos truncados. */
    private static function checkSyntax($stream): void {
        $raw=stream_get_contents($stream,65537);
        if($raw===false||strlen($raw)>65536)throw new InvalidArgumentException('Archivo CSV inválido o superior a 64 KB.');
        $bom=str_starts_with($raw,"\xEF\xBB\xBF")?3:0;
        $state='start';
        for($i=$bom,$n=strlen($raw);$i<$n;$i++){
            $c=$raw[$i];
            if($state==='quoted'){
                if($c==='"'){
                    if($i+1<$n&&$raw[$i+1]==='"')$i++;
                    else $state='closed';
                }
                continue;
            }
            if($c===','||$c==="\r"||$c==="\n"){$state='start';continue;}
            if($state==='closed'||($c==='"'&&$state!=='start'))throw new InvalidArgumentException('CSV malformado: comillas fuera de posición.');
            if($c==='"')$state='quoted';
            else $state='plain';
        }
        if($state==='quoted')throw new InvalidArgumentException('CSV malformado: comillas sin cerrar.');
        if(fseek($stream,$bom)!==0)throw new InvalidArgumentException('No se pudo releer el CSV.');
    }
    public static function parse(string $entity,$stream): array {
        $cols=self::COLUMNS[$entity]??null;
        if(!$cols)throw new InvalidArgumentException('Módulo inválido.');
        self::checkSyntax($stream);
        $header=fgetcsv($stream,0,',','"','');
        if(!$header)throw new InvalidArgumentException('El archivo está vacío.');
        $header[0]=preg_replace('/^\xEF\xBB\xBF/','',(string)$header[0]);
        if($header!==$cols)throw new InvalidArgumentException('Los encabezados no coinciden con la plantilla descargable.');
        $rows=[];$ids=[];
        while(($fields=fgetcsv($stream,0,',','"',''))!==false){
            if($fields===[null])continue;
            if(count($rows)>=100)throw new InvalidArgumentException('Máximo 100 registros por archivo.');
            if(count($fields)!==count($cols))throw new InvalidArgumentException('Número incorrecto de columnas en el registro '.(count($rows)+1).'.');
            foreach($fields as $field)if(!is_string($field)||strlen($field)>2048||str_contains($field,"\0")||preg_match('//u',$field)!==1)throw new InvalidArgumentException('Texto inválido; usa CSV UTF-8.');
            $row=array_combine($cols,$fields);$id=trim($fields[0]);
            $max=$entity==='titulos'?6:4;
            if(strlen($id)>$max||!preg_match('/^[A-Za-z0-9][A-Za-z0-9_-]*$/D',$id))throw new InvalidArgumentException('Código inválido: '.$id);
            $key=strtoupper($id);
            if(isset($ids[$key]))throw new InvalidArgumentException('Código duplicado en el archivo: '.$id);
            $ids[$key]=true;$row[$cols[0]]=$id;$rows[]=$row;
        }
        if(!$rows)throw new InvalidArgumentException('El archivo no contiene registros.');
        return $rows;
    }
    public static function model(PDO $db,string $entity): Repositorio {
        return match($entity){'tiendas'=>new Tienda($db),'titulos'=>new Titulo($db),'editoriales'=>new Editorial($db),default=>throw new InvalidArgumentException('Módulo inválido.')};
    }
    public static function execute(PDO $db,string $entity,array $rows): array {
        $model=self::model($db,$entity);$activity=new Activity($db);$out=[];
        if(!$activity->available())throw new RecordConflict('Instala bm-extension.sql antes de importar registros.');
        foreach($rows as $i=>$row){
            $id=$row[self::COLUMNS[$entity][0]];
            try{
                if($model->getById($id))throw new InvalidArgumentException('Código existente; no se sobrescribe.');
                $activity->run($entity,'create',$id,null,fn()=>$model->create($row));
                $out[]=['id'=>$id,'ok'=>true,'message'=>'Creado'];
            }catch(InvalidArgumentException|RecordConflict $ex){$out[]=['id'=>$id,'ok'=>false,'message'=>$ex->getMessage()];}
             catch(PDOException $ex){error_log($ex->getMessage());$out[]=['id'=>$id,'ok'=>false,'message'=>'No se pudo insertar el registro.'];}
        }
        return $out;
    }
}
