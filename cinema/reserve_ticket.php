<?php
session_start();
include 'db_connect.php';
header('Content-Type: application/json');

// --- Check login ---
if (!isset($_SESSION['logged_in'])) {
    echo json_encode(['success' => false, 'message' => 'You must be logged in']);
    exit;
}

$user_id = $_SESSION['user_id'];

// --- Read JSON input ---
$input = json_decode(file_get_contents('php://input'), true);
$movie_id = intval($input['movie_id'] ?? 0);
$showtime_id = intval($input['showtime_id'] ?? 0);
$seats = $input['seats'] ?? [];

if (!$movie_id || !$showtime_id || empty($seats)) {
    echo json_encode(['success' => false, 'message' => 'Invalid reservation data']);
    exit;
}

// --- Fetch showtime info for VIP rows & pricing ---
$stmt = $pdo->prepare("SELECT r.vip_rows, r.room_type FROM showtimes s JOIN showrooms r ON s.showroom_id = r.id WHERE s.id = ?");
$stmt->execute([$showtime_id]);
$showtime = $stmt->fetch();

if (!$showtime) {
    echo json_encode(['success' => false, 'message' => 'Showtime not found']);
    exit;
}

$vipRows = intval($showtime['vip_rows']);
$roomType = $showtime['room_type'] ?? 'Standard';
$vipPrice = ($roomType === 'VIP') ? 20 : 15;
$regularPrice = 10;

// --- Determine which seats are VIP ---
$vipSeatLetters = range('A', chr(64 + $vipRows)); // e.g., ['A','B'] if vipRows=2

try {
    $pdo->beginTransaction();

    $stmt = $pdo->prepare("
        INSERT INTO reservations (user_id, movie_id, showtime_id, seat_number, price, created_at)
        VALUES (?, ?, ?, ?, ?, NOW())
    ");

    foreach ($seats as $seat) {
        $seatLetter = preg_replace('/\d+/', '', $seat); // get row letter
        $isVip = in_array($seatLetter, $vipSeatLetters);
        $price = $isVip ? $vipPrice : $regularPrice;

        // Optional: check if seat already reserved
        $check = $pdo->prepare("SELECT COUNT(*) FROM reservations WHERE showtime_id=? AND seat_number=?");
        $check->execute([$showtime_id, $seat]);
        if ($check->fetchColumn() > 0) {
            throw new Exception("Seat $seat already reserved");
        }

        $stmt->execute([$user_id, $movie_id, $showtime_id, $seat, $price]);
    }

    $pdo->commit();
    echo json_encode(['success' => true]);

} catch (Exception $e) {
    $pdo->rollBack();
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}

