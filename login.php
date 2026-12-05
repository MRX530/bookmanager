<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
$root=''; $section=''; $pageTitle='Acceso administrativo'; $error=null;
header('Cache-Control: no-store');
if (auth()->active()) { header('Location: index.php',true,303); exit; }
if (isPost()) {
    verifyCsrf();
    $password=$_POST['password']??'';
    $rate=null;$key='';$allowed=true;
    if(auth()->configured()&&!auth()->blocked()){
        require_once __DIR__.'/models/LoginRate.php';
        $candidate=new LoginRate(connection());
        if($candidate->available()){
            $rate=$candidate;$key=auth()->rateKey((string)($_SERVER['REMOTE_ADDR']??'unknown'));
            $allowed=$rate->consume($key);
        }
    }
    if ($allowed && is_string($password) && auth()->login($password)) {
        if($rate!==null)$rate->clear($key);
        $_SESSION['flash']='Sesión administrativa iniciada.';
        header('Location: index.php',true,303); exit;
    }
    $error=!$allowed?'Demasiados intentos. Intenta nuevamente en cinco minutos.':(auth()->blocked()?'Demasiados intentos. Intenta nuevamente en dos minutos.':'No se pudo iniciar sesión.');
    http_response_code(!$allowed||auth()->blocked()?429:401);
}
require __DIR__.'/includes/header.php'; ?>
<div class="pagehead"><div><div class="eyebrow">Acceso seguro</div><h1>Administración</h1><p class="sub">La consulta del catálogo es pública. Para modificar registros, inicia sesión.</p></div></div>
<div class="panel" style="max-width:520px">
<?php if(!auth()->configured()): ?><div class="alert alert-warning">El acceso administrativo todavía no está configurado. Contacta al responsable del portal.</div>
<?php else: ?>
<?php if($error): ?><div class="alert alert-danger" role="alert"><?=e($error)?></div><?php endif; ?>
<form method="post"><input type="hidden" name="csrf" value="<?=e(csrf())?>">
<label class="form-label" for="password">Contraseña administrativa</label>
<input type="password" class="form-control mb-3" id="password" name="password" required autocomplete="current-password" maxlength="1024">
<button type="submit" class="btn btn-primary">Iniciar sesión</button>
<a class="btn btn-outline-secondary" href="index.php">Volver al catálogo</a></form>
<?php endif; ?></div>
<?php require __DIR__.'/includes/footer.php'; ?>
