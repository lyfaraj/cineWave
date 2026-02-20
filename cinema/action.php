<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $image = $_POST['image'];

        $stmt = $pdo->prepare("INSERT INTO movies (title, director, year, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $director, $year, $description, $image]);

        header('Location: manage_movies.php');
        exit;
    }
}

$stmt = $pdo->query("SELECT * FROM movies");
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>


<!DOCTYPE html>
<html lang="en">
<body>
    <div class="form-group">
        <label for="image">Image URL</label>
        <input type="text" name="image" class="form-control" placeholder="Enter image URL" required>
    </div>
</body>
</html>