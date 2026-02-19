<?php
require_once 'config.php';

// Redirect if already logged in
if (isset($_SESSION['user_id'])) {
    header('Location: dashboard.php');
    exit;
}

// Handle login
$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $username = trim($_POST['username']);
    $password = trim($_POST['password']);
    
    if (empty($username) || empty($password)) {
        $error = 'Please enter both username and password!';
    } else {
        // Simple plain text password check
        $sql = "SELECT * FROM users WHERE username = ? AND password = ?";
        $user = dbFetchOne($sql, [$username, $password]);
        
        if ($user) {
            $_SESSION['user_id'] = $user['id'];
            $_SESSION['username'] = $user['username'];
            $_SESSION['full_name'] = $user['full_name'];
            $_SESSION['role'] = $user['role'];
            header('Location: dashboard.php');
            exit;
        } else {
            $error = 'Invalid username or password!';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Cosmetics POS - Login</title>
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: Arial, sans-serif;
        }

        body {
            margin: 0;
            padding: 0;
            min-height: 100vh;
            position: relative;
            overflow: hidden;
        }

        /* Background image takes full screen */
        .background-image {
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            object-fit: cover;
            z-index: -1;
        }

        /* Login container - positioned in center */
        .login-container {
            position: absolute;
            top: 50%;
            left: 50%;
            transform: translate(-50%, -50%);
            text-align: center;
            width: 90%;
            max-width: 400px;
        }

        /* Title - larger, bold */
        h1 {
            font-size: 36px;
            color: #000;
            margin-bottom: 10px;
            font-weight: bold;
        }

        /* Subtitle - smaller */
        .subtitle {
            font-size: 18px;
            color: #444;
            margin-bottom: 40px;
        }

        /* Form elements */
        .form-group {
            margin-bottom: 25px;
            text-align: left;
        }

        /* Labels */
        label {
            display: block;
            font-size: 18px;
            color: #000;
            margin-bottom: 8px;
            font-weight: normal;
        }

        /* Inputs - simple, clean */
        input {
            width: 100%;
            padding: 12px 0;
            border: none;
            border-bottom: 1px solid #000;
            background: transparent;
            font-size: 18px;
            color: #000;
            outline: none;
        }

        /* Login button - simple */
        .login-btn {
            width: 100%;
            padding: 14px;
            background: #000;
            color: white;
            border: none;
            font-size: 18px;
            font-weight: normal;
            cursor: pointer;
            margin-top: 10px;
        }

        /* Error message */
        .error {
            color: #ff0000;
            margin-bottom: 15px;
            font-size: 16px;
        }
    </style>
</head>
<body>
    <!-- Background image -->
    <img src="imagecosmetics.avif" alt="Background" class="background-image">

    <!-- Login form - EXACTLY like the image -->
    <div class="login-container">
        <h1>Cosmetics POS</h1>
        <p class="subtitle">Point of Sale System</p>
        
        <?php if ($error): ?>
            <div class="error"><?php echo htmlspecialchars($error); ?></div>
        <?php endif; ?>
        
        <form method="POST" action="">
            <div class="form-group">
                <label>Username</label>
                <input type="text" 
                       name="username" 
                       required
                       autocomplete="username">
            </div>
            
            <div class="form-group">
                <label>Password</label>
                <input type="password" 
                       name="password" 
                       required
                       autocomplete="current-password">
            </div>
            
            <button type="submit" class="login-btn">
                Login
            </button>
        </form>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function() {
            // Auto-focus username field
            document.querySelector('input[name="username"]').focus();
        });
    </script>
</body>
</html>
