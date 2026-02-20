<?php
session_start();
error_reporting(E_ALL);
ini_set('display_errors', 1);

include 'db_connect.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Handle user delete
if (isset($_GET['delete'])) {
    $user_id = $_GET['delete'];
    $stmt = $pdo->prepare("DELETE FROM users WHERE id = ? AND role = 'user'");
    $stmt->execute([$user_id]);
    $success = "User deleted successfully!";
}

// Handle message delete
if (isset($_GET['delete_message'])) {
    $msg_id = $_GET['delete_message'];
    $stmt = $pdo->prepare("DELETE FROM contact_messages WHERE id = ?");
    if ($stmt->execute([$msg_id])) {
        $success = "Message deleted successfully!";
    } else {
        $error = "Error deleting message.";
    }
}

// Handle add/edit user
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $username = $_POST['username'];
        $password = password_hash($_POST['password'], PASSWORD_DEFAULT);
        $role = 'user';
        $stmt = $pdo->prepare("INSERT INTO users (username, password, role) VALUES (?, ?, ?)");
        if ($stmt->execute([$username, $password, $role])) {
            $success = "User added successfully!";
        } else {
            $error = "Error adding user.";
        }
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $user_id = $_POST['user_id'];
        $username = $_POST['username'];
        $stmt = $pdo->prepare("UPDATE users SET username = ? WHERE id = ?");
        if ($stmt->execute([$username, $user_id])) {
            $success = "User updated successfully!";
        } else {
            $error = "Error updating user.";
        }
    }
}

// Fetch users
$stmt = $pdo->prepare("SELECT * FROM users WHERE role = 'user'");
$stmt->execute();
$users = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch messages
$stmt = $pdo->prepare("SELECT * FROM contact_messages ORDER BY created_at DESC");
$stmt->execute();
$messages = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Manage Users</title>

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

/* GRID */
.user-grid {
    display: grid;
    grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
    gap: 22px;
    margin-top: 30px;
}

/* CARD */
.user-card {
    background-color: var(--soft);
    border-radius: 18px;
    padding: 18px;
    transition: transform 0.25s ease, background-color 0.3s ease;
}

.user-card:hover {
    transform: translateY(-4px);
    background-color: #424242;
}

.user-name {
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

.alert-danger {
    background-color: #3a1f1f;
    color: #ff8a80;
    border-radius: 12px;
    border: none;
}

/* TABLE DARK MODE */
.table {
    color: var(--text);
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
            <li class="nav-item active"><a class="nav-link" href="manage_users.php">Users</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_showtimes.php">Showtimes</a></li>
            <li class="nav-item"><a class="nav-link" href="manage_reservations.php">Reservations</a></li>
            <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
        </ul>
    </div>
</nav>

<div class="container">
    <small style="letter-spacing:2px;color:#8d8d8d;">CREW PANEL</small>
    <h1>User Management</h1>
    <p>Manage all registered users below.</p>

    <?php if(isset($success)) echo "<div class='alert alert-success mt-3'>$success</div>"; ?>
    <?php if(isset($error)) echo "<div class='alert alert-danger mt-3'>$error</div>"; ?>

    <!-- ADD USER CARD -->
    <div class="user-grid">
        <div class="user-card text-center d-flex flex-column justify-content-center" style="cursor:pointer;" data-toggle="modal" data-target="#addUserModal">
            <div style="font-size:32px;color:var(--accent);">+</div>
            <p class="mt-2">Add new user</p>
        </div>

        <!-- EXISTING USERS -->
        <?php foreach($users as $user): ?>
        <div class="user-card">
            <div class="user-name"><?= htmlspecialchars($user['username']) ?></div>
            <div class="d-flex justify-content-between">
                <button class="btn btn-warning btn-sm" onclick="openEditModal(<?= $user['id'] ?>,'<?= htmlspecialchars($user['username']) ?>')">Edit</button>
                <a href="?delete=<?= $user['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this user?')">Delete</a>
            </div>
        </div>
        <?php endforeach; ?>
    </div>

    <!-- MESSAGES -->
    <h2 class="mt-4">Messages Sent</h2>
    <div class="table-responsive">
        <table class="table table-striped">
            <thead>
                <tr>
                    <th>ID</th><th>Name</th><th>Email</th><th>Message</th><th>Sent At</th><th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach($messages as $msg): ?>
                <tr>
                    <td><?= htmlspecialchars($msg['id']) ?></td>
                    <td><?= htmlspecialchars($msg['name']) ?></td>
                    <td><?= htmlspecialchars($msg['email']) ?></td>
                    <td><?= htmlspecialchars($msg['message']) ?></td>
                    <td><?= htmlspecialchars($msg['created_at']) ?></td>
                    <td>
                        <a href="?delete_message=<?= $msg['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Delete this message?')">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>
</div>

<!-- ADD USER MODAL -->
<div class="modal fade" id="addUserModal">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h5>Add New User</h5>
            <form method="POST">
                <input class="form-control mb-3" name="username" placeholder="Username" required>
                <input class="form-control mb-3" type="password" name="password" placeholder="Password" required>
                <input type="hidden" name="action" value="add">
                <button class="btn btn-primary btn-block">Save</button>
            </form>
        </div>
    </div>
</div>

<!-- EDIT USER MODAL -->
<div class="modal fade" id="editUserModal">
    <div class="modal-dialog">
        <div class="modal-content p-4">
            <h5>Edit User</h5>
            <form method="POST">
                <input type="hidden" name="user_id" id="edit_user_id">
                <input class="form-control mb-3" name="username" id="edit_username" required>
                <input type="hidden" name="action" value="edit">
                <button class="btn btn-primary btn-block">Save changes</button>
            </form>
        </div>
    </div>
</div>

<script>
function openEditModal(id, username) {
    document.getElementById('edit_user_id').value = id;
    document.getElementById('edit_username').value = username;
    $('#editUserModal').modal('show');
}
</script>

</body>
</html>
