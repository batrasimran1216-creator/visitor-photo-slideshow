<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Live Visitor Photo Slideshow</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body class="kiosk-body">
    <div id="slideshow-stage" class="slideshow-stage">
        <div id="empty-state" class="empty-state">
            <h1>Welcome!</h1>
            <p>No visitor photos yet. Scan or open the upload page to add the first photo to the live wall!</p>
        </div>

        <img id="slide-a" class="slide-img" alt="Visitor photo">
        <img id="slide-b" class="slide-img" alt="Visitor photo">

        <div class="kiosk-hud">
            <div>
                <span id="kiosk-title" class="kiosk-title">Live Photo Wall</span>
                <span id="kiosk-caption" class="kiosk-caption"></span>
            </div>
            <div class="kiosk-meta">
                <span id="kiosk-counter">0 / 0</span>
                <button type="button" id="btn-fullscreen" class="btn btn-ghost-light">Fullscreen</button>
            </div>
        </div>
    </div>
    <script src="assets/js/slideshow.js"></script>
</body>
</html>
