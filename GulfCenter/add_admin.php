<?php
require_once 'includes/db_connect.php';

$username = 'Gulfcenter@admin.com';
$password = 'admin123';

$hashed_password = password_hash($password, PASSWORD_DEFAULT);

$stmt = $conn->prepare("INSERT INTO admin_users (username, password, name) VALUES (?, ?, ?)");
$name = "Admin"; // Display name
$stmt->bind_param("sss", $username, $hashed_password, $name);

if ($stmt->execute()) {
    echo "✅ Admin account created: $username / $password";
} else {
    echo "❌ Error: " . $stmt->error;
}
?>
