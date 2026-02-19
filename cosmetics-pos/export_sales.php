<?php
require_once 'config.php';
$user = checkLogin();


// ONLY ALLOW ADMIN TO DOWNLOAD EXCEL FILES
if ($user['role'] !== 'admin') {
    // Redirect staff back to dashboard with error message
    $_SESSION['error'] = "You don't have permission to download sales reports.";
    header('Location: sales_report.php');
    exit;
}

// Rest of your export_sales.php code continues here...
// [Keep all your existing export code below this line]
// Set error reporting to prevent HTML output from corrupting Excel file
error_reporting(0);
ini_set('display_errors', 0);

// Get date range from request
$startDate = $_GET['start_date'] ?? date('Y-m-d');
$endDate = $_GET['end_date'] ?? date('Y-m-d');
$exportType = $_GET['type'] ?? 'summary';

// Validate dates
if (!preg_match('/^\d{4}-\d{2}-\d{2}$/', $startDate) || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $endDate)) {
    die('Invalid date format. Please use YYYY-MM-DD');
}

// Set filename
$filename = "sales_report_{$startDate}_to_{$endDate}.xls";

// Set headers for Excel download
header('Content-Type: application/vnd.ms-excel');
header('Content-Disposition: attachment; filename="' . $filename . '"');
header('Cache-Control: max-age=0');
header('Pragma: public');

// Get all sales data for the date range
$orders = dbFetchAll("
    SELECT 
        o.order_number,
        o.created_at,
        u.full_name as staff_name,
        o.subtotal,
        o.tax,
        o.total,
        o.payment_method,
        o.cash_received,
        o.change_amount
    FROM orders o
    JOIN users u ON o.staff_id = u.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    ORDER BY o.created_at DESC
", [$startDate, $endDate]);

// Get daily summary
$dailySummary = dbFetchAll("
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

// Get top products for the period
$topProducts = dbFetchAll("
    SELECT 
        p.name,
        p.category,
        p.brand,
        SUM(oi.quantity) as total_quantity,
        SUM(oi.total) as total_revenue
    FROM order_items oi
    JOIN orders o ON oi.order_id = o.id
    JOIN products p ON oi.product_id = p.id
    WHERE DATE(o.created_at) BETWEEN ? AND ?
    GROUP BY p.id
    ORDER BY total_quantity DESC
", [$startDate, $endDate]);

// Get payment method breakdown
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

// Calculate totals
$totalOrders = count($orders);
$totalSubtotal = array_sum(array_column($orders, 'subtotal'));
$totalTax = array_sum(array_column($orders, 'tax'));
$totalSales = array_sum(array_column($orders, 'total'));

// Create Excel file content with FULL BORDERS around every cell
echo '<html>';
echo '<head>';
echo '<meta charset="UTF-8">';
echo '<style>';
echo 'table { border-collapse: collapse; width: 100%; }';
echo 'td, th { 
    border: 1px solid #000000 !important; 
    padding: 6px; 
    vertical-align: middle;
}';
echo 'th { 
    background-color: #b35867; 
    color: #ffffff; 
    font-weight: bold;
    text-align: center;
    border: 1px solid #000000 !important;
}';
echo '.section-header { 
    background-color: #b35867; 
    color: #ffffff; 
    font-size: 14px; 
    font-weight: bold;
    text-align: center;
}';
echo '.total-row { 
    background-color: #FFF0F5; 
    font-weight: bold;
    border: 1px solid #000000 !important;
}';
echo '.currency { 
    mso-number-format:"\#\,\#\#0\.00"; 
    text-align: right;
}';
echo '.date { 
    mso-number-format:"yyyy-mm-dd hh:mm:ss"; 
    text-align: left;
}';
echo '.text { 
    mso-number-format:"\@"; 
    text-align: left;
}';
echo '.number { 
    mso-number-format:"\#\,\#\#0"; 
    text-align: center;
}';
echo '.title { 
    font-size: 24px; 
    font-weight: bold; 
    color: #b35867;
    text-align: center;
}';
echo '.subtitle { 
    font-size: 16px; 
    font-weight: bold; 
    color: #5D4037;
    text-align: center;
}';
echo '.info-text { 
    font-size: 12px; 
    color: #666666;
    text-align: center;
}';
echo '.footer { 
    border: 1px solid #000000 !important;
    background-color: #f5f5f5;
    text-align: center;
    font-style: italic;
}';
echo 'hr { display: none; }';
echo '</style>';
echo '</head>';
echo '<body>';

// ============ REPORT HEADER ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><td colspan="10" class="title" style="border: 1px solid #000000; background-color: #FFF0F5;">Cosmetics POS - Sales Report</td></tr>';
echo '<tr><td colspan="10" class="subtitle" style="border: 1px solid #000000;">Period: ' . date('F j, Y', strtotime($startDate)) . ' to ' . date('F j, Y', strtotime($endDate)) . '</td></tr>';
echo '<tr><td colspan="10" class="info-text" style="border: 1px solid #000000;">Generated on: ' . date('F j, Y g:i A') . ' by: ' . htmlspecialchars($user['full_name']) . '</td></tr>';
echo '<tr><td colspan="10" style="border: 1px solid #000000; height: 10px;"></td></tr>';
echo '</table>';
echo '<br>';

