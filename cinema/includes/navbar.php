<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>CineWave - Cinematic Experience</title>
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    
    <style>
        :root {
            --primary: #e63946;
            --accent: #e6c77c;
            --bg: #050505;
            --nav-height: 80px;
            --transition: all 0.4s cubic-bezier(0.4, 0, 0.2, 1);
        }

        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            background-color: var(--bg);
            font-family: 'Inter', sans-serif;
            color: #fff;
        }

        /* --- Navbar Base --- */
        .navbar { 
            position: fixed; 
            top: 0; 
            width: 100%; 
            height: var(--nav-height);
            padding: 0 8%; 
            display: flex; 
            justify-content: space-between; 
            align-items: center; 
            z-index: 2000; 
            transition: var(--transition);
            background: transparent; 
        }

        .navbar.scrolled { 
            background: rgba(5, 5, 5, 0.9); 
            backdrop-filter: blur(15px); 
            height: 65px;
            border-bottom: 1px solid rgba(255, 255, 255, 0.1); 
        }

        .brand { 
            font-size: 1.8em; 
            color: var(--accent); 
            text-decoration: none; 
            font-weight: 900; 
            letter-spacing: 4px; 
            font-family: 'Cinzel', serif;
            z-index: 2001;
            transition: var(--transition);
        }

        /* --- Desktop Links --- */
        .nav-links { display: flex; align-items: center; }

        .nav-links a { 
            color: #fff; 
            text-decoration: none; 
            margin-left: 35px; 
            font-size: 0.85em; 
            font-weight: 500;
            text-transform: uppercase; 
            letter-spacing: 1.5px;
            position: relative;
            opacity: 0.7;
            transition: 0.3s;
        }

        .nav-links a:hover, .nav-links a.active { opacity: 1; }

        .nav-links a::after {
            content: '';
            position: absolute;
            bottom: -5px;
            left: 50%;
            width: 0;
            height: 2px;
            background: var(--primary);
            transition: var(--transition);
            transform: translateX(-50%);
        }

        .nav-links a:hover::after, .nav-links a.active::after { width: 100%; }

        .hamburger { display: none; cursor: pointer; z-index: 2001; background: none; border: none; }
        .hamburger span { display: block; width: 26px; height: 2px; background: #fff; margin: 6px 0; transition: 0.3s; }

        /* --- Responsive Design (Mobile/Tablet) --- */
        @media (max-width: 992px) {
            .navbar { padding: 0 5%; height: 70px; }
            
            .brand { 
                font-size: 1.3em;
                letter-spacing: 2px; 
            }

            .hamburger { display: block; }

            .nav-links {
                position: fixed;
                top: 0;
                right: -100%;
                width: 100%;
                height: 100vh;
                background: rgba(5, 5, 5, 0.98);
                backdrop-filter: blur(20px);
                flex-direction: column;
                justify-content: center;
                transition: 0.5s cubic-bezier(0.77, 0, 0.175, 1);
            }

            .nav-links.open { right: 0; }

            .nav-links a {
                margin: 15px 0;
                font-size: 1.2em; 
                font-family: 'Inter', sans-serif;
                opacity: 0;
                transform: translateY(20px);
            }

            #nav-login, #nav-profile {
                font-family: 'Cinzel', serif;
                color: var(--accent);
                font-size: 1.3em;
            }

            .nav-links.open a { opacity: 1; transform: translateY(0); }

            /* Hamburger X Animation */
            .hamburger.active span:nth-child(1) { transform: translateY(8px) rotate(45deg); }
            .hamburger.active span:nth-child(2) { opacity: 0; }
            .hamburger.active span:nth-child(3) { transform: translateY(-8px) rotate(-45deg); }
        }
    </style>
</head>
<body>

    <nav class="navbar" id="mainNav">
        <a href="index.php" class="brand">CINEWAVE</a>
        
        <button class="hamburger" id="hamburger">
            <span></span><span></span><span></span>
        </button>

        <div class="nav-links" id="navLinks">
            <a href="index.php" id="nav-home">Home</a>
            <a href="index.php#moviesContainer">Movies</a>
            <a href="index.php#contact">Contact</a>
            
            <?php if(isset($_SESSION['user_id'])): ?>
                <a href="profile.php" id="nav-profile">Profile</a>
                <a href="logout.php" style="color:var(--primary)">Logout</a>
            <?php else: ?>
                <a href="login.php" id="nav-login">Login</a>
            <?php endif; ?>
        </div>
    </nav>

    <script>
        const hamburger = document.getElementById('hamburger');
        const navLinks = document.getElementById('navLinks');
        const nav = document.getElementById('mainNav');

        hamburger.addEventListener('click', () => {
            hamburger.classList.toggle('active');
            navLinks.classList.toggle('open');
            document.body.style.overflow = navLinks.classList.contains('open') ? 'hidden' : 'auto';
        });

        window.addEventListener('scroll', () => {
            window.scrollY > 50 ? nav.classList.add('scrolled') : nav.classList.remove('scrolled');
        });

        // Close menu on link click
        document.querySelectorAll('.nav-links a').forEach(link => {
            link.addEventListener('click', () => {
                hamburger.classList.remove('active');
                navLinks.classList.remove('open');
                document.body.style.overflow = 'auto';
            });
        });
    </script>
</body>
</html>
