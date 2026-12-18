<?php
declare(strict_types=1);
require_once dirname(__DIR__).'/lib/public-display.php';
if(!isset($admin,$tab)){http_response_code(404);exit;}
$navGroups=le_admin_navigation($admin);
$adminTitle=['post_edit'=>'Edytor wpisu','page_edit'=>'Edytor podstrony','home'=>'Strona główna'][$tab]??'Panel';
$adminGroup='Panel';
$navTab=['post_edit'=>'posts','page_edit'=>'pages'][$tab]??$tab;
foreach($navGroups as $group=>$rows)foreach($rows as $row)if($row[0]===$navTab){$adminGroup=$group;if($navTab===$tab)$adminTitle=$row[2];}
$profileName=trim((string)$admin['display_name'])?:$admin['username'];
?><!doctype html><html lang="<?=e(le_locale())?>"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover"><title><?=e($adminTitle)?> · LevelGameHub PA</title>
<link rel="icon" type="image/png" href="/assets/hub/icon-192.png"><link rel="stylesheet" href="/assets/css/admin.css?v=131"><link rel="stylesheet" href="/assets/css/workspace.css?v=131"><link rel="stylesheet" href="/assets/hub/admin-hub.css?v=1611"><?php le_i18n_assets();?></head>
<body class="admin-body pa-hub" data-admin-user="<?=(int)$admin['id']?>">
<a class="skip-link" href="#admin-content">Przejdź do treści</a><div class="admin-overlay" data-admin-overlay></div>
<aside class="sidebar" id="admin-sidebar"><div class="pa-brand-row"><a class="pa-home-brand" href="/"><?=e(lgh_public_host(le_public_base()))?></a><button type="button" class="sidebar-close" data-admin-close aria-label="Zamknij menu">×</button></div>
<button class="sidebar-search" type="button" data-command-open><span aria-hidden="true">⌕</span> Szukaj w panelu <kbd>Ctrl K</kbd></button>
<div class="pa-sidebar-scroll" tabindex="0" role="region" aria-label="Menu panelu"><nav class="admin-nav" aria-label="Nawigacja panelu"><?php foreach($navGroups as $group=>$items):?><div class="nav-section"><div class="nav-section-title"><?=e($group)?></div><?php foreach($items as $n):$active=$navTab===$n[0];?><a class="side-link <?=$active?'active':''?>" <?=$active?'aria-current="page"':''?> href="<?=e(admin_url($n[0]))?>"><span class="pa-nav-icon" aria-hidden="true"><?=e($n[1])?></span><?=e(le_text($n[2]))?></a><?php if($n[0]==='forum'&&$active)require __DIR__.'/forum-sidebar.php';?><?php endforeach;?></div><?php endforeach;?></nav>
<div class="sidebar-bottom"><a class="side-link" href="/">Podgląd Huba</a><?php if((int)$admin['role_id']===1):?><a class="side-link" href="/admin/levelgame-id.php">LevelGame ID</a><a class="side-link" href="/admin/suite.php">Narzędzia CMS</a><?php endif;?><div class="sidebar-version">LevelEngine Network <b><?=e(LEVELENGINE_CMS_VERSION)?></b></div></div></div></aside>
<main class="admin-main"><header class="topbar pa-topbar"><button class="admin-menu-toggle" type="button" aria-label="Otwórz menu" aria-controls="admin-sidebar" aria-expanded="false"><span></span><span></span><span></span></button>
<div class="topbar-title"><div class="pa-group"><?=e($adminGroup)?></div><h1><?=e($adminTitle)?></h1></div>
<div class="pa-top-actions"><button class="topbar-action" type="button" data-command-open aria-label="Szukaj w panelu">⌕</button><button class="topbar-action pa-density" type="button" data-density-toggle aria-pressed="false" aria-label="Widok kompaktowy">↕</button><a class="btn pa-public" href="/">Otwórz Hub</a>
<details class="pa-user-menu"><summary><span class="pa-user-initial" aria-hidden="true"><?=e(mb_strtoupper(mb_substr($profileName,0,1)))?></span><span class="pa-user-label"><b><?=e($profileName)?></b><small><?=e($admin['role_name'])?></small></span></summary><div class="pa-user-popover"><a href="/hub/profil">Mój profil</a><a href="/account/security">Bezpieczeństwo konta</a><form method="post" action="/logout"><?=csrf_field()?><button type="submit">Wyloguj się</button></form></div></details></div></header>
<div class="admin-content" id="admin-content"><?php if($flash):?><div class="toast success" role="status"><?=e($flash)?></div><?php endif;if($error):?><div class="toast danger" role="alert"><?=e($error)?></div><?php endif;?>
