<?php
require_once __DIR__ . '/functions.php';

if (!is_logged_in()) {
    set_flash_message('warning', 'Silakan login terlebih dahulu.');
    redirect('/auth/login.php');
}

if (!is_shelter()) {
    set_flash_message('danger', 'Halaman ini hanya untuk akun shelter.');
    redirect('/index.php');
}