// ============ QUICK STATISTICS ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><th colspan="2" style="background-color: #b35867; color: white; font-size: 16px; border: 1px solid #000000; text-align: center;">📊 QUICK STATISTICS</th></tr>';
echo '<tr>';
echo '<td style="border: 1px solid #000000; background-color: #f5f5f5; font-weight: bold; width: 50%;">Total Orders:</td>';
echo '<td style="border: 1px solid #000000; text-align: right;" class="number">' . $totalOrders . '</td>';
echo '</tr>';
echo '<tr>';
echo '<td style="border: 1px solid #000000; background-color: #f5f5f5; font-weight: bold;">Total Subtotal:</td>';
echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($totalSubtotal, 2) . '</td>';
echo '</tr>';
echo '<tr>';
echo '<td style="border: 1px solid #000000; background-color: #f5f5f5; font-weight: bold;">Total Tax (8%):</td>';
echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($totalTax, 2) . '</td>';
echo '</tr>';
echo '<tr>';
echo '<td style="border: 1px solid #000000; background-color: #f5f5f5; font-weight: bold;">Total Sales:</td>';
echo '<td style="border: 1px solid #000000; text-align: right; font-weight: bold; color: #b35867;" class="currency">Rs. ' . number_format($totalSales, 2) . '</td>';
echo '</tr>';
echo '<tr>';
echo '<td style="border: 1px solid #000000; background-color: #f5f5f5; font-weight: bold;">Average Order Value:</td>';
echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format(($totalOrders > 0 ? $totalSales / $totalOrders : 0), 2) . '</td>';
echo '</tr>';
echo '</table>';
echo '<br><br>';

// ============ DAILY SALES BREAKDOWN ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><th colspan="6" style="background-color: #b35867; color: white; font-size: 16px; border: 1px solid #000000; text-align: center;">📅 DAILY SALES BREAKDOWN</th></tr>';
echo '<tr style="background-color: #b35867; color: white;">';
echo '<th style="border: 1px solid #000000; text-align: center;">Date</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Orders</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Subtotal</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Tax</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Total</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Average Order</th>';
echo '</tr>';

