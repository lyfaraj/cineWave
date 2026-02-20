<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

if (isset($_GET['delete'])) {
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'admin'");
    $stmt->execute([$_GET['delete']]);
    $success = "Admin removed from the crew.";
}

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['edit_id'])) {
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ? AND role = 'admin'");
        $stmt->execute([$_POST['username'], $_POST['edit_id']]);
        $success = "Admin updated successfully.";
    } else {
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, 'admin')");
        $stmt->execute([$_POST['username'], $password]);
        $success = "New admin added.";
    }
}

$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'admin'");
$stmt->execute();
$admins = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Admin Dashboard</title>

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
    background: radial-gradient(
        circle at top left,
        rgba(224,185,115,0.10),
        transparent 60%
    );
    pointer-events: none;
}

/* GRID */
.admin-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
    margin-top: 30px;
}

/* CARD */
.admin-card {
    background-color: var(--soft);
    border-radius: 18px;
    padding: 18px;
    transition: transform 0.25s ease, background-color 0.3s ease;
}

.admin-card:hover {
    transform: translateY(-4px);
    background-color: #424242;
}

.admin-name {
    font-size: 18px;
    margin-bottom: 14px;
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
            <li class="nav-item"><a class="nav-link" href="manage_movies.php">Movies</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_users.php">Users</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_showtimes.php">Showtimes</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_reservations.php">Reservations</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>

<div class="container">

    <small style="letter-spacing:2px;color:#8d8d8d;">NOW PLAYING</small>
    <h1>Night Shift Dashboard</h1>
    <p>A calm place to manage tonight’s crew.</p>

    <?php if (isset($success)) echo "<div class='alert alert-success mt-3'>$success</div>"; ?>

    <div class="admin-grid">

        <!-- ADD ADMIN CARD -->
        <div class="admin-card text-center d-flex flex-column justify-content-center"
             style="cursor:pointer;"
             data-toggle="modal"
             data-target="#addAdminModal">
            <div style="font-size:32px;color:var(--accent);">+</div>
            <p class="mt-2">Add new crew member</p>
        </div>

        <!-- EXISTING ADMINS -->
        <?php foreach ($admins as $admin): ?>
        <div class="admin-card">
            <div class="admin-name"><?= htmlspecialchars($admin['username']) ?></div>
            <div class="d-flex justify-content-between">
                <button class="btn btn-warning btn-sm"
                    onclick="openEditModal(<?= $admin['id'] ?>,'<?= htmlspecialchars($admin['username']) ?>')">
                    Edit
                </button>
                <a href="?delete=<?= $admin['id'] ?>"
                   class="btn btn-danger btn-sm"
                   onclick="return confirm('Remove this admin?')">
                    Remove
                </a>
            </div>
        </div>
        <?php endforeach; ?>

    </div>
</div>

<!-- MODALS -->
<div class="modal fade" id="addAdminModal">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h5>Add admin</h5>
            <form method="POST">
                <input class="form-control mb-3" name="username" placeholder="Username" required>
                <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
                <button class="btn btn-primary btn-block">Save</button>
            </form>
        </div>
    </div>
</div>

<div class="modal fade" id="editAdminModal">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h5>Edit admin</h5>
            <form method="POST">
                <input type="hidden" name="edit_id" id="edit_id">
                <input class="form-control mb-3" name="username" id="edit_username" required>
                <button class="btn btn-primary btn-block">Save changes</button>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(id, username) {
    document.getElementById('edit_id').value = id;
    document.getElementById('edit_username').value = username;
    $('#editAdminModal').modal('show');
}
</script>

</body>
</html>
