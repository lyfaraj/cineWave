<?php
session_start();
include 'db_connect.php';

/*
|--------------------------------------------------------------------------
| SAVE PREVIOUS PAGE (ONCE)
|--------------------------------------------------------------------------
*/
if (
    empty($_SESSION['prev_page']) &&
    isset($_SERVER['HTTP_REFERER']) &&
    strpos($_SERVER['HTTP_REFERER'], basename(__FILE__)) === false
) {
    $_SESSION['prev_page'] = $_SERVER['HTTP_REFERER'];
}

/*
|--------------------------------------------------------------------------
| CSRF PROTECTION
|--------------------------------------------------------------------------
*/
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}

$error = "";

/*
|--------------------------------------------------------------------------
| AJAX USERNAME AVAILABILITY
|--------------------------------------------------------------------------
*/
if (isset($_GET['check'])) {
    header('Content-Type: application/json');

    $type  = $_GET['type'] ?? '';
    $value = trim($_GET['value'] ?? '');

    if ($type !== 'username' || !$value) {
        echo json_encode(['available' => false]);
        exit;
    }

    $stmt = $pdo->prepare("SELECT id FROM users WHERE username = ?");
    $stmt->execute([$value]);
    echo json_encode(['available' => !$stmt->fetch()]);
    exit;
}

