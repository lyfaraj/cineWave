<?php 
$footer_email = isset($_SESSION['email']) ? $_SESSION['email'] : '';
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
            --seat-available: #3b3b50;
        }

        .footer-main {
            background: #050505;
            padding: 80px 8% 30px;
            border-top: 1px solid #1a1a1a;
        }

        .footer-grid {
            display: grid;
            grid-template-columns: 1.5fr 1fr 1fr 1.5fr;
            gap: 40px;
            margin-bottom: 60px;
        }

        .footer-col h3 { 
            color: #fff; 
            margin-bottom: 25px; 
            font-size: 1.2rem; 
            position: relative; 
        }

        .footer-col h3::after { content: ''; 
            position: absolute; 
            left: 0; 
            bottom: -8px; 
            width: 30px; 
            height: 2px; 
            background: var(--primary); 
        }
        
        .footer-col p { 
            color: #888; 
            font-size: 0.95rem; 
            margin-bottom: 20px; 
        }
        
        .footer-links { 
            list-style: none; 
        }
        
        .footer-links li { 
            margin-bottom: 12px; 
        }
        
        .footer-links a { 
            color: #888; 
            text-decoration: 
            none; transition: 0.3s; 
            font-size: 0.95rem; 
        }
        
        .footer-links a:hover { 
            color: var(--accent); 
            padding-left: 5px; 
        }

        .social-icons { 
            display: flex; 
            gap: 15px; 
            margin-top: 20px; 
        }

        .social-icons a {
            width: 40px; 
            height: 40px; 
            background: #1a1a1a; 
            display: flex; 
            align-items: center; 
            justify-content: center;
            border-radius: 50%; 
            color: #fff; 
            text-decoration: none; 
            transition: 0.3s;
        }
        .social-icons a:hover { 
            background: var(--primary); 
            transform: translateY(-3px); 
        }

        .newsletter-form { 
            display: flex; 
            flex-direction: column; 
            gap: 10px; 
        }
        .newsletter-form input { 
            padding: 12px 15px; 
            background: #1a1a1a; 
            border: 1px solid #333; 
            border-radius: 5px; 
            color: #fff; 
            outline: none; 
        }

        .newsletter-form button { 
            padding: 12px; 
            background: var(--primary); 
            border: none; 
            color: #fff; 
            font-weight: bold; 
            border-radius: 5px; 
            cursor: pointer; 
            transition: 0.3s; 
        }

        .footer-bottom {
            padding-top: 30px; 
            border-top: 1px solid #1a1a1a; 
            display: flex; 
            justify-content: space-between;
            align-items: center; 
            color: #555; 
            font-size: 0.85rem;
        }

        .fade-in { 
            opacity: 0; 
            transform: translateY(30px); 
            transition: 1s ease-out; 
        }

        .fade-in.visible { 
            opacity: 1; 
            transform: translateY(0); 
        }

        @media (max-width: 992px) { 
            .footer-grid { 
                grid-template-columns: 1fr 1fr; 
            } 
        }
        @media (max-width: 768px) { 
            .contact-grid { 
                grid-template-columns: 1fr; 
            } .footer-grid { 
                grid-template-columns: 1fr; 
            } 
        }
        
        /* =========================================
   PREMIUM RESPONSIVE FOOTER STYLES
   ========================================= */

/* --- Tablet View (Medium Screens) --- */
@media (max-width: 992px) {
    .footer-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 40px;
        margin-bottom: 40px;
    }
}

/* --- Mobile View (Small Screens) --- */
@media (max-width: 600px) {
    .footer-main {
        padding: 40px 15px 20px; /* Reduced bottom padding */
        background: linear-gradient(to bottom, #050505, #080808);
    }

    .footer-grid {
        /* Keep 2 columns for links to avoid empty vertical space */
        grid-template-columns: repeat(2, 1fr); 
        gap: 30px 15px;
        margin-bottom: 25px; /* Tightened gap to bottom bar */
    }

    /* Brand Section: Full width & distinct */
    .footer-col:first-child {
        grid-column: span 2;
        border-bottom: 1px solid #1a1a1a;
        padding-bottom: 20px;
    }

    /* Newsletter Section: Full width & "Filled" look */
    .footer-col:last-child {
        grid-column: span 2;
        padding-bottom: 0; /* Removed padding to close gap */
    }

    .footer-col h3 {
        font-size: 1rem;
        margin-bottom: 15px;
        color: var(--accent); /* Adds a pop of color */
    }

    /* Newsletter Card Styling */
    .newsletter-form {
        background: #111;
        padding: 20px;
        border-radius: 8px;
        border: 1px solid #222;
        box-shadow: 0 4px 15px rgba(0,0,0,0.3);
    }

    .newsletter-form input, 
    .newsletter-form button {
        width: 100%;
        padding: 12px;
    }

    /* Footer Bottom: Tight & Seamless */
    .footer-bottom {
        margin-top: 0;
        padding-top: 20px;
        flex-direction: column;
        text-align: center;
        gap: 8px;
        font-size: 0.75rem;
        border-top: 1px solid #1a1a1a;
    }

    .social-icons {
        margin-top: 15px;
    }
}

/* --- Touch Device Optimization --- */
@media (hover: none) {
    .footer-links a:active {
        color: var(--primary);
        transition: 0.1s;
    }
}
    </style>
</head>
<body>

<footer class="footer-main">
    <div class="footer-grid">
        <div class="footer-col fade-in">
            <a href="index.php" class="brand" style="font-size: 1.5rem; text-decoration: none;">CINEWAVE</a>
            <p style="margin-top: 15px;">Experience cinema like never before. We bring you the latest blockbusters and timeless classics in premium quality.</p>
            <div class="social-icons">
                <a href="#"><i class="fab fa-facebook-f"></i></a>
                <a href="#"><i class="fab fa-instagram"></i></a>
                <a href="#"><i class="fab fa-twitter"></i></a>
                <a href="#"><i class="fab fa-youtube"></i></a>
            </div>
        </div>

        <div class="footer-col fade-in">
            <h3>Quick Links</h3>
            <ul class="footer-links">
                <li><a href="index.php">Home</a></li>
                <li><a href="index.php#moviesContainer">Browse Movies</a></li>
                <li><a href="login.php">Account Login</a></li>
                <li><a href="#">Privacy Policy</a></li>
            </ul>
        </div>

        <div class="footer-col fade-in">
            <h3>Support</h3>
            <ul class="footer-links">
                <li><a href="#">Help Center</a></li>
                <li><a href="#">Terms of Use</a></li>
                <li><a href="index.php#contact">Contact Us</a></li>
                <li><a href="#">Refund Policy</a></li>
            </ul>
        </div>

        <div class="footer-col fade-in">
            <h3>Newsletter</h3>
            <p>Subscribe to get the latest updates on movie releases.</p>
            <form class="newsletter-form" id="newsletterForm">
                <input type="email" id="newsletterEmail" placeholder="Your Email Address" 
                       value="<?= htmlspecialchars($footer_email) ?>" required>
                <button type="submit">SUBSCRIBE</button>
            </form>
        </div>
    </div>

    <div class="footer-bottom">
        <div>©️ 2026 CineWave Studios. All Rights Reserved.</div>
        <div>Designed for Premium Cinematic Experience</div>
    </div>
</footer>

<script>
    // 1. Intersection Observer for Fade-in Animation
    const observerOptions = {
        threshold: 0.1
    };

    const footerObserver = new IntersectionObserver((entries) => {
        entries.forEach(entry => {
            if (entry.isIntersecting) {
                entry.target.classList.add('visible');
            }
        });
    }, observerOptions);

    document.querySelectorAll('.fade-in').forEach(col => {
        footerObserver.observe(col);
    });

    // 2. Newsletter Submission Logic
    const newsletterForm = document.getElementById('newsletterForm');
    if (newsletterForm) {
        newsletterForm.addEventListener('submit', function(e) {
            e.preventDefault();
            const emailInput = document.getElementById('newsletterEmail');
            
            // Here you can add your fetch/AJAX call to save_newsletter.php
            
            // Visual feedback using the Toast system if it exists
            if (typeof showToast === "function") {
                showToast("Subscription successful! Check your inbox soon.", "success");
            } else {
                alert("Thank you for subscribing!");
            }
            
            emailInput.value = ''; // Clear after success
        });
    }
</script>
 </body>
</html>