if (empty($dailySummary)) {
    echo '<tr><td colspan="6" align="center" style="border: 1px solid #000000;">No sales data found for this period.</td></tr>';
} else {
    foreach ($dailySummary as $day) {
        $avgOrder = $day['orders_count'] > 0 ? $day['total'] / $day['orders_count'] : 0;
        echo '<tr>';
        echo '<td style="border: 1px solid #000000;" class="date">' . date('Y-m-d', strtotime($day['date'])) . ' (' . date('l', strtotime($day['date'])) . ')</td>';
        echo '<td style="border: 1px solid #000000; text-align: center;" class="number">' . $day['orders_count'] . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($day['subtotal'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($day['tax'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right; font-weight: bold;" class="currency">Rs. ' . number_format($day['total'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($avgOrder, 2) . '</td>';
        echo '</tr>';
    }
    
    // Add total row
    $totalDays = count($dailySummary);
    $totalOrdersSum = array_sum(array_column($dailySummary, 'orders_count'));
    $totalSubtotalSum = array_sum(array_column($dailySummary, 'subtotal'));
    $totalTaxSum = array_sum(array_column($dailySummary, 'tax'));
    $totalTotalSum = array_sum(array_column($dailySummary, 'total'));
    $avgDailySales = $totalDays > 0 ? $totalTotalSum / $totalDays : 0;
    
    echo '<tr class="total-row" style="background-color: #FFF0F5; font-weight: bold;">';
    echo '<td style="border: 1px solid #000000; text-align: left;">TOTAL / AVERAGE</td>';
    echo '<td style="border: 1px solid #000000; text-align: center;" class="number">' . $totalOrdersSum . '</td>';
    echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($totalSubtotalSum, 2) . '</td>';
    echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($totalTaxSum, 2) . '</td>';
    echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($totalTotalSum, 2) . '</td>';
    echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($avgDailySales, 2) . ' /day</td>';
    echo '</tr>';
}
echo '</table>';
echo '<br><br>';

// ============ PAYMENT METHODS BREAKDOWN ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><th colspan="4" style="background-color: #b35867; color: white; font-size: 16px; border: 1px solid #000000; text-align: center;">💳 PAYMENT METHODS BREAKDOWN</th></tr>';
echo '<tr style="background-color: #b35867; color: white;">';
echo '<th style="border: 1px solid #000000; text-align: center;">Payment Method</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Orders</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Total Amount</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Percentage</th>';
echo '</tr>';

if (empty($paymentMethods)) {
    echo '<tr><td colspan="4" align="center" style="border: 1px solid #000000;">No payment data found for this period.</td></tr>';
} else {
    foreach ($paymentMethods as $method) {
        $percentage = $totalSales > 0 ? ($method['total_amount'] / $totalSales) * 100 : 0;
        $icon = '';
        switch(strtolower($method['payment_method'])) {
            case 'cash': $icon = '💵'; break;
            case 'card': $icon = '💳'; break;
            case 'online': $icon = '🌐'; break;
            default: $icon = '💰';
        }
        echo '<tr>';
        echo '<td style="border: 1px solid #000000;">' . $icon . ' ' . ucfirst($method['payment_method']) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: center;" class="number">' . $method['orders_count'] . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($method['total_amount'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: center;">' . number_format($percentage, 1) . '%</td>';
        echo '</tr>';
    }
}
echo '</table>';
echo '<br><br>';

// ============ TOP SELLING PRODUCTS ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><th colspan="7" style="background-color: #b35867; color: white; font-size: 16px; border: 1px solid #000000; text-align: center;">🏆 TOP SELLING PRODUCTS</th></tr>';
echo '<tr style="background-color: #b35867; color: white;">';
echo '<th style="border: 1px solid #000000; text-align: center;">#</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Product Name</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Category</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Brand</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Quantity Sold</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Revenue</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Avg Price</th>';
echo '</tr>';

if (empty($topProducts)) {
    echo '<tr><td colspan="7" align="center" style="border: 1px solid #000000;">No product sales data found for this period.</td></tr>';
} else {
    $rank = 1;
    foreach ($topProducts as $product) {
        $avgPrice = $product['total_quantity'] > 0 ? $product['total_revenue'] / $product['total_quantity'] : 0;
        echo '<tr>';
        echo '<td style="border: 1px solid #000000; text-align: center;">' . $rank++ . '</td>';
        echo '<td style="border: 1px solid #000000;">' . htmlspecialchars($product['name']) . '</td>';
        echo '<td style="border: 1px solid #000000;">' . ucfirst($product['category']) . '</td>';
        echo '<td style="border: 1px solid #000000;">' . htmlspecialchars($product['brand']) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: center;" class="number">' . $product['total_quantity'] . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($product['total_revenue'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($avgPrice, 2) . '</td>';
        echo '</tr>';
    }
}
echo '</table>';
echo '<br><br>';

// ============ DETAILED TRANSACTIONS ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><th colspan="9" style="background-color: #b35867; color: white; font-size: 16px; border: 1px solid #000000; text-align: center;">📋 DETAILED TRANSACTIONS</th></tr>';
echo '<tr style="background-color: #b35867; color: white;">';
echo '<th style="border: 1px solid #000000; text-align: center;">Order #</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Date & Time</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Staff</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Subtotal</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Tax</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Total</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Payment Method</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Cash Received</th>';
echo '<th style="border: 1px solid #000000; text-align: center;">Change</th>';
echo '</tr>';

if (empty($orders)) {
    echo '<tr><td colspan="9" align="center" style="border: 1px solid #000000;">No transactions found for this period.</td></tr>';
} else {
    foreach ($orders as $order) {
        $paymentIcon = '';
        switch(strtolower($order['payment_method'])) {
            case 'cash': $paymentIcon = '💵'; break;
            case 'card': $paymentIcon = '💳'; break;
            case 'online': $paymentIcon = '🌐'; break;
            default: $paymentIcon = '💰';
        }
        echo '<tr>';
        echo '<td style="border: 1px solid #000000;" class="text">' . htmlspecialchars($order['order_number']) . '</td>';
        echo '<td style="border: 1px solid #000000;" class="date">' . date('Y-m-d H:i:s', strtotime($order['created_at'])) . '</td>';
        echo '<td style="border: 1px solid #000000;">' . htmlspecialchars($order['staff_name']) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($order['subtotal'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">Rs. ' . number_format($order['tax'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right; font-weight: bold;" class="currency">Rs. ' . number_format($order['total'], 2) . '</td>';
        echo '<td style="border: 1px solid #000000;">' . $paymentIcon . ' ' . ucfirst($order['payment_method']) . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">' . ($order['cash_received'] ? 'Rs. ' . number_format($order['cash_received'], 2) : '-') . '</td>';
        echo '<td style="border: 1px solid #000000; text-align: right;" class="currency">' . ($order['change_amount'] ? 'Rs. ' . number_format($order['change_amount'], 2) : '-') . '</td>';
        echo '</tr>';
    }
}
echo '</table>';
echo '<br><br>';

// ============ FOOTER ============
echo '<table border="1" cellpadding="6" cellspacing="0">';
echo '<tr><td colspan="10" style="border: 1px solid #000000; background-color: #f5f5f5; text-align: center; font-style: italic;">';
echo 'Report generated by Cosmetics POS System on ' . date('F j, Y g:i A') . '<br>';
// echo 'This is a computer generated report - no signature required';
echo '</td></tr>';
echo '</table>';

echo '</body>';
echo '</html>';
?>