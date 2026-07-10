<?php
require 'config/database.php';
try {
    $pdo->exec("ALTER TABLE laporan ADD COLUMN departemen VARCHAR(100) DEFAULT NULL AFTER tingkat");
    echo "Column departemen added successfully.\n";
} catch (PDOException $e) {
    if (strpos($e->getMessage(), "Duplicate column name") !== false) {
        echo "Column already exists.\n";
    } else {
        echo "Error: " . $e->getMessage() . "\n";
    }
}
