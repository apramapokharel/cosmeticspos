<?php
require_once 'config.php';
require_once 'cart_handler.php';
require_once 'checkout_functions.php';
require_once 'stock_alert.php';

$user = checkLogin();

// Initialize cart
initializeCart();

// Handle cart requests
$cartAction = handleCartRequest();
if ($cartAction === 'redirect') {
    $search = isset($_GET['search']) ? $_GET['search'] : '';
    $categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';
    header('Location: dashboard.php' . (!empty($search) ? '?search=' . urlencode($search) . '&category=' . $categoryFilter : ''));
    exit;
}

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : 'all';

// Build product query
$query = "SELECT p.*, v.name as vendor_name FROM products p 
          LEFT JOIN vendors v ON p.vendor_id = v.id 
          WHERE p.status = 'active'";
$params = [];

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.brand LIKE ? OR p.category LIKE ? OR v.name LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

if ($categoryFilter !== 'all') {
    $query .= " AND p.category = ?";
    $params[] = $categoryFilter;
}

$query .= " ORDER BY p.category, p.name";
$products = dbFetchAll($query, $params);

// Handle checkout POST request
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['checkout'])) {
    $paymentMethod = $_POST['payment_method'] ?? 'cash';
    $cashReceived = (float)($_POST['cash_received'] ?? 0);
    
    $result = processCheckout($paymentMethod, $cashReceived, $user['user_id']);
    
    if ($result['success']) {
        $_SESSION['success'] = $result['message'];
        header("Location: dashboard.php?receipt={$result['order_id']}");
        exit;
    } else {
        $_SESSION['error'] = $result['error'];
        header('Location: dashboard.php');
        exit;
    }
}

// Check if showing receipt
$receipt = null;
$receiptItems = [];
if (isset($_GET['receipt'])) {
    $orderId = (int)$_GET['receipt'];
    $receiptData = getOrderReceipt($orderId);
    
    if ($receiptData) {
        $receipt = $receiptData['order'];
        $receiptItems = $receiptData['items'];
    }
}

