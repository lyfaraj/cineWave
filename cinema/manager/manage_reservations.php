<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

$search_query = '';
$user_id = null;
$movie_id = null;
$showtime_id = null;
$search_input = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $user_id = isset($_POST['user_id']) ? intval($_POST['user_id']) : null;
    $movie_id = isset($_POST['movie_id']) ? intval($_POST['movie_id']) : null;
    $showtime_id = isset($_POST['showtime_id']) ? intval($_POST['showtime_id']) : null;
    $search_input = isset($_POST['search_input']) ? trim($_POST['search_input']) : '';

    $conditions = [];
    if ($user_id) {
        $conditions[] = "reservations.user_id = $user_id";
    }
    if ($movie_id) {
        $conditions[] = "reservations.movie_id = $movie_id";
    }
    if ($showtime_id) {
        $conditions[] = "reservations.showtime_id = $showtime_id";
    }
    if ($search_input) {
        $conditions[] = "(users.username LIKE :search_input OR movies.title LIKE :search_input OR reservations.seat_number LIKE :search_input)";
    }

    $search_query = implode(' AND ', $conditions);
}

$movies_stmt = $pdo->query("SELECT * FROM movies");
$movies = $movies_stmt->fetchAll(PDO::FETCH_ASSOC);

$showtimes_stmt = $pdo->query("SELECT * FROM showtimes");
$showtimes = $showtimes_stmt->fetchAll(PDO::FETCH_ASSOC);

$reservations_stmt = $pdo->prepare("
    SELECT reservations.id, users.username, movies.title AS movie_title, showtimes.showtime, 
           reservations.seat_number, reservations.price, reservations.created_at 
    FROM reservations 
    JOIN users ON reservations.user_id = users.id 
    JOIN movies ON reservations.movie_id = movies.id 
    JOIN showtimes ON reservations.showtime_id = showtimes.id 
    WHERE 1" . ($search_query ? " AND $search_query" : "")
);

if ($search_input) {
    $reservations_stmt->bindValue(':search_input', "%$search_input%");
}

