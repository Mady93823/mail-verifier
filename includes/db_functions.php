<?php

/**
 * Database connection and helper functions
 */

function get_db_connection() {
    static $pdo = null;
    if ($pdo === null) {
        // Try to get from ENV first
        $host = getenv('DB_HOST');
        $dbname = getenv('DB_NAME');
        $username = getenv('DB_USER');
        $password = getenv('DB_PASS');

        // Fallback to config.ini if ENV not set
        if (!$host || !$dbname || !$username) {
            if (function_exists('load_config')) {
                $config = load_config();
                $db_config = $config['database'];
                $host = $host ?: $db_config['host'];
                $dbname = $dbname ?: $db_config['dbname'];
                $username = $username ?: $db_config['username'];
                $password = $password !== false ? $password : $db_config['password']; // Password can be empty string
            }
        }

        $dsn = "mysql:host={$host};dbname={$dbname};charset=utf8mb4";
        $options = [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,
        ];
        
        try {
            $pdo = new PDO($dsn, $username, $password, $options);
        } catch (PDOException $e) {
            die("Database connection failed: " . htmlspecialchars($e->getMessage()));
        }
    }
    return $pdo;
}

function get_setting($key, $default = '') {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT setting_value FROM settings WHERE setting_key = ?");
    $stmt->execute([$key]);
    $result = $stmt->fetchColumn();
    return $result !== false ? $result : $default;
}

function update_setting($key, $value) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("INSERT INTO settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = ?");
    $stmt->execute([$key, $value, $value]);
}

// Student related DB functions
function get_student_by_email($email) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM students WHERE email = ?");
    $stmt->execute([$email]);
    return $stmt->fetch();
}

function create_student($name, $email) {
    $pdo = get_db_connection();
    $token = bin2hex(random_bytes(32));
    $stmt = $pdo->prepare("INSERT INTO students (name, email, verification_token) VALUES (?, ?, ?)");
    $stmt->execute([$name, $email, $token]);
    return $pdo->lastInsertId();
}

function queue_email($student_id, $status = 'pending') {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("INSERT INTO email_queue (student_id, status) VALUES (?, ?)");
    $stmt->execute([$student_id, $status]);
}

function is_email_registered($email, $exclude_id = null) {
    $pdo = get_db_connection();
    if ($exclude_id) {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ? AND id != ?");
        $stmt->execute([$email, $exclude_id]);
    } else {
        $stmt = $pdo->prepare("SELECT id FROM students WHERE email = ?");
        $stmt->execute([$email]);
    }
    return $stmt->fetch() !== false;
}

function update_student($id, $name, $email) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("UPDATE students SET name = ?, email = ? WHERE id = ?");
    return $stmt->execute([$name, $email, $id]);
}

function delete_student($id) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("DELETE FROM students WHERE id = ?");
    return $stmt->execute([$id]);
}

function queue_resend($student_id) {
    $pdo = get_db_connection();
    // Add to queue
    queue_email($student_id, 'pending');
    // Update student status
    $stmt = $pdo->prepare("UPDATE students SET status = 'pending' WHERE id = ?");
    $stmt->execute([$student_id]);
}

function get_all_students_for_export() {
    $pdo = get_db_connection();
    $stmt = $pdo->query("SELECT id, name, email, status, sent_at, opened_at, verified_at, created_at FROM students");
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}

// Dashboard Functions
function get_student_stats() {
    $pdo = get_db_connection();
    $stmt = $pdo->query("SELECT 
        COUNT(*) as total,
        SUM(CASE WHEN status = 'verified' THEN 1 ELSE 0 END) as verified,
        SUM(CASE WHEN status = 'sent' THEN 1 ELSE 0 END) as sent,
        SUM(CASE WHEN status = 'pending' THEN 1 ELSE 0 END) as pending,
        SUM(CASE WHEN status = 'failed' THEN 1 ELSE 0 END) as failed,
        SUM(CASE WHEN opened_at IS NOT NULL THEN 1 ELSE 0 END) as opened
    FROM students");
    return $stmt->fetch();
}

function get_recent_students($limit = 5) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM students ORDER BY id DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

function get_non_verified_students($limit = 5) {
    $pdo = get_db_connection();
    $stmt = $pdo->prepare("SELECT * FROM students WHERE status != 'verified' ORDER BY id DESC LIMIT ?");
    $stmt->bindValue(1, $limit, PDO::PARAM_INT);
    $stmt->execute();
    return $stmt->fetchAll();
}

// Student List Functions
function count_students($search = '', $filter = '') {
    $pdo = get_db_connection();
    $where_clauses = [];
    $params = [];

    if ($search) {
        $where_clauses[] = "(name LIKE ? OR email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($filter) {
        $where_clauses[] = "status = ?";
        $params[] = $filter;
    }

    $where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
    $stmt = $pdo->prepare("SELECT COUNT(*) FROM students $where_sql");
    $stmt->execute($params);
    return $stmt->fetchColumn();
}

function get_students($limit = 20, $offset = 0, $search = '', $filter = '') {
    $pdo = get_db_connection();
    $where_clauses = [];
    $params = [];

    if ($search) {
        $where_clauses[] = "(name LIKE ? OR email LIKE ?)";
        $params[] = "%$search%";
        $params[] = "%$search%";
    }

    if ($filter) {
        $where_clauses[] = "status = ?";
        $params[] = $filter;
    }

    $where_sql = $where_clauses ? 'WHERE ' . implode(' AND ', $where_clauses) : '';
    $sql = "SELECT * FROM students $where_sql ORDER BY id DESC LIMIT ? OFFSET ?";
    
    $stmt = $pdo->prepare($sql);
    // Bind parameters manually for LIMIT/OFFSET as they need to be INT
    $param_index = 1;
    foreach ($params as $param) {
        $stmt->bindValue($param_index++, $param);
    }
    $stmt->bindValue($param_index++, $limit, PDO::PARAM_INT);
    $stmt->bindValue($param_index++, $offset, PDO::PARAM_INT);
    
    $stmt->execute();
    return $stmt->fetchAll();
}
