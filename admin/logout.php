<?php
require_once __DIR__ . '/_bootstrap.php';

\App\Services\Auth::logoutAdmin();
flash('success', 'Vous êtes déconnecté(e).');
redirect('admin/login.php');
