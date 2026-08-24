<?php
require_once __DIR__ . '/../config/bootstrap.php';
do_logout();
redirect('/admin/login.php');
