<?php
session_start();
require 'db_connect.php';

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    header("Location: login.php");
    exit;
}

$user_id = $_SESSION['user_id'];
$success_msg = "";
$error_msg = "";

// 1. Handle Profile Update (Username, Email, Phone)
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['update_profile'])) {
    $stmt = $pdo->prepare("UPDATE users SET username=?, email=?, phone=? WHERE id=?");
    if ($stmt->execute([$_POST['username'], $_POST['email'], $_POST['phone'], $user_id])) {
        $success_msg = "Your profile has been updated successfully.";
        $_SESSION['username'] = $_POST['username'];
    }
}

// 2. Handle Password Change
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['change_password'])) {
    $current_pwd = $_POST['current_password'];
    $new_pwd = password_hash($_POST['new_password'], PASSWORD_DEFAULT);
    
    $stmt = $pdo->prepare("SELECT password FROM users WHERE id=?");
    $stmt->execute([$user_id]);
    $user_data = $stmt->fetch();
    
    if (password_verify($current_pwd, $user_data['password'])) {
        $update = $pdo->prepare("UPDATE users SET password=? WHERE id=?");
        $update->execute([$new_pwd, $user_id]);
        $success_msg = "Security settings updated: Password changed.";
    } else {
        $error_msg = "The current password you entered is incorrect.";
    }
}

