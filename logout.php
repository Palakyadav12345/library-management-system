<?php
require_once __DIR__ . '/../includes/functions.php';

$_SESSION = [];
session_destroy();

session_start();
flash_set('success', 'You have been logged out.');
redirect('/auth/login.php');
