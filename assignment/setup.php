<?php
/**
 * Setup Script for Real Estate Listing Platform
 * Run this once to set up the database with correct password hashes
 */

require_once 'config/db.php';

echo "Setting up database...\n";

try {
    // Update passwords for all users
    $adminPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $agentPassword = password_hash('admin123', PASSWORD_DEFAULT);
    $userPassword = password_hash('admin123', PASSWORD_DEFAULT);
    
    $stmt = $conn->prepare("UPDATE users SET password = ? WHERE username = ?");
    
    $stmt->execute([$adminPassword, 'admin']);
    echo "✓ Admin password updated\n";
    
    $stmt->execute([$agentPassword, 'agent1']);
    echo "✓ Agent password updated\n";
    
    $stmt->execute([$userPassword, 'user1']);
    echo "✓ User password updated\n";
    
    echo "\nSetup completed successfully!\n";
    echo "You can now login with:\n";
    echo "  Admin: username: admin, password: admin123\n";
    echo "  Agent: username: agent1, password: admin123\n";
    echo "  User: username: user1, password: admin123\n";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage() . "\n";
    echo "Make sure you have imported database.sql first!\n";
}
?>
