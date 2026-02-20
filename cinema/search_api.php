<?php
// search_api.php
include 'db_connect.php';
$q = $_GET['q'] ?? '';
$stmt = $pdo->prepare("SELECT m.*, g.name AS genre_name FROM movies m 
                       LEFT JOIN genres g ON m.genre_id = g.id 
                       WHERE m.title LIKE ? LIMIT 10");
$stmt->execute(["%$q%"]);
echo json_encode($stmt->fetchAll(PDO::FETCH_ASSOC));