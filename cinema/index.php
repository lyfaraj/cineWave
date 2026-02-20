<?php
session_start();
include 'db_connect.php';

// Matching your login session keys for proper Autofill
$username = isset($_SESSION['username']) ? $_SESSION['username'] : '';
$email = isset($_SESSION['email']) ? $_SESSION['email'] : '';

//1. Hero Movie Logic
$heroStmt = $pdo->query("SELECT m.*, g.name AS genre_name FROM movies m LEFT JOIN genres g ON m.genre_id = g.id ORDER BY m.id DESC LIMIT 1");
$heroMovie = $heroStmt->fetch(PDO::FETCH_ASSOC);

//2. Genres & Row Logic
$genres = $pdo->query("SELECT DISTINCT g.* FROM genres g JOIN movies m ON g.id = m.genre_id LIMIT 6")->fetchAll(PDO::FETCH_ASSOC);

function getMoviesByGenre($pdo, $genre_id) {
    // Added: ORDER BY m.id DESC
    $stmt = $pdo->prepare("SELECT m.*, g.name AS genre_name FROM movies m LEFT JOIN genres g ON m.genre_id = g.id WHERE m.genre_id = ? ORDER BY m.id DESC LIMIT 12");
    $stmt->execute([$genre_id]);
    return $stmt->fetchAll(PDO::FETCH_ASSOC);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineWave | Premium Cinematic Experience</title>
    
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">

    <style>
        :root { 
            --primary: #e63946; 
            --accent: #e6c77c; 
            --bg: #050505; 
            --card-w: 220px;
            --card-h: 330px;
        }

        * { margin: 0; padding: 0; box-sizing: border-box; scroll-behavior: smooth; }
        body { font-family: 'Inter', sans-serif; background-color: var(--bg); color: #fff; overflow-x: hidden; }
        h1, h2, h3, .brand { font-family: 'Cinzel', serif; }

        /* ---------- PROFESSIONAL HERO SECTION ---------- */
        .hero { 
            height: 100vh; 
            position: relative; 
            display: flex; 
            align-items: center; 
            padding: 0 8%; 
            overflow: hidden; 
            background-color: #050505; 
        }

        .hero-bg { 
            position: absolute; 
            right: 0;
            top: 0;
            width: 70%; 
            height: 100%;
            background: url('<?= $heroMovie['image'] ?>') no-repeat center center/cover; 
            background-size: cover !important;
            background-position: center !important;
            z-index: 1; 
            animation: subtleMove 20s infinite alternate ease-in-out;
        }

        .hero-overlay {
            position: absolute;
            inset: 0;
            z-index: 2;
            background: 
                linear-gradient(90deg, #050505 35%, rgba(5,5,5,0.7) 55%, transparent 100%),
                linear-gradient(0deg, #050505 5%, transparent 35%);
        }

        @keyframes subtleMove { 
            from { transform: scale(1); } 
            to { transform: scale(1.2); } 
        }

        .hero-content { 
            max-width: 700px; 
            z-index: 10; 
            position: relative;
            animation: fadeInContent 1s ease-out;
        }

        @keyframes fadeInContent {
            from { opacity: 0; transform: translateX(-20px); }
            to { opacity: 1; transform: translateX(0); }
        }

        .hero-meta {
            display: flex;
            align-items: center;
            gap: 12px;
            margin-bottom: 25px;
        }

        .meta-tag {
            background: rgba(255, 255, 255, 0.1);
            backdrop-filter: blur(10px);
            padding: 6px 14px;
            border-radius: 4px;
            border: 1px solid rgba(255, 255, 255, 0.1);
            font-size: 0.8rem;
            font-weight: 700;
            letter-spacing: 1px;
            color: var(--accent);
        }

        .rating-tag { color: #ffb800; border-color: rgba(255, 184, 0, 0.3); }

        .hero h1 { 
            font-family: 'Cinzel', serif;
            font-size: clamp(2.5rem, 6vw, 4.8rem); 
            line-height: 1.1;
            margin-bottom: 20px; 
            color: #fff;
            text-transform: uppercase;
        }

        .hero-desc {
            font-size: 1.1rem;
            color: rgba(255,255,255,0.75);
            line-height: 1.8;
            margin-bottom: 40px;
            max-width: 580px;
            border-left: 3px solid var(--primary);
            padding-left: 20px;
        }

        .hero-btns { display: flex; gap: 15px; }

        .btn-hero-main {
            background: var(--primary);
            color: #fff !important;
            padding: 15px 40px;
            border-radius: 4px;
            font-weight: 800;
            text-decoration: none;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
            letter-spacing: 1px;
            font-size: 0.9rem;
        }

        .btn-hero-outline {
            background: rgba(255, 255, 255, 0.05);
            backdrop-filter: blur(15px);
            color: #fff !important;
            border: 1px solid rgba(255, 255, 255, 0.2);
            padding: 15px 40px;
            border-radius: 4px;
            font-weight: 700;
            text-decoration: none;
            transition: 0.3s;
            display: inline-flex;
            align-items: center;
            gap: 10px;
        }

        .btn-hero-main:hover { background: #ff4d5a; transform: translateY(-3px); box-shadow: 0 10px 20px rgba(230,57,70,0.3); }
        .btn-hero-outline:hover { background: rgba(255,255,255,0.15); border-color: #fff; transform: translateY(-3px); }
        
        /* Buttons */
        .btn-main { background: #fff; color: #000; padding: 14px 35px; border-radius: 5px; font-weight: bold; text-decoration: none; transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; }
        .btn-main:hover { background: var(--accent); transform: translateY(-3px); }
        .btn-outline { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.3); padding: 14px 35px; border-radius: 5px; text-decoration: none; transition: 0.3s; }
        .btn-outline:hover { background: rgba(255,255,255,0.2); }

        /* ---------- SEARCH AREA ---------- */
        .search-area { padding: 80px 5% 20px; text-align: center; }
        #searchInput { width: 100%; max-width: 600px; padding: 15px 25px; background: #111; border: 1px solid #333; color: #fff; border-radius: 30px; outline: none; transition: 0.4s; font-size: 1rem; }
        #searchInput:focus { border-color: var(--primary); box-shadow: 0 0 20px rgba(230,57,70,0.2); }

        /* ---------- MOVIE SLIDERS & CARDS ---------- */
        .genre-section { padding: 40px 0 20px 5%; }
        .genre-title { font-size: 1.5rem; color: var(--accent); margin-bottom: 15px; border-left: 4px solid var(--primary); padding-left: 15px; }
        
        .movie-slider { 
            display: flex; 
            gap: 20px; 
            overflow-x: auto; 
            padding: 20px 20px 40px 20px; 
            scrollbar-width: none; 
            scroll-snap-type: x mandatory; 
        }
        .movie-slider::-webkit-scrollbar { display: none; }

        .movie-card { 
            min-width: var(--card-w); height: var(--card-h); position: relative; border-radius: 12px; overflow: hidden; 
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); flex-shrink: 0; cursor: pointer; 
            border: 1px solid rgba(255,255,255,0.05); scroll-snap-align: start;
        }
        .movie-card:hover { transform: scale(1.08); z-index: 10; border-color: var(--accent); box-shadow: 0 15px 30px rgba(0,0,0,0.8); }
        .movie-card img { width: 100%; height: 100%; object-fit: cover; }

        .badge-rating { position: absolute; top: 10px; right: 10px; background: var(--primary); padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; z-index: 5; }
        .badge-4k { position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,0.8); padding: 2px 6px; border-radius: 4px; font-size: 0.6rem; color: var(--accent); border: 1px solid var(--accent); z-index: 5; }

        .card-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.9) 10%, transparent 60%); display: flex; flex-direction: column; justify-content: flex-end; padding: 15px; opacity: 0; transition: 0.3s; }
        .movie-card:hover .card-overlay { opacity: 1; }
        .card-overlay h4 { font-size: 0.9rem; color: #fff; margin-bottom: 5px; }
        .card-overlay span { font-size: 0.75rem; color: var(--accent); }

        /*show more*/
        .view-all-card {
            min-width: var(--card-w);
            height: var(--card-h);
            background: linear-gradient(45deg, #111, #1a1a1a);
            border: 2px dashed rgba(255, 255, 255, 0.1);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            cursor: pointer;
            transition: 0.3s;
            flex-shrink: 0; 
        }

        .view-all-card:hover {
            border-color: var(--primary);
            background: rgba(230, 57, 70, 0.05);
            transform: scale(1.05);
        }

        .view-all-content {
            text-align: center;
            color: var(--accent);
        }

        .view-all-content i {
            font-size: 2.5rem;
            display: block;
            margin-bottom: 10px;
            opacity: 0.7;
            transition: 0.3s;
        }

        .view-all-card:hover .view-all-content i {
            transform: rotate(90deg);
            color: var(--primary);
            opacity: 1;
        }

        .view-all-content span {
            font-family: 'Cinzel', serif;
            font-weight: bold;
            letter-spacing: 1px;
            text-transform: uppercase;
        }

        /* ---------- CINEMATIC MODAL ---------- */
        .modal { position: fixed; inset: 0; background: rgba(0,0,0,0.95); z-index: 2000; display: none; align-items: center; justify-content: center; padding: 20px; backdrop-filter: blur(12px); }
        .modal-content { 
            background: #000; max-width: 1100px; width: 100%; height: 80vh; border-radius: 25px; 
            display: flex; position: relative; overflow: hidden; border: 1px solid rgba(255,255,255,0.1);
            animation: modalFade 0.4s ease;
        }
        @keyframes modalFade { from { opacity: 0; transform: translateY(30px); } to { opacity: 1; transform: translateY(0); } }

        .modal-bg-side { position: absolute; right: 0; top: 0; width: 65%; height: 100%; z-index: 1; }
        .modal-bg-side img { width: 100%; height: 100%; object-fit: cover; object-position: center; filter: brightness(0.6); }
        .modal-bg-side::after {
            content: ""; position: absolute; inset: 0;
            background: linear-gradient(to right, #000 20%, transparent 70%), linear-gradient(to top, #000 10%, transparent 40%);
        }

        .modal-body { position: relative; z-index: 2; width: 50%; padding: 60px; display: flex; flex-direction: column; justify-content: center; }
        .modal-body h2 { font-size: 3.5rem; margin-bottom: 10px; line-height: 1; }
        .modal-meta { display: flex; align-items: center; gap: 15px; margin-bottom: 25px; font-weight: 600; }
        .modal-desc { color: #ccc; line-height: 1.8; margin-bottom: 35px; font-size: 1rem; }
        .modal-close { position: absolute; top: 30px; right: 30px; font-size: 2rem; cursor: pointer; z-index: 10; color: #fff; transition: 0.3s; }
        .modal-close:hover { color: var(--primary); transform: rotate(90deg); }

        /* ---------- CONTACT ---------- */
        .contact-section { background: #080808; padding: 100px 5%; border-top: 1px solid #111; }
        .contact-grid { display: grid; grid-template-columns: 1fr 1fr; gap: 50px; }
       .contact-form textarea {
            resize: none; 
            height: 160px; 
            overflow-y: auto; 
        }

        .contact-form input, 
        .contact-form textarea {
            width: 100%;
            padding: 15px;
            background: #111;
            border: 1px solid #333;
            color: #fff;
            margin-bottom: 15px;
            border-radius: 8px;
            outline: none;
        }

        /* ---------- MINIMALIST CENTER TOAST ---------- */

        .toast-container { 
            position: fixed; 
            top: 20px; 
            left: 50%; 
            transform: translateX(-50%); /* Centers the container */
            z-index: 100000; 
            display: flex;
            flex-direction: column;
            gap: 10px;
            pointer-events: none;
            width: 100%;
            align-items: center; /* Centers the toasts inside the container */
        }

        .toast { 
            pointer-events: auto;
            min-width: 300px; 
            padding: 12px 20px; 
            border-radius: 50px; /* Pill shape for a cleaner look */
            background: #ffffff; /* Clean white background */
            color: #000; /* Dark text for high contrast */
            display: flex; 
            align-items: center; 
            justify-content: center;
            gap: 12px; 
            border: 1px solid rgba(0, 0, 0, 0.1);
            box-shadow: 0 10px 25px rgba(0,0,0,0.2);
            
            /* Animation: Slide down from top */
            transform: translateY(-150%); 
            transition: all 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); 
        }

        .toast.show { 
            transform: translateY(0); 
        }

        /* Icons Colors */
        .toast.success i { color: #2d6a4f; }
        .toast.error i { color: #e63946; }

        .toast-content { 
            font-family: 'Inter', sans-serif; 
            font-size: 0.9rem; 
            font-weight: 600;
        }

        /* Responsive: Make it wider on small screens */
        @media (max-width: 480px) {
            .toast {
                width: 90%;
                min-width: auto;
            }
        }
        .map-box { border-radius: 15px; overflow: hidden; height: 400px; filter: grayscale(1) invert(0.92); border: 1px solid #333; }
        
        .search-grid-container { display: grid; grid-template-columns: repeat(auto-fill, minmax(200px, 1fr)); gap: 25px; margin-top: 30px; padding-right: 5%; }

        #formResponse {
            display: none;
            margin-top: 20px;
            padding: 15px;
            border-radius: 10px;
            text-align: center;
            font-weight: 600;
            font-size: 0.9rem;
            backdrop-filter: blur(5px);
            animation: slideUp 0.4s ease forwards;
        }

        .msg-success { background: rgba(45, 106, 79, 0.2); color: #74c69d; border: 1px solid #2d6a4f; }
        .msg-error { background: rgba(164, 22, 26, 0.2); color: #ff4d5a; border: 1px solid #a4161a; }

        @keyframes slideUp { from { opacity: 0; transform: translateY(20px); } to { opacity: 1; transform: translateY(0); } }

        .spinner { animation: spin 1s linear infinite; margin-right: 8px; }
        @keyframes spin { 100% { transform: rotate(360deg); } }

/* ============================================================
   ULTIMATE CINEMATIC RESPONSIVE SYSTEM (FINAL COMPLETE VERSION)
   ============================================================ */

@media (max-width: 768px) {
    :root {
        /* Standardized Slim Portrait Ratio for ALL cards */
        --card-w: 160px;
        --card-h: 250px;
    }

    /* 1. HERO SECTION (Clean & Modern) */
    .hero {
        height: 75vh;
        padding: 0 6% 40px;
        align-items: flex-end; 
        justify-content: flex-start;
    }
    
    .hero-bg {
        width: 100%;
        height: 100%;
        opacity: 0.5;
        right: 0;
        background-position: center !important;
    }

    .hero-overlay {
        background: linear-gradient(0deg, #050505 20%, rgba(5,5,5,0.4) 60%, transparent 100%);
    }

    .hero-content {
        max-width: 100%;
        width: 100%;
        text-align: left;
    }

    .hero h1 {
        font-size: 1.8rem;
        margin-bottom: 10px;
        line-height: 1.2;
    }

    .hero-meta {
        margin-bottom: 15px;
        gap: 8px;
        flex-wrap: wrap;
    }

    .meta-tag {
        padding: 4px 10px;
        font-size: 0.7rem;
    }

    .hero-desc {
        font-size: 0.85rem;
        line-height: 1.5;
        margin-bottom: 25px;
        padding-left: 12px;
        border-left: 2px solid var(--primary);
        color: rgba(255, 255, 255, 0.8);
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
    }

    .hero-btns {
        display: flex;
        flex-direction: row; 
        gap: 10px;
    }

    .btn-hero-main, .btn-hero-outline {
        flex: 1;
        padding: 12px 5px;
        font-size: 0.75rem;
        justify-content: center;
        border-radius: 6px;
    }

    /* 2. STANDARDIZED MOVIE CARDS (Slider & Search) */
    .genre-section { padding: 30px 0 10px 15px; }
    .genre-title { font-size: 1.2rem; margin-bottom: 12px; }
    
    .movie-slider { 
        gap: 12px; 
        padding: 10px 15px 30px 0; 
    }

    .movie-card {
        min-width: var(--card-w) !important;
        width: var(--card-w) !important;
        height: var(--card-h) !important;
        border-radius: 8px;
    }

    .movie-card img {
        height: 100%;
        object-fit: cover;
    }

    .badge-rating, .badge-4k {
        padding: 2px 5px;
        font-size: 0.6rem;
        top: 6px;
    }
    .badge-rating { right: 6px; }
    .badge-4k { left: 6px; }

    .card-overlay h4 { 
        font-size: 0.75rem; 
        -webkit-line-clamp: 2; 
        display: -webkit-box; 
        -webkit-box-orient: vertical; 
        overflow: hidden; 
        white-space: normal; 
    }

    /* 3. SEARCH AREA & GRID (Standardized Cards) */
    .search-area { padding: 30px 5% 10px; }
    #searchInput { padding: 12px 20px; font-size: 0.9rem; }

    .search-grid-container {
        display: flex;
        flex-wrap: wrap;
        justify-content: center; 
        gap: 12px;
        padding: 20px 10px;
    }
    .search-grid-container .movie-card{
        min-width: var(--card-w) !important;
        width: var(--card-w) !important;
        height: var(--card-h) !important;
        border-radius: 8px;
    }

    /* 4. ENHANCED OPEN BOX MODAL (Larger Backdrop) */
    .modal {
        padding: 10px;
        display: none;
        align-items: center;
        justify-content: center;
        backdrop-filter: blur(12px);
    }

    .modal-content {
        width: 95%;
        max-width: 500px;
        height: auto;
        max-height: 100vh; 
        border-radius: 24px;
        background: #0b0b0b;
        border: 1px solid rgba(255,255,255,0.15);
        overflow: hidden;
        flex-direction: column;
        box-shadow: 0 20px 50px rgba(0,0,0,0.8);
        position: relative;
    }

    .modal-bg-side {
        width: 100%;
        height: 260px; /* Increased Height for better visibility */
        display: block !important;
        position: relative;
    }

    .modal-bg-side img {
        width: 100%;
        height: 100%;
        object-fit: cover;
        object-position: top;
    }

    .modal-bg-side::after {
        content: "";
        position: absolute;
        inset: 0;
        background: linear-gradient(to top, #0b0b0b 5%, transparent 50%);
    }

    .modal-body {
        width: 100%;
        padding: 25px 20px;
        background: #0b0b0b;
    }

    .modal-body h2 { 
        font-size: 1.6rem; 
        margin-bottom: 12px; 
        line-height: 1.2;
    }

    .modal-meta { font-size: 0.75rem; gap: 10px; margin-bottom: 15px; flex-wrap: wrap; }
    
    .modal-desc { 
        font-size: 0.9rem; 
        line-height: 1.6; 
        color: #bbb; 
        max-height: 100px; 
        overflow-y: auto; 
        margin-bottom: 25px; 
    }

    /* Modal Close Icon - Modern Frosted Look */
    .modal-close {
        position: absolute;
        top: 15px;
        right: 15px;
        width: 38px;
        height: 38px;
        background: rgba(0, 0, 0, 0.4); 
        backdrop-filter: blur(8px);
        color: #fff !important;
        border-radius: 50%;
        display: flex !important;
        align-items: center;
        justify-content: center;
        z-index: 100;
        font-size: 1.2rem;
        border: 1px solid rgba(255,255,255,0.2);
    }

    /* Action Buttons inside Modal Box */
    .modal-body div[style*="display: flex"] {
        flex-direction: column !important; 
        gap: 12px !important;
    }

    #modalLink, #modalTrailer {
        width: 100%;
        padding: 15px;
        font-size: 0.95rem;
        font-weight: 600;
        justify-content: center;
        border-radius: 12px;
        display: flex;
        align-items: center;
        gap: 10px;
    }

    #modalTrailer { 
        background: #ff0000 !important; 
        border: none; 
        color: #fff !important;
        box-shadow: 0 4px 15px rgba(255, 0, 0, 0.2);
    }

    /* 5. CONTACT SECTION */
    .contact-section { padding: 50px 5%; }
    .contact-grid {
        grid-template-columns: 1fr;
        gap: 30px;
    }
    
    .contact-form h2 { font-size: 1.5rem; text-align: center; }
    .map-box { height: 230px; border-radius: 12px; }
}

/* 6. EXTRA SMALL DEVICES (iPhone SE / Fold) */
@media (max-width: 360px) {
    :root {
        --card-w: 110px;
        --card-h: 195px;
    }
    .hero h1 { font-size: 1.5rem; }
    .modal-bg-side { height: 200px; }
    .badge-4k { display: none; }
}
    </style>
</head>
<body>
<?php include 'includes/navbar.php'; ?>

<section class="hero">
    <div class="hero-bg" style=" background-image: url('<?= trim($heroMovie['image']) ?>') !important;" ></div>
    <div class="hero-overlay"></div>
    
    <div class="hero-content">
        <div class="hero-meta">
            <span class="meta-tag rating-tag"><i class="fa-solid fa-star"></i> <?= htmlspecialchars($heroMovie['rating'] ?? 'new') ?></span>
            <span class="meta-tag"><?= htmlspecialchars($heroMovie['year'] ?? '2026') ?></span>
            <span class="meta-tag"><?= htmlspecialchars($heroMovie['genre_name'] ?? 'Action') ?></span>
            <span style="color: #fff; opacity: 0.6;"><?= htmlspecialchars($heroMovie['quality'] ?? '4K') ?></span>
        </div>

        <h1><?= htmlspecialchars($heroMovie['title']) ?></h1>
        
        <p class="hero-desc">
            <?= htmlspecialchars($heroMovie['description']) ?>
        </p>
        
        <div class="hero-btns">
            <a href="movie_detail.php?id=<?= $heroMovie['id'] ?>" class="btn-main">
                <i class="fa-solid fa-play"></i> Watch Now
            </a>
            
            <a href="https://www.youtube.com/results?search_query=<?= urlencode($heroMovie['title'] . ' Trailer') ?>" 
               target="_blank" class="btn-outline">
               <i class="fa-brands fa-youtube"></i> View Trailer
            </a>
        </div>
    </div>
</section>

<div class="search-area">
    <input type="text" id="searchInput" placeholder="Search movie ...">
</div>

<div id="moviesContainer">
    <?php foreach($genres as $genre): 
        $genreMovies = getMoviesByGenre($pdo, $genre['id']);
        if(empty($genreMovies)) continue;
    ?>
    <section class="genre-section">
        <h2 class="genre-title"><?= htmlspecialchars($genre['name']) ?></h2>
        <div class="movie-slider">
            <?php foreach($genreMovies as $movie): ?>
                <div class="movie-card" 
                    data-movie-id="<?= $movie['id'] ?>"
                    data-title="<?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?>"
                    data-description="<?= htmlspecialchars($movie['description'], ENT_QUOTES, 'UTF-8') ?>"
                    data-genre="<?= htmlspecialchars($movie['genre_name'], ENT_QUOTES, 'UTF-8') ?>"
                    data-duration="<?= $movie['duration_minutes'] ?? '120' ?>"
                    data-image="<?= $movie['image'] ?>"
                    data-trailer="<?= $movie['trailer_url'] ?? '' ?>"
                    data-rating="<?= htmlspecialchars($movie['rating'] ?? 'new') ?>"
                    data-quality="<?= htmlspecialchars($movie['quality'] ?? '4K') ?>">
                    
                    <div class="badge-4k"><?= htmlspecialchars($movie['quality'] ?? '4K') ?></div>
                    <div class="badge-rating"><i class="fa-solid fa-star"></i> <?= htmlspecialchars($movie['rating'] ?? 'new') ?></div>
                    
                    <img src="<?= $movie['image'] ?>" alt="<?= htmlspecialchars($movie['title']) ?>">
                    <div class="card-overlay">
                        <h4><?= htmlspecialchars($movie['title']) ?></h4>
                        <span><i class="fa-regular fa-clock"></i> <?= $movie['duration_minutes'] ?? '120' ?> min</span>
                    </div>
                </div>
            <?php endforeach; ?>
                <div class="view-all-card" onclick="window.location.href='all_movies.php?genre_id=<?= $genre['id'] ?>'">
                    <div class="view-all-content">
                        <i class="fa-solid fa-circle-plus"></i>
                        <span>View All</span>
                    </div>
            </div>
        </div>
    </section>
    <?php endforeach; ?>
</div>

<div id="searchGrid" class="genre-section" style="display:none;">
    <h2 class="genre-title">Search Results</h2>
    <div id="searchContainer" class="search-grid-container"></div>
</div>

<div class="modal" id="quickView">
    <div class="modal-content">
        <span class="modal-close" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></span>
        <div class="modal-bg-side">
            <img id="modalImg" src="" alt="backdrop">
        </div>
        <div class="modal-body">
            <h2 id="modalTitle">Movie Title</h2>
            <div class="modal-meta">
                <span id="modalGenre" style="color:var(--accent);">Action</span>
                <span style="color:#666;">|</span>
                <span id="modalDuration"><i class="fa-regular fa-clock"></i> 145 min</span>
                <span style="color:#666;">|</span>
                <span id="modalRating" style="color:#ffb800;"><i class="fa-solid fa-star"></i> 8.7</span>
                <span style="color:#666;">|</span>
                <span id="modalQuality" style="color:#fff; opacity:0.8; font-size:0.8rem; border:1px solid #444; padding:2px 6px; border-radius:3px;">4K</span>
            </div>
            <p id="modalDesc" class="modal-desc">Description goes here...</p>
            <div style="display: flex; gap: 15px;">
                <a href="#" id="modalLink" class="btn-main"><i class="fa-solid fa-play"></i> Start Watching</a>
                <a href="#" id="modalTrailer" target="_blank" class="btn-outline" style="background:#ff0000; border:none;">
                    <i class="fa-brands fa-youtube"></i> Trailer
                </a>
            </div>
        </div>
    </div>
</div>

<section class="contact-section" id="contact">
    <div class="contact-grid">
        <div class="contact-form">
            <h2 style="color:var(--accent); margin-bottom:20px;">Support Center</h2>
            <form id="requestForm">
                <input type="text" id="name" placeholder="Name" 
                       value="<?= htmlspecialchars($username) ?>" required>
                
                <input type="email" id="email" placeholder="Email" 
                       value="<?= htmlspecialchars($email) ?>" required>
                
                <textarea id="contactMessage" placeholder="Message" required></textarea>
                
                <button type="button" id="sendMessageBtn" class="btn-main" style="width:100%; justify-content:center;">
                    Send Message
                </button>
                <div id="formResponse" style="display:none; margin-top:15px; padding:10px; border-radius:5px; text-align:center;"></div>
            </form>
        </div>
        <div id="toastContainer" class="toast-container"></div>
        <div class="map-box">
            <iframe src="https://www.google.com/maps/embed?pb=..." width="100%" height="100%" style="border:0;" allowfullscreen="" loading="lazy"></iframe>
        </div>
    </div>

    <div class="modal" id="confirmModal" style="z-index: 3000;">
        <div class="modal-content" style="max-width: 400px; height: auto; padding: 30px; text-align: center; flex-direction: column;">
            <i class="fa-solid fa-paper-plane" style="font-size: 3rem; color: var(--primary); margin-bottom: 20px;"></i>
            <h3 style="margin-bottom: 15px; font-family: 'Cinzel', serif;">Confirm Sending?</h3>
            <p style="color: #ccc; margin-bottom: 25px; font-size: 0.9rem;">Are you sure you want to submit this message to our support team?</p>
            <div style="display: flex; gap: 10px; justify-content: center;">
                <button id="cancelSend" class="btn-outline" style="padding: 10px 25px;">Cancel</button>
                <button id="confirmSend" class="btn-main" style="padding: 10px 25px;">Yes, Send</button>
            </div>
        </div>
    </div>
</section>

<?php include 'includes/footer.php'; ?>

<script>
    // 1. Elements Selection (Added at the top for all functions to use)
    const modal = document.getElementById('quickView');
    const searchInput = document.getElementById('searchInput');
    const mainContainer = document.getElementById('moviesContainer');
    const searchGrid = document.getElementById('searchGrid');
    const searchContainer = document.getElementById('searchContainer');
    const messageField = document.getElementById('contactMessage'); // Important for Autofill

    // --- NEW: URL Listener for Autofill (Add this part) ---
    document.addEventListener('DOMContentLoaded', function() {
        const urlParams = new URLSearchParams(window.location.search);
        const suggestedMovie = urlParams.get('suggest');

        if (suggestedMovie && messageField) {
            // Auto-fill the message
            messageField.value = `Hello CineWave, I couldn't find the movie "${suggestedMovie}". I would like to suggest adding it to your platform.`;
            
            // Focus and scroll to contact section
            messageField.focus();
            messageField.scrollIntoView({ behavior: 'smooth', block: 'center' });
            
            // Visual feedback
            messageField.style.borderColor = '#e63946';
            messageField.style.boxShadow = '0 0 15px rgba(230,57,70,0.3)';
            
            // Clean URL without refreshing to keep it neat
            window.history.replaceState({}, document.title, "index.php#contact");
        }
    });
    // ------------------------------------------------------

    // 2. Cinematic Modal Logic
    function closeModal() { 
        if (modal) {
            modal.style.display = 'none'; 
            document.body.style.overflow = 'auto'; 
        }
    }

    window.onclick = (e) => { 
        if(e.target == modal) closeModal(); 
    };

    document.addEventListener('click', function(e) {
        const card = e.target.closest('.movie-card');
        if (!card) return;

        const m = card.dataset;

        document.getElementById('modalTitle').innerText = m.title;
        document.getElementById('modalDesc').innerText = m.description;
        document.getElementById('modalGenre').innerText = m.genre;
        document.getElementById('modalDuration').innerHTML = `<i class="fa-regular fa-clock"></i> ${m.duration} min`;
        document.getElementById('modalImg').src = m.image;
        document.getElementById('modalQuality').innerText = m.quality;
        document.getElementById('modalLink').href = "movie_detail.php?id=" + m.movieId;
        
        const ratingEl = document.getElementById('modalRating');
        if (m.rating === 'new' || m.rating === '' || m.rating === '0') {
            ratingEl.innerHTML = `<span style="color:#00f2ff;"><i class="fa-solid fa-sparkles"></i> NEW</span>`;
        } else {
            ratingEl.innerHTML = `<i class="fa-solid fa-star"></i> ${m.rating}`;
        }

        const trailerBtn = document.getElementById('modalTrailer');
        trailerBtn.href = m.trailer || `https://www.youtube.com/results?search_query=${encodeURIComponent(m.title + ' trailer')}`;

        modal.style.display = 'flex';
        document.body.style.overflow = 'hidden'; 
    });

    // 3. Live Search Engine
    function suggestMovie(title) {
        if(mainContainer) mainContainer.style.display = 'block';
        if(searchGrid) searchGrid.style.display = 'none';
        
        if (messageField) {
            messageField.value = `Hello CineWave, I couldn't find the movie "${title}". I would like to suggest adding it to your platform.`;
            window.location.hash = 'contact';
            messageField.focus();
        }
    }

    if (searchInput) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            if(query.length > 1) {
                if(mainContainer) mainContainer.style.display = 'none';
                if(searchGrid) searchGrid.style.display = 'block';
                
                fetch(`search_api.php?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        if(data.length > 0) {
                            searchContainer.innerHTML = data.map(m => `
                                <div class="movie-card" 
                                    data-movie-id="${m.id}"
                                    data-title="${m.title.replace(/"/g, '&quot;')}"
                                    data-description="${m.description.replace(/"/g, '&quot;')}"
                                    data-genre="${(m.genre_name || 'Action')}"
                                    data-duration="${m.duration_minutes || '120'}"
                                    data-image="${m.image}"
                                    data-trailer="${m.trailer_url || ''}"
                                    data-rating="${m.rating || 'new'}"
                                    data-quality="${m.quality || '4K'}">
                                    <div class="badge-4k">${m.quality || '4K'}</div>
                                    <div class="badge-rating"><i class="fa-solid fa-star"></i> ${m.rating || 'new'}</div>
                                    <img src="${m.image}" alt="${m.title}">
                                    <div class="card-overlay">
                                        <h4>${m.title}</h4>
                                        <span><i class="fa-regular fa-clock"></i> ${m.duration_minutes || '120'} min</span>
                                    </div>
                                </div>
                            `).join('');
                        } else {
                            searchContainer.innerHTML = `
                                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; border: 1px dashed #444; border-radius: 20px; background: rgba(255,255,255,0.02);">
                                    <i class="fa-solid fa-magnifying-glass" style="font-size: 3rem; color: #e63946; margin-bottom: 20px; opacity: 0.5;"></i>
                                    <h3 style="margin-bottom: 10px;">Movie Not Found</h3>
                                    <p style="color: #888; margin-bottom: 25px;">We couldn't find "${query}". Want us to add it?</p>
                                    <button onclick="suggestMovie('${query.replace(/'/g, "\\'")}')" class="btn-main" style="display: inline-flex; gap:10px;">
                                        <i class="fa-solid fa-plus"></i> Suggest this Movie
                                    </button>
                                </div>
                            `;
                        }
                    });
            } else if(query.length === 0) {
                if(mainContainer) mainContainer.style.display = 'block';
                if(searchGrid) searchGrid.style.display = 'none';
            }
        });
    }

    // 4. Contact Form Logic
    const sendMessageBtn = document.getElementById('sendMessageBtn');
    const confirmModal = document.getElementById('confirmModal');
    const confirmBtn = document.getElementById('confirmSend');
    const cancelBtn = document.getElementById('cancelSend');

    if (sendMessageBtn) {
        sendMessageBtn.addEventListener('click', function() {
            const name = document.getElementById('name').value.trim();
            const email = document.getElementById('email').value.trim();
            const message = messageField ? messageField.value.trim() : "";

            if (!name || !email || !message) {
                showToast("Please fill all required fields.", "error");
                return;
            }
            confirmModal.style.display = 'flex';
        });

        if(cancelBtn) cancelBtn.onclick = () => confirmModal.style.display = 'none';

        if(confirmBtn) confirmBtn.onclick = function() {
            confirmModal.style.display = 'none';
            submitContactForm();
        };
    }

    function submitContactForm() {
        const name = document.getElementById('name').value;
        const email = document.getElementById('email').value;
        const message = messageField.value;

        sendMessageBtn.disabled = true;
        sendMessageBtn.innerHTML = '<i class="fa-solid fa-circle-notch spinner"></i> Sending...';

        fetch('send_message.php', {
            method: 'POST',
            headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
            body: new URLSearchParams({ name, email, message })
        })
        .then(res => res.json())
        .then(data => {
            if (data.status === 'success') {
                showToast("Success! Your message has been sent.", "success");
                messageField.value = ''; 
            } else {
                showToast("Error: " + data.message, "error");
            }
        })
        .catch(() => {
            showToast("Connection error. Please try again later.", "error");
        })
        .finally(() => {
            sendMessageBtn.disabled = false;
            sendMessageBtn.innerHTML = 'Send Message';
        });
    }

    // 5. Toast Notification System
    function showToast(message, type = 'success') {
        const container = document.getElementById('toastContainer');
        if (!container) return;

        const toast = document.createElement('div');
        toast.className = `toast ${type}`;
        const icon = type === 'success' ? 'fa-circle-check' : 'fa-circle-exclamation';
        
        toast.innerHTML = `
            <i class="fa-solid ${icon}"></i>
            <div class="toast-content">${message}</div>
        `;
        
        container.appendChild(toast);
        setTimeout(() => toast.classList.add('show'), 10);
        setTimeout(() => {
            toast.classList.remove('show');
            setTimeout(() => toast.remove(), 600);
        }, 4000);
    }
</script>
</body>
</html>