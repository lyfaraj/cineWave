<?php
include 'db_connect.php';

$token = $_GET['token'] ?? '';

if ($token) {
    $stmt = $pdo->prepare("SELECT id, email_verified FROM users WHERE email_verification_token = ?");
    $stmt->execute([$token]);
    $user = $stmt->fetch(PDO::FETCH_ASSOC);

    if ($user) {
        if ($user['email_verified']) {
            $msg = "Your email is already verified.";
        } else {
            $update = $pdo->prepare("UPDATE users SET email_verified = 1, email_verification_token = NULL WHERE id = ?");
            $update->execute([$user['id']]);
            $msg = "Email verified successfully! You can now log in.";
        }
    } else {
        $msg = "Invalid verification link.";
    }
} else {
    $msg = "No verification token provided.";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>Email Verification</title>
</head>
<body>
    <h2><?= $msg ?></h2>
    <a href="index.php">Go to Login</a>
</body>
</html>
