<?php
declare(strict_types=1);
require_once __DIR__.'/includes/bootstrap.php';
if (!isPost()) { http_response_code(405); header('Allow: POST'); exit('Método no permitido.'); }
verifyCsrf();
auth()->logout();
header('Location: index.php',true,303);
exit;
