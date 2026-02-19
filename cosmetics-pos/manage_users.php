<?php
require_once 'config.php';
$user = checkLogin();
checkAdmin();

// Handle form submissions
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['add_user'])) {
        $username = trim($_POST['username']);
        $password = trim($_POST['password']);
        $full_name = trim($_POST['full_name']);
        $role = $_POST['role'];
        
        $check = dbFetchOne("SELECT id FROM users WHERE username = ?", [$username]);
        
        if ($check) {
            $message = "Username already exists";
        } else {
            dbExecute("INSERT INTO users (username, password, full_name, role) VALUES (?, ?, ?, ?)",
                     [$username, $password, $full_name, $role]);
            $message = "User added successfully";
        }
    }
    elseif (isset($_POST['edit_user'])) {
        $id = (int)$_POST['id'];
        $username = trim($_POST['username']);
        $full_name = trim($_POST['full_name']);
        $role = $_POST['role'];
        
        $check = dbFetchOne("SELECT id FROM users WHERE username = ? AND id != ?", [$username, $id]);
        
        if ($check) {
            $message = "Username already exists";
        } else {
            dbExecute("UPDATE users SET username=?, full_name=?, role=? WHERE id=?", 
                     [$username, $full_name, $role, $id]);
            
            if (!empty($_POST['password'])) {
                $password = trim($_POST['password']);
                dbExecute("UPDATE users SET password=? WHERE id=?", [$password, $id]);
            }
            
            $message = "User updated successfully";
        }
    }
    elseif (isset($_POST['delete_user'])) {
        $id = (int)$_POST['id'];
        
        if ($id == $user['user_id']) {
            $message = "You cannot delete your own account";
        } else {
            $orderCheck = dbFetchOne("SELECT COUNT(*) as count FROM orders WHERE staff_id = ?", [$id]);
            
            if ($orderCheck['count'] > 0) {
                $message = "Cannot delete user with existing orders";
            } else {
                dbExecute("DELETE FROM users WHERE id=?", [$id]);
                $message = "User deleted successfully";
            }
        }
    }
}

