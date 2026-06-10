<?php
require_once __DIR__ . '/../lib.php';
do_logout();
header('Location: /admin/login.php');
exit;