$reservations_stmt->execute();
$reservations = $reservations_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Manage Reservations</title>

    <link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
    <script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
    <script src="https://cdn.jsdelivr.net/npm/@popperjs/core@2.9.2/dist/umd/popper.min.js"></script>
    <script src="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/js/bootstrap.min.js"></script>

    <style>
    :root {
        --bg: #1e1e1e;
        --panel: #2a2a2a;
        --soft: #3a3a3a;
        --accent: #e0b973;
        --text: #eaeaea;
        --muted: #9a9a9a;
    }

    /* BODY */
    body {
        background-color: var(--bg);
        color: var(--text);
        font-family: system-ui, -apple-system, sans-serif;
    }

    /* NAVBAR */
    .navbar {
        background-color: #242424 !important;
        border-bottom: 1px solid #333;
    }

    .navbar-brand {
        color: var(--accent) !important;
        font-weight: 500;
        letter-spacing: 1px;
    }

    .nav-link {
        color: #cfcfcf !important;
        font-size: 14px;
    }

    .nav-link:hover {
        color: #ffffff !important;
    }

    /* MAIN PANEL */
    .container {
        margin-top: 40px;
        background-color: var(--panel);
        padding: 36px;
        border-radius: 22px;
        position: relative;
    }

    /* soft glow */
    .container::before {
        content: "";
        position: absolute;
        inset: 0;
        border-radius: 22px;
        background: radial-gradient(circle at top left, rgba(224,185,115,0.10), transparent 60%);
        pointer-events: none;
    }

    /* BUTTONS */
    .btn-primary {
        background-color: var(--accent);
        color: #000;
        border: none;
        border-radius: 999px;
        padding: 6px 18px;
    }

    .btn-warning {
        background-color: #4a4a4a;
        color: #fff;
        border: none;
        border-radius: 999px;
    }

    .btn-danger {
        background-color: transparent;
        color: #ff8a80;
        border: 1px solid #555;
        border-radius: 999px;
    }

    /* FORM AND INPUTS */
    .form-control {
        background-color: var(--bg);
        border: 1px solid #444;
        color: #fff;
        border-radius: 12px;
    }

    .form-control:focus {
        border-color: var(--accent);
        box-shadow: none;
    }

    /* ALERTS */
    .alert-success {
        background-color: #2f3a2f;
        color: #b7e0c2;
        border-radius: 12px;
        border: none;
    }

    .alert-danger {
        background-color: #3a1f1f;
        color: #ff8a80;
        border-radius: 12px;
        border: none;
    }

    /* TABLE DARK MODE */
    .table {
        color: var(--text);
        margin-top: 20px;
    }

    .table thead th {
        color: var(--accent);
        border-bottom: 1px solid #555;
    }

    .table tbody tr {
        background-color: var(--soft);
    }

    .table tbody tr:nth-child(odd) {
        background-color: #3a3a3a;
    }

    .table tbody td {
        color: var(--text);
    }

    .table tbody tr:hover {
        background-color: var(--accent);
        color: #000;
    }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark">
        <a class="navbar-brand" href="#">🎞 Cinema Admin</a>
        <button class="navbar-toggler" type="button" data-toggle="collapse" data-target="#navbarNav">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="navbarNav">
            <ul class="navbar-nav mr-auto">
                <li class="nav-item"><a class="nav-link" href="admin_dashboard.php">Admin Dashboard</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_movies.php">Movies</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_users.php">Users</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_showtimes.php">Showtimes</a></li>
                <li class="nav-item active"><a class="nav-link" href="manage_reservations.php">Reservations</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <h1>Manage Reservations</h1>

        <form method="POST" class="mb-4">
            <div class="form-row">
                <div class="form-group col-md-3">
                    <label for="user_id">Select User</label>
                    <select name="user_id" class="form-control">
                        <option value="">All Users</option>
                        <?php
                        $users_stmt = $pdo->query("SELECT * FROM users");
                        $users = $users_stmt->fetchAll(PDO::FETCH_ASSOC);
                        foreach ($users as $user): ?>
                            <option value="<?= htmlspecialchars($user['id']) ?>" <?= isset($user_id) && $user_id === $user['id'] ? 'selected' : '' ?>><?= htmlspecialchars($user['username']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="movie_id">Select Movie</label>
                    <select name="movie_id" class="form-control">
                        <option value="">All Movies</option>
                        <?php foreach ($movies as $movie): ?>
                            <option value="<?= htmlspecialchars($movie['id']) ?>" <?= isset($movie_id) && $movie_id === $movie['id'] ? 'selected' : '' ?>><?= htmlspecialchars($movie['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="showtime_id">Select Showtime</label>
                    <select name="showtime_id" class="form-control">
                        <option value="">All Showtimes</option>
                        <?php foreach ($showtimes as $showtime): ?>
                            <option value="<?= htmlspecialchars($showtime['id']) ?>" <?= isset($showtime_id) && $showtime_id === $showtime['id'] ? 'selected' : '' ?>><?= htmlspecialchars($showtime['showtime']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group col-md-3">
                    <label for="search_input">Search</label>
                    <input type="text" name="search_input" class="form-control" value="<?= htmlspecialchars($search_input) ?>" placeholder="Search by username, movie, or seat number">
                </div>
            </div>
            <button type="submit" class="btn btn-primary">Search</button>
        </form>

        <h2>Existing Reservations</h2>
        <div class="table-responsive">
            <table class="table table-striped">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Movie</th>
                        <th>Showtime</th>
                        <th>Seat Number</th>
                        <th>Price</th>
                        <th>Created At</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($reservations as $reservation): ?>
                    <tr>
                        <td><?= htmlspecialchars($reservation['username']) ?></td>
                        <td><?= htmlspecialchars($reservation['movie_title']) ?></td>
                        <td><?= htmlspecialchars($reservation['showtime']) ?></td>
                        <td><?= htmlspecialchars($reservation['seat_number']) ?></td>
                        <td><?= htmlspecialchars($reservation['price']) ?></td>
                        <td><?= htmlspecialchars($reservation['created_at']) ?></td>
                        <td>
                            <a href="edit_reservation.php?id=<?= $reservation['id'] ?>" class="btn btn-warning btn-sm">Edit</a>
                            <a href="delete_reservation.php?id=<?= $reservation['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this reservation?');">Delete</a>
                        </td>
                    </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    </div>
</body>
</html>
