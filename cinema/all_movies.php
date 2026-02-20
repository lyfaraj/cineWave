<?php
session_start();
include 'db_connect.php';

$username = $_SESSION['username'] ?? '';
$email = $_SESSION['email'] ?? '';

$genre_id = isset($_GET['genre_id']) ? (int)$_GET['genre_id'] : 0;
if ($genre_id <= 0) { header("Location: index.php"); exit(); }

$genreStmt = $pdo->prepare("SELECT name FROM genres WHERE id = ?");
$genreStmt->execute([$genre_id]);
$genre = $genreStmt->fetch(PDO::FETCH_ASSOC);
if (!$genre) { die("Genre not found."); }

$stmt = $pdo->prepare("
    SELECT m.*, g.name AS genre_name 
    FROM movies m 
    LEFT JOIN genres g ON m.genre_id = g.id 
    WHERE m.genre_id = ? 
    ORDER BY m.id DESC
");
$stmt->execute([$genre_id]);
$movies = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineWave | <?= htmlspecialchars($genre['name']) ?></title>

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

        /* ---------- HEADER ---------- */
        .header-section { padding: 140px 5% 40px; background: linear-gradient(to bottom, #111, var(--bg)); }
        .genre-header h1 { font-size: 3.5rem; color: #fff; margin-bottom: 10px; border-left: 5px solid var(--primary); padding-left: 20px; text-transform: uppercase; }
        .genre-header p { color: var(--accent); font-size: 1.1rem; margin-bottom: 30px; padding-left: 25px; opacity: 0.8; }

        .search-container-box { padding: 0 5% 40px; text-align: center; }
        #searchInput { width: 100%; max-width: 600px; padding: 16px 25px; background: #111; border: 1px solid #333; color: #fff; border-radius: 50px; outline: none; transition: 0.4s; font-size: 1rem; }
        #searchInput:focus { border-color: var(--primary); box-shadow: 0 0 25px rgba(230,57,70,0.3); }

        /* ---------- GRID ---------- */
        .main-content { padding: 20px 5% 100px; }
        .movies-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(220px, 1fr)); gap: 30px; }

        .movie-card { 
            min-width: var(--card-w); height: var(--card-h); position: relative; border-radius: 12px; overflow: hidden; 
            transition: 0.4s cubic-bezier(0.175, 0.885, 0.32, 1.275); flex-shrink: 0; cursor: pointer; 
            border: 1px solid rgba(255,255,255,0.05);
        }
        .movie-card:hover { transform: scale(1.08); z-index: 10; border-color: var(--accent); box-shadow: 0 15px 30px rgba(0,0,0,0.8); }
        .movie-card img { width: 100%; height: 100%; object-fit: cover; }

        .badge-rating { position: absolute; top: 10px; right: 10px; background: var(--primary); padding: 3px 8px; border-radius: 4px; font-size: 0.75rem; font-weight: bold; z-index: 5; }
        .badge-4k { position: absolute; top: 10px; left: 10px; background: rgba(0,0,0,0.8); padding: 2px 6px; border-radius: 4px; font-size: 0.6rem; color: var(--accent); border: 1px solid var(--accent); z-index: 5; }

        .card-overlay { position: absolute; inset: 0; background: linear-gradient(to top, rgba(0,0,0,0.9) 10%, transparent 60%); display: flex; flex-direction: column; justify-content: flex-end; padding: 15px; opacity: 0; transition: 0.3s; }
        .movie-card:hover .card-overlay { opacity: 1; }
        .card-overlay h4 { font-size: 0.9rem; color: #fff; margin-bottom: 5px; }
        .card-overlay span { font-size: 0.75rem; color: var(--accent); }

        /* ---------- BUTTONS ---------- */
        .btn-main { background: #fff; color: #000; padding: 14px 35px; border-radius: 5px; font-weight: bold; text-decoration: none; transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; border: none; cursor: pointer; font-size: 0.9rem; }
        .btn-main:hover { background: var(--accent); transform: translateY(-3px); }
        .btn-outline { background: rgba(255,255,255,0.1); color: #fff; border: 1px solid rgba(255,255,255,0.3); padding: 14px 35px; border-radius: 5px; text-decoration: none; transition: 0.3s; display: inline-flex; align-items: center; gap: 8px; }
        .btn-outline:hover { background: rgba(255,255,255,0.2); }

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
        
/* ============================================================
   ULTIMATE CINEMATIC RESPONSIVE SYSTEM (CLEAN VERSION)
   ============================================================ */

/* --- TABLET VIEW (992px and below) --- */
@media (max-width: 992px) {
    .header-section {
        padding: 120px 5% 30px;
    }
    
    .genre-header h1 {
        font-size: 2.8rem;
    }

    .movies-grid {
        grid-template-columns: repeat(auto-fill, minmax(180px, 1fr));
        gap: 25px;
    }
}

/* --- MOBILE VIEW (768px and below) --- */
@media (max-width: 768px) {
    :root {
        /* Exact dimensions forced for mobile */
        --card-w: 160px;
        --card-h: 250px;
    }

    /* 1. Header & Search Refinement */
    .header-section {
        padding: 90px 5% 15px;
    }

    .genre-header h1 {
        font-size: 1.8rem;
        border-left-width: 4px;
        padding-left: 15px;
    }

    .genre-header p {
        font-size: 0.85rem;
        padding-left: 19px;
    }

    .search-container-box {
        padding: 0 5% 25px;
    }

    #searchInput {
        padding: 12px 20px;
        font-size: 0.9rem;
    }

    /* 2. Grid Optimization (Clean Poster-Only Look) */
    .main-content, #searchGrid {
        padding: 10px 10px 80px;
    }

    .movies-grid {
        display: flex !important; 
        flex-wrap: wrap;
        justify-content: center; 
        /* INCREASED GAP: 25px vertical, 20px horizontal */
        gap: 25px 20px; 
    }

    .movie-card {
        /* Strictly locking the 160x250 dimensions */
        flex: 0 0 var(--card-w) !important; 
        width: var(--card-w) !important;
        height: var(--card-h) !important;
        min-width: var(--card-w) !important;
        max-width: var(--card-w) !important;
        
        border-radius: 12px;
        box-shadow: 0 8px 20px rgba(0, 0, 0, 0.5);
        border: 1px solid rgba(255, 255, 255, 0.05);
    }

    .movie-card img {
        width: 100%;
        height: 100%;
        object-fit: cover;
    }

    /* 3. REMOVING TITLES ON MOBILE */
    .card-overlay {
        display: none !important; /* Removes the title and black gradient */
    }

    /* 4. Badges Optimization */
    .badge-rating, .badge-4k {
        padding: 3px 6px;
        font-size: 0.6rem;
        top: 8px;
    }
    .badge-rating { right: 8px; }
    .badge-4k { left: 8px; }

    /* 5. Mobile Modal Enhancement (Vertical Layout) */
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
   
}
        @media (max-width: 768px) {
    #searchInput {
        font-size: 16px !important;
        padding: 14px 20px;
    }

    #searchInput:focus {
        font-size: 16px !important;
    }
}

/* --- ULTRA-SMALL DEVICE FIX (iPhone SE, etc.) --- */
@media (max-width: 380px) {
    .movies-grid {
        gap: 20px 10px; /* Reduces horizontal gap slightly to prevent horizontal scroll */
    }
    :root {
        --card-w: 145px;
        --card-h: 220px;
    }
}
    </style>
    <meta name="viewport" content="width=device-width, initial-scale=1.0, maximum-scale=1.0, user-scalable=0">
</head>
<body>

<?php include 'includes/navbar.php'; ?>

<header class="header-section">
    <div class="genre-header">
        <h1><?= htmlspecialchars($genre['name']) ?></h1>
        <p>Premium selection of <?= htmlspecialchars($genre['name']) ?> cinema.</p>
    </div>
</header>

<div class="search-container-box">
    <input type="text" id="searchInput" placeholder="Search in <?= htmlspecialchars($genre['name']) ?>...">
</div>

<main class="main-content" id="originalGrid">
    <div class="movies-grid">
        <?php foreach($movies as $movie): ?>
            <div class="movie-card"
                data-movie-id="<?= $movie['id'] ?>"
                data-title="<?= htmlspecialchars($movie['title'],ENT_QUOTES) ?>"
                data-description="<?= htmlspecialchars($movie['description'],ENT_QUOTES) ?>"
                data-genre="<?= htmlspecialchars($movie['genre_name']) ?>"
                data-duration="<?= $movie['duration_minutes'] ?? 120 ?>"
                data-image="<?= $movie['image'] ?>"
                data-trailer="<?= $movie['trailer_url'] ?? '' ?>"
                data-rating="<?= $movie['rating'] ?? 'New' ?>"
                data-quality="<?= $movie['quality'] ?? '4K' ?>">

                <div class="badge-4k"><?= $movie['quality'] ?? '4K' ?></div>
                <div class="badge-rating"><i class="fa-solid fa-star"></i> <?= $movie['rating'] ?? 'New' ?></div>
                <img src="<?= $movie['image'] ?>" alt="<?= htmlspecialchars($movie['title']) ?>">

                <div class="card-overlay">
                    <h4><?= htmlspecialchars($movie['title']) ?></h4>
                    <span><i class="fa-regular fa-clock"></i> <?= $movie['duration_minutes'] ?? 120 ?> min</span>
                </div>
            </div>
        <?php endforeach; ?>
    </div>
</main>

<div id="searchGrid" style="display:none; padding: 20px 5% 100px;">
    <h2 style="margin-bottom:30px;color:var(--accent); font-family:'Cinzel';">Search Results</h2>
    <div id="searchContainer" class="movies-grid"></div>
</div>

<div class="modal" id="quickView">
    <div class="modal-content">
        <span class="modal-close" onclick="closeModal()"><i class="fa-solid fa-xmark"></i></span>
        <div class="modal-bg-side">
            <img id="modalImg" src="">
        </div>
        <div class="modal-body">
            <h2 id="modalTitle" style="font-family:'Cinzel';"></h2>
            <div class="modal-meta">
                <span id="modalGenre" style="color:var(--accent);"></span>
                <span style="color:#666;">|</span>
                <span id="modalDuration"></span>
                <span style="color:#666;">|</span>
                <span id="modalRating" style="color:#ffb800;"></span>
                <span style="color:#666;">|</span>
                <span id="modalQuality" style="color:#fff; opacity:0.8; font-size:0.8rem; border:1px solid #444; padding:2px 6px; border-radius:3px;"></span>
            </div>
            <p id="modalDesc" class="modal-desc"></p>
            <div style="display: flex; gap: 15px;">
                <a id="modalLink" class="btn-main"><i class="fa-solid fa-play"></i> Start Watching</a>
                <a id="modalTrailer" target="_blank" class="btn-outline" style="background:#ff0000; border:none;">
                    <i class="fa-brands fa-youtube"></i> Trailer
                </a>
            </div>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>

<script>
    // 1. Elements Selection
    // We use 'originalGrid' to match your HTML ID
    const searchInput = document.getElementById('searchInput');
    const mainContainer = document.getElementById('originalGrid'); 
    const searchGrid = document.getElementById('searchGrid');
    const searchContainer = document.getElementById('searchContainer');
    const quickViewModal = document.getElementById('quickView');

    // 2. Suggest Movie Logic (Redirect to Index with Autofill data)
    function suggestMovie(title) {
        // This will send the movie title to index.php and jump to the contact section
        window.location.href = `index.php?suggest=${encodeURIComponent(title)}#contact`;
    }

    // 3. Live Search Engine Logic
    if (searchInput && searchContainer) {
        searchInput.addEventListener('input', function() {
            const query = this.value.trim();
            
            if (query.length > 1) {
                // Hide main movies and show search results grid
                if(mainContainer) mainContainer.style.display = 'none';
                if(searchGrid) searchGrid.style.display = 'block';
                
                fetch(`search_api.php?q=${encodeURIComponent(query)}`)
                    .then(res => res.json())
                    .then(data => {
                        if (data.length > 0) {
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
                            // No results UI with the Suggestion Button
                            searchContainer.innerHTML = `
                                <div style="grid-column: 1 / -1; text-align: center; padding: 60px 20px; border: 1px dashed #444; border-radius: 20px; background: rgba(255,255,255,0.02);">
                                    <i class="fa-solid fa-magnifying-glass" style="font-size: 3rem; color: #e63946; margin-bottom: 20px; opacity: 0.5;"></i>
                                    <h3 style="margin-bottom: 10px; font-family:'Cinzel'; text-transform: uppercase;">Movie Not Found</h3>
                                    <p style="color: #888; margin-bottom: 25px;">We couldn't find "${query}" in this category. Want us to add it?</p>
                                    <button onclick="suggestMovie('${query.replace(/'/g, "\\'")}')" class="btn-main" style="display: inline-flex; gap:10px;">
                                        <i class="fa-solid fa-plus"></i> Suggest this Movie
                                    </button>
                                </div>
                            `;
                        }
                    })
                    .catch(err => console.error("Search API Error:", err));
            } else {
                // Return to original view if search is empty
                if(mainContainer) mainContainer.style.display = 'block';
                if(searchGrid) searchGrid.style.display = 'none';
            }
        });
    }

    // 4. Modal Controller Functions
    function closeModal() { 
        if(quickViewModal) {
            quickViewModal.style.display = 'none'; 
            document.body.style.overflow = 'auto'; 
        }
    }

    window.onclick = (e) => { if(e.target == quickViewModal) closeModal(); };

    // 5. Event Delegation for Movie Cards
    document.addEventListener('click', function(e) {
        const card = e.target.closest('.movie-card');
        if (!card) return;

        const m = card.dataset;
        if(quickViewModal) {
            // Open Modal
            quickViewModal.style.display = 'flex';
            document.body.style.overflow = 'hidden';

            // Populate Modal Fields
            document.getElementById('modalTitle').innerText = m.title;
            document.getElementById('modalDesc').innerText = m.description;
            document.getElementById('modalGenre').innerText = m.genre;
            document.getElementById('modalDuration').innerHTML = `<i class="fa-regular fa-clock"></i> ${m.duration} min`;
            document.getElementById('modalImg').src = m.image;
            document.getElementById('modalQuality').innerText = m.quality;
            document.getElementById('modalLink').href = `movie_detail.php?id=${m.movieId}`;

            // Rating logic (Star vs NEW Badge)
            const ratingEl = document.getElementById('modalRating');
            if (m.rating.toLowerCase() === 'new' || m.rating === '0' || m.rating === '') {
                ratingEl.innerHTML = `<span style="color:#00f2ff;"><i class="fa-solid fa-sparkles"></i> NEW</span>`;
            } else {
                ratingEl.innerHTML = `<i class="fa-solid fa-star"></i> ${m.rating}`;
            }

            // Trailer Link
            const trailerBtn = document.getElementById('modalTrailer');
            if(trailerBtn) {
                trailerBtn.href = m.trailer || `https://www.youtube.com/results?search_query=${encodeURIComponent(m.title + ' trailer')}`;
            }
        }
    });
</script>
</body>
</html>