// 3. Fetch Data
$stmt = $pdo->prepare("SELECT * FROM users WHERE id=?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

$stmt = $pdo->prepare("
    SELECT r.id, r.seat_number, m.title, m.image, s.show_date, s.show_time
    FROM reservations r
    JOIN showtimes s ON r.showtime_id = s.id
    JOIN movies m ON s.movie_id = m.id
    WHERE r.user_id = ?
    ORDER BY s.show_date DESC
");
$stmt->execute([$user_id]);
$reservations = $stmt->fetchAll(PDO::FETCH_ASSOC);
$today = date('Y-m-d');
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Dashboard | CineWave Studios</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        :root {
            --primary: #e63946;
            --accent: #e6c77c;
            --bg: #050505;
            --panel: rgba(255, 255, 255, 0.03);
            --border: rgba(255, 255, 255, 0.08);
            --glass: rgba(255, 255, 255, 0.05);
        }

        * { box-sizing: border-box; margin: 0; padding: 0; transition: all 0.3s ease; }
        body { font-family: 'Inter', sans-serif; background: var(--bg); color: #fff; line-height: 1.6; }
        h1, h2, h3, .brand { font-family: 'Cinzel', serif; }

        /* MODERN HERO (NO BG IMAGE) */
        .hero {
            padding: 150px 8% 60px;
            background: radial-gradient(circle at top right, rgba(230, 57, 70, 0.08), transparent),
                        radial-gradient(circle at bottom left, rgba(230, 199, 124, 0.05), transparent);
            border-bottom: 1px solid var(--border);
        }
        .profile-container {
            max-width: 1300px; margin: 0 auto;
            display: flex; justify-content: space-between; align-items: center;
        }
        .user-info-main { display: flex; align-items: center; gap: 30px; }
        .avatar-circle {
            width: 110px; height: 110px;
            background: linear-gradient(45deg, var(--primary), var(--accent));
            border-radius: 50%; display: flex; align-items: center; justify-content: center;
            font-size: 2.8rem; color: #000; font-family: 'Cinzel';
            box-shadow: 0 10px 30px rgba(230, 57, 70, 0.2); border: 5px solid var(--bg);
        }
        .user-text h1 { font-size: 2.5rem; margin-bottom: 5px; letter-spacing: 1px; }
        .user-text p { color: #888; font-size: 0.9rem; display: flex; align-items: center; gap: 8px; }
        
        .user-stats { display: flex; gap: 20px; }
        .stat-box {
            background: var(--glass); padding: 20px; border-radius: 18px;
            border: 1px solid var(--border); text-align: center; min-width: 130px;
        }
        .stat-box span { display: block; font-size: 1.5rem; font-weight: bold; color: var(--accent); font-family: 'Cinzel'; }
        .stat-box label { font-size: 10px; text-transform: uppercase; letter-spacing: 1px; color: #666; }

        /* MAIN CONTENT */
        .main-content { max-width: 1300px; margin: 0 auto; padding: 60px 5%; }
        .layout { display: grid; grid-template-columns: 380px 1fr; gap: 60px; }

        .section-header {
            font-size: 12px; text-transform: uppercase; letter-spacing: 3px; 
            margin-bottom: 30px; color: var(--accent); display: flex; align-items: center; gap: 15px;
        }
        .section-header::after { content: ''; height: 1px; flex: 1; background: var(--border); }

        /* CARDS & FORMS */
        .settings-card { background: var(--panel); border: 1px solid var(--border); padding: 35px; border-radius: 25px; margin-bottom: 30px; }
        .input-group { margin-bottom: 22px; }
        .input-group label { font-size: 10px; color: #777; letter-spacing: 1px; margin-bottom: 8px; display: block; text-transform: uppercase; }
        .input-group input {
            width: 100%; padding: 14px; background: rgba(0,0,0,0.3);
            border: 1px solid var(--border); border-radius: 10px; color: #fff; font-size: 0.9rem;
        }
        .input-group input:focus { border-color: var(--primary); outline: none; }
        
        .btn-update {
            width: 100%; padding: 16px; background: var(--primary); border: none;
            border-radius: 10px; color: #fff; font-family: 'Cinzel'; font-weight: bold;
            letter-spacing: 1px; cursor: pointer;
        }
        .btn-update:hover { background: #ff4d5a; transform: translateY(-2px); }

        /* TICKETS */
        .tickets-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(320px, 1fr)); gap: 25px; }
        .ticket-card {
            background: var(--panel); border: 1px solid var(--border); border-radius: 20px; 
            overflow: hidden; position: relative; display: flex; flex-direction: column;
        }
        .ticket-expired { opacity: 0.5; filter: grayscale(1); }
        .ticket-img { height: 160px; background-size: cover; background-position: center; position: relative; }
        .ticket-badge {
            position: absolute; top: 15px; right: 15px; padding: 5px 12px;
            font-size: 10px; font-weight: bold; border-radius: 5px; text-transform: uppercase;
        }
        .badge-upcoming { background: #42f572; color: #000; }
        .badge-past { background: #333; color: #fff; }

        .ticket-body { padding: 25px; flex-grow: 1; }
        .ticket-info { font-size: 12px; color: #aaa; margin-top: 10px; }
        .ticket-info p { margin-bottom: 6px; display: flex; align-items: center; gap: 10px; }
        .ticket-info i { color: var(--accent); width: 15px; }

        .qr-section {
            border-top: 1px dashed var(--border); margin-top: 20px; padding-top: 20px;
            display: flex; align-items: center; justify-content: space-between;
        }
        .qr-code { font-size: 2.2rem; opacity: 0.7; }
        .ref-no { text-align: right; }
        .ref-no span { display: block; font-size: 8px; color: #555; text-transform: uppercase; }
        .ref-no b { font-size: 11px; color: #777; font-family: monospace; }

        @media(max-width: 1100px) {
            .layout { grid-template-columns: 1fr; }
            .profile-container { flex-direction: column; gap: 30px; text-align: center; }
            .user-info-main { flex-direction: column; }
        }

    </style>
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<header class="hero">
    <div class="profile-container">
        <div class="user-info-main">
            <div class="avatar-circle">
                <?= strtoupper(substr($user['username'], 0, 1)) ?>
            </div>
            <div class="user-text">
                <p><i class="fa-solid fa-crown" style="color: var(--accent);"></i> CINEWAVE ELITE MEMBER</p>
                <h1>Welcome back, <?= htmlspecialchars($user['username']) ?></h1>
                <p><i class="fa-regular fa-envelope"></i> <?= htmlspecialchars($user['email']) ?></p>
            </div>
        </div>

        <div class="user-stats">
            <div class="stat-box">
                <span><?= count($reservations) ?></span>
                <label>Reservations</label>
            </div>
            <div class="stat-box">
                <span>150</span>
                <label>Wave Points</label>
            </div>
        </div>
    </div>
</header>

<main class="main-content">
    <div class="layout">
        
        <aside>
            <div class="section-header">Account Settings</div>
            
            <div class="settings-card">
                <?php if($success_msg): ?>
                    <div style="background: rgba(66, 245, 114, 0.1); color:#42f572; padding: 12px; border-radius: 8px; margin-bottom:20px; font-size:12px; border: 1px solid #42f572;">
                        <i class="fa-solid fa-circle-check"></i> <?= $success_msg ?>
                    </div>
                <?php endif; ?>
                
                <?php if($error_msg): ?>
                    <div style="background: rgba(230, 57, 70, 0.1); color:var(--primary); padding: 12px; border-radius: 8px; margin-bottom:20px; font-size:12px; border: 1px solid var(--primary);">
                        <i class="fa-solid fa-circle-exclamation"></i> <?= $error_msg ?>
                    </div>
                <?php endif; ?>

                <form method="POST">
                    <div class="input-group">
                        <label>Username</label>
                        <input type="text" name="username" value="<?= htmlspecialchars($user['username']) ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Email Address</label>
                        <input type="email" name="email" value="<?= htmlspecialchars($user['email']) ?>" required>
                    </div>
                    <div class="input-group">
                        <label>Phone Number</label>
                        <input type="text" name="phone" value="<?= htmlspecialchars($user['phone'] ?? '') ?>" placeholder="+961 ..">
                    </div>
                    <button type="submit" name="update_profile" class="btn-update">UPDATE PROFILE</button>
                </form>
            </div>

            <div class="settings-card">
                <h3 style="font-size: 11px; letter-spacing: 2px; color: var(--accent); margin-bottom: 20px;">SECURITY</h3>
                <form method="POST">
                    <div class="input-group">
                        <label>Current Password</label>
                        <input type="password" name="current_password" required>
                    </div>
                    <div class="input-group">
                        <label>New Password</label>
                        <input type="password" name="new_password" required>
                    </div>
                    <button type="submit" name="change_password" class="btn-update" style="background: transparent; border: 1px solid var(--border);">CHANGE PASSWORD</button>
                </form>
            </div>
        </aside>

        <section>
            <div class="section-header">My Movie Tickets</div>
            <div class="tickets-grid">
                <?php if(!empty($reservations)): foreach($reservations as $r): 
                    $is_past = ($r['show_date'] < $today);
                ?>
                <div class="ticket-card <?= $is_past ? 'ticket-expired' : '' ?>">
                    <div class="ticket-img" style="background-image: url('<?= htmlspecialchars($r['image']) ?>');">
                        <span class="ticket-badge <?= $is_past ? 'badge-past' : 'badge-upcoming' ?>">
                            <?= $is_past ? 'Expired' : 'Upcoming' ?>
                        </span>
                    </div>
                    <div class="ticket-body">
                        <h3 style="color: var(--accent); font-size: 1.2rem;"><?= htmlspecialchars($r['title']) ?></h3>
                        <div class="ticket-info">
                            <p><i class="fa-regular fa-calendar"></i> <?= date("l, M d", strtotime($r['show_date'])) ?></p>
                            <p><i class="fa-regular fa-clock"></i> <?= date("h:i A", strtotime($r['show_time'])) ?></p>
                            <p style="color: #fff; font-weight: bold; margin-top: 10px;">SEAT: <?= htmlspecialchars($r['seat_number']) ?></p>
                        </div>
                        
                        <div class="qr-section">
                            <div class="qr-code"><i class="fa-solid fa-qrcode"></i></div>
                            <div class="ref-no">
                                <span>Booking Ref</span>
                                <b>#CW-<?= $r['id'] + 1000 ?></b>
                            </div>
                        </div>
                    </div>
                </div>
                <?php endforeach; else: ?>
                <div style="grid-column: 1/-1; padding: 100px; text-align: center; background: var(--panel); border-radius: 30px; border: 1px dashed var(--border);">
                    <i class="fa-solid fa-ticket" style="font-size: 3rem; opacity: 0.1; margin-bottom: 20px;"></i>
                    <p style="color: #555; letter-spacing: 2px;">Your ticket collection is empty.</p>
                    <a href="index.php" style="color: var(--accent); font-size: 12px; margin-top: 15px; display: inline-block;">Browse Movies Now</a>
                </div>
                <?php endif; ?>
            </div>
        </section>

    </div>
</main>

<?php include 'includes/footer.php'; ?>

</body>
</html>