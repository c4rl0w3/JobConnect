<?php
require_once __DIR__ . '/../includes/session.php';
$_SESSION = []; session_destroy();
redirect(BASE_URL . 'index.php');