// Get all users
$users = dbFetchAll("SELECT * FROM users ORDER BY role, username");
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Cosmetics POS</title>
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

        .form-group {
            margin-bottom: 16px;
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

        .user-list {
            max-height: 600px;
            overflow-y: auto;
        }

        .user-item {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 16px;
            align-items: center;
            padding: 16px;
            border-bottom: 1px solid #f0f0f0;
        }

        .user-item:last-child {
            border-bottom: none;
        }

        .user-info h3 {
            font-size: 15px;
            font-weight: 600;
            margin-bottom: 4px;
        }

        .user-meta {
            display: flex;
            gap: 16px;
            font-size: 12px;
            color: #666;
            margin-bottom: 8px;
        }

        .user-role {
            padding: 2px 8px;
            font-size: 11px;
            border: 1px solid transparent;
            display: inline-block;
        }

        .role-admin {
            background: #e3f2fd;
            border-color: #bbdefb;
            color: #1565c0;
        }

        .role-staff {
            background: #f3e5f5;
            border-color: #e1bee7;
            color: #7b1fa2;
        }

        .user-actions {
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

        .message.error {
            background: #fee;
            border-color: #fcc;
            color: #c33;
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
            max-width: 450px;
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
        }

        .modal-footer {
            padding: 16px 20px;
            border-top: 1px solid #e0e0e0;
            display: flex;
            gap: 12px;
            justify-content: flex-end;
        }

        .password-note {
            font-size: 11px;
            color: #999;
            margin-top: 4px;
        }

        .no-users {
            text-align: center;
            padding: 60px 20px;
            color: #999;
        }

        @media (max-width: 768px) {
            .content-grid {
                grid-template-columns: 1fr;
            }
            
            .user-item {
                grid-template-columns: 1fr;
                text-align: center;
            }
            
            .user-meta {
                justify-content: center;
            }
            
            .user-actions {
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
                <a href="manage_products.php" class="nav-item">
                    <i class="fas fa-box"></i> Products
                </a>
                <a href="manage_users.php" class="nav-item active">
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
                <h1>Manage Users</h1>
                <a href="dashboard.php" class="btn btn-secondary">
                    <i class="fas fa-arrow-left"></i> Back to POS
                </a>
            </div>
            
            <?php if ($message): ?>
                <div class="message <?php echo strpos($message, 'exists') !== false || strpos($message, 'Cannot') !== false ? 'error' : ''; ?>">
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <div class="content-grid">
                <!-- Add User Form -->
                <div class="form-card">
                    <div class="card-header">
                        <h2>Add New User</h2>
                    </div>
                    <div class="card-body">
                        <form method="POST">
                            <div class="form-group">
                                <label>Username</label>
                                <input type="text" name="username" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Password</label>
                                <input type="password" name="password" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Full Name</label>
                                <input type="text" name="full_name" class="form-control" required>
                            </div>
                            
                            <div class="form-group">
                                <label>Role</label>
                                <select name="role" class="form-control" required>
                                    <option value="staff">Staff</option>
                                    <option value="admin">Admin</option>
                                </select>
                            </div>
                            
                            <button type="submit" name="add_user" class="btn btn-primary">Add User</button>
                        </form>
                    </div>
                </div>
                
                <!-- User List -->
                <div class="list-card">
                    <div class="card-header">
                        <h2>User List (<?php echo count($users); ?>)</h2>
                    </div>
                    
                    <div class="user-list">
                        <?php if (empty($users)): ?>
                        <div class="no-users">
                            <i class="fas fa-users" style="font-size: 48px; margin-bottom: 16px; color: #ddd;"></i>
                            <p>No users found</p>
                        </div>
                        <?php else: ?>
                            <?php foreach ($users as $userData): ?>
                            <div class="user-item">
                                <div class="user-info">
                                    <h3><?php echo htmlspecialchars($userData['full_name']); ?></h3>
                                    <div class="user-meta">
                                        <span>Username: <?php echo htmlspecialchars($userData['username']); ?></span>
                                        <span>Joined: <?php echo date('M j, Y', strtotime($userData['created_at'])); ?></span>
                                    </div>
                                    <div>
                                        <span class="user-role role-<?php echo $userData['role']; ?>">
                                            <?php echo ucfirst($userData['role']); ?>
                                        </span>
                                    </div>
                                </div>
                                
                                <div class="user-actions">
                                    <button onclick="editUser(<?php 
                                        echo $userData['id']; ?>, 
                                        '<?php echo addslashes($userData['username']); ?>', 
                                        '<?php echo addslashes($userData['full_name']); ?>', 
                                        '<?php echo $userData['role']; ?>'
                                    )" class="btn btn-primary btn-small">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <form method="POST" style="display: inline;">
                                        <input type="hidden" name="id" value="<?php echo $userData['id']; ?>">
                                        <button type="submit" name="delete_user" class="btn btn-danger btn-small" 
                                                onclick="return confirm('Delete this user?')">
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
                <h3>Edit User</h3>
            </div>
            <form method="POST">
                <div class="modal-body">
                    <input type="hidden" name="id" id="edit-id">
                    
                    <div class="form-group">
                        <label>Username</label>
                        <input type="text" name="username" id="edit-username" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Password (leave blank to keep current)</label>
                        <input type="password" name="password" class="form-control">
                        <div class="password-note">Only enter to change password</div>
                    </div>
                    
                    <div class="form-group">
                        <label>Full Name</label>
                        <input type="text" name="full_name" id="edit-full_name" class="form-control" required>
                    </div>
                    
                    <div class="form-group">
                        <label>Role</label>
                        <select name="role" id="edit-role" class="form-control" required>
                            <option value="staff">Staff</option>
                            <option value="admin">Admin</option>
                        </select>
                    </div>
                </div>
                
                <div class="modal-footer">
                    <button type="button" onclick="closeModal()" class="btn btn-secondary">Cancel</button>
                    <button type="submit" name="edit_user" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>

    <script>
        function editUser(id, username, full_name, role) {
            document.getElementById('edit-id').value = id;
            document.getElementById('edit-username').value = username;
            document.getElementById('edit-full_name').value = full_name;
            document.getElementById('edit-role').value = role;
            document.getElementById('edit-modal').style.display = 'flex';
        }

        function closeModal() {
            document.getElementById('edit-modal').style.display = 'none';
        }

        window.addEventListener('click', function(event) {
            const modal = document.getElementById('edit-modal');
            if (event.target === modal) {
                closeModal();
            }
        });
    </script>
    <script src="common.js"></script>
</body>
</html>