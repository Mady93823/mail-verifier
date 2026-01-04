<?php
require_once '../includes/functions.php';
secure_session_start();
session_destroy();
redirect('login.php');
