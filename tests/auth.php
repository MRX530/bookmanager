<?php
declare(strict_types=1);
require __DIR__.'/../models/Auth.php';
session_start();
function expectAuth(bool $ok,string $msg):void { if(!$ok)throw new RuntimeException($msg); }
$hash=password_hash('test-only-credential',PASSWORD_DEFAULT);
$a=new Auth($hash);
expectAuth(!(new Auth(''))->configured(),'Ausencia de clave debe bloquear escrituras');
expectAuth(!$a->active(),'Sesión inicial no autenticada');
expectAuth(!$a->login('wrong'),'Clave incorrecta rechazada');
expectAuth($a->login('test-only-credential'),'Clave válida');
expectAuth($a->active(),'Sesión activa');
$_SESSION['admin_last']=time()-1801;
expectAuth(!$a->active(),'Caducidad por inactividad');
for($i=0;$i<5;$i++)expectAuth(!$a->login('wrong'),'Intento inválido');
expectAuth($a->blocked()&&!$a->login('test-only-credential'),'Bloqueo temporal por sesión');
$_SESSION['admin_block_until']=time()-1;
expectAuth($a->login('test-only-credential'),'Desbloqueo');
$a->logout();
expectAuth(!$a->active(),'Cierre de sesión');
echo "OK autenticación, caducidad, bloqueo y cierre de sesión\n";
