<?php
/**
 * Stock Alert Module
 * Handles low stock warnings and notifications
 */

// Low stock threshold
define('LOW_STOCK_THRESHOLD', 5);

/**
 * Check if product has low stock
 */
function isLowStock($stock) {
    return $stock <= LOW_STOCK_THRESHOLD && $stock > 0;
}

/**
 * Check if product is out of stock
 */
function isOutOfStock($stock) {
    return $stock <= 0;
}

/**
 * Get stock status class
 */
function getStockStatusClass($stock) {
    if (isOutOfStock($stock)) {
        return 'out-of-stock';
    } elseif (isLowStock($stock)) {
        return 'low-stock';
    }
    return 'in-stock';
}

/**
 * Get stock alert badge HTML
 */
function getStockAlertBadge($stock) {
    if (isOutOfStock($stock)) {
        return '<div class="stock-alert out-of-stock-badge">
                    <i class="fas fa-times-circle"></i>
                    <span>Out of Stock</span>
                </div>';
    } elseif (isLowStock($stock)) {
        return '<div class="stock-alert low-stock-badge">
                    <i class="fas fa-exclamation-triangle"></i>
                    <span>Low Stock</span>
                </div>';
    }
    return '';
}

/**
 * Get all low stock products
 */
function getLowStockProducts() {
    $sql = "SELECT p.*, v.name as vendor_name 
            FROM products p 
            LEFT JOIN vendors v ON p.vendor_id = v.id 
            WHERE p.stock <= ? AND p.stock > 0 AND p.status = 'active'
            ORDER BY p.stock ASC";
    
    return dbFetchAll($sql, [LOW_STOCK_THRESHOLD]);
}

/**
 * Get out of stock products
 */
function getOutOfStockProducts() {
    $sql = "SELECT p.*, v.name as vendor_name 
            FROM products p 
            LEFT JOIN vendors v ON p.vendor_id = v.id 
            WHERE p.stock <= 0 AND p.status = 'active'
            ORDER BY p.name ASC";
    
    return dbFetchAll($sql);
}

/**
 * Get low stock count
 */
function getLowStockCount() {
    $result = dbFetchOne(
        "SELECT COUNT(*) as count FROM products 
         WHERE stock <= ? AND stock > 0 AND status = 'active'",
        [LOW_STOCK_THRESHOLD]
    );
    return $result['count'] ?? 0;
}

/**
 * Get out of stock count
 */
function getOutOfStockCount() {
    $result = dbFetchOne(
        "SELECT COUNT(*) as count FROM products 
         WHERE stock <= 0 AND status = 'active'"
    );
    return $result['count'] ?? 0;
}

/**
 * Render stock alert CSS
 */
function renderStockAlertCSS() {
    return '
    <style>
        .product-card {
            position: relative;
        }
        
        .stock-alert {
            position: absolute;
            top: 8px;
            right: 8px;
            display: flex;
            align-items: center;
            gap: 4px;
            padding: 4px 8px;
            border-radius: 4px;
            font-size: 11px;
            font-weight: 600;
            z-index: 10;
        }
        
        .low-stock-badge {
            background: #fff3cd;
            color: #856404;
            border: 1px solid #ffc107;
        }
        
        .out-of-stock-badge {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #dc3545;
        }
        
        .stock-alert i {
            font-size: 12px;
        }
        
        .product-card.low-stock {
            border-color: #ffc107;
            background: #fffbf0;
        }
        
        .product-card.out-of-stock {
            border-color: #dc3545;
            background: #fff5f5;
            opacity: 0.7;
            cursor: not-allowed;
        }
        
        .product-stock.low {
            color: #856404;
            font-weight: 600;
        }
        
        .product-stock.out {
            color: #dc3545;
            font-weight: 600;
        }
        
        /* Stock alert notification in products page */
        .stock-alert-row {
            background: #fff3cd;
            border-left: 4px solid #ffc107;
        }
        
        .stock-alert-row.out-of-stock {
            background: #f8d7da;
            border-left-color: #dc3545;
        }
    </style>
    ';
}
?>
