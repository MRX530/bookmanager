<?php require_once __DIR__.'/icons.php'; ?>
<!doctype html>
<html lang="es" data-bs-theme="light">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <link rel="icon" type="image/svg+xml" href="<?=e($root)?>assets/favicon.svg">
    <title><?=e($pageTitle)?> · BookManager</title>
    <script src="<?=e($root)?>assets/theme.js?v=3"></script>
    <link rel="stylesheet" href="<?=e($root)?>assets/bootstrap.min.css">
    <link rel="stylesheet" href="<?=e($root)?>assets/app.css?v=3">
</head>
<body>
<a class="visually-hidden-focusable skip-link" href="#main-content">Saltar al contenido</a>
<div class="app-shell">
<aside class="sidebar">
    <a class="brand" href="<?=e($root)?>index.php">
        <span class="brand-mark"><?=bmIcon('book')?></span>
        <span>BookManager<small>Gestión de librería</small></span>
    </a>
    <div class="nav-caption">MENÚ PRINCIPAL</div>
    <nav aria-label="Menú principal" class="nav flex-column">
    <?php foreach (['inicio'=>['Inicio','index.php','home'],'tiendas'=>['Tiendas','views/tiendas/index.php','store'],'titulos'=>['Títulos','views/titulos/index.php','book']] as $key=>$nav): ?>
        <a class="nav-link <?=$section===$key?'active':''?>" <?=$section===$key?'aria-current="page"':''?> href="<?=e($root.$nav[1])?>"><?=bmIcon($nav[2])?> <span><?=e($nav[0])?></span></a>
    <?php endforeach; ?>
    </nav>
    <div class="sidebar-footer"><span class="footer-mark"></span><div>BookManager <small>Proyecto académico</small></div></div>
</aside>
<main class="main" id="main-content">
    <header class="topbar">
        <div class="breadcrumb-label"><span>BookManager</span><span class="breadcrumb-separator">/</span><strong><?=e($pageTitle)?></strong></div>
        <div class="toolbar">
            <div class="theme-switch" role="group" aria-label="Tema de apariencia">
                <button type="button" data-theme-choice="light" aria-pressed="true" aria-label="Modo claro" title="Modo claro"><?=bmIcon('sun')?><span>Claro</span></button>
                <button type="button" data-theme-choice="dark" aria-pressed="false" aria-label="Modo oscuro" title="Modo oscuro"><?=bmIcon('moon')?><span>Oscuro</span></button>
            </div>
            <?php if(auth()->active()): ?>
                <form method="post" action="<?=e($root)?>logout.php" class="m-0"><input type="hidden" name="csrf" value="<?=e(csrf())?>"><button type="submit" class="btn btn-sm btn-outline-secondary">Cerrar sesión</button></form>
            <?php else: ?>
                <a class="btn btn-sm btn-outline-secondary admin-link" href="<?=e($root)?>login.php"><?=bmIcon('lock')?> Administrar</a>
            <?php endif; ?>
        </div>
    </header>
    <div class="content container-fluid">
    <?php if(isset($_SESSION['flash'])): ?><div class="alert alert-success" role="status"><?=e($_SESSION['flash'])?></div><?php unset($_SESSION['flash']); endif; ?>