// Get messages
$error = $_SESSION['error'] ?? '';
$success = $_SESSION['success'] ?? '';
unset($_SESSION['error'], $_SESSION['success']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>POS - Cosmetics POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <link rel="stylesheet" href="dashboard.css">
    <?php echo renderStockAlertCSS(); ?>
</head>
<body<?php echo !isset($_GET['receipt']) ? ' class="dashboard-view"' : ''; ?>>
    <?php if (isset($_GET['receipt']) && $receipt): ?>
    <!-- Receipt View -->
    <div class="receipt-container">
        <div class="receipt">
            <div class="receipt-header">
                <h2>Cosmetics POS</h2>
                <p>123 Beauty Street, Glamour City</p>
                <p>Phone: (555) 123-4567</p>
                <p><?php echo date('F j, Y g:i a', strtotime($receipt['created_at'])); ?></p>
                <p>Receipt #: <?php echo htmlspecialchars($receipt['order_number']); ?></p>
                <p>Staff: <?php echo htmlspecialchars($receipt['staff_name']); ?></p>
            </div>
            
            <div>
                <?php foreach ($receiptItems as $item): ?>
                <div class="receipt-item">
                    <span><?php echo $item['quantity'] . 'x ' . htmlspecialchars($item['product_name']); ?></span>
                    <span>Rs.<?php echo number_format($item['total'], 2); ?></span>
                </div>
                <?php if ($item['discount_amount'] > 0): ?>
                <div class="receipt-item" style="color: #f39c12;">
                    <span>Discount (<?php echo $item['discount_percent']; ?>%)</span>
                    <span>-Rs.<?php echo number_format($item['discount_amount'], 2); ?></span>
                </div>
                <?php endif; ?>
                <?php endforeach; ?>
            </div>
            
            <div class="receipt-total">
                <div class="receipt-item">
                    <span>Subtotal:</span>
                    <span>Rs.<?php echo number_format($receipt['subtotal'], 2); ?></span>
                </div>
                <?php if ($receipt['overall_discount_amount'] > 0): ?>
                <div class="receipt-item" style="color: #f39c12;">
                    <span>Overall Discount:</span>
                    <span>-Rs.<?php echo number_format($receipt['overall_discount_amount'], 2); ?></span>
                </div>
                <?php endif; ?>
                <div class="receipt-item">
                    <span>Tax (8%):</span>
                    <span>Rs.<?php echo number_format($receipt['tax'], 2); ?></span>
                </div>
                <div class="receipt-item">
                    <span><strong>TOTAL:</strong></span>
                    <span><strong>Rs.<?php echo number_format($receipt['total'], 2); ?></strong></span>
                </div>
                <div class="receipt-item">
                    <span>Payment Method:</span>
                    <span><?php echo ucfirst($receipt['payment_method']); ?></span>
                </div>
                <?php if ($receipt['payment_method'] === 'cash'): ?>
                <div class="receipt-item">
                    <span>Cash Received:</span>
                    <span>Rs.<?php echo number_format($receipt['cash_received'], 2); ?></span>
                </div>
                <div class="receipt-item">
                    <span>Change:</span>
                    <span>Rs.<?php echo number_format($receipt['change_amount'], 2); ?></span>
                </div>
                <?php endif; ?>
            </div>
            
            <div style="text-align: center; margin-top: 24px; color: #666; font-size: 12px;">
                <p>Thank you for shopping with us!</p>
                <p>Stay beautiful!</p>
            </div>
        </div>
        
        <div class="receipt-actions">
            <button onclick="window.print()" class="btn btn-primary">
                <i class="fas fa-print"></i> Print Receipt
            </button>
            <a href="dashboard.php" class="btn btn-secondary">
                <i class="fas fa-arrow-left"></i> Back to POS
            </a>
        </div>
    </div>
    
    <?php else: ?>
    <!-- Main POS Interface -->
    <div class="app">
        <!-- Sidebar -->
        <div class="sidebar">
            <div class="sidebar-header">
                <h1>Cosmetics POS</h1>
                <p>Point of Sale System</p>
            </div>
            
            <div class="user-info">
                <div class="user-name"><?php echo htmlspecialchars($user['full_name']); ?></div>
                <div class="user-role"><?php echo ucfirst($user['role']); ?></div>
            </div>
            
            <div class="nav-menu">
                <a href="dashboard.php" class="nav-item active">
                    <i class="fas fa-tachometer-alt"></i> POS
                </a>
                <a href="sales_report.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i> Sales Report
                </a>
                <a href="receipts.php" class="nav-item">
                    <i class="fas fa-receipt"></i> Receipts
                </a>
                <?php if ($user['role'] === 'admin'): ?>
                <a href="manage_products.php" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="manage_users.php" class="nav-item">
                    <i class="fas fa-users"></i> Users
                </a>
                <?php endif; ?>
                <a href="logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="top-bar">
                <div class="date-time">
                    <span><i class="far fa-calendar-alt"></i> <span id="current-date"><?php echo date('M j, Y'); ?></span></span>
                    <span><i class="far fa-clock"></i> <span id="current-time"><?php echo date('H:i'); ?></span></span>
                </div>
                <div>
                    <span class="user-role"><?php echo ucfirst($user['role']); ?> Mode</span>
                </div>
            </div>
            
            <div class="content-area">
                <!-- Products Section -->
                <div class="products-section">
                    <div class="search-bar">
                        <form method="GET" id="search-form">
                            <input type="text" 
                                   name="search" 
                                   class="search-input" 
                                   placeholder="Search products by name, brand, category..." 
                                   value="<?php echo htmlspecialchars($search); ?>">
                        </form>
                    </div>
                    
                    <div class="category-filters">
                        <a href="?search=<?php echo urlencode($search); ?>&category=all" 
                           class="category-btn <?php echo $categoryFilter === 'all' ? 'active' : ''; ?>">
                            All
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=face" 
                           class="category-btn <?php echo $categoryFilter === 'face' ? 'active' : ''; ?>">
                            Face
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=lips" 
                           class="category-btn <?php echo $categoryFilter === 'lips' ? 'active' : ''; ?>">
                            Lips
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=eyes" 
                           class="category-btn <?php echo $categoryFilter === 'eyes' ? 'active' : ''; ?>">
                            Eyes
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=cheeks" 
                           class="category-btn <?php echo $categoryFilter === 'cheeks' ? 'active' : ''; ?>">
                            Cheeks
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=skincare" 
                           class="category-btn <?php echo $categoryFilter === 'skincare' ? 'active' : ''; ?>">
                            Skincare
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=nails" 
                           class="category-btn <?php echo $categoryFilter === 'nails' ? 'active' : ''; ?>">
                            Nails
                        </a>
                        <a href="?search=<?php echo urlencode($search); ?>&category=tools" 
                           class="category-btn <?php echo $categoryFilter === 'tools' ? 'active' : ''; ?>">
                            Tools
                        </a>
                    </div>
                    
                    <?php if (!empty($search)): ?>
                    <div class="search-results-info">
                        <div>Search results for "<?php echo htmlspecialchars($search); ?>"</div>
                        <a href="dashboard.php" style="color: #667eea; text-decoration: none; font-size: 12px;">Clear</a>
                    </div>
                    <?php endif; ?>
                    
                    <?php if ($error): ?>
                        <div class="message error"><?php echo htmlspecialchars($error); ?></div>
                    <?php endif; ?>
                    
                    <?php if ($success): ?>
                        <div class="message success"><?php echo htmlspecialchars($success); ?></div>
                    <?php endif; ?>
                    
                    <div class="products-grid">
                        <?php if (empty($products)): ?>
                            <div class="no-products">
                                <i class="fas fa-box-open"></i>
                                <h3>No Products Found</h3>
                                <p>Try adjusting your search or filters</p>
                            </div>
                        <?php else: 
                            $cartQuantities = [];
                            foreach ($_SESSION['cart'] as $item) {
                                $cartQuantities[$item['id']] = $item['quantity'];
                            }
                            
                            foreach ($products as $product): 
                                $inCart = isset($cartQuantities[$product['id']]);
                                $stockStatus = getStockStatusClass($product['stock']);
                        ?>
                        <div class="product-card <?php echo $inCart ? 'selected' : ''; ?> <?php echo $stockStatus; ?>" 
                             data-id="<?php echo $product['id']; ?>">
                            <?php echo getStockAlertBadge($product['stock']); ?>
                            <div class="product-icon"><?php echo htmlspecialchars($product['icon']); ?></div>
                            <div class="product-name"><?php echo htmlspecialchars($product['name']); ?></div>
                            <div class="product-brand"><?php echo htmlspecialchars($product['brand']); ?></div>
                            <div class="product-price">Rs.<?php echo number_format($product['price'], 2); ?></div>
                            <div class="product-stock <?php echo isLowStock($product['stock']) ? 'low' : (isOutOfStock($product['stock']) ? 'out' : ''); ?>">
                                Stock: <?php echo $product['stock']; ?>
                            </div>
                            <?php if ($inCart): ?>
                            <div style="margin-top: 8px; color: #667eea; font-size: 12px;">
                                <?php echo $cartQuantities[$product['id']]; ?> in cart
                            </div>
                            <?php endif; ?>
                        </div>
                        <?php endforeach; endif; ?>
                    </div>
                </div>
                
                <!-- Cart Section -->
                <div class="cart-section">
                    <div class="cart-header">
                        <h2>Current Sale</h2>
                        <?php if (hasCartItems()): ?>
                        <button class="btn btn-warning btn-small" onclick="openOverallDiscountModal()">
                            <i class="fas fa-tag"></i> Add Discount
                        </button>
                        <?php endif; ?>
                    </div>
                    
                    <div class="cart-items">
                        <?php echo renderCartItems(); ?>
                    </div>
                    
                    <div class="cart-summary">
                        <?php echo renderCartSummary(); ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Item Discount Modal -->
    <div class="modal" id="item-discount-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Apply Item Discount</h3>
            </div>
            <form method="POST" id="item-discount-form">
                <div class="modal-body">
                    <input type="hidden" name="product_id" id="discount-product-id">
                    
                    <div style="margin-bottom: 20px; text-align: center; padding: 10px; background: #f8f9fa;">
                        <div id="discount-item-info"></div>
                    </div>
                    
                    <div id="item-discount-error" style="display: none; padding: 10px; margin-bottom: 15px; background: #fee; border: 1px solid #fcc; color: #c33; font-size: 13px;"></div>
                    
                    <div class="form-group">
                        <label>Discount Type</label>
                        <div class="radio-group">
                            <label class="radio-label">
                                <input type="radio" name="discount_type" value="percent" checked> Percentage (%)
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="discount_type" value="amount"> Fixed Amount (Rs.)
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Discount Value</label>
                        <input type="number" name="discount_value" class="form-control" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" onclick="closeItemDiscountModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="apply_item_discount" class="btn btn-warning">Apply Discount</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Overall Discount Modal -->
    <div class="modal" id="overall-discount-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Apply Overall Discount</h3>
            </div>
            <form method="POST" id="overall-discount-form">
                <div class="modal-body">
                    <div id="overall-discount-error" style="display: none; padding: 10px; margin-bottom: 15px; background: #fee; border: 1px solid #fcc; color: #c33; font-size: 13px;"></div>
                    
                    <div class="form-group">
                        <label>Discount Type</label>
                        <div class="radio-group">
                            <label class="radio-label">
                                <input type="radio" name="overall_discount_type" value="percent" checked> Percentage (%)
                            </label>
                            <label class="radio-label">
                                <input type="radio" name="overall_discount_type" value="amount"> Fixed Amount (Rs.)
                            </label>
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Discount Value</label>
                        <input type="number" name="overall_discount_value" class="form-control" step="0.01" min="0" required>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" onclick="closeOverallDiscountModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="apply_overall_discount" class="btn btn-warning">Apply Discount</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Payment Modal -->
    <div class="modal" id="payment-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Complete Payment</h3>
            </div>
            <form method="POST" id="payment-form">
                <div class="modal-body">
                    <div class="payment-options">
                        <div class="payment-option selected" data-type="cash">
                            <i class="fas fa-money-bill-wave"></i>
                            <span>Cash</span>
                            <input type="radio" name="payment_method" value="cash" checked style="display: none;">
                        </div>
                        <div class="payment-option" data-type="card">
                            <i class="fas fa-credit-card"></i>
                            <span>Card</span>
                            <input type="radio" name="payment_method" value="card" style="display: none;">
                        </div>
                        <div class="payment-option" data-type="online">
                            <i class="fas fa-globe"></i>
                            <span>Online</span>
                            <input type="radio" name="payment_method" value="online" style="display: none;">
                        </div>
                    </div>
                    
                    <div id="cash-section">
                        <div class="form-group">
                            <label>Cash Received (Rs.)</label>
                            <input type="number" id="cash-received" name="cash_received" class="form-control" step="0.01" min="0" placeholder="0.00">
                        </div>
                        
                        <div id="change-display" style="background: #e8f5e9; padding: 12px; text-align: center;">
                            <strong>Change Due: Rs.<span id="change-amount">0.00</span></strong>
                        </div>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" id="cancel-payment" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="checkout" class="btn btn-success" id="complete-payment">Complete Payment</button>
                </div>
            </form>
        </div>
    </div>
    <?php endif; ?>

    <script src="dashboard.js?v=<?php echo time(); ?>"></script>
</body>
</html>