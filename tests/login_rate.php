<?php
declare(strict_types=1);
require __DIR__.'/../config/database.php';
require __DIR__.'/../models/LoginRate.php';
if(getenv('BOOKMANAGER_TEST')!=='1')throw new RuntimeException('Solo CI');
$db=(new Database())->connect();$r=new LoginRate($db);$key=hash('sha256','isolated-ci');
function rateExpect(bool $ok,string $label):void{if(!$ok)throw new RuntimeException($label);echo "OK $label\n";}
rateExpect($r->available(),'Limitador instalado');
try {
 for($i=0;$i<12;$i++)rateExpect($r->consume($key),'Intento permitido '.($i+1));
 rateExpect(!$r->consume($key),'Bloqueo compartido entre sesiones');
 $s=$db->prepare('UPDATE bm_login_rate SET window_start=DATE_SUB(UTC_TIMESTAMP(),INTERVAL 6 MINUTE) WHERE client_key=?');$s->execute([$key]);
 rateExpect($r->consume($key),'Ventana expirada');
 $r->clear($key);
 rateExpect($r->consume($key),'Reinicio tras acceso válido');
}finally{$r->clear($key);}
