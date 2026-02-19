<?php
require_once 'config.php';
$user = checkLogin();

// Get date range
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate = $_GET['end_date'] ?? date('Y-m-d');

// Get sales summary
$salesSummary = dbFetchOne("
    SELECT 
        COUNT(*) as total_orders,
        SUM(subtotal) as total_subtotal,
        SUM(tax) as total_tax,
        SUM(total) as total_sales
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
", [$startDate, $endDate]);

// Get daily sales
$dailySales = dbFetchAll("
    SELECT 
        DATE(created_at) as date,
        COUNT(*) as orders_count,
        SUM(subtotal) as subtotal,
        SUM(tax) as tax,
        SUM(total) as total
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY DATE(created_at)
    ORDER BY date DESC
", [$startDate, $endDate]);

// Get top products
$topProducts = dbFetchAll("
    SELECT 
        p.name,
        p.category,
        SUM(oi.quantity) as total_quantity,
        SUM(oi.total) as total_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY total_quantity DESC
    LIMIT 10
", [$startDate, $endDate]);

// Get payment methods
$paymentMethods = dbFetchAll("
    SELECT 
        payment_method,
        COUNT(*) as orders_count,
        SUM(total) as total_amount
    FROM orders 
    WHERE DATE(created_at) BETWEEN ? AND ?
    GROUP BY payment_method
    ORDER BY total_amount DESC
", [$startDate, $endDate]);

// Get today's sales
$today = date('Y-m-d');
$todaySales = dbFetchOne("
    SELECT COUNT(*) as orders_count, SUM(total) as total_sales
    FROM orders WHERE DATE(created_at) = ?
", [$today]);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sales Report - Cosmetics POS</title>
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

        .btn-success {
            background: #28a745;
            color: white;
        }

        .btn-success:hover {
            background: #218838;
        }

        .filter-card {
            background: white;
            border: 1px solid #e0e0e0;
            padding: 20px;
            margin-bottom: 24px;
        }

        .filter-form {
            display: grid;
            grid-template-columns: 1fr 1fr auto auto;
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

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: white;
            border: 1px solid #e0e0e0;
            padding: 20px;
        }

        .stat-icon {
            font-size: 24px;
            color: #667eea;
            margin-bottom: 12px;
        }

        .stat-value {
            font-size: 24px;
            font-weight: 700;
            color: #333;
            margin-bottom: 4px;
        }

        .stat-label {
            font-size: 13px;
            color: #666;
        }

        .stat-subtitle {
            font-size: 12px;
            color: #999;
            margin-top: 8px;
        }

        .section {
            background: white;
            border: 1px solid #e0e0e0;
            padding: 24px;
            margin-bottom: 24px;
        }

        .section h2 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
            margin-bottom: 20px;
            padding-bottom: 12px;
            border-bottom: 1px solid #e0e0e0;
        }

        .table {
            width: 100%;
            border-collapse: collapse;
        }

        .table th {
            text-align: left;
            padding: 12px;
            background: #f8f9fa;
            font-size: 13px;
            font-weight: 600;
            color: #333;
            border-bottom: 2px solid #e0e0e0;
        }

        .table td {
            padding: 12px;
            font-size: 13px;
            border-bottom: 1px solid #f0f0f0;
        }

        .table tr:last-child td {
            border-bottom: none;
        }

        .badge {
            padding: 4px 8px;
            font-size: 11px;
            font-weight: 500;
            border: 1px solid transparent;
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

        .badge-warning {
            background: #fff3e0;
            border-color: #ffe0b2;
            color: #ef6c00;
        }

        .no-data {
            text-align: center;
            color: #999;
            padding: 40px;
        }

        @media (max-width: 768px) {
            .filter-form {
                grid-template-columns: 1fr;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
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
                <a href="sales_report.php" class="nav-item active">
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
            <div class="page-header">
                <h1>Sales Report</h1>
                <div style="display: flex; gap: 12px;">
                    <?php if ($user['role'] === 'admin'): ?>
                    <a href="export_sales.php?start_date=<?php echo $startDate; ?>&end_date=<?php echo $endDate; ?>" 
                       class="btn btn-success">
                        <i class="fas fa-file-excel"></i> Export Excel
                    </a>
                    <?php endif; ?>
                    <a href="dashboard.php" class="btn btn-secondary">
                        <i class="fas fa-arrow-left"></i> Back to POS
                    </a>
                </div>
            </div>
            
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Start Date</label>
                        <input type="date" name="start_date" class="form-control" 
                               value="<?php echo htmlspecialchars($startDate); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <div class="form-group">
                        <label>End Date</label>
                        <input type="date" name="end_date" class="form-control" 
                               value="<?php echo htmlspecialchars($endDate); ?>" max="<?php echo date('Y-m-d'); ?>">
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <a href="sales_report.php" class="btn btn-secondary">Reset</a>
                </form>
            </div>
            
            <div class="stats-grid">
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-shopping-cart"></i></div>
                    <div class="stat-value"><?php echo number_format($salesSummary['total_orders'] ?? 0); ?></div>
                    <div class="stat-label">Total Orders</div>
                    <div class="stat-subtitle"><?php echo $todaySales['orders_count'] ?? 0; ?> today</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-dollar-sign"></i></div>
                    <div class="stat-value">Rs.<?php echo number_format($salesSummary['total_sales'] ?? 0, 2); ?></div>
                    <div class="stat-label">Total Sales</div>
                    <div class="stat-subtitle">Rs.<?php echo number_format($todaySales['total_sales'] ?? 0, 2); ?> today</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-receipt"></i></div>
                    <div class="stat-value">Rs.<?php echo number_format($salesSummary['total_subtotal'] ?? 0, 2); ?></div>
                    <div class="stat-label">Subtotal</div>
                    <div class="stat-subtitle">Before tax</div>
                </div>
                
                <div class="stat-card">
                    <div class="stat-icon"><i class="fas fa-percentage"></i></div>
                    <div class="stat-value">Rs.<?php echo number_format($salesSummary['total_tax'] ?? 0, 2); ?></div>
                    <div class="stat-label">Tax Collected</div>
                    <div class="stat-subtitle">8% sales tax</div>
                </div>
            </div>
            
            <div class="section">
                <h2>Daily Sales Breakdown</h2>
                <?php if (!empty($dailySales)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Date</th>
                            <th>Orders</th>
                            <th>Subtotal</th>
                            <th>Tax</th>
                            <th>Total</th>
                            <th>Average Order</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($dailySales as $day): 
                            $avgOrder = $day['orders_count'] > 0 ? $day['total'] / $day['orders_count'] : 0;
                        ?>
                        <tr>
                            <td>
                                <?php echo date('M j, Y', strtotime($day['date'])); ?>
                                <?php if ($day['date'] == $today): ?>
                                <span class="badge badge-success">Today</span>
                                <?php endif; ?>
                            </td>
                            <td><?php echo $day['orders_count']; ?></td>
                            <td>Rs.<?php echo number_format($day['subtotal'], 2); ?></td>
                            <td>Rs.<?php echo number_format($day['tax'], 2); ?></td>
                            <td><strong>Rs.<?php echo number_format($day['total'], 2); ?></strong></td>
                            <td>Rs.<?php echo number_format($avgOrder, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">No sales data found for the selected period</div>
                <?php endif; ?>
            </div>
            
            <div class="section">
                <h2>Top Selling Products</h2>
                <?php if (!empty($topProducts)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Product</th>
                            <th>Category</th>
                            <th>Quantity Sold</th>
                            <th>Revenue</th>
                            <th>Average Price</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($topProducts as $product): 
                            $avgPrice = $product['total_quantity'] > 0 ? $product['total_revenue'] / $product['total_quantity'] : 0;
                        ?>
                        <tr>
                            <td><strong><?php echo htmlspecialchars($product['name']); ?></strong></td>
                            <td><span class="badge badge-info"><?php echo ucfirst($product['category']); ?></span></td>
                            <td><?php echo $product['total_quantity']; ?></td>
                            <td>Rs.<?php echo number_format($product['total_revenue'], 2); ?></td>
                            <td>Rs.<?php echo number_format($avgPrice, 2); ?></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">No product sales data found</div>
                <?php endif; ?>
            </div>
            
            <div class="section">
                <h2>Payment Methods</h2>
                <?php if (!empty($paymentMethods)): ?>
                <table class="table">
                    <thead>
                        <tr>
                            <th>Payment Method</th>
                            <th>Orders</th>
                            <th>Total Amount</th>
                            <th>Percentage</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php 
                        $totalAll = $salesSummary['total_sales'] ?? 1;
                        foreach ($paymentMethods as $method): 
                            $percentage = $totalAll > 0 ? ($method['total_amount'] / $totalAll) * 100 : 0;
                        ?>
                        <tr>
                            <td><i class="fas <?php 
                                echo match($method['payment_method']) {
                                    'cash' => 'fa-money-bill-wave',
                                    'card' => 'fa-credit-card',
                                    'online' => 'fa-globe',
                                    default => 'fa-wallet'
                                };
                            ?>"></i> <?php echo ucfirst($method['payment_method']); ?></td>
                            <td><?php echo $method['orders_count']; ?></td>
                            <td>Rs.<?php echo number_format($method['total_amount'], 2); ?></td>
                            <td><span class="badge badge-warning"><?php echo number_format($percentage, 1); ?>%</span></td>
                        </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
                <?php else: ?>
                <div class="no-data">No payment data found</div>
                <?php endif; ?>
            </div>
        </div>
    </div>

    <script>
        // Date validation
        document.getElementById('start_date')?.addEventListener('change', function() {
            const endDate = document.getElementById('end_date');
            if (endDate && this.value) {
                endDate.min = this.value;
                if (endDate.value && endDate.value < this.value) {
                    endDate.value = this.value;
                }
            }
        });

        document.getElementById('end_date')?.addEventListener('change', function() {
            const startDate = document.getElementById('start_date');
            if (startDate && this.value) {
                startDate.max = this.value;
                if (startDate.value && startDate.value > this.value) {
                    startDate.value = this.value;
                }
            }
        });
    </script>
    <script src="common.js"></script>
</body>
</html>