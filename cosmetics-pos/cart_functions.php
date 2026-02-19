<?php
require_once 'config.php';

/**
 * Add product to cart
 */
function addToCart($productId) {
    $product = dbFetchOne("SELECT * FROM products WHERE id = ? AND status = 'active'", [$productId]);
    
    if (!$product) {
        return ['success' => false, 'error' => 'Product not found'];
    }
    
    // Check if product already in cart
    $quantity = 0;
    $found = false;
    $newCart = [];
    
    foreach ($_SESSION['cart'] as $item) {
        if ($item['id'] == $productId && !$found) {
            if ($item['quantity'] < $product['stock']) {
                $item['quantity']++;
                $quantity = $item['quantity'];
                
                // Recalculate discount amount if discount exists
                if ($item['discount_percent'] > 0) {
                    $item['discount_amount'] = ($item['price'] * $item['quantity']) * ($item['discount_percent'] / 100);
                }
                
                $found = true;
            } else {
                return ['success' => false, 'error' => "Only {$product['stock']} available in stock"];
            }
        }
        $newCart[] = $item;
    }
    
    $_SESSION['cart'] = $newCart;
    
    // Add new item to cart
    if (!$found) {
        if ($product['stock'] > 0) {
            $_SESSION['cart'][] = [
                'id' => $product['id'],
                'name' => $product['name'],
                'price' => $product['price'],
                'brand' => $product['brand'],
                'quantity' => 1,
                'icon' => $product['icon'],
                'discount_percent' => 0,
                'discount_amount' => 0
            ];
            $quantity = 1;
        } else {
            return ['success' => false, 'error' => "{$product['name']} is out of stock"];
        }
    }
    
    $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
    
    return [
        'success' => true,
        'cart' => $_SESSION['cart'],
        'totals' => $totals,
        'quantity' => $quantity
    ];
}

/**
 * Update product quantity in cart
 */
function updateCartQuantity($productId, $change) {
    $newCart = [];
    
    foreach ($_SESSION['cart'] as $item) {
        if ($item['id'] == $productId) {
            $item['quantity'] += $change;
            
            // Only add item if quantity is greater than 0
            if ($item['quantity'] > 0) {
                // Recalculate discount amount based on new quantity if discount exists
                if ($item['discount_percent'] > 0) {
                    $item['discount_amount'] = ($item['price'] * $item['quantity']) * ($item['discount_percent'] / 100);
                }
                $newCart[] = $item;
            }
        } else {
            $newCart[] = $item;
        }
    }
    
    $_SESSION['cart'] = $newCart;
    
    $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
    
    return [
        'success' => true,
        'cart' => $_SESSION['cart'],
        'totals' => $totals
    ];
}

/**
 * Apply discount to specific item
 */
function applyItemDiscount($productId, $discountType, $discountValue) {
    $found = false;
    $newCart = [];
    
    foreach ($_SESSION['cart'] as $item) {
        if ($item['id'] == $productId && !$found) {
            $itemTotal = $item['price'] * $item['quantity'];
            
            // Apply discount only to this specific item
            if ($discountType === 'percent') {
                $discountPercent = min(100, max(0, (float)$discountValue));
                $item['discount_percent'] = $discountPercent;
                $item['discount_amount'] = $itemTotal * ($discountPercent / 100);
            } else {
                // For fixed amount, ensure it doesn't exceed item total
                $discountAmount = max(0, (float)$discountValue);
                if ($discountAmount > $itemTotal) {
                    return [
                        'success' => false, 
                        'error' => "Discount amount (Rs." . number_format($discountAmount, 2) . ") cannot exceed item total (Rs." . number_format($itemTotal, 2) . ")"
                    ];
                }
                $item['discount_amount'] = $discountAmount;
                $item['discount_percent'] = ($discountAmount / $itemTotal) * 100;
            }
            $found = true;
        }
        $newCart[] = $item;
    }
    
    $_SESSION['cart'] = $newCart;
    
    return ['success' => $found];
}

/**
 * Apply overall discount to entire cart
 */
function applyOverallDiscount($discountType, $discountValue) {
    // Calculate subtotal after item discounts
    $subtotal = 0;
    $totalItemDiscount = 0;
    
    foreach ($_SESSION['cart'] as $item) {
        $itemSubtotal = $item['price'] * $item['quantity'];
        $subtotal += $itemSubtotal;
        $totalItemDiscount += $item['discount_amount'] ?? 0;
    }
    
    $afterItemDiscount = $subtotal - $totalItemDiscount;
    
    // Validate overall discount
    if ($discountType === 'amount') {
        $discountAmount = (float)$discountValue;
        if ($discountAmount > $afterItemDiscount) {
            return [
                'success' => false,
                'error' => "Overall discount (Rs." . number_format($discountAmount, 2) . ") cannot exceed cart total after item discounts (Rs." . number_format($afterItemDiscount, 2) . ")"
            ];
        }
    }
    
    $_SESSION['overall_discount'] = [
        'type' => $discountType,
        'value' => (float)$discountValue
    ];
    
    return ['success' => true];
}

/**
 * Clear all items from cart
 */
function clearCart() {
    $_SESSION['cart'] = [];
    $_SESSION['overall_discount'] = null;
    
    return ['success' => true];
}

/**
 * Get cart summary
 */
function getCartSummary() {
    $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
    
    return [
        'cart' => $_SESSION['cart'],
        'totals' => $totals,
        'item_count' => count($_SESSION['cart'])
    ];
}
?>
