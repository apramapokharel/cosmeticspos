<?php
// Database configuration
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', '');
define('DB_NAME', 'cosmetic_pos');

// Start session
session_start();

// Database connection
function getDB() {
    static $conn = null;
    
    if ($conn === null) {
        $conn = new mysqli(DB_HOST, DB_USER, DB_PASS, DB_NAME);
        
        if ($conn->connect_error) {
            die("Database connection failed: " . $conn->connect_error);
        }
        
        $conn->set_charset("utf8mb4");
    }
    
    return $conn;
}

// Check if user is logged in
function checkLogin() {
    if (!isset($_SESSION['user_id'])) {
        header('Location: index.php');
        exit;
    }
    return $_SESSION;
}

// Check if user is admin
function checkAdmin() {
    if (!isset($_SESSION['role']) || $_SESSION['role'] !== 'admin') {
        header('Location: dashboard.php');
        exit;
    }
}

// Simple query helper
function dbQuery($sql, $params = []) {
    $db = getDB();
    $stmt = $db->prepare($sql);
    
    if (!$stmt) {
        die("Prepare failed: " . $db->error);
    }
    
    if (!empty($params)) {
        $types = '';
        foreach ($params as $param) {
            if (is_int($param)) {
                $types .= 'i';
            } elseif (is_float($param)) {
                $types .= 'd';
            } else {
                $types .= 's';
            }
        }
        $stmt->bind_param($types, ...$params);
    }
    
    $stmt->execute();
    return $stmt;
}

// Fetch all rows
function dbFetchAll($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    $result = $stmt->get_result();
    return $result->fetch_all(MYSQLI_ASSOC);
}

// Fetch single row
function dbFetchOne($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    $result = $stmt->get_result();
    return $result->fetch_assoc();
}

// Insert and return ID
function dbInsert($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    return $stmt->insert_id;
}

// Update/Delete
function dbExecute($sql, $params = []) {
    $stmt = dbQuery($sql, $params);
    return $stmt->affected_rows;
}

// Generate order number
function generateOrderNumber() {
    return 'CS' . date('Ymd') . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
}

// Calculate cart totals
function calculateCartTotals($cart, $overallDiscount = null) {
    $subtotal = 0;
    $totalItemDiscount = 0;
    
    foreach ($cart as $item) {
        $itemSubtotal = $item['price'] * $item['quantity'];
        $subtotal += $itemSubtotal;
        $totalItemDiscount += $item['discount_amount'] ?? 0;
    }
    
    $afterItemDiscount = $subtotal - $totalItemDiscount;
    
    $overallDiscountAmount = 0;
    if ($overallDiscount) {
        if ($overallDiscount['type'] === 'percent') {
            $overallDiscountAmount = $afterItemDiscount * ($overallDiscount['value'] / 100);
        } else {
            $overallDiscountAmount = min($afterItemDiscount, $overallDiscount['value']);
        }
    }
    
    $afterOverallDiscount = $afterItemDiscount - $overallDiscountAmount;
    $tax = $afterOverallDiscount * 0.08;
    $total = $afterOverallDiscount + $tax;
    
    return [
        'subtotal' => $subtotal,
        'item_discount' => $totalItemDiscount,
        'after_item_discount' => $afterItemDiscount,
        'overall_discount' => $overallDiscountAmount,
        'after_overall_discount' => $afterOverallDiscount,
        'tax' => $tax,
        'total' => $total
    ];
}
?>