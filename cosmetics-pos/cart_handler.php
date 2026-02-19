<?php
require_once 'config.php';
require_once 'cart_functions.php';

/**
 * Initialize cart session
 */
function initializeCart() {
    if (!isset($_SESSION['cart'])) $_SESSION['cart'] = [];
    if (!isset($_SESSION['overall_discount'])) $_SESSION['overall_discount'] = null;
    
    // Initialize item discounts - WITHOUT using references
    $tempCart = [];
    foreach ($_SESSION['cart'] as $item) {
        if (!isset($item['discount_percent'])) $item['discount_percent'] = 0;
        if (!isset($item['discount_amount'])) $item['discount_amount'] = 0;
        $tempCart[] = $item;
    }
    $_SESSION['cart'] = $tempCart;
}

/**
 * Handle cart POST requests
 */
function handleCartRequest() {
    if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
        return null;
    }
    
    $isAjax = isset($_POST['ajax']) && $_POST['ajax'] == '1';
    
    // Add to cart
    if (isset($_POST['add_to_cart'])) {
        $productId = (int)$_POST['product_id'];
        $result = addToCart($productId);
        
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
        }
        
        if (!$result['success']) {
            $_SESSION['error'] = $result['error'];
        }
        
        return 'redirect';
    }
    
    // Update quantity
    if (isset($_POST['update_quantity'])) {
        $productId = (int)$_POST['product_id'];
        $change = (int)$_POST['change'];
        $result = updateCartQuantity($productId, $change);
        
        if ($isAjax) {
            header('Content-Type: application/json');
            echo json_encode($result);
            exit;
        }
        
        return 'redirect';
    }
    
    // Apply item discount
    if (isset($_POST['apply_item_discount'])) {
        $productId = (int)$_POST['product_id'];
        $discountType = $_POST['discount_type'];
        $discountValue = (float)$_POST['discount_value'];
        
        $result = applyItemDiscount($productId, $discountType, $discountValue);
        
        if ($isAjax) {
            header('Content-Type: application/json');
            if (!$result['success'] && isset($result['error'])) {
                echo json_encode(['success' => false, 'error' => $result['error']]);
            } else {
                $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
                echo json_encode(['success' => true, 'cart' => $_SESSION['cart'], 'totals' => $totals]);
            }
            exit;
        }
        
        if (!$result['success'] && isset($result['error'])) {
            $_SESSION['error'] = $result['error'];
        }
        
        return 'redirect';
    }
    
    // Clear cart
    if (isset($_POST['clear_cart'])) {
        clearCart();
        return 'redirect';
    }
    
    // Apply overall discount
    if (isset($_POST['apply_overall_discount'])) {
        $discountType = $_POST['overall_discount_type'];
        $discountValue = (float)$_POST['overall_discount_value'];
        
        $result = applyOverallDiscount($discountType, $discountValue);
        
        if ($isAjax) {
            header('Content-Type: application/json');
            if (!$result['success'] && isset($result['error'])) {
                echo json_encode(['success' => false, 'error' => $result['error']]);
            } else {
                $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
                echo json_encode(['success' => true, 'cart' => $_SESSION['cart'], 'totals' => $totals]);
            }
            exit;
        }
        
        if (!$result['success'] && isset($result['error'])) {
            $_SESSION['error'] = $result['error'];
        }
        
        return 'redirect';
    }
    
    return null;
}

/**
 * Render cart items HTML
 */
function renderCartItems() {
    if (empty($_SESSION['cart'])) {
        return '
            <div class="empty-state">
                <i class="fas fa-shopping-cart" style="font-size: 32px; margin-bottom: 12px;"></i>
                <p>No products added yet</p>
                <p style="font-size: 12px;">Click on products to add them</p>
            </div>
        ';
    }
    
    $html = '';
    foreach ($_SESSION['cart'] as $index => $item) {
        $itemSubtotal = $item['price'] * $item['quantity'];
        $itemFinal = $itemSubtotal - $item['discount_amount'];
        
        $html .= '
        <div class="cart-item">
            <div class="cart-item-row">
                <div class="cart-item-info">
                    <div class="cart-item-name">' . htmlspecialchars($item['name']) . '</div>
                    <div class="cart-item-brand">' . htmlspecialchars($item['brand']) . '</div>
                </div>
                <div class="cart-item-quantity">
                    <button type="button" class="quantity-btn" onclick="updateQuantity(' . $item['id'] . ', -1)">-</button>
                    <span>' . $item['quantity'] . '</span>
                    <button type="button" class="quantity-btn" onclick="updateQuantity(' . $item['id'] . ', 1)">+</button>
                </div>
                <div class="cart-item-price">Rs.' . number_format($itemFinal, 2) . '</div>
            </div>
        ';
        
        if ($item['discount_amount'] > 0) {
            $html .= '
            <div class="item-discount-info">
                <i class="fas fa-tag"></i> 
                ' . $item['discount_percent'] . '% (Rs.' . number_format($item['discount_amount'], 2) . ')
            </div>
            ';
        }
        
        $html .= '
            <button class="discount-btn" onclick="openItemDiscountModal(' . $index . ', ' . $item['id'] . ', \'' . addslashes($item['name']) . '\', ' . $itemSubtotal . ', ' . $item['discount_percent'] . ', ' . $item['discount_amount'] . ')">
                <i class="fas fa-tag"></i> Apply Discount
            </button>
        </div>
        ';
    }
    
    return $html;
}

/**
 * Render cart summary HTML
 */
function renderCartSummary() {
    $totals = calculateCartTotals($_SESSION['cart'], $_SESSION['overall_discount']);
    
    $html = '
        <div class="summary-row">
            <span>Subtotal:</span>
            <span>Rs.' . number_format($totals['subtotal'], 2) . '</span>
        </div>
    ';
    
    if ($totals['item_discount'] > 0) {
        $html .= '
        <div class="summary-row summary-discount">
            <span>Item Discounts:</span>
            <span>-Rs.' . number_format($totals['item_discount'], 2) . '</span>
        </div>
        ';
    }
    
    if ($totals['overall_discount'] > 0) {
        $html .= '
        <div class="summary-row summary-discount">
            <span>Overall Discount:</span>
            <span>-Rs.' . number_format($totals['overall_discount'], 2) . '</span>
        </div>
        ';
    }
    
    $html .= '
        <div class="summary-row">
            <span>Tax (8%):</span>
            <span>Rs.' . number_format($totals['tax'], 2) . '</span>
        </div>
        
        <div class="summary-row total" id="total">
            <span>Total:</span>
            <span>Rs.' . number_format($totals['total'], 2) . '</span>
        </div>
        
        <div class="cart-actions">
            <form method="POST" style="flex: 1;">
                <button type="submit" name="clear_cart" class="btn btn-danger" style="width: 100%;"
                        onclick="return confirm(\'Clear all items from cart?\')">
                    <i class="fas fa-trash"></i> Clear
                </button>
            </form>
            <button class="btn btn-success" style="flex: 1;" id="checkout-btn" ' . (empty($_SESSION['cart']) ? 'disabled' : '') . '>
                <i class="fas fa-cash-register"></i> Checkout
            </button>
        </div>
    ';
    
    return $html;
}

/**
 * Get cart item count
 */
function getCartItemCount() {
    return count($_SESSION['cart']);
}

/**
 * Check if cart has items
 */
function hasCartItems() {
    return !empty($_SESSION['cart']);
}
?>
