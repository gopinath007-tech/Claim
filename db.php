<?php
/*
 * db.php
 * Database Connection
 * Update with your MySQL server details.
 */

$servername = "localhost"; // Or "localhost"
$username = "root";        // Your MySQL username
$password = "";            // Your MySQL password
$dbname = "college_billing_system"; // Your database name from the .sql file

// Create connection
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname", $username, $password);
    // Set the PDO error mode to exception
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch(PDOException $e) {
    die("ERROR: Could not connect. " . $e->getMessage());
}

// --- Business Logic Constants ---
// You can change these rates as needed
define('LOCAL_ALLOWANCE_RATE', 150.00);   // Amount per day for local faculty
define('HALTING_ALLOWANCE_RATE', 250.00); // Amount per day for non-local (halting) faculty
?>
