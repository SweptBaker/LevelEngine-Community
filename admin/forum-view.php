<?php
declare(strict_types=1);
if(!isset($admin)||!lf_mod($admin)||lg_site_profile()!=='network'){http_response_code(403);exit('Brak dostępu.');}
require_once __DIR__.'/../lib/forum-admin.php';lf_admin_render($admin);
