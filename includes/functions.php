<?php
// includes/functions.php

require_once __DIR__ . '/env_loader.php';
load_env(__DIR__ . '/../.env');

function load_config() {
    $config_path = __DIR__ . '/../config.ini';
    if (file_exists($config_path)) {
        return parse_ini_file($config_path, true);
    }
    return [];
}

require_once __DIR__ . '/db_functions.php';

function secure_session_start() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.use_only_cookies', 1);
        ini_set('session.cookie_secure', isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on'); 
        ini_set('session.cookie_samesite', 'Strict');
        
        session_start();
        
        // Regenerate ID periodically to prevent fixation
        if (!isset($_SESSION['last_regeneration'])) {
            session_regenerate_id(true);
            $_SESSION['last_regeneration'] = time();
        } else {
            $interval = 60 * 30; // 30 minutes
            if (time() - $_SESSION['last_regeneration'] >= $interval) {
                session_regenerate_id(true);
                $_SESSION['last_regeneration'] = time();
            }
        }
    }
}

function generate_csrf_token() {
    if (empty($_SESSION['csrf_token'])) {
        $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
    }
    return $_SESSION['csrf_token'];
}

function verify_csrf_token($token) {
    if (!isset($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $token)) {
        die("CSRF validation failed.");
    }
}

function is_logged_in() {
    return isset($_SESSION['admin_id']);
}

function require_login() {
    if (!is_logged_in()) {
        header("Location: login.php");
        exit;
    }
}

function redirect($url) {
    header("Location: $url");
    exit;
}

function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

function set_flash_message($type, $message) {
    $_SESSION['flash'] = ['type' => $type, 'message' => $message];
}

function get_flash_message() {
    if (isset($_SESSION['flash'])) {
        $flash = $_SESSION['flash'];
        unset($_SESSION['flash']);
        return $flash;
    }
    return null;
}

function base_url($path = '') {
    $url = getenv('APP_URL');
    if (!$url) {
        $config = load_config();
        $url = $config['app']['url'] ?? 'http://localhost';
    }
    $url = rtrim($url, '/');
    return $url . '/' . ltrim($path, '/');
}

function log_student_activity($student_id, $action, $details = null) {
    try {
        $pdo = get_db_connection();
        $ip = $_SERVER['REMOTE_ADDR'] ?? 'CLI';
        $stmt = $pdo->prepare("INSERT INTO student_logs (student_id, action, details, ip_address) VALUES (?, ?, ?, ?)");
        $stmt->execute([$student_id, $action, $details, $ip]);
    } catch (Exception $e) {
        // Silently fail logging to not disrupt main flow
    }
}
