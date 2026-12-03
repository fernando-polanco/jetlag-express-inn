<?php

declare(strict_types=1);

require_once __DIR__ . '/../includes/bootstrap.php';

Security::requirePost();
Security::logout();
Security::flash('success', 'Cerraste sesión correctamente.');
Security::redirect('/admin/login.php');
