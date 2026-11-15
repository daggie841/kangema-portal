<?php
require_once __DIR__ . '/../config/bootstrap.php';
require_once __DIR__ . '/../includes/parent_auth.php';

parent_sign_out();
flash_set('success', 'You have signed out of the parent portal.');
redirect('/parent/login.php');
