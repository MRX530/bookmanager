<?php
declare(strict_types=1);
require_once __DIR__.'/../config/database.php';
require_once __DIR__.'/../models/Tienda.php';
require_once __DIR__.'/../models/Titulo.php';
ini_set('display_errors','0');
ini_set('log_errors','1');
session_set_cookie_params(['httponly'=>true,'samesite'=>'Lax','secure'=>!empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off']);
session_start();
function e(mixed $value): string { return htmlspecialchars((string)$value, ENT_QUOTES | ENT_SUBSTITUTE,'UTF-8'); }
function csrf(): string { return $_SESSION['csrf'] ??= bin2hex(random_bytes(32)); }
function verifyCsrf(): void {
    if (!is_string($_POST['csrf'] ?? null) || !hash_equals(csrf(),$_POST['csrf'])) { http_response_code(403); exit('Solicitud inválida. Vuelve al formulario.'); }
}
function isPost(): bool { return ($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST'; }
function go(string $message): never { $_SESSION['flash']=$message; header('Location: index.php',true,303); exit; }
function idFromRequest(): string {
    $id = $_GET['id'] ?? '';
    if (!is_string($id) || trim($id)==='' || strlen($id)>48) { http_response_code(400); exit('Identificador inválido.'); }
    return $id;
}
function friendlyError(PDOException $ex): string {
    error_log($ex->getMessage());
    return (string)$ex->getCode() === '23000' ? 'No se pudo guardar o eliminar: identificador duplicado o registro relacionado.' : 'No se pudo completar la operación en la base de datos.';
}
function connection(): PDO {
    try { return (new Database())->connect(); }
    catch (PDOException $ex) { error_log($ex->getMessage()); http_response_code(503); exit('Base de datos no disponible. Verifica la configuración de BookManager.'); }
}
function field(string $key,string $label,array $data, string $type='text',bool $required=false,int $max=100,string $extra=''): void { ?>
    <div class="col-md-6"><label class="form-label" for="<?=e($key)?>"><?=e($label)?><?= $required?' *':'' ?></label><input class="form-control" id="<?=e($key)?>" name="<?=e($key)?>" type="<?=e($type)?>" value="<?=e(is_scalar($data[$key]??null)?$data[$key]:'')?>" <?= $required?'required':'' ?> <?= $type==='text'?'maxlength="'.$max.'"':'' ?> <?=$extra?>></div>
<?php }