/*
|--------------------------------------------------------------------------
| AUTH HANDLER
|--------------------------------------------------------------------------
*/
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action'])) {

    if (!isset($_POST['csrf_token']) || $_POST['csrf_token'] !== $_SESSION['csrf_token']) {
        $error = "Security token mismatch.";
    } else {

        $action = $_POST['action'];

        // ALWAYS GO BACK TO PREVIOUS PAGE
        $goto = $_SESSION['prev_page'] ?? '/';

        /*
        |--------------------------------------------------------------------------
        | REGISTER
        |--------------------------------------------------------------------------
        */
        if ($action === 'register') {

            $username = trim($_POST['username']);
            $email    = trim($_POST['email']);
            $password = $_POST['password'];
            $confirm  = $_POST['confirm_password'];

            if ($password !== $confirm) {
                $error = "Passwords do not match!";
            } else {
                try {
                    $hashed = password_hash($password, PASSWORD_DEFAULT);
                    $stmt = $pdo->prepare(
                        "INSERT INTO users (username, email, password) VALUES (?, ?, ?)"
                    );
                    $stmt->execute([$username, $email, $hashed]);

                    $_SESSION['user_id']   = $pdo->lastInsertId();
                    $_SESSION['username']  = $username;
                    $_SESSION['logged_in'] = true;

                    unset($_SESSION['prev_page']);
                    header("Location: $goto");
                    exit;

                } catch (PDOException $e) {
                    $error = "Username or Email is already taken.";
                }
            }
        }

        /*
        |--------------------------------------------------------------------------
        | LOGIN
        |--------------------------------------------------------------------------
        */
        if ($action === 'login') {

            $identifier = trim($_POST['identifier']);
            $password   = $_POST['password'];

            $stmt = $pdo->prepare(
                "SELECT * FROM users WHERE username = ? OR email = ?"
            );
            $stmt->execute([$identifier, $identifier]);
            $user = $stmt->fetch();

            if ($user && password_verify($password, $user['password'])) {

                $_SESSION['user_id']   = $user['id'];
                $_SESSION['username']  = $user['username'];
                $_SESSION['email']  = $user['email'];
                $_SESSION['logged_in'] = true;

                unset($_SESSION['prev_page']);
                header("Location: $goto");
                exit;

            } else {
                $error = "Invalid credentials.";
            }
        }
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <title>CineWave | Authentication</title>
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <link href="https://fonts.googleapis.com/css2?family=Cinzel:wght@400;700&family=Inter:wght@300;400;600&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css">
    <style>
        :root { --primary: #e63946; --accent: #e6c77c; --bg: #050505; }
        * { box-sizing: border-box; }
        body { margin: 0; background: var(--bg); font-family: 'Inter', sans-serif; height: 100vh; overflow: hidden; color: white; }

        input:-webkit-autofill {
            -webkit-text-fill-color: white !important;
            -webkit-box-shadow: 0 0 0px 1000px var(--bg) inset !important;
        }

        .viewport { display: flex; width: 200vw; height: 100vh; transform: translateX(-100vw); transition: transform .8s cubic-bezier(.7,0,.3,1); }
        .show-register { transform: translateX(0); }
        section { width: 100vw; height: 100vh; display: flex; }

        .image-side { flex: 1.5; position: relative; overflow: hidden; display: none; }
        @media(min-width: 992px) { .image-side { display: block; } }
        
        .img-bg { 
            position: absolute; inset: 0; 
            background-image: url('https://i.pinimg.com/736x/4a/af/65/4aaf655a7619c96e4c0767ea588d1dbe.jpg'); 
            background-size: cover; background-position: center; 
            filter: brightness(.3); 
        }

        .flipped { transform: scaleX(-1); }
        .image-side::after { content: ''; position: absolute; inset: 0; background: linear-gradient(to right, transparent 40%, var(--bg)); }
        .image-left::after { background: linear-gradient(to left, transparent 40%, var(--bg)); }

        .form-side { flex: 1; display: flex; flex-direction: column; justify-content: center; padding: 0 7%; background: var(--bg); }
        .brand { font-family: 'Cinzel', serif; font-size: 26px; color: var(--accent); letter-spacing: 4px; margin-bottom: 20px; text-decoration: none; }
        h2 { font-family: 'Cinzel', serif; font-size: 32px; margin: 0; }
        .tagline { color: #666; margin: 5px 0 25px; font-size: 13px; }

        .alert { padding: 12px; font-size: 13px; border-radius: 4px; margin-bottom: 20px; text-align: center; background: rgba(230, 57, 70, 0.15); color: #ff4d5a; border: 1px solid var(--primary); }

        .form-group { margin-bottom: 15px; border-bottom: 1px solid rgba(230,199,124,.15); position: relative; }
        input:not([type="checkbox"]) { width: 100%; background: transparent; border: none; padding: 10px 25px 10px 0; color: #fff; outline: none; font-size: 14px; }
        
        .toggle-pass { position: absolute; right: 0; top: 12px; color: #444; cursor: pointer; transition: 0.3s; font-size: 14px; z-index: 5; }
        .toggle-pass:hover { color: var(--accent); }

        .pass-hint { font-size: 10px; color: #555; margin-top: -10px; margin-bottom: 15px; display: block; transition: 0.3s; }
        .match-hint { font-size: 10px; color: #555; margin-top: -10px; margin-bottom: 15px; display: block; text-align: right; }

        .btn-main { background: var(--primary); border: none; padding: 14px; width: 100%; font-family: 'Cinzel', serif; font-size: 12px; color: #fff; cursor: pointer; letter-spacing: 2px; border-radius: 4px; transition: 0.3s; margin-top: 10px;}
        .btn-main:hover { background: #ff4d5a; transform: translateY(-2px); }

        .separator { display: flex; align-items: center; text-align: center; margin: 20px 0; color: #333; font-size: 10px; letter-spacing: 1px; }
        .separator::before, .separator::after { content: ''; flex: 1; border-bottom: 1px solid #1a1a1a; }
        .separator:not(:empty)::before { margin-right: 1em; }
        .separator:not(:empty)::after { margin-left: 1em; }

        .btn-google { background: #fff; color: #000; border: none; padding: 11px; width: 100%; border-radius: 4px; font-weight: 600; font-size: 12px; display: flex; align-items: center; justify-content: center; gap: 10px; cursor: pointer; }

        .option-row { display: flex; align-items: center; justify-content: space-between; font-size: 11px; color: #666; margin: 15px 0; gap: 10px; }
        .option-row label { display: flex; align-items: center; gap: 5px; cursor: pointer; white-space: nowrap; }
        .option-row a { color: var(--accent); text-decoration: none; }

        .toggle-link { margin-top: 25px; font-size: 12px; color: #555; text-align: center; }
        .toggle-link span { color: var(--accent); cursor: pointer; font-weight: bold; }
        .feedback { font-size: 9px; position: absolute; right: 25px; top: 12px; }
        
        /* ============================================================
   ULTIMATE CINEMATIC AUTH RESPONSIVE (COMPLETE)
   ============================================================ */

@media (max-width: 992px) {
    /* 1. Root & Perspective Setup */
    body {
        overflow: hidden;
        height: 100vh;
        background: #000;
        /* Perspective creates the 3D depth for transitions */
        perspective: 1500px;
    }

    .viewport {
        width: 100vw;
        height: 100vh;
        transform: none !important; /* Disabling standard slide for 3D logic */
        position: relative;
    }

    /* 2. Enhanced Cinematic Background */
    .image-side {
        position: fixed !important;
        inset: 0;
        z-index: -1;
        display: block !important;
    }

    .img-bg {
        /* Clearer image with minimal blur */
        filter: brightness(0.45) saturate(1.1) blur(1px); 
        transform: scale(1.05);
        transition: transform 1.8s cubic-bezier(0.2, 1, 0.2, 1);
    }

    /* Background reacts to the toggle */
    .viewport.show-register .img-bg {
        transform: scale(1.12) rotate(-1deg);
    }

    /* 3. High-End 3D Transitions */
    section {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        padding: 10px 20px;
        /* Cubic-bezier for a bouncy, elastic professional feel */
        transition: all 0.8s cubic-bezier(0.34, 1.56, 0.64, 1);
        opacity: 0;
        pointer-events: none;
        /* Starting state: Small, blurred, and tilted */
        transform: scale(0.8) rotateY(20deg) translateY(40px);
        filter: blur(15px);
    }

    /* Active State (Login or Register) */
    .viewport:not(.show-register) section:nth-child(2),
    .viewport.show-register section:nth-child(1) {
        opacity: 1;
        pointer-events: auto;
        transform: scale(1) rotateY(0deg) translateY(0);
        filter: blur(0px);
    }

    /* Outgoing State */
    .viewport.show-register section:nth-child(2),
    .viewport:not(.show-register) section:nth-child(1) {
        transform: scale(0.8) rotateY(-20deg) translateY(-40px);
        opacity: 0;
        filter: blur(15px);
    }

    /* 4. The Compact Elite Glass Card */
    .form-side {
        width: 100%;
        max-width: 385px; /* Slimmer for better focus */
        max-height: 92vh;
        background: rgba(8, 8, 8, 0.75) !important;
        backdrop-filter: blur(25px) saturate(160%);
        -webkit-backdrop-filter: blur(25px);
        border: 1px solid rgba(255, 255, 255, 0.12);
        border-radius: 28px;
        /* Compact Padding */
        padding: 30px 24px;
        box-shadow: 0 40px 100px rgba(0,0,0,0.8);
        overflow-y: auto;
        scrollbar-width: none;
    }

    .form-side::-webkit-scrollbar { display: none; }

    /* 5. Compact Typography */
    .brand {
        font-size: 0.85rem;
        letter-spacing: 5px;
        text-align: center;
        margin-bottom: 5px;
        opacity: 0.8;
    }

    h2 {
        text-align: center;
        font-size: 1.6rem;
        font-weight: 700;
        margin-bottom: 4px;
        letter-spacing: 1px;
    }

    .tagline {
        text-align: center;
        margin-bottom: 25px;
        font-size: 11px;
        color: #888;
    }

    /* 6. Slimmer Form Fields */
    .form-group {
        margin-bottom: 14px;
        border-bottom: 1px solid rgba(230, 199, 124, 0.15);
    }

    input:not([type="checkbox"]) {
        font-size: 16px !important; /* Critical for No-Zoom on iOS */
        padding: 10px 0;
        height: auto;
    }

    .toggle-pass {
        top: 10px;
        font-size: 13px;
    }

    .pass-hint, .match-hint {
        font-size: 8px;
        margin-top: -8px;
        margin-bottom: 10px;
    }

    /* 7. Action Elements */
    .btn-main {
        height: 50px;
        border-radius: 12px;
        font-size: 12px;
        margin-top: 8px;
        letter-spacing: 2px;
    }

    .separator {
        margin: 15px 0;
        font-size: 9px;
        color: #444;
    }

    .btn-google {
        height: 46px;
        border-radius: 12px;
        font-size: 11px;
        background: #f5f5f5;
    }

    .option-row {
        margin: 15px 0;
        font-size: 10px;
        gap: 5px;
    }

    .toggle-link {
        margin-top: 25px;
        font-size: 12px;
        padding-bottom: 10px;
    }
}

/* Extra Optimization for very small devices */
@media (max-width: 360px) {
    .form-side {
        padding: 25px 18px;
    }
    h2 { font-size: 1.4rem; }
}
    </style>
</head>
<body>

<div class="viewport" id="viewport">

    <section>
        <div class="form-side">
            <div class="brand">CINEWAVE</div>
            <h2>Create Account</h2>
            <p class="tagline">Enter the elite cinematic circle.</p>

            <?php if($error && $_POST['action'] == 'register'): ?> <div class="alert"><?= $error ?></div> <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="register">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group">
                    <input type="text" id="reg-user" name="username" placeholder="USERNAME" required>
                    <span id="u-check" class="feedback"></span>
                </div>
                <div class="form-group">
                    <input type="email" name="email" placeholder="EMAIL" required>
                </div>
                
                <div class="form-group">
                    <input type="password" id="reg-pass" name="password" placeholder="PASSWORD" required>
                    <i class="fa-solid fa-eye toggle-pass" onclick="toggleVisibility('reg-pass', this)"></i>
                </div>
                <span id="pass-msg" class="pass-hint">8+ chars, mix of cases & symbols.</span>

                <div class="form-group">
                    <input type="password" id="confirm-pass" name="confirm_password" placeholder="CONFIRM PASSWORD" required>
                    <i class="fa-solid fa-eye toggle-pass" onclick="toggleVisibility('confirm-pass', this)"></i>
                </div>
                <span id="match-msg" class="match-hint"></span>

                <div class="option-row">
                    <label><input type="checkbox" name="rem_reg"> Remember me</label>
                    <label><input type="checkbox" required> I agree to <a href="privacy.php">Policy</a></label>
                </div>

                <button type="submit" class="btn-main" id="regBtn">REGISTER →</button>
            </form>

            <div class="separator">OR</div>
            <button class="btn-google"><img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_Reference_Icon.svg" width="16"> Sign up with Google</button>
            <div class="toggle-link">Already a member? <span onclick="toggleAuth('login')">Sign In</span></div>
        </div>
        <div class="image-side image-left"><div class="img-bg"></div></div>
    </section>

    <section>
        <div class="image-side">
            <div class="img-bg flipped"></div>
        </div>
        <div class="form-side">
            <div class="brand">CINEWAVE</div>
            <h2>Welcome Back</h2>
            <p class="tagline">The show is about to begin.</p>

            <?php if($error && $_POST['action'] == 'login'): ?> <div class="alert"><?= $error ?></div> <?php endif; ?>

            <form method="POST">
                <input type="hidden" name="action" value="login">
                <input type="hidden" name="csrf_token" value="<?= $_SESSION['csrf_token'] ?>">
                
                <div class="form-group"><input type="text" name="identifier" placeholder="USERNAME OR EMAIL" required></div>
                <div class="form-group">
                    <input type="password" id="login-pass" name="password" placeholder="PASSWORD" required>
                    <i class="fa-solid fa-eye toggle-pass" onclick="toggleVisibility('login-pass', this)"></i>
                </div>
                
                <div class="option-row">
                    <label><input type="checkbox" name="rem_login"> Remember me</label>
                    <a href="#">Forgot Password?</a>
                </div>
                
                <button type="submit" class="btn-main">LOGIN →</button>
            </form>

            <div class="separator">OR</div>
            <button class="btn-google"><img src="https://upload.wikimedia.org/wikipedia/commons/c/c1/Google_Reference_Icon.svg" width="16"> Continue with Google</button>
            <div class="toggle-link">New viewer? <span onclick="toggleAuth('register')">Join CineWave</span></div>
        </div>
    </section>

</div>

<script>
    function toggleAuth(p){ document.getElementById('viewport').classList.toggle('show-register', p==='register'); }

    function toggleVisibility(id, el) {
        const input = document.getElementById(id);
        if (input.type === "password") {
            input.type = "text";
            el.classList.replace('fa-eye', 'fa-eye-slash');
        } else {
            input.type = "password";
            el.classList.replace('fa-eye-slash', 'fa-eye');
        }
    }

    const pInput = document.getElementById('reg-pass');
    const cInput = document.getElementById('confirm-pass');
    const pMsg = document.getElementById('pass-msg');
    const mMsg = document.getElementById('match-msg');
    const regBtn = document.getElementById('regBtn');

    function validate() {
        const secure = /^(?=.*[a-z])(?=.*[A-Z])(?=.*\d)(?=.*[^A-Za-z\d]).{8,}$/.test(pInput.value);
        pMsg.style.color = secure ? "#42f572" : "#e63946";
        if(secure) pMsg.textContent = "Strong Password ✔";
        else pMsg.textContent = "8+ chars, mix of cases & symbols.";

        if (cInput.value.length > 0) {
            const matches = pInput.value === cInput.value;
            mMsg.textContent = matches ? "Matches ✔" : "No Match ✖";
            mMsg.style.color = matches ? "#42f572" : "#e63946";
            regBtn.disabled = !matches;
            regBtn.style.opacity = matches ? "1" : "0.5";
        }
    }

    pInput.addEventListener('input', validate);
    cInput.addEventListener('input', validate);

    async function checkUser(val) {
        if(!val) return;
        const res = await fetch(`?check=1&type=username&value=${encodeURIComponent(val)}`);
        const data = await res.json();
        const el = document.getElementById('u-check');
        el.textContent = data.available ? "✔" : "Taken";
        el.style.color = data.available ? "#42f572" : "#e63946";
    }
    document.getElementById('reg-user').addEventListener('blur', function(){ checkUser(this.value); });

    document.querySelectorAll('form').forEach(f => {
        f.addEventListener('submit', function() {
            const b = this.querySelector('.btn-main');
            b.style.pointerEvents = 'none';
            b.innerHTML = '<i class="fa-solid fa-spinner fa-spin"></i> Processing...';
        });
    });

    <?php if ($error && $_POST['action'] == 'register'): ?>
        toggleAuth('register');
    <?php endif; ?>
</script>
</body>
</html>
