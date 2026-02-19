<?php
require_once 'config.php';
require_once 'stock_alert.php';
$user = checkLogin();
checkAdmin();

// Get brands and vendors
$brands = dbFetchAll("SELECT DISTINCT brand FROM products WHERE brand != '' ORDER BY brand");
$vendors = dbFetchAll("SELECT * FROM vendors ORDER BY name");

// Search and filter
$search = isset($_GET['search']) ? trim($_GET['search']) : '';
$categoryFilter = isset($_GET['category']) ? $_GET['category'] : '';

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_product'])) {
        $name = trim($_POST['name']);
        $price = (float)$_POST['price'];
        $category = $_POST['category'];
        $stock = (int)$_POST['stock'];
        
        // Handle brand
        $brand = trim($_POST['brand_select']);
        if ($brand === 'others' && !empty($_POST['new_brand'])) {
            $brand = trim($_POST['new_brand']);
        }
        
        // Handle vendor
        $vendor_id = null;
        if (isset($_POST['vendor_select'])) {
            if ($_POST['vendor_select'] === 'others' && !empty($_POST['new_vendor'])) {
                $newVendor = trim($_POST['new_vendor']);
                $vendorCheck = dbFetchOne("SELECT id FROM vendors WHERE name = ?", [$newVendor]);
                if ($vendorCheck) {
                    $vendor_id = $vendorCheck['id'];
                } else {
                    $vendor_id = dbInsert("INSERT INTO vendors (name) VALUES (?)", [$newVendor]);
                }
            } elseif ($_POST['vendor_select'] !== 'others' && !empty($_POST['vendor_select'])) {
                $vendor_id = (int)$_POST['vendor_select'];
            }
        }
        
        $icon = trim($_POST['icon']);
        
        dbExecute("INSERT INTO products (name, price, category, stock, brand, vendor_id, icon) 
                  VALUES (?, ?, ?, ?, ?, ?, ?)", 
                  [$name, $price, $category, $stock, $brand, $vendor_id, $icon]);
        $message = "Product added successfully";
        
        // Refresh lists
        $brands = dbFetchAll("SELECT DISTINCT brand FROM products WHERE brand != '' ORDER BY brand");
        $vendors = dbFetchAll("SELECT * FROM vendors ORDER BY name");
    }
    elseif (isset($_POST['update_product'])) {
        $id = (int)$_POST['id'];
        $name = trim($_POST['name']);
        $price = (float)$_POST['price'];
        $category = $_POST['category'];
        $stock = (int)$_POST['stock'];
        
        // Handle brand
        $brand = trim($_POST['brand_select']);
        if ($brand === 'others' && !empty($_POST['new_brand'])) {
            $brand = trim($_POST['new_brand']);
        }
        
        // Handle vendor
        $vendor_id = null;
        if (isset($_POST['vendor_select'])) {
            if ($_POST['vendor_select'] === 'others' && !empty($_POST['new_vendor'])) {
                $newVendor = trim($_POST['new_vendor']);
                $vendorCheck = dbFetchOne("SELECT id FROM vendors WHERE name = ?", [$newVendor]);
                if ($vendorCheck) {
                    $vendor_id = $vendorCheck['id'];
                } else {
                    $vendor_id = dbInsert("INSERT INTO vendors (name) VALUES (?)", [$newVendor]);
                }
            } elseif ($_POST['vendor_select'] !== 'others' && !empty($_POST['vendor_select'])) {
                $vendor_id = (int)$_POST['vendor_select'];
            }
        }
        
        $icon = trim($_POST['icon']);
        
        dbExecute("UPDATE products SET name=?, price=?, category=?, stock=?, brand=?, vendor_id=?, icon=? WHERE id=?", 
                  [$name, $price, $category, $stock, $brand, $vendor_id, $icon, $id]);
        $message = "Product updated successfully";
        
        // Refresh lists
        $brands = dbFetchAll("SELECT DISTINCT brand FROM products WHERE brand != '' ORDER BY brand");
        $vendors = dbFetchAll("SELECT * FROM vendors ORDER BY name");
    }
    elseif (isset($_POST['delete_product'])) {
        $id = (int)$_POST['id'];
        
        // Delete the product
        // The database foreign key constraint (ON DELETE SET NULL) will automatically
        // set product_id to NULL in order_items, preserving order history
        dbExecute("DELETE FROM products WHERE id=?", [$id]);
        $message = "Product deleted successfully";
    }
}

// Get products
$query = "SELECT p.*, v.name as vendor_name FROM products p 
          LEFT JOIN vendors v ON p.vendor_id = v.id WHERE 1=1";
$params = [];

if (!empty($search)) {
    $query .= " AND (p.name LIKE ? OR p.brand LIKE ? OR p.category LIKE ? OR v.name LIKE ?)";
    $searchTerm = "%{$search}%";
    $params = [$searchTerm, $searchTerm, $searchTerm, $searchTerm];
}

if (!empty($categoryFilter)) {
    $query .= " AND p.category = ?";
    $params[] = $categoryFilter;
}

$query .= " ORDER BY p.category, p.name";
$products = dbFetchAll($query, $params);

// Get categories
$categories = dbFetchAll("SELECT DISTINCT category FROM products WHERE category != '' ORDER BY category");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Products - Cosmetics POS</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="common.css">
    <?php echo renderStockAlertCSS(); ?>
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

        .btn-danger {
            background: white;
            border-color: #e0e0e0;
            color: #dc3545;
        }

        .btn-danger:hover {
            background: #fee;
        }

        .btn-small {
            padding: 6px 12px;
            font-size: 12px;
        }

        .filter-card {
            background: white;
            border: 1px solid #e0e0e0;
            padding: 20px;
            margin-bottom: 24px;
        }

        .filter-form {
            display: flex;
            gap: 16px;
            align-items: flex-end;
            flex-wrap: wrap;
        }

        .form-group {
            flex: 1;
            min-width: 200px;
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

        .content-grid {
            display: grid;
            grid-template-columns: 1fr 2fr;
            gap: 24px;
        }

        .form-card, .list-card {
            background: white;
            border: 1px solid #e0e0e0;
        }

        .card-header {
            padding: 16px 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .card-header h2 {
            font-size: 16px;
            font-weight: 600;
            color: #333;
        }

        .card-body {
            padding: 20px;
        }

        .product-list {
            max-height: 600px;
            overflow-y: auto;
        }

        .product-item {
            display: grid;
            grid-template-columns: auto 1fr auto;
            gap: 16px;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid #f0f0f0;
        }

        .product-item:last-child {
            border-bottom: none;
        }

        .product-icon {
            width: 48px;
            height: 48px;
            background: #f8f9fa;
            border: 1px solid #e0e0e0;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .product-info h3 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .product-meta {
            display: flex;
            gap: 16px;
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
            flex-wrap: wrap;
        }

        .product-category {
            background: #f0f4ff;
            border: 1px solid #e0e7ff;
            padding: 2px 8px;
            font-size: 11px;
            color: #667eea;
        }

        .product-status {
            padding: 2px 8px;
            font-size: 11px;
            border: 1px solid transparent;
        }

        .status-active {
            background: #e8f5e9;
            border-color: #c8e6c9;
            color: #2e7d32;
        }

        .status-inactive {
            background: #fee;
            border-color: #fcc;
            color: #c33;
        }

        .vendor-badge {
            background: #e3f2fd;
            border: 1px solid #bbdefb;
            padding: 2px 8px;
            font-size: 11px;
            color: #1565c0;
        }

        .product-actions {
            display: flex;
            gap: 8px;
        }

        .message {
            padding: 12px 16px;
            margin-bottom: 20px;
            font-size: 13px;
            background: #e8f5e9;
            border: 1px solid #c8e6c9;
            color: #2e7d32;
        }

        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            align-items: center;
            justify-content: center;
            z-index: 1000;
        }

        .modal-content {
            background: white;
            width: 90%;
            max-width: 500px;
            border: 1px solid #e0e0e0;
        }

        .modal-header {
            padding: 20px;
            border-bottom: 1px solid #e0e0e0;
        }

        .modal-header h3 {
            font-size: 18px;
            font-weight: 600;
            color: #333;
        }

        .modal-body {
            padding: 20px;
            max-height: 70vh;
            overflow-y: auto;
        }

        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .new-brand-input, .new-vendor-input {
            margin-top: 8px;
            display: none;
        }

        .search-results-info {
            padding: 12px 20px;
            background: #f8f9fa;
            border-bottom: 1px solid #e0e0e0;
            font-size: 13px;
            color: #666;
            display: flex;
            justify-content: space-between;
            align-items: center;
        }

        .no-products {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        .no-products i {
            font-size: 48px;
            margin-bottom: 16px;
            color: #ddd;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .filter-form {
                flex-direction: column;
            }
            
            .product-item {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .product-meta {
                justify-content: center;
            }
            
            .product-actions {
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
                <a href="receipts.php" class="nav-item">
                    <i class="fas fa-receipt"></i> Receipts
                </a>
                <a href="manage_products.php" class="nav-item active">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="manage_users.php" class="nav-item">
                    <i class="fas fa-users"></i> Users
                </a>
                <a href="logout.php" class="nav-item">
                    <i class="fas fa-sign-out-alt"></i> Logout
                </a>
            </div>
        </div>
        
        <!-- Main Content -->
        <div class="main-content">
            <div class="page-header">
                <h1>Manage Products</h1>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to POS
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="message"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <div class="filter-card">
                <form method="GET" class="filter-form">
                    <div class="form-group">
                        <label>Search</label>
                        <input type="text" name="search" class="form-control" 
                               value="<?php echo htmlspecialchars($search); ?>" placeholder="Name, brand, category...">
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" class="form-control">
                            <option value="">All Categories</option>
                            <?php foreach ($categories as $cat): ?>
                            <option value="<?php echo htmlspecialchars($cat['category']); ?>" 
                                    <?php echo $categoryFilter == $cat['category'] ? 'selected' : ''; ?>>
                                <?php echo ucfirst($cat['category']); ?>
                            </option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    
                    <button type="submit" class="btn btn-primary">Filter</button>
                    <?php if (!empty($search) || !empty($categoryFilter)): ?>
                    <a href="manage_products.php" class="btn btn-secondary">Clear</a>
                    <?php endif; ?>
                </form>
            </div>
            
            <div class="content-grid">
                <!-- Add Product Form -->
                <div class="form-card">
                    <div class="card-header">
                        <h2>Add New Product</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST" id="add-product-form" onsubmit="return validateVendor()">
                            <div class="form-group">
                                <label>Product Name</label>
                                <input type="text" name="name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Price (Rs.)</label>
                                <input type="number" name="price" class="form-control" step="0.01" min="0" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Category</label>
                                <select name="category" id="category_select" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <option value="face">Face</option>
                                    <option value="lips">Lips</option>
                                    <option value="eyes">Eyes</option>
                                    <option value="cheeks">Cheeks</option>
                                    <option value="skincare">Skincare</option>
                                    <option value="nails">Nails</option>
                                    <option value="tools">Tools</option>
                                    <option value="fragrance">Fragrance</option>
                                    <option value="body">Body Care</option>
                                </select>
                                <div id="category-error" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;">
                                    Please select a category
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Brand</label>
                                <select name="brand_select" id="brand_select" class="form-control" required>
                                    <option value="">Select Brand</option>
                                    <?php foreach ($brands as $brand): ?>
                                    <option value="<?php echo htmlspecialchars($brand['brand']); ?>">
                                        <?php echo htmlspecialchars($brand['brand']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                    <option value="others">Others (Add New)</option>
                                </select>
                                <div id="brand-error" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;">
                                    Please select or add a brand
                                </div>
                                <div id="new_brand_container" class="new-brand-input">
                                    <input type="text" name="new_brand" id="new_brand" class="form-control" 
                                           placeholder="Enter new brand name">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Vendor</label>
                                <select name="vendor_select" id="vendor_select" class="form-control">
                                    <option value="">Select Vendor</option>
                                    <?php foreach ($vendors as $vendor): ?>
                                    <option value="<?php echo $vendor['id']; ?>">
                                        <?php echo htmlspecialchars($vendor['name']); ?>
                                    </option>
                                    <?php endforeach; ?>
                                    <option value="others">Others (Add New)</option>
                                </select>
                                <div id="vendor-error" style="display: none; color: #dc3545; font-size: 12px; margin-top: 5px;">
                                    Please select or add a vendor
                                </div>
                                <div id="new_vendor_container" class="new-vendor-input">
                                    <input type="text" name="new_vendor" id="new_vendor" class="form-control" 
                                           placeholder="Enter new vendor name">
                                </div>
                            </div>
                            
                            <div class="form-group">
                                <label>Stock Quantity</label>
                                <input type="number" name="stock" class="form-control" min="0" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Icon Emoji</label>
                                <input type="text" name="icon" class="form-control" placeholder="💄" required>
                            </div>
                            
                            <button type="submit" name="add_product" class="btn btn-primary">Add Product</button>
                        </form>
                    </div>
                </div>
                
                <!-- Product List -->
                <div class="list-card">
                    <div class="card-header">
                        <h2>Product List (<?php echo count($products); ?>)</h2>
                    </div>
                    
                    <?php if (!empty($search) || !empty($categoryFilter)): ?>
                    <div class="search-results-info">
                        <div>
                            <?php if (!empty($search)): ?>
                                Search: "<strong><?php echo htmlspecialchars($search); ?></strong>"
                            <?php endif; ?>
                            <?php if (!empty($categoryFilter)): ?>
                                Category: <strong><?php echo ucfirst($categoryFilter); ?></strong>
                            <?php endif; ?>
                        </div>
                        <a href="manage_products.php" style="color: #667eea; text-decoration: none;">Clear</a>
                    </div>
                    <?php endif; ?>
                    
                    <div class="product-list">
                        <?php if (empty($products)): ?>
                        <div class="no-products">
                            <i class="fas fa-box-open"></i>
                            <h3>No Products Found</h3>
                            <p>Try adjusting your search or add a new product</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($products as $product): 
                                $stockStatus = getStockStatusClass($product['stock']);
                                $isLow = isLowStock($product['stock']);
                                $isOut = isOutOfStock($product['stock']);
                            ?>
                            <div class="product-item <?php echo $isLow || $isOut ? 'stock-alert-row' : ''; ?> <?php echo $isOut ? 'out-of-stock' : ''; ?>">
                                <div class="product-icon"><?php echo htmlspecialchars($product['icon']); ?></div>
                                
                                <div class="product-info">
                                    <h3>
                                        <?php echo htmlspecialchars($product['name']); ?>
                                        <?php if ($isOut): ?>
                                            <span style="color: #dc3545; font-size: 12px; margin-left: 8px;">
                                                <i class="fas fa-times-circle"></i> Out of Stock
                                            </span>
                                        <?php elseif ($isLow): ?>
                                            <span style="color: #856404; font-size: 12px; margin-left: 8px;">
                                                <i class="fas fa-exclamation-triangle"></i> Low Stock
                                            </span>
                                        <?php endif; ?>
                                    </h3>
                                    <div class="product-meta">
                                        <span>Rs.<?php echo number_format($product['price'], 2); ?></span>
                                        <span>Brand: <?php echo htmlspecialchars($product['brand']); ?></span>
                                        <?php if (!empty($product['vendor_name'])): ?>
                                        <span class="vendor-badge"><?php echo htmlspecialchars($product['vendor_name']); ?></span>
                                        <?php endif; ?>
                                        <span style="<?php echo $isLow ? 'color: #856404; font-weight: 600;' : ($isOut ? 'color: #dc3545; font-weight: 600;' : ''); ?>">
                                            Stock: <?php echo $product['stock']; ?>
                                        </span>
                                    </div>
                                    <div style="display: flex; gap: 8px;">
                                        <span class="product-category"><?php echo ucfirst($product['category']); ?></span>
                                        <span class="product-status status-<?php echo $product['status']; ?>">
                                            <?php echo ucfirst($product['status']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="product-actions">
                                    <button onclick="editProduct(<?php 
                                        echo $product['id']; ?>, 
                                        '<?php echo addslashes($product['name']); ?>', 
                                        <?php echo $product['price']; ?>, 
                                        '<?php echo $product['category']; ?>', 
                                        '<?php echo addslashes($product['brand']); ?>', 
                                        <?php echo $product['vendor_id'] ?: 'null'; ?>, 
                                        <?php echo $product['stock']; ?>, 
                                        '<?php echo addslashes($product['icon']); ?>'
                                    )" class="btn btn-primary btn-small">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?php echo $product['id']; ?>">
                                        <button type="submit" name="delete_product" class="btn btn-danger btn-small" 
                                                onclick="return confirm('Are you sure you want to delete this product?')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Modal -->
    <div class="modal" id="edit-modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Product</h3>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit-id">
                    
                    <div class="form-group">
                        <label>Product Name</label>
                        <input type="text" name="name" id="edit-name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Price (Rs.)</label>
                        <input type="number" name="price" id="edit-price" class="form-control" step="0.01" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Category</label>
                        <select name="category" id="edit-category" class="form-control" required>
                            <option value="face">Face</option>
                            <option value="lips">Lips</option>
                            <option value="eyes">Eyes</option>
                            <option value="cheeks">Cheeks</option>
                            <option value="skincare">Skincare</option>
                            <option value="nails">Nails</option>
                            <option value="tools">Tools</option>
                            <option value="fragrance">Fragrance</option>
                            <option value="body">Body Care</option>
                        </select>
                    </div>
                    
                    <div class="form-group">
                        <label>Brand</label>
                        <select name="brand_select" id="edit-brand_select" class="form-control" required>
                            <option value="">Select Brand</option>
                            <?php foreach ($brands as $brand): ?>
                            <option value="<?php echo htmlspecialchars($brand['brand']); ?>">
                                <?php echo htmlspecialchars($brand['brand']); ?>
                            </option>
                            <?php endforeach; ?>
                            <option value="others">Others (Add New)</option>
                        </select>
                        <div id="edit_new_brand_container" class="new-brand-input">
                            <input type="text" name="new_brand" id="edit_new_brand" class="form-control" 
                                   placeholder="Enter new brand name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Vendor</label>
                        <select name="vendor_select" id="edit-vendor_select" class="form-control">
                            <option value="">Select Vendor</option>
                            <?php foreach ($vendors as $vendor): ?>
                            <option value="<?php echo $vendor['id']; ?>">
                                <?php echo htmlspecialchars($vendor['name']); ?>
                            </option>
                            <?php endforeach; ?>
                            <option value="others">Others (Add New)</option>
                        </select>
                        <div id="edit_new_vendor_container" class="new-vendor-input">
                            <input type="text" name="new_vendor" id="edit_new_vendor" class="form-control" 
                                   placeholder="Enter new vendor name">
                        </div>
                    </div>
                    
                    <div class="form-group">
                        <label>Stock Quantity</label>
                        <input type="number" name="stock" id="edit-stock" class="form-control" min="0" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Icon Emoji</label>
                        <input type="text" name="icon" id="edit-icon" class="form-control" required>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="update_product" class="btn btn-primary">Update Product</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        // Brand select for add form
        document.getElementById('brand_select')?.addEventListener('change', function() {
            const container = document.getElementById('new_brand_container');
            container.style.display = this.value === 'others' ? 'block' : 'none';
            document.getElementById('new_brand').required = this.value === 'others';
        });

        // Vendor select for add form
        document.getElementById('vendor_select')?.addEventListener('change', function() {
            const container = document.getElementById('new_vendor_container');
            container.style.display = this.value === 'others' ? 'block' : 'none';
            document.getElementById('new_vendor').required = this.value === 'others';
        });

        // Edit modal functions
        function editProduct(id, name, price, category, brand, vendorId, stock, icon) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-name').value = name;
            document.getElementById('edit-price').value = price;
            document.getElementById('edit-category').value = category;
            document.getElementById('edit-stock').value = stock;
            document.getElementById('edit-icon').value = icon;
            
            // Handle brand
            const brandSelect = document.getElementById('edit-brand_select');
            const brandOption = Array.from(brandSelect.options).find(opt => opt.value === brand);
            if (brandOption) {
                brandSelect.value = brand;
                document.getElementById('edit_new_brand_container').style.display = 'none';
            } else {
                brandSelect.value = 'others';
                document.getElementById('edit_new_brand_container').style.display = 'block';
                document.getElementById('edit_new_brand').value = brand;
            }
            
            // Handle vendor
            const vendorSelect = document.getElementById('edit-vendor_select');
            if (vendorId) {
                const vendorOption = Array.from(vendorSelect.options).find(opt => opt.value == vendorId);
                if (vendorOption) {
                    vendorSelect.value = vendorId;
                    document.getElementById('edit_new_vendor_container').style.display = 'none';
                } else {
                    vendorSelect.value = 'others';
                    document.getElementById('edit_new_vendor_container').style.display = 'block';
                }
            } else {
                vendorSelect.value = '';
                document.getElementById('edit_new_vendor_container').style.display = 'none';
            }
            
            document.getElementById('edit-modal').style.display = 'flex';
        }

        // Brand select for edit form
        document.getElementById('edit-brand_select')?.addEventListener('change', function() {
            const container = document.getElementById('edit_new_brand_container');
            container.style.display = this.value === 'others' ? 'block' : 'none';
            document.getElementById('edit_new_brand').required = this.value === 'others';
        });

        // Vendor select for edit form
        document.getElementById('edit-vendor_select')?.addEventListener('change', function() {
            const container = document.getElementById('edit_new_vendor_container');
            container.style.display = this.value === 'others' ? 'block' : 'none';
            document.getElementById('edit_new_vendor').required = this.value === 'others';
        });

        function closeModal() {
            document.getElementById('edit-modal').style.display = 'none';
        }

        // Force delete product
        function forceDeleteProduct(productId) {
            if (confirm('WARNING: This will permanently delete the product and cannot be undone. Are you sure?')) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="id" value="${productId}">
                    <input type="hidden" name="delete_product" value="1">
                    <input type="hidden" name="force_delete" value="1">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }

        // Validate vendor selection
        function validateVendor() {
            let isValid = true;
            
            // Validate category
            const categorySelect = document.getElementById('category_select');
            const categoryError = document.getElementById('category-error');
            
            if (categorySelect && categorySelect.value === '') {
                categoryError.style.display = 'block';
                categorySelect.focus();
                isValid = false;
            } else if (categoryError) {
                categoryError.style.display = 'none';
            }
            
            // Validate brand
            const brandSelect = document.getElementById('brand_select');
            const newBrandInput = document.getElementById('new_brand');
            const brandError = document.getElementById('brand-error');
            
            if (brandSelect && brandSelect.value === '') {
                brandError.style.display = 'block';
                if (isValid) brandSelect.focus();
                isValid = false;
            } else if (brandSelect && brandSelect.value === 'others' && newBrandInput && newBrandInput.value.trim() === '') {
                brandError.textContent = 'Please enter a brand name';
                brandError.style.display = 'block';
                if (isValid) newBrandInput.focus();
                isValid = false;
            } else if (brandError) {
                brandError.style.display = 'none';
            }
            
            // Validate vendor
            const vendorSelect = document.getElementById('vendor_select');
            const newVendorInput = document.getElementById('new_vendor');
            const vendorError = document.getElementById('vendor-error');
            
            if (vendorSelect && vendorSelect.value === '') {
                vendorError.style.display = 'block';
                if (isValid) vendorSelect.focus();
                isValid = false;
            } else if (vendorSelect && vendorSelect.value === 'others' && newVendorInput && newVendorInput.value.trim() === '') {
                vendorError.textContent = 'Please enter a vendor name';
                vendorError.style.display = 'block';
                if (isValid) newVendorInput.focus();
                isValid = false;
            } else if (vendorError) {
                vendorError.style.display = 'none';
            }
            
            return isValid;
        }

        // Hide errors when fields are filled
        document.getElementById('category_select')?.addEventListener('change', function() {
            if (this.value !== '') {
                document.getElementById('category-error').style.display = 'none';
            }
        });

        document.getElementById('brand_select')?.addEventListener('change', function() {
            if (this.value !== '') {
                document.getElementById('brand-error').style.display = 'none';
            }
        });

        document.getElementById('new_brand')?.addEventListener('input', function() {
            if (this.value.trim() !== '') {
                document.getElementById('brand-error').style.display = 'none';
            }
        });

        // Hide error when vendor is selected
        document.getElementById('vendor_select')?.addEventListener('change', function() {
            if (this.value !== '') {
                document.getElementById('vendor-error').style.display = 'none';
            }
        });

        document.getElementById('new_vendor')?.addEventListener('input', function() {
            if (this.value.trim() !== '') {
                document.getElementById('vendor-error').style.display = 'none';
            }
        });

        // Close modal on outside click
        window.addEventListener('click', function(event) {
            const modal = document.getElementById('edit-modal');
            if (event.target === modal) {
                closeModal();
            }
        });
    </script>
    <script src="common.js?v=<?php echo time(); ?>"></script>
</body>
</html>