<?php if (http_response_code() === 200) http_response_code(404); ?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found — La Maison</title>
    <meta name="robots" content="noindex, nofollow">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Outfit:wght@300;400;500;600;700&family=Petit+Formal+Script&display=swap" rel="stylesheet">
    <style>
*, *::before, *::after { box-sizing: border-box; margin: 0; padding: 0; }

:root {
    --gold:       #c68b59;
    --gold-light: #a86e3e;
    --gold-dim:   rgba(198,139,89,.22);
    --bg:         #f6ead4;
    --card:       #fffdf8;
    --border:     rgba(74,51,39,.14);
    --text:       #3b281e;
    --muted:      #7c6252;
    --radius:     20px;
}

html, body {
    height: 100%;
    font-family: 'Outfit', system-ui, sans-serif;
    background: var(--bg);
    color: var(--text);
    overflow: hidden;
}

/* Animated background */
.error-bg {
    position: fixed; inset: 0; z-index: 0;
    background:
        radial-gradient(ellipse 80% 50% at 20% 20%, rgba(232,169,60,.07) 0%, transparent 60%),
        radial-gradient(ellipse 60% 60% at 80% 80%, rgba(138,92,246,.05) 0%, transparent 60%),
        var(--bg);
}
.error-bg::before {
    content: '';
    position: absolute; inset: 0;
    background-image: radial-gradient(circle at 1px 1px, rgba(255,255,255,.025) 1px, transparent 0);
    background-size: 40px 40px;
    animation: gridFloat 20s linear infinite;
}
@keyframes gridFloat {
    0%   { transform: translateY(0); }
    100% { transform: translateY(-40px); }
}

/* Orbs */
.orb {
    position: fixed; border-radius: 50%;
    filter: blur(80px); pointer-events: none; z-index: 0;
    animation: orbPulse 8s ease-in-out infinite alternate;
}
.orb-1 { width: 420px; height: 420px; top: -110px; left: -110px; background: rgba(232,169,60,.06); }
.orb-2 { width: 320px; height: 320px; bottom: -90px; right: -90px; background: rgba(138,92,246,.05); animation-delay: 4s; }
@keyframes orbPulse {
    from { transform: scale(1);   opacity: .5; }
    to   { transform: scale(1.2); opacity: 1;  }
}

/* Layout */
.error-wrap {
    position: relative; z-index: 1;
    min-height: 100vh;
    display: flex;
    align-items: center;
    justify-content: center;
    padding: 24px;
}

.error-card {
    width: 100%;
    max-width: 480px;
    background: var(--card);
    border: 1px solid var(--border);
    border-radius: var(--radius);
    padding: 52px 44px 44px;
    text-align: center;
    box-shadow:
        0 0 0 1px rgba(232,169,60,.04),
        0 30px 80px rgba(0,0,0,.55),
        inset 0 1px 0 rgba(255,255,255,.05);
    animation: cardIn .5s cubic-bezier(.22,1,.36,1) both;
}
@keyframes cardIn {
    from { opacity: 0; transform: translateY(28px) scale(.97); }
    to   { opacity: 1; transform: translateY(0)    scale(1); }
}

.error-icon {
    font-size: 3.2rem;
    margin-bottom: 16px;
    display: block;
    animation: iconBounce 2.5s ease-in-out infinite;
}
@keyframes iconBounce {
    0%, 100% { transform: translateY(0); }
    50%       { transform: translateY(-8px); }
}

.error-code {
    font-family: 'Playfair Display', serif;
    font-size: 5rem;
    font-weight: 700;
    line-height: 1;
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    -webkit-background-clip: text;
    -webkit-text-fill-color: transparent;
    background-clip: text;
    margin-bottom: 12px;
    letter-spacing: -2px;
}

h1 {
    font-family: 'Playfair Display', serif;
    font-size: 1.6rem;
    font-weight: 700;
    color: var(--text);
    margin-bottom: 14px;
}

.error-desc {
    font-size: .9rem;
    color: var(--muted);
    line-height: 1.65;
    max-width: 360px;
    margin: 0 auto 32px;
}

/* Buttons */
.error-actions { display: flex; gap: 12px; justify-content: center; flex-wrap: wrap; }

.btn {
    display: inline-flex;
    align-items: center;
    gap: 6px;
    padding: 12px 24px;
    border-radius: 10px;
    font-family: 'Outfit', sans-serif;
    font-size: .88rem;
    font-weight: 600;
    text-decoration: none;
    letter-spacing: .3px;
    transition: transform .15s, box-shadow .2s, opacity .2s;
    cursor: pointer;
}
.btn:hover { transform: translateY(-2px); }

.btn-primary {
    background: linear-gradient(135deg, var(--gold), var(--gold-light));
    color: #fffdf8;
    box-shadow: 0 4px 20px rgba(198,139,89,.3);
}
.btn-primary:hover { box-shadow: 0 8px 30px rgba(198,139,89,.45); }

.btn-outline {
    background: #faf3e6;
    color: var(--text);
    border: 1px solid var(--border);
}
.btn-outline:hover { background: #efe0c6; border-color: var(--gold); }

/* Divider */
.error-divider {
    height: 1px;
    background: var(--border);
    margin: 28px 0 20px;
}

.error-footer {
    font-size: .72rem;
    color: var(--muted);
    letter-spacing: .5px;
    margin-top: 28px;
}
    </style>
</head>
<body>
<div class="error-bg"></div>
<div class="orb orb-1"></div>
<div class="orb orb-2"></div>

<div class="error-wrap">
    <div class="error-card">
        <div class="error-code">404</div>
        <h1>Page Not Found</h1>
        <p class="error-desc">Looks like this dish isn't on our menu. The page you're looking for may have been moved, renamed, or doesn't exist.</p>
        <div class="error-divider"></div>
        <div class="error-actions">
            <a href="/img/restaurant_menu/Backend/menu.php" class="btn btn-primary">View Our Menu</a>
            <a href="/img/restaurant_menu/index.html" class="btn btn-outline">Home</a>
        </div>
        <div class="error-footer">La Maison · Error 404</div>
    </div>
</div>
</body>
</html>
