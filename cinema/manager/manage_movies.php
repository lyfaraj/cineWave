<?php
session_start();
include 'db_connect.php';

if (!isset($_SESSION['logged_in']) || $_SESSION['user_role'] !== 'admin') {
    header('Location: index.php');
    exit;
}

// Handle add/edit actions
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    if (isset($_POST['action']) && $_POST['action'] === 'add') {
        $title = $_POST['title'];
        $director = $_POST['director'];
        $year = intval($_POST['year']);
        $description = $_POST['description'];
        $image = $_POST['image'];

        $stmt = $pdo->prepare("INSERT INTO movies (title, director, year, description, image) VALUES (?, ?, ?, ?, ?)");
        $stmt->execute([$title, $director, $year, $description, $image]);

        header('Location: manage_movies.php');
        exit;
    } elseif (isset($_POST['action']) && $_POST['action'] === 'edit') {
        $movie_id = $_POST['movie_id'];
        $title = $_POST['title'];
        $director = $_POST['director'];
        $year = intval($_POST['year']);
        $description = $_POST['description'];
        $image = $_POST['image'];

        $stmt = $pdo->prepare("UPDATE movies SET title = ?, director = ?, year = ?, description = ?, image = ? WHERE id = ?");
        $stmt->execute([$title, $director, $year, $description, $image, $movie_id]);

        header('Location: manage_movies.php');
        exit;
    }
}

// Fetch movies
$stmt = $pdo->query("SELECT * FROM movies");
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, shrink-to-fit=no">
    <title>Manage Movies</title>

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

        /* CONTAINER */
        .container {
            margin-top: 40px;
            background-color: var(--panel);
            padding: 36px;
            border-radius: 22px;
            position: relative;
        }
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

        /* FORM */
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

        /* TABLE */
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
                <li class="nav-item active"><a class="nav-link" href="manage_movies.php">Manage Movies</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_users.php">Manage Users</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_showtimes.php">Manage Showtimes</a></li>
                <li class="nav-item"><a class="nav-link" href="manage_reservations.php">Manage Reservations</a></li>
                <li class="nav-item"><a class="nav-link" href="logout.php">Logout</a></li>
            </ul>
        </div>
    </nav>

    <div class="container">
        <h1>Manage Movies</h1>
        <button class="btn btn-primary mb-2" data-toggle="modal" data-target="#addMovieModal">Add Movie</button>

        <table class="table table-responsive">
            <thead>
                <tr>
                    <th>ID</th>
                    <th>Title</th>
                    <th>Director</th>
                    <th>Year</th>
                    <th>Actions</th>
                </tr>
            </thead>
            <tbody>
                <?php foreach ($movies as $movie): ?>
                <tr>
                    <td><?= htmlspecialchars($movie['id']) ?></td>
                    <td><?= htmlspecialchars($movie['title']) ?></td>
                    <td><?= htmlspecialchars($movie['director']) ?></td>
                    <td><?= htmlspecialchars($movie['year']) ?></td>
                    <td>
                        <button class="btn btn-warning btn-sm" data-toggle="modal" data-target="#editMovieModal" data-id="<?= $movie['id'] ?>" data-title="<?= htmlspecialchars($movie['title']) ?>" data-director="<?= htmlspecialchars($movie['director']) ?>" data-year="<?= $movie['year'] ?>" data-description="<?= htmlspecialchars($movie['description']) ?>" data-image="<?= htmlspecialchars($movie['image']) ?>">Edit</button>
                        <a href="?delete=<?= $movie['id'] ?>" class="btn btn-danger btn-sm" onclick="return confirm('Are you sure you want to delete this movie?');">Delete</a>
                    </td>
                </tr>
                <?php endforeach; ?>
            </tbody>
        </table>
    </div>

    <!-- Add Movie Modal -->
    <div class="modal fade" id="addMovieModal" tabindex="-1" role="dialog" aria-labelledby="addMovieModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="background-color: var(--panel); color: var(--text);">
                <div class="modal-header">
                    <h5 class="modal-title" id="addMovieModalLabel">Add Movie</h5>
                    <button type="button" class="close text-light" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="title">Title</label>
                            <input type="text" name="title" class="form-control" placeholder="Enter movie title" required>
                        </div>
                        <div class="form-group">
                            <label for="director">Director</label>
                            <input type="text" name="director" class="form-control" placeholder="Enter director's name" required>
                        </div>
                        <div class="form-group">
                            <label for="year">Year</label>
                            <input type="number" name="year" class="form-control" placeholder="Enter release year" required>
                        </div>
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea name="description" class="form-control" placeholder="Enter movie description" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="image">Image URL</label>
                            <input type="text" name="image" class="form-control" placeholder="Enter image URL" required>
                        </div>
                        <input type="hidden" name="action" value="add">
                        <button type="submit" class="btn btn-primary">Add Movie</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <!-- Edit Movie Modal -->
    <div class="modal fade" id="editMovieModal" tabindex="-1" role="dialog" aria-labelledby="editMovieModalLabel" aria-hidden="true">
        <div class="modal-dialog" role="document">
            <div class="modal-content" style="background-color: var(--panel); color: var(--text);">
                <div class="modal-header">
                    <h5 class="modal-title" id="editMovieModalLabel">Edit Movie</h5>
                    <button type="button" class="close text-light" data-dismiss="modal" aria-label="Close">
                        <span aria-hidden="true">&times;</span>
                    </button>
                </div>
                <div class="modal-body">
                    <form method="POST">
                        <div class="form-group">
                            <label for="edit_title">Title</label>
                            <input type="text" name="title" id="edit_title" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_director">Director</label>
                            <input type="text" name="director" id="edit_director" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_year">Year</label>
                            <input type="number" name="year" id="edit_year" class="form-control" required>
                        </div>
                        <div class="form-group">
                            <label for="edit_description">Description</label>
                            <textarea name="description" id="edit_description" class="form-control" rows="4" required></textarea>
                        </div>
                        <div class="form-group">
                            <label for="edit_image">Image URL</label>
                            <input type="text" name="image" id="edit_image" class="form-control" required>
                        </div>
                        <input type="hidden" name="movie_id" id="edit_movie_id">
                        <input type="hidden" name="action" value="edit">
                        <button type="submit" class="btn btn-primary">Update Movie</button>
                    </form>
                </div>
            </div>
        </div>
    </div>

    <script>
        $('#editMovieModal').on('show.bs.modal', function (event) {
            var button = $(event.relatedTarget);
            var movieId = button.data('id');
            var title = button.data('title');
            var director = button.data('director');
            var year = button.data('year');
            var description = button.data('description');
            var image = button.data('image');

            var modal = $(this);
            modal.find('#edit_movie_id').val(movieId);
            modal.find('#edit_title').val(title);
            modal.find('#edit_director').val(director);
            modal.find('#edit_year').val(year);
            modal.find('#edit_description').val(description);
            modal.find('#edit_image').val(image);
        });
    </script>
</body>
</html>
