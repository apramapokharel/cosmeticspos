<?php
/**
 * Database Fix: Remove foreign key constraint to allow product deletion
 * Run this file once to fix the database structure
 */

require_once 'config.php';

echo "<!DOCTYPE html><html><head><title>Database Fix</title>";
echo "<style>body{font-family:Arial,sans-serif;max-width:800px;margin:40px auto;padding:20px;}</style>";
echo "</head><body>";
echo "<h2>Fixing Database Foreign Key Constraints...</h2>";

try {
    $db = getDB();
    $dbName = DB_NAME;
    
    // First, check what constraints exist
    echo "<p>Checking existing constraints in database '<strong>{$dbName}</strong>'...</p>";
    $result = $db->query("SELECT CONSTRAINT_NAME 
                          FROM information_schema.KEY_COLUMN_USAGE 
                          WHERE TABLE_SCHEMA = '{$dbName}' 
                          AND TABLE_NAME = 'order_items' 
                          AND COLUMN_NAME = 'product_id' 
                          AND REFERENCED_TABLE_NAME = 'products'");
    
    if (!$result) {
        throw new Exception("Failed to query constraints: " . $db->error);
    }
    
    $constraints = [];
    while ($row = $result->fetch_assoc()) {
        $constraints[] = $row['CONSTRAINT_NAME'];
        echo "<p>✓ Found constraint: <strong>" . htmlspecialchars($row['CONSTRAINT_NAME']) . "</strong></p>";
    }
    
    if (empty($constraints)) {
        echo "<p style='color: orange;'>⚠ No foreign key constraints found on order_items.product_id</p>";
        echo "<p>This might mean:</p>";
        echo "<ul>";
        echo "<li>The constraint was already removed</li>";
        echo "<li>The database structure is different than expected</li>";
        echo "</ul>";
    } else {
        // Drop all foreign key constraints on product_id
        foreach ($constraints as $constraint) {
            echo "<p>Dropping constraint: <strong>{$constraint}</strong>...</p>";
            $dropResult = $db->query("ALTER TABLE order_items DROP FOREIGN KEY `{$constraint}`");
            if (!$dropResult) {
                throw new Exception("Failed to drop constraint {$constraint}: " . $db->error);
            }
            echo "<p style='color: green;'>✓ Successfully dropped {$constraint}</p>";
        }
    }
    
    // Modify product_id column to allow NULL
    echo "<p>Modifying product_id column to allow NULL...</p>";
    $modifyResult = $db->query("ALTER TABLE order_items MODIFY product_id INT NULL");
    if (!$modifyResult) {
        throw new Exception("Failed to modify column: " . $db->error);
    }
    echo "<p style='color: green;'>✓ Column modified to allow NULL</p>";
    
    // Add new foreign key constraint with ON DELETE SET NULL
    echo "<p>Adding new foreign key constraint with ON DELETE SET NULL...</p>";
    $addResult = $db->query("ALTER TABLE order_items 
                ADD CONSTRAINT order_items_product_fk 
                FOREIGN KEY (product_id) REFERENCES products(id) 
                ON DELETE SET NULL 
                ON UPDATE CASCADE");
    if (!$addResult) {
        throw new Exception("Failed to add new constraint: " . $db->error);
    }
    echo "<p style='color: green;'>✓ New constraint added successfully</p>";
    
    echo "<hr>";
    echo "<h3 style='color: green;'>✓✓✓ Database Fixed Successfully! ✓✓✓</h3>";
    echo "<p><strong>You can now delete products without errors.</strong></p>";
    echo "<p>When you delete a product:</p>";
    echo "<ul>";
    echo "<li>The product will be removed from the products table</li>";
    echo "<li>Past orders will remain intact (product_id will be set to NULL)</li>";
    echo "<li>Product names are already stored in order_items, so receipts will still show the product name</li>";
    echo "</ul>";
    echo "<p><a href='manage_products.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; display: inline-block; margin-top: 20px; border-radius: 4px;'>Go to Products Management</a></p>";
    
} catch (Exception $e) {
    echo "<hr>";
    echo "<h3 style='color: red;'>❌ Error Occurred</h3>";
    echo "<p style='color: red; background: #fee; padding: 10px; border: 1px solid #fcc;'>" . htmlspecialchars($e->getMessage()) . "</p>";
    echo "<hr>";
    echo "<h4>Manual Fix Instructions (Use phpMyAdmin):</h4>";
    echo "<ol>";
    echo "<li>Open phpMyAdmin in your browser</li>";
    echo "<li>Select '<strong>" . htmlspecialchars(DB_NAME) . "</strong>' database from the left sidebar</li>";
    echo "<li>Click on '<strong>order_items</strong>' table</li>";
    echo "<li>Go to the '<strong>Structure</strong>' tab</li>";
    echo "<li>Scroll down to find the foreign key constraint on 'product_id' (usually named 'order_items_ibfk_2' or similar)</li>";
    echo "<li>Click '<strong>Drop</strong>' next to that foreign key</li>";
    echo "<li>Then go to the '<strong>SQL</strong>' tab and run this SQL code:</li>";
    echo "</ol>";
    echo "<pre style='background: #f5f5f5; padding: 15px; border: 1px solid #ddd; overflow-x: auto;'>";
    echo "-- Step 1: Allow NULL values in product_id column\n";
    echo "ALTER TABLE order_items MODIFY product_id INT NULL;\n\n";
    echo "-- Step 2: Add new foreign key with ON DELETE SET NULL\n";
    echo "ALTER TABLE order_items \n";
    echo "ADD CONSTRAINT order_items_product_fk \n";
    echo "FOREIGN KEY (product_id) REFERENCES products(id) \n";
    echo "ON DELETE SET NULL \n";
    echo "ON UPDATE CASCADE;";
    echo "</pre>";
    echo "<p><a href='fix_foreign_key.php' style='padding: 10px 20px; background: #667eea; color: white; text-decoration: none; display: inline-block; margin-top: 20px; border-radius: 4px;'>Try Again</a></p>";
}

echo "</body></html>";
?>

