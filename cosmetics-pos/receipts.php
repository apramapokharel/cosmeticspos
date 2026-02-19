<?php
require_once 'config.php';
$user = checkLogin();

// Get search parameters
$searchDate = $_GET['date'] ?? '';
$searchOrder = $_GET['order_number'] ?? '';
$searchStaff = $_GET['staff'] ?? '';

// Build query
$query = "SELECT o.*, u.full_name as staff_name FROM orders o 
          JOIN users u ON o.staff_id = u.id 
          WHERE 1=1";
$params = [];

if (!empty($searchDate)) {
    $query .= " AND DATE(o.created_at) = ?";
    $params[] = $searchDate;
}

if (!empty($searchOrder)) {
    $query .= " AND o.order_number LIKE ?";
    $params[] = "%$searchOrder%";
}

if (!empty($searchStaff)) {
    $query .= " AND u.full_name LIKE ?";
    $params[] = "%$searchStaff%";
}

$query .= " ORDER BY o.created_at DESC LIMIT 50";
$receipts = dbFetchAll($query, $params);

// Get all staff for filter
$allStaff = dbFetchAll("SELECT DISTINCT u.full_name FROM orders o 
                        JOIN users u ON o.staff_id = u.id 
                        ORDER BY u.full_name");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Receipts - Cosmetics POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <style>
        /* Page specific styles only */
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 24px;
        }

        .page-header h1 {
            font-size: 24px;
            font-weight: 600;
            color: #333;
        }

        .btn {
            padding: 8px 16px;
            border: none;
            font-family: 'Inter', sans-serif;
            font-size: 13px;
            font-weight: 500;
            cursor: pointer;
            transition: all 0.2s;
            border: 1px solid transparent;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 8px;
        }

        .btn-primary {
            background: #667eea;
            color: white;
        }

        .btn-primary:hover {
            background: #5a67d8;
        }

        .btn-secondary {
            background: white;
            border-color: #e0e0e0;
            color: #333;
        }

        .btn-secondary:hover {
            background: #f8f9fa;
        }

        .filter-card {
            background: white;
            border: 1px solid #e0e0e0;
            padding: 20px;
            margin-bottom: 24px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 16px;
            align-items: end;
        }

        .form-group {
            margin-bottom: 0;
        }

        .form-group label {
            display: block;
            font-size: 13px;
            font-weight: 500;
            color: #333;
            margin-bottom: 6px;
        }

        .form-control {
            width: 100%;
            padding: 8px 12px;
            border: 1px solid #e0e0e0;
            font-family: 'Inter', sans-serif;
            font-size: 14px;
        }

        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }

        .form-actions {
            display: flex;
            gap: 8px;
        }

        .receipts-list {
            background: white;
            border: 1px solid #e0e0e0;
        }

        .receipts-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e0e0e0;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .receipts-header h2 {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        .receipts-count {
            font-size: 13px;
            color: #666;
        }

        .receipt-item {
            display: grid;
            grid-template-columns: auto 1fr auto auto;
            gap: 20px;
            align-items: center;
            padding: 20px;
            border-bottom: 1px solid #f0f0f0;
        }

        .receipt-item:last-child {
            border-bottom: none;
        }

        .receipt-icon {
            width: 48px;
            height: 48px;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #667eea;
        }

        .receipt-info h3 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 8px;
        }

        .receipt-meta {
            display: flex;
            gap: 16px;
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
        }

        .receipt-badges {
            display: flex;
            gap: 8px;
        }

        .badge {
            padding: 4px 8px;
            font-size: 11px;
            border: 1px solid transparent;
        }

        .badge-primary {
            background: #f0f4ff;
            border-color: #e0e7ff;
            color: #667eea;
        }

        .badge-success {
            background: #e8f5e9;
            border-color: #c8e6c9;
            color: #2e7d32;
        }

        .badge-info {
            background: #e3f2fd;
            border-color: #bbdefb;
            color: #1565c0;
        }

        .receipt-total {
            text-align: right;
            min-width: 120px;
        }

        .receipt-total-amount {
            font-size: 18px;
            font-weight: 700;
            color: #333;
            margin-bottom: 4px;
        }

        .receipt-total-label {
            font-size: 11px;
            color: #666;
        }

        .receipt-actions {
            display: flex;
            gap: 8px;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }

        .no-receipts {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-receipts i {
            font-size: 48px;
            margin-bottom: 16px;
            color: #ddd;
        }

        @media (max-width: 768px) {
            .receipt-item {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .receipt-meta {
                justify-content: center;
                flex-wrap: wrap;
            }
            
            .receipt-badges {
                justify-content: center;
            }
            
            .receipt-total {
                text-align: center;
            }
            
            .receipt-actions {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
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
                <a href="dashboard.php" class="nav-item">
                    <i class="fas fa-tachometer-alt"></i> POS
                </a>
                <a href="sales_report.php" class="nav-item">
                    <i class="fas fa-chart-bar"></i> Sales Report
                </a>
                <a href="receipts.php" class="nav-item active">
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
            <div class="page-header">
                <h1>Receipts</h1>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to POS
                </a>
            </div>
            
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="date" class="form-control" 
                               value="<?php echo htmlspecialchars($searchDate); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>Order Number</label>
                        <input type="text" name="order_number" class="form-control" 
                               value="<?php echo htmlspecialchars($searchOrder); ?>" placeholder="Search...">
                    </div>
                    
                    <div class="form-group">
                        <label>Staff</label>
                        <select name="staff" class="form-control">
                            <option value="">All Staff</option>
                            <?php foreach ($allStaff as $staff): ?>
                            <option value="<?php echo htmlspecialchars($staff['full_name']); ?>" 
                                    <?php echo $searchStaff == $staff['full_name'] ? 'selected' : ''; ?>>
                                <?php echo htmlspecialchars($staff['full_name']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" class="btn btn-primary">Search</button>
                        <a href="receipts.php" class="btn btn-secondary">Clear</a>
                    </div>
                </form>
            </div>
            
            <div class="receipts-list">
                <div class="receipts-header">
                    <h2>Recent Receipts</h2>
                    <div class="receipts-count"><?php echo count($receipts); ?> receipt(s) found</div>
                </div>
                
                <?php if (empty($receipts)): ?>
                <div class="no-receipts">
                    <i class="fas fa-file-invoice"></i>
                    <h3>No Receipts Found</h3>
                    <p>Try adjusting your search criteria</p>
                </div>
                <?php else: ?>
                    <?php foreach ($receipts as $receipt): 
                        $items = dbFetchAll("SELECT SUM(quantity) as total_items FROM order_items WHERE order_id = ?", [$receipt['id']]);
                        $totalItems = $items[0]['total_items'] ?? 0;
                    ?>
                    <div class="receipt-item">
                        <div class="receipt-icon">
                            <i class="fas fa-file-invoice"></i>
                        </div>
                        
                        <div class="receipt-info">
                            <h3>Receipt #<?php echo htmlspecialchars($receipt['order_number']); ?></h3>
                            
                            <div class="receipt-meta">
                                <span><i class="far fa-calendar"></i> <?php echo date('M j, Y', strtotime($receipt['created_at'])); ?></span>
                                <span><i class="far fa-clock"></i> <?php echo date('g:i a', strtotime($receipt['created_at'])); ?></span>
                                <span><i class="far fa-user"></i> <?php echo htmlspecialchars($receipt['staff_name']); ?></span>
                            </div>
                            
                            <div class="receipt-badges">
                                <span class="badge badge-primary">
                                    <i class="fas <?php 
                                        echo match($receipt['payment_method']) {
                                            'cash' => 'fa-money-bill-wave',
                                            'card' => 'fa-credit-card',
                                            'online' => 'fa-globe',
                                            default => 'fa-wallet'
                                        };
                                    ?>"></i> <?php echo ucfirst($receipt['payment_method']); ?>
                                </span>
                                <?php if (date('Y-m-d', strtotime($receipt['created_at'])) == date('Y-m-d')): ?>
                                <span class="badge badge-success">Today</span>
                                <?php endif; ?>
                            </div>
                        </div>
                        
                        <div class="receipt-total">
                            <div class="receipt-total-amount">Rs.<?php echo number_format($receipt['total'], 2); ?></div>
                            <div class="receipt-total-label"><?php echo $totalItems; ?> items</div>
                        </div>
                        
                        <div class="receipt-actions">
                            <a href="dashboard.php?receipt=<?php echo $receipt['id']; ?>" class="btn btn-primary btn-small">
                                <i class="fas fa-eye"></i> View
                            </a>
                            <a href="dashboard.php?receipt=<?php echo $receipt['id']; ?>&print=1" target="_blank" class="btn btn-secondary btn-small">
                                <i class="fas fa-print"></i> Print
                            </a>
                        </div>
                    </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
        </div>
    </div>
    <script src="common.js"></script>
</body>
</html>