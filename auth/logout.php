<?php
// Sign out: clear and destroy the session.
require_once __DIR__ . '/../includes/helpers.php';

$_SESSION = [];
session_destroy();

redirect('login.php');
