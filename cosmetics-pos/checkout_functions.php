<?php
require_once 'config.php';

/**
 * Process checkout and create order
 */
function processCheckout($paymentMethod, $cashReceived = 0, $userId) {
    // Validate cart
    if (empty($_SESSION['cart'])) {
        return ['success' => false, 'error' => 'Cart is empty'];
    }
    
    // Calculate totals
    $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
    
    // Validate cash payment
    $changeAmount = 0;
    if ($paymentMethod === 'cash') {
        $cashReceived = (float)$cashReceived;
        $changeAmount = $cashReceived - $totals['total'];
        
        if ($cashReceived < $totals['total']) {
            return ['success' => false, 'error' => 'Insufficient cash received'];
        }
    }
    
    // Start database transaction
    $db = getDB();
    $db->begin_transaction();
    
    try {
        // Generate order number
        $orderNumber = generateOrderNumber();
        
        // Insert order
        $orderSql = "INSERT INTO orders (order_number, subtotal, tax, total, final_total, 
                    overall_discount_percent, overall_discount_amount, payment_method, 
                    cash_received, change_amount, staff_id) 
                    VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
        
        $overallDiscountPercent = ($_SESSION['overall_discount']['type'] ?? '') === 'percent' ? 
                                 $_SESSION['overall_discount']['value'] : 0;
        
        $orderId = dbInsert($orderSql, [
            $orderNumber,
            $totals['subtotal'],
            $totals['tax'],
            $totals['total'],
            $totals['total'],
            $overallDiscountPercent,
            $totals['overall_discount'],
            $paymentMethod,
            $cashReceived,
            $changeAmount,
            $userId
        ]);
        
        // Insert order items and update stock
        foreach ($_SESSION['cart'] as $item) {
            $itemSubtotal = $item['price'] * $item['quantity'];
            $itemDiscountedPrice = $item['price'] * (1 - $item['discount_percent'] / 100) - 
                                  ($item['discount_amount'] / $item['quantity']);
            $itemFinalTotal = $itemSubtotal - $item['discount_amount'];
            
            // Insert order item
            $itemSql = "INSERT INTO order_items (order_id, product_id, product_name, quantity, price, 
                       discount_percent, discount_amount, discounted_price, total, final_total) 
                       VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
            dbExecute($itemSql, [
                $orderId,
                $item['id'],
                $item['name'],
                $item['quantity'],
                $item['price'],
                $item['discount_percent'],
                $item['discount_amount'],
                $itemDiscountedPrice,
                $itemSubtotal,
                $itemFinalTotal
            ]);
            
            // Update product stock
            $updateSql = "UPDATE products SET stock = stock - ? WHERE id = ? AND stock >= ?";
            $affected = dbExecute($updateSql, [$item['quantity'], $item['id'], $item['quantity']]);
            
            if ($affected === 0) {
                throw new Exception("Insufficient stock for {$item['name']}");
            }
        }
        
        // Commit transaction
        $db->commit();
        
        // Clear cart
        $_SESSION['cart'] = [];
        $_SESSION['overall_discount'] = null;
        
        return [
            'success' => true,
            'order_id' => $orderId,
            'order_number' => $orderNumber,
            'message' => 'Sale completed successfully'
        ];
        
    } catch (Exception $e) {
        // Rollback on error
        $db->rollback();
        
        return [
            'success' => false,
            'error' => 'Checkout failed: ' . $e->getMessage()
        ];
    }
}

/**
 * Get order receipt details
 */
function getOrderReceipt($orderId) {
    // Get order details
    $order = dbFetchOne(
        "SELECT o.*, u.full_name as staff_name 
         FROM orders o 
         JOIN users u ON o.staff_id = u.id 
         WHERE o.id = ?", 
        [$orderId]
    );
    
    if (!$order) {
        return null;
    }
    
    // Get order items
    $items = dbFetchAll(
        "SELECT * FROM order_items WHERE order_id = ?", 
        [$orderId]
    );
    
    return [
        'order' => $order,
        'items' => $items
    ];
}

/**
 * Validate payment details
 */
function validatePayment($paymentMethod, $cashReceived, $total) {
    if ($paymentMethod === 'cash') {
        $cashReceived = (float)$cashReceived;
        
        if ($cashReceived < $total) {
            return [
                'valid' => false,
                'error' => 'Insufficient cash received'
            ];
        }
        
        return [
            'valid' => true,
            'change' => $cashReceived - $total
        ];
    }
    
    // For card and online payments
    return ['valid' => true, 'change' => 0];
}
?>
