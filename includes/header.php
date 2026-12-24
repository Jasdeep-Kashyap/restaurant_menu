<?php
// active nav page
$current_page = basename($_SERVER['PHP_SELF']);
?>
<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $page_title ?? 'Restaurant Management System — Fine Dining' ?></title>
    <meta name="description"
        content="<?= $page_desc ?? 'Restaurant Management System — Premium fine dining restaurant. Crafted with passion, every dish tells a story.' ?>">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link
        href="https://fonts.googleapis.com/css2?family=Indie+Flower&family=Outfit:wght@300;400;500;600;700&family=Petit+Formal+Script&display=swap"
        rel="stylesheet">
    <link rel="stylesheet" href="../css/style.css?v=<?= filemtime(__DIR__ . '/../css/style.css') ?>">
</head>

<body>

    <!-- navigation -->
    <nav class="main-nav">
        <div class="nav-inner">
            <a href="../index.html" class="nav-logo">
                <svg class="logo-icon" viewBox="0 0 64 64" width="32" height="32" fill="none" aria-hidden="true">
                    <defs>
                        <mask id="lm-nav-mask">
                            <rect width="64" height="64" fill="white"/>
                            <path d="M21 17V29C21 31.8 22.8 33.8 24.5 34.2V48H27.5V34.2C29.2 33.8 31 31.8 31 29V17H28.8V26.5H27.1V17H24.9V26.5H23.2V17H21Z" fill="black"/>
                            <path d="M40.5 17C37.2 17 35 20.6 35 25C35 28.6 36.8 31.5 39 32.3V48H42V32.3C44.2 31.5 46 28.6 46 25C46 20.6 43.8 17 40.5 17Z" fill="black"/>
                        </mask>
                    </defs>
                    <circle cx="32" cy="32" r="28" fill="currentColor" mask="url(#lm-nav-mask)"/>
                </svg>
                <span class="logo-text">La Maison</span>
            </a>

            <!-- mobile toggle -->
            <input type="checkbox" id="navToggle" class="nav-toggle-checkbox">
            <label for="navToggle" class="nav-toggle-label" aria-label="Toggle menu">
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
                <span class="hamburger-line"></span>
            </label>

            <ul class="nav-links">
                <li><a href="../index.html"
                        class="<?= ($current_page === 'index.php' || $current_page === 'index.html') ? 'active' : '' ?>">Home</a>
                </li>
                <li><a href="../Frontend/contact.php"
                        class="<?= $current_page === 'contact.php' ? 'active' : '' ?>">Contact</a></li>

                <li><a href="../Backend/menu.php" class="<?= $current_page === 'menu.php' ? 'active' : '' ?>">Menu
                    </a>
                </li>
                <li><a href="../Frontend/reservations.php"
                        class="<?= $current_page === 'reservations.php' ? 'active' : '' ?>">Reserve</a></li>
            </ul>
        </div>
    </nav>