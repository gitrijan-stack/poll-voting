<?php
// Start session and include config first
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}

// Define functions if not already defined
if (!function_exists('isLoggedIn')) {
    function isLoggedIn() {
        return isset($_SESSION['user_id']);
    }
}

if (!function_exists('isAdmin')) {
    function isAdmin() {
        return isset($_SESSION['admin_id']);
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>BCA Voting System</title>
    <link rel="stylesheet" href="../votingpoll/css/style.css">
    <link rel="stylesheet" href="../votingpoll/css/responsive.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
</head>
<body>
    <nav class="navbar">
        <div class="nav-container">
            <div class="nav-logo">
                <a href="../admin/index.php">
                    <i class="fas fa-vote-yea"></i> BCA Voting System
                </a>
            </div>
            <div class="nav-menu">
                <?php if(isLoggedIn()): ?>
                    <span style="color: var(--primary); font-weight: 600;">
                        <i class="fas fa-user"></i> <?php echo $_SESSION['user_name']; ?>
                    </span>
                    <a href="../dashboard.php"><i class="fas fa-tachometer-alt"></i> Dashboard</a>
                    <a href="../vote.php"><i class="fas fa-vote-yea"></i> Vote</a>
                    <a href="../results.php"><i class="fas fa-chart-bar"></i> Results</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php elseif(isAdmin()): ?>
                    <span style="color: var(--secondary); font-weight: 600;">
                        <i class="fas fa-user-shield"></i> <?php echo $_SESSION['admin_name']; ?>
                    </span>
                    <a href="index.php"><i class="fas fa-cog"></i> Admin Panel</a>
                    <a href="logout.php"><i class="fas fa-sign-out-alt"></i> Logout</a>
                <?php else: ?>
                    <a href="index.php"><i class="fas fa-home"></i> Home</a>
                    <a href="login.php"><i class="fas fa-sign-in-alt"></i> Login</a>
                    <a href="register.php"><i class="fas fa-user-plus"></i> Register</a>
                <?php endif; ?>
            </div>
        </div>
    </nav>
    <div class="container">