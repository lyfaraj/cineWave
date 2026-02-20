<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

if (isset($_GET['delete'])) {
    $showtime_id = intval($_GET['delete']);
    $stmt = $pdo->prepare("DELETE FROM showtimes WHERE id = ?");
    if ($stmt->execute([$showtime_id])) {
        $success = "Showtime deleted successfully!";
    } else {
        $error = "Error deleting showtime.";
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $showtime_id = intval($_POST['showtime_id']);
        $movie_id = intval($_POST['movie_id']);
        $showtime = $_POST['showtime'];

        $stmt = $pdo->prepare("UPDATE showtimes SET movie_id = ?, showtime = ? WHERE id = ?");
        if ($stmt->execute([$movie_id, $showtime, $showtime_id])) {
            header('Location: manage_showtimes.php');
            exit;
        } else {
            $error = "Error updating showtime.";
        }
    } else {
        $movie_id = intval($_POST['movie_id']);
        $showtime = $_POST['showtime'];

        $stmt = $pdo->prepare("INSERT INTO showtimes (movie_id, showtime) VALUES (?, ?)");
        if ($stmt->execute([$movie_id, $showtime])) {
            header('Location: manage_showtimes.php');
            exit;
        } else {
            $error = "Error adding showtime.";
        }
    }
}

// Fetch movies
$movies_stmt = $pdo->query("SELECT * FROM movies");
$movies = $movies_stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch showtimes with movie_id for editing
$showtimes_stmt = $pdo->query("
    SELECT showtimes.id, showtimes.showtime, showtimes.movie_id, movies.title AS movie_title
    FROM showtimes 
    JOIN movies ON showtimes.movie_id = movies.id
");
$showtimes = $showtimes_stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Showtimes</title>

<link rel="stylesheet" href="https://stackpath.bootstrapcdn.com/bootstrap/4.5.2/css/bootstrap.min.css">
<script src="https://code.jquery.com/jquery-3.5.1.slim.min.js"></script>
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

/* MODALS */
.modal-content {
    background-color: var(--panel);
    border-radius: 20px;
    border: none;
}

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

/* CARD BUTTON GRID */
.card-grid {
    display: flex;
    flex-wrap: wrap;
    gap: 15px;
    margin-bottom: 20px;
}
</style>
</head>
<body>

<!-- NAVBAR -->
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
            <li class="nav-item active"><a class="nav-link" href="manage_showtimes.php">Showtimes</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_reservations.php">Reservations</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <small style="letter-spacing:2px;color:#8d8d8d;">CREW PANEL</small>
    <h1>Showtime Management</h1>
    <p>Manage all showtimes for your movies below.</p>

    <?php if (isset($error)) echo "<div class='alert alert-danger mt-3'>$error</div>"; ?>
    <?php if (isset($success)) echo "<div class='alert alert-success mt-3'>$success</div>"; ?>

    <div class="card-grid">
        <button class="btn btn-primary" data-toggle="modal" data-target="#addShowtimeModal">+ Add Showtime</button>
    </div>

    <h2>Existing Showtimes</h2>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>Movie</th>
                    <th>Showtime</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($showtimes as $showtime): ?>
                <tr>
                    <td><?= htmlspecialchars($showtime['movie_title']) ?></td>
                    <td><?= htmlspecialchars($showtime['showtime']) ?></td>
                    <td>
                        <button class="btn btn-warning btn-sm" onclick="openEditModal(
                            <?= $showtime['id'] ?>,
                            <?= $showtime['movie_id'] ?>,
                            '<?= htmlspecialchars($showtime['showtime']) ?>'
                        )">Edit</button>
                        <a href="?delete=<?= $showtime['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this showtime?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD SHOWTIME MODAL -->
<div class="modal fade" id="addShowtimeModal">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h5>Add New Showtime</h5>
            <form method="POST">
                <div class="form-group">
                    <label for="movie_id">Select Movie</label>
                    <select name="movie_id" class="form-control" required>
                        <option value="">Choose a movie</option>
                        <?php foreach ($movies as $movie): ?>
                            <option value="<?= htmlspecialchars($movie['id']) ?>"><?= htmlspecialchars($movie['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="showtime">Showtime</label>
                    <input type="datetime-local" name="showtime" class="form-control" required>
                </div>
                <input type="hidden" name="action" value="add">
                <button class="btn btn-primary btn-block">Add Showtime</button>
            </form>
        </div>
    </div>
</div>

<!-- EDIT SHOWTIME MODAL -->
<div class="modal fade" id="editShowtimeModal">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h5>Edit Showtime</h5>
            <form method="POST">
                <input type="hidden" name="action" value="edit">
                <input type="hidden" name="showtime_id" id="editShowtimeId">
                <div class="form-group">
                    <label for="editMovieId">Select Movie</label>
                    <select name="movie_id" id="editMovieId" class="form-control" required>
                        <?php foreach ($movies as $movie): ?>
                            <option value="<?= htmlspecialchars($movie['id']) ?>"><?= htmlspecialchars($movie['title']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="editShowtime">Showtime</label>
                    <input type="datetime-local" name="showtime" id="editShowtime" class="form-control" required>
                </div>
                <button class="btn btn-primary btn-block">Update Showtime</button>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(id, movieId, showtime) {
    document.getElementById('editShowtimeId').value = id;
    document.getElementById('editMovieId').value = movieId;
    document.getElementById('editShowtime').value = showtime;
    $('#editShowtimeModal').modal('show');
}
</script>

</body>
</html>
