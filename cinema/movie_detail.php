<?php
session_start();
include 'db_connect.php';

$movie_id    = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
$showtime_id = filter_input(INPUT_GET, 'showtime_id', FILTER_VALIDATE_INT);
$selected_date = filter_input(INPUT_GET, 'date', FILTER_SANITIZE_STRING);

if (!$movie_id) die("Invalid movie ID");

// --- FETCH MOVIE ---
$stmt = $pdo->prepare("
    SELECT m.*, g.name AS genre_name 
    FROM movies m
    LEFT JOIN genres g ON m.genre_id = g.id
    WHERE m.id = ?
");
$stmt->execute([$movie_id]);
$movie = $stmt->fetch();
if (!$movie) die("Movie not found");

// --- FETCH SHOWTIMES + ROOM INFO ---
$stmt = $pdo->prepare("
    SELECT s.*, r.name as hall_name, r.seat_count, r.vip_rows, r.room_type
    FROM showtimes s 
    JOIN showrooms r ON s.showroom_id = r.id 
    WHERE s.movie_id = ? 
    ORDER BY s.show_date ASC, s.show_time ASC
");
$stmt->execute([$movie_id]);
$all_showtimes = $stmt->fetchAll();

$unique_dates = array_unique(array_column($all_showtimes, 'show_date'));
if (!$selected_date && !empty($unique_dates)) $selected_date = $unique_dates[0];

$available_times = array_filter($all_showtimes, function($st) use ($selected_date) {
    return $st['show_date'] == $selected_date;
});

$current_showtime_data = null;
if ($showtime_id) {
    foreach($all_showtimes as $st) { 
        if($st['id'] == $showtime_id) { 
            $current_showtime_data = $st; 
            break; 
        } 
    }
} elseif (!empty($available_times)) {
    $current_showtime_data = reset($available_times);
    $showtime_id = $current_showtime_data['id'];
}

// --- RESERVED SEATS ---
$reserved = [];
if ($showtime_id) {
    $stmt = $pdo->prepare("SELECT seat_number FROM reservations WHERE showtime_id = ?");
    $stmt->execute([$showtime_id]);
    $reserved = array_map('strval', $stmt->fetchAll(PDO::FETCH_COLUMN));
}

// --- ROOM CONFIG ---
$totalSeats = $current_showtime_data['seat_count'] ?? 0;
$vipRows    = $current_showtime_data['vip_rows'] ?? 0;
$roomType   = $current_showtime_data['room_type'] ?? 'Standard';

$seatPrices = [
    'VIP' => ($roomType === 'VIP') ? 20.00 : 15.00,
    'Regular' => 10.00
];

$rows = range('A', 'Z');

// --- LAYOUT CALC ---
if($totalSeats <= 100) $sections = 1;
elseif($totalSeats <= 200) $sections = 2;
elseif($totalSeats <= 300) $sections = 3;
else $sections = 4;

$maxSeatsPerRow = ceil($totalSeats / ($sections * 10));
$rowCount = ceil($totalSeats / ($maxSeatsPerRow * $sections));
$seatsPerRow = $maxSeatsPerRow * $sections;

// --- SEAT MARKUP ---
function seatMarkup($seatId, $cat, $isRes, $price) {
    $cls = $isRes ? 'reserved' : 'available';
    echo "<div class='seat $cls' data-seat='$seatId' data-category='$cat' data-price='$price'>
            <div class='back'></div>
            <div class='arm left'></div>
            <div class='arm right'></div>
            <div class='base'></div>
          </div>";
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<title>CineWave | <?= htmlspecialchars($movie['title']) ?></title>
<link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
<style>
*, *::before, *::after {
    box-sizing: border-box;
}
:root {
    --primary: #e63946;
    --accent: #e6c77c;
    --bg: #050505;
    --seat-available: #3b3b50;
}
body { 
    font-family:'Inter',sans-serif; 
    background:var(--bg); 
    color:#fff; 
    overflow-x:hidden; 
    width:100%;
    margin:0; 
    padding:0;
}
h1,h2,h3, .brand { 
    font-family:'Cinzel',serif; 
}

/* HERO */
.movie-backdrop { height:30vh; width:100%; background: url('<?= htmlspecialchars($movie['image']) ?>') no-repeat center 20%; background-size:cover; filter: brightness(0.3) blur(4px); mask-image: linear-gradient(to bottom, black 50%, transparent 100%); }
.main-content { max-width:1200px; margin:-140px auto 60px; padding:0 20px; position:relative; z-index:10; }
.layout { display:grid; grid-template-columns:320px 1fr; gap:40px; }

/* SIDEBAR */
.sidebar { position:sticky; top:80px; height:fit-content; }
.poster-card { border-radius:12px; overflow:hidden; box-shadow:0 15px 40px rgba(0,0,0,0.7),0 0 15px rgba(230,57,70,0.2); border:1px solid rgba(255,255,255,0.1); }
.poster-card img { width:100%; display:block; }
.play-btn { position:relative; display:flex; align-items:center; justify-content:center; width:56px; height:56px; margin:-28px auto 20px; border-radius:50%; background:radial-gradient(circle at top left,#ff4d5a,#b11226); color:#fff; text-decoration:none; box-shadow:0 0 0 0 rgba(230,57,70,0.7),0 8px 28px rgba(230,57,70,0.6); transition:0.3s; }
.play-btn::before { content:""; position:absolute; inset:-6px; border-radius:50%; border:2px solid rgba(230,57,70,0.6); animation:pulse 2.5s infinite; }
@keyframes pulse {0%{transform:scale(0.9);opacity:0.6;}50%{transform:scale(1.05);opacity:0.2;}100%{transform:scale(0.9);opacity:0.6;}}
.play-btn:hover{transform:scale(1.1);}
.sidebar-meta{padding:10px 0;}
.meta-label{font-size:10px;color:var(--accent);text-transform:uppercase;letter-spacing:1.5px;margin-bottom:6px;display:block;font-weight:bold;}
.meta-value{font-size:14px;color:#bbb;line-height:1.5;margin-bottom:18px;display:block;}

/* HEADER */
.movie-title{font-size:3em;margin-bottom:10px;line-height:1.1;}
.top-meta{display:flex;align-items:center;gap:16px;font-weight:bold;color:var(--accent);margin-bottom:20px;}
.hall-badge{background:var(--primary);color:#fff;padding:3px 10px;border-radius:4px;font-size:12px;font-weight:800;text-transform:uppercase;}

/* PICKERS */
.selection-row{display:flex;gap:16px;margin-bottom:30px;}
.selection-box{background: rgba(255,255,255,0.03); border:1px solid rgba(255,255,255,0.05); padding:15px; border-radius:12px; flex:1;}
.picker-title{font-family:'Cinzel'; font-size:13px; color:#fff; margin-bottom:10px; display:block; border-left:3px solid var(--primary); padding-left:10px;}
.date-grid,.time-grid{display:flex;gap:8px; flex-wrap:wrap;}
.date-btn,.time-btn{padding:6px 12px; border:1px solid rgba(255,255,255,0.1); border-radius:6px; color:#fff; text-decoration:none; font-size:12px; font-weight:bold; transition:0.3s;}
.date-btn.active{background:var(--primary); border-color:var(--primary);}
.time-btn.active{border-color:var(--accent); color:var(--accent); background: rgba(230,199,124,0.1);}

/* SCREEN WITH DOWNWARD GLOW ONLY */
.screen-wrapper {
    width: 100%;
    display: flex;
    flex-direction: column;
    align-items: center;
    /* Reset margin to your original spacing */
    margin: 10px 0 40px 0; 
    /* Shadow pointing DOWN (15px) instead of UP */
    filter: drop-shadow(0px 15px 20px rgba(255, 255, 255, 0.4));
    animation: screenGlowPulse 4s infinite ease-in-out;
}

.screen {
    width: 70%;
    height: 40px; /* Back to your original height */
    background: #fff;
    /* Your original polygon shape */
    clip-path: polygon(0% 0%, 100% 0%, 85% 100%, 15% 100%);
    display: flex;
    align-items: center;
    justify-content: center;
    position: relative;
}

.screen span {
    font-size: 11px;
    letter-spacing: 15px;
    color: #000;
    font-weight: 900;
    opacity: 0.3;
}

/* Pulse animation affecting only the downward glow */
@keyframes screenGlowPulse {
    0%, 100% { filter: drop-shadow(0px 10px 15px rgba(255, 255, 255, 0.3)); }
    50% { filter: drop-shadow(0px 20px 30px rgba(255, 255, 255, 0.5)); }
}

/* CINEMA SEATING */
.cinema{
    display:flex; flex-direction:column; align-items:center; gap:12px; padding:10px 0;
    overflow-x:auto; max-width: 100%; 
}
.row{display:flex; justify-content:center; align-items:center; gap:6px;}
.row-label{font-size:12px; color:#aaa; width:20px; text-align:center;}
.seat{width:28px;height:30px;position:relative; cursor:pointer; transition:0.2s;}
.seat .back{position:absolute; top:0; left:3px; width:22px; height:16px; border-radius:4px; background: linear-gradient(145deg,#3b3b50,#2b2b3d);}
.seat .arm{position:absolute; top:10px; width:4px; height:10px; background:#2b2f40;}
.seat .arm.left{left:0;} .seat .arm.right{right:0;}
.seat .base{position:absolute; bottom:0; left:5px; width:18px; height:8px; background:#2f3346; border-radius:0 0 4px 4px;}
.seat.selected .back{background: var(--primary); box-shadow:0 0 10px var(--primary);}
.seat.reserved .back{background: var(--primary); cursor:not-allowed;}
.seat[data-category="VIP"]:not(.selected):not(.reserved) .back{background: var(--accent);}
.seat[data-category="VIP"]:hover:not(.reserved) .back{transform:scale(1.1); background: var(--primary);}
.seat:hover:not(.reserved) .back{transform:scale(1.1); background: var(--primary);}
.wing-gap{width:25px;} /* aisle */

/* LEGEND */
.seating-legend{display:flex; justify-content:center; gap:20px; margin-top:25px; font-size:12px; color:#777; border-top:1px solid rgba(255,255,255,0.05); padding-top:15px;}
.legend-item{display:flex; align-items:center; gap:6px;}
.l-dot{width:12px; height:12px; border-radius:3px;}

/* CHECKOUT PANEL */
#checkout-panel{position: fixed; bottom:0; left:0; width:100%; padding:15px 5%; background: rgba(10,10,10,0.95); backdrop-filter: blur(12px); border-top:1px solid rgba(255,255,255,0.05); display:flex; justify-content:space-between; align-items:center; transform:translateY(100%); transition:0.5s; z-index:2000;}
#checkout-panel.active{transform:translateY(0);}
.total-amount{font-family:'Cinzel'; font-size:22px; color:var(--accent);}
.book-btn{background: linear-gradient(135deg,#e63946,#b11226); color:#fff; border:none; padding:12px 40px; border-radius:8px; font-family:'Cinzel'; font-weight:bold; cursor:pointer; box-shadow:0 8px 25px rgba(230,57,70,0.3);}

/* MODAL */
#confirmModal{display:none; position:fixed; top:0; left:0; width:100%; height:100%; background: rgba(0,0,0,0.85); justify-content:center; align-items:center; z-index:5000;}
.modal-content{background:#111; padding:25px; border-radius:12px; width:380px; border:1px solid #222;}
.modal-actions{display:flex; justify-content:flex-end; gap:12px; margin-top:20px;}
.cancel-btn, .confirm-btn{padding:8px 20px; border:none; border-radius:6px; font-weight:bold; cursor:pointer;}
.cancel-btn{background:#333; color:#fff;}
.confirm-btn{background:var(--primary); color:#fff;}

#confirmModal {
    backdrop-filter: blur(10px); 
    transition: all 0.3s ease;
}
    
@media (max-width: 992px) {
    /* --- 1. Backdrop & Main Layout --- */
    .movie-backdrop {
        height: 35vh;
        mask-image: linear-gradient(to bottom, black 40%, transparent 100%);
    }

    .main-content {
        margin-top: -80px; 
        padding: 0 15px;
        padding-bottom: 180px; 
        position: relative;
        z-index: 10;
    }

    .layout {
        display: flex;
        flex-direction: column;
        gap: 30px; 
    }

    .layout > main {
        display: contents; 
    }

    /* --- 2. Sidebar --- */
    .sidebar {
        position: relative;
        display: flex;
        flex-direction: row;
        gap: 40px;
        width: 100%;
        order: 2;
        margin-top: -80px;
        margin-bottom: 80px;
    }

    .poster-card {
        width: 150px;
        flex-shrink: 0;
        border-radius: 12px;
        overflow: hidden;
    }

    .poster-card img {
        width: 100%;
        display: block;
    }

    .play-btn {
        position: absolute;
        left: 120px;  
        bottom: 60px;
        z-index: 20;
    }

    .sidebar-meta {
        flex: 1;
        display: flex;
        flex-direction: column;
        justify-content: center;
        gap: 8px;
        padding-top: 5px;
    }

    .meta-label {
        font-size: 10px;
        letter-spacing: 1.5px;
    }

    .meta-value {
        align-items: center;
        font-size: 13px;
        line-height: 1.5;
        margin-bottom: 8px;
    }

    /* --- 3. Centered Movie Header --- */
    .movie-header {
        text-align: center;
        margin-top: 10px;
        order: 1;
    }

    .movie-title {
        font-size: 1.8rem;
        line-height: 1.2;
        margin-bottom: 5px;
        text-shadow: 0 2px 10px rgba(0,0,0,0.5);
    }

    .top-meta {
        justify-content: center;
        font-size: 13px;
        flex-wrap: wrap;
        gap: 10px;
    }

    /* --- 4. Selection Pickers --- */
    .selection-row {
        flex-direction: column;
        order: 3;
        gap: 20px;
    }

    .date-grid,
    .time-grid {
        justify-content: center;
        flex-wrap: wrap;
        gap: 12px;
    }

    /* --- 5. Cinema & Seat Layout --- */
    .screen-wrapper,
    .cinema-scroll,
    .seating-legend {
        order: 4;
        width: 100%;
    }

    .cinema-scroll {
        overflow-x: auto;
        -webkit-overflow-scrolling: touch;
        padding: 20px 0;
        position: relative;
        scroll-behavior: smooth;
        display: flex;
        justify-content: center;
    }

    .cinema {
        width: max-content;
        display: inline-block;
        padding: 20px;
        min-width: min-content;
    }

    .row {
        display: flex;
        justify-content: center;
        flex-wrap: nowrap;
        width: max-content;
        margin: 0 auto 8px auto;
    }

    .seat {
        width: 28px;
        height: 30px;
        flex-shrink: 0;
    }

    #seating-section {
        display: inline-flex;
        flex-direction: column;
    }

        .screen {
        width: 90%;
        height: 50px;
        clip-path: polygon(0% 0%, 100% 0%, 90% 100%, 10% 100%);
    }
    /* --- 6. Hover Fix for Touch Devices --- */
    @media (hover: none) {
        /* Regular unselected seats */
        .seat:not(.selected):not(.reserved) .back {
            background: linear-gradient(145deg,#3b3b50,#2b2b3d) !important;
            transform: none !important;
        }

        /* VIP seats */
        .seat[data-category="VIP"]:not(.selected):not(.reserved) .back {
            background: var(--accent) !important;
        }

        /* Selected seats on touch devices */
        .seat.selected .back {
            background: var(--primary) !important;
            box-shadow: 0 0 10px var(--primary) !important;
        }

        /* Reserved seats */
        .seat.reserved .back {
            background: var(--primary) !important;
            cursor: not-allowed;
        }
    }

    /* --- 7. Checkout Panel --- */
    #checkout-panel {
        padding: 20px 5%;
        border-radius: 25px 25px 0 0;
        position: fixed;
        bottom: 0;
        left: 0;
        right: 0;
        z-index: 100;
        background: #1a1a1a;
        box-shadow: 0 -5px 20px rgba(0,0,0,0.5);
    }
}

</style>
</head>
<body>


<?php include 'includes/navbar.php'; ?>

<div class="movie-backdrop"></div>
<div class="main-content">
    <div class="layout">
        <aside class="sidebar">
            <div class="poster-card"><img src="<?= htmlspecialchars($movie['image']) ?>"></div>
            <a href="<?= $trailer_link ?>" target="_blank" class="play-btn"><i class="fa fa-play"></i></a>
            <div class="sidebar-meta">
                <span class="meta-label">Director</span>
                <span class="meta-value"><?= htmlspecialchars($movie['director'] ?? 'N/A') ?></span>
                <span class="meta-label">Synopsis</span>
                <span class="meta-value"><?= htmlspecialchars($movie['description']) ?></span>
            </div>
        </aside>

        <main>
            <header class="movie-header">
                <h1 class="movie-title"><?= strtoupper($movie['title']) ?></h1>
                <div class="top-meta">
                    <span class="hall-badge"><?= htmlspecialchars($current_showtime_data['hall_name'] ?? 'Main Hall') ?></span>
                    <span><?= htmlspecialchars($movie['year']) ?></span>
                    <span>•</span>
                    <span><?= htmlspecialchars($movie['genre_name']) ?></span>
                    <span>•</span>
                    <span style="color:#fff;"><i class="fa-regular fa-clock" style="color: var(--accent); margin-right: 5px;"></i><?= htmlspecialchars($movie['duration_minutes']) ?> Min</span>
                </div>
            </header>

            <!-- DATE & TIME PICKERS -->
            <div class="selection-row">
                <section class="selection-box">
                    <span class="picker-title">Select Date</span>
                    <div class="date-grid">
                        <?php foreach($unique_dates as $date): ?>
                            <a href="?id=<?= $movie_id ?>&date=<?= $date ?>" class="date-btn <?= ($date==$selected_date)?'active':'' ?>"><?= date('d M',strtotime($date)) ?></a>
                        <?php endforeach; ?>
                    </div>
                </section>
                <section class="selection-box">
                    <span class="picker-title">Select Time</span>
                    <div class="time-grid">
                        <?php foreach ($available_times as $st): ?>
                            <a href="?id=<?= $movie_id ?>&date=<?= $selected_date ?>&showtime_id=<?= $st['id'] ?>" class="time-btn <?= ($st['id']==$showtime_id)?'active':'' ?>"><?= date('H:i',strtotime($st['show_time'])) ?></a>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>

            <div class="screen-wrapper"><div class="screen"><span>SCREEN</span></div></div>

<!-- CINEMA SEATING -->
<div class="cinema-scroll">
    <div id="seating-section" class="cinema <?= ($roomType === 'VIP') ? 'vip-room' : '' ?>">

        <?php
        $seatCounter = 0;

        for($r=0; $r<$rowCount; $r++):
            $rowLetter = $rows[$r];

            $isVipRow = ($r < $vipRows); 
            $rowClass = ($roomType === 'VIP' || $isVipRow) ? 'row vip-row' : 'row';

            $seatsInRow = min($totalSeats - $seatCounter, $seatsPerRow);
        ?>
        <div class="<?= $rowClass ?>">
            <div class="row-label"><?= $rowLetter ?></div>

            <?php
            for($s=0; $s<$sections; $s++):
                $sectionSeats = min($maxSeatsPerRow, $seatsInRow - $s*$maxSeatsPerRow);

                for($i=1; $i<=$sectionSeats; $i++):
                    $seatCounter++;
                    $seatId = $rowLetter . $i;

                    if ($roomType === 'VIP') {
                        $cat = 'VIP';
                    } else {
                        $cat = $isVipRow ? 'VIP' : 'Regular';
                    }

                    $isRes = in_array($seatId, $reserved);
                    seatMarkup($seatId,$cat,$isRes,$seatPrices[$cat]);
                endfor;

                if($s < $sections-1) echo '<div class="wing-gap"></div>';
            endfor;
            ?>

            <div class="row-label"><?= $rowLetter ?></div>
        </div>
        <?php endfor; ?>

    </div>
</div>


            <div class="seating-legend">
                <div class="legend-item"><span class="l-dot" style="background:var(--primary)"></span> Reserved</div>
                <div class="legend-item"><span class="l-dot" style="background:var(--accent)"></span> VIP</div>
                <div class="legend-item"><span class="l-dot" style="background:var(--seat-available)"></span> Standard</div>
            </div>
            

        </main>
    </div>
</div>

<!-- CHECKOUT -->
<div id="checkout-panel">
    <div class="total-amount">Total: $<span id="total-price">0.00</span></div>
    <button id="confirm-btn" class="book-btn">Confirm Seats</button>
</div>

<!-- MODAL -->
<div id="confirmModal">
    <div class="modal-content">
        <div id="login-error-section" style="display:none; text-align:center;">
            <i class="fa fa-circle-exclamation" style="font-size: 50px; color: var(--primary); margin-bottom: 20px;"></i>
            <h2 style="font-family:'Cinzel'; color:var(--primary);">Login Required</h2>
            <p style="margin: 20px 0; color: #bbb;">You need to be logged in to reserve seats. Please sign in to your account to continue.</p>
            <div class="modal-actions" style="justify-content: center;">
                <button class="cancel-btn" onclick="document.getElementById('confirmModal').style.display='none'">Close</button>
                <button class="confirm-btn" onclick="window.location.href='login.php'">Login Now</button>
            </div>
        </div>

        <div id="booking-review-section">
            <h2 style="font-family:'Cinzel'; color:var(--accent);">Booking Review</h2>
            <div style="margin:15px 0; font-size:14px; line-height:1.8;">
                <p><strong>Movie:</strong> <?= htmlspecialchars($movie['title']) ?></p>
                <p><strong>Seats:</strong> <span id="modal-seats" style="color:var(--primary);"></span></p>
                <p><strong>Amount:</strong> $<span id="modal-total"></span></p>
            </div>
            <div class="modal-actions">
                <button class="cancel-btn" onclick="document.getElementById('confirmModal').style.display='none'">Go Back</button>
                <button class="confirm-btn" id="final-confirm-btn">Confirm Payment</button>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    // 1. Initial State & Configuration
    const isLoggedIn = <?= isset($_SESSION['user_id']) ? 'true' : 'false' ?>;
    const showtimeId = <?= json_encode($showtime_id) ?>;
    const movie_id = <?= json_encode($movie_id) ?>;

    const seats = document.querySelectorAll('.seat.available');
    const totalPriceEl = document.getElementById('total-price');
    const checkoutPanel = document.getElementById('checkout-panel');
    const confirmBtn = document.getElementById('confirm-btn');
    const finalConfirmBtn = document.getElementById('final-confirm-btn');
    const confirmModal = document.getElementById('confirmModal');
    
    const loginErrorSection = document.getElementById('login-error-section');
    const bookingReviewSection = document.getElementById('booking-review-section');

    let selectedSeats = [];

    // 2. Optimized Selection Logic for Mobile & Desktop
    seats.forEach(seat => {
        seat.addEventListener('click', function(e) {
            // Prevent interaction with reserved seats
            if (this.classList.contains('reserved')) return;

            const seatId = this.getAttribute('data-seat');

            // Toggle visual selection
            this.classList.toggle('selected');
            
            if (this.classList.contains('selected')) {
                // Add seat object to array
                selectedSeats.push(this);
            } else {
                // Remove seat accurately using the data-seat ID
                selectedSeats = selectedSeats.filter(s => s.getAttribute('data-seat') !== seatId);
            }

            // Update Price UI
            const total = selectedSeats.reduce((acc, s) => acc + parseFloat(s.dataset.price), 0);
            totalPriceEl.textContent = total.toFixed(2);

            // Show/Hide Floating Checkout Panel
            if (selectedSeats.length > 0) {
                checkoutPanel.classList.add('active');
            } else {
                checkoutPanel.classList.remove('active');
            }
        });
    });

    // 3. Confirm Selection Button (Opening Modal)
    confirmBtn.onclick = () => {
        confirmModal.style.display = 'flex';
        
        if (!isLoggedIn) {
            loginErrorSection.style.display = 'block';
            bookingReviewSection.style.display = 'none';
        } else {
            loginErrorSection.style.display = 'none';
            bookingReviewSection.style.display = 'block';

            // Populate Modal with selection details
            const selectedSeatNumbers = selectedSeats.map(s => s.dataset.seat).join(', ');
            document.getElementById('modal-seats').textContent = selectedSeatNumbers;
            document.getElementById('modal-total').textContent = totalPriceEl.textContent;
        }
    };

    // 4. Final Booking Action (AJAX Fetch)
    finalConfirmBtn.addEventListener('click', function() {
        if (selectedSeats.length === 0) return;

        const seatsData = selectedSeats.map(s => s.dataset.seat);

        // Disabling button to prevent double clicks
        finalConfirmBtn.disabled = true;
        finalConfirmBtn.textContent = "Processing...";

        fetch('reserve_ticket.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({
                movie_id: movie_id,
                showtime_id: showtimeId,
                seats: seatsData
            })
        })
        .then(res => res.json())
        .then(data => {
            if (data.success) {
                window.location.href = 'profile.php';
            } else {
                alert('Reservation Failed: ' + data.message);
                finalConfirmBtn.disabled = false;
                finalConfirmBtn.textContent = "Confirm Payment";
            }
        })
        .catch(err => {
            console.error('Error:', err);
            alert('Server Connection Error. Please try again.');
            finalConfirmBtn.disabled = false;
            finalConfirmBtn.textContent = "Confirm Payment";
        });
    });

    // 5. Close Modal on Background Click
window.addEventListener('load', () => {
    const scrollContainer = document.querySelector('.cinema-scroll');
    const seatingSection = document.getElementById('seating-section');

    function centerSeats() {
        if (!scrollContainer || !seatingSection) return;

        const containerWidth = scrollContainer.clientWidth;
        const contentWidth = seatingSection.scrollWidth;

        // Threshold for "Grand Hall" - adjust as needed
        const GRAND_HALL_THRESHOLD = 1200; // px, or based on number of seats

        if (contentWidth > containerWidth && contentWidth > GRAND_HALL_THRESHOLD) {
            // Wide hall → scroll to center the middle seats
            const scrollLeft = (contentWidth / 2) - (containerWidth / 2);
            scrollContainer.scrollLeft = scrollLeft;
        } else {
            // Small/medium hall → flexbox already centers the content
            scrollContainer.scrollLeft = 0;
        }
    }

    // Run after rendering
    setTimeout(centerSeats, 100);
    setTimeout(centerSeats, 300); // for slow devices or mobile

    // Re-center on resize / rotation
    window.addEventListener('resize', centerSeats);
});


</script>
</body>
</html>