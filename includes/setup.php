<?php
include '../includes/config.php';

try {
    // Read SQL file
    $sql = file_get_contents('voting_system.sql');
    
    // Execute SQL queries
    $pdo->exec($sql);
    
    echo "Database setup completed successfully!";
    echo "<br>Default Admin Credentials:";
    echo "<br>Username: admin";
    echo "<br>Password: password";
} catch(PDOException $e) {
    die("Database setup failed: " . $e->getMessage());
}
?>