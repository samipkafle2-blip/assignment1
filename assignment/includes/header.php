<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo isset($pageTitle) ? e($pageTitle) . ' - ' : ''; ?>Real Estate Listing Platform</title>
    <link rel="stylesheet" href="../assets/css/style.css">
</head>
<body>
    <nav class="navbar">
        <div class="container">
            <div class="nav-brand">
                <a href="index.php">🏠 Real Estate Platform</a>
            </div>
            <ul class="nav-menu">
                <?php if (isLoggedIn()): ?>
                    <li><a href="index.php">Properties</a></li>
                    <li><a href="search.php">Search</a></li>
                    <li>
                        <a href="my_inquiries.php" class="nav-inquiries-link">
                            🛒 My Inquiries
                            <?php 
                            // Get pending inquiries count if database connection is available
                            if (isset($conn)) {
                                $pendingCount = getPendingInquiriesCount($conn);
                                if ($pendingCount > 0): 
                            ?>
                                <span class="inquiry-badge"><?php echo $pendingCount; ?></span>
                            <?php 
                                endif;
                            }
                            ?>
                        </a>
                    </li>
                    <?php if (hasRole('admin') || hasRole('agent')): ?>
                        <li><a href="add.php">Add Property</a></li>
                        <li><a href="inquiries.php">Inquiries</a></li>
                    <?php endif; ?>
                    <li class="nav-user">
                        <span>Welcome, <?php echo e($_SESSION['username']); ?> (<?php echo e(getRoleDisplayName($_SESSION['role'])); ?>)</span>
                        <a href="logout.php" class="btn-logout">Logout</a>
                    </li>
                <?php else: ?>
                    <li><a href="login.php">Login</a></li>
                <?php endif; ?>
            </ul>
        </div>
    </nav>
    <main class="main-content">
        <div class="container">
            <?php if (isset($_GET['success'])): ?>
                <div class="alert alert-success">
                    <?php echo e($_GET['success']); ?>
                </div>
            <?php endif; ?>
            <?php if (isset($_GET['error'])): ?>
                <div class="alert alert-error">
                    <?php echo e($_GET['error']); ?>
                </div>
            <?php endif; ?>
