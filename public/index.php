<?php
declare(strict_types=1);
require_once dirname(__DIR__) . '/src/bootstrap.php';
$token = csrf_token();
$maxMb = (int) env('MAX_FILE_SIZE_MB', '5');
$maxFiles = (int) env('MAX_FILES_PER_UPLOAD', '5');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= e(env('APP_NAME', 'Visitor Photo Slideshow')) ?> — Share Your Photos</title>
    <link rel="stylesheet" href="assets/css/style.css">
</head>
<body>
<header class="topbar">
    <div class="container topbar-inner">
        <h1><?= e(env('APP_NAME', 'Visitor Photo Slideshow')) ?></h1>
        <nav>
            <a href="slideshow.php" target="_blank" class="btn btn-outline">Open Live TV Slideshow ↗</a>
            <a href="admin.php" class="btn btn-ghost">Admin</a>
        </nav>
    </div>
</header>

<main class="container main-grid">
    <section class="card" id="step-identify">
        <div class="tabs">
            <button type="button" class="tab active" data-tab="new">New Visitor</button>
            <button type="button" class="tab" data-tab="returning">Returning Visitor</button>
            <button type="button" class="tab" data-tab="withdraw">Withdraw Consent</button>
        </div>

        <form id="form-new" class="tab-panel active">
            <h2>Welcome! Join the Live Photo Wall</h2>
            <p class="muted">Enter your name to receive a personal Visitor Code so you can re-display or remove your photos anytime.</p>
            <label>Your Display Name
                <input type="text" name="display_name" maxlength="80" required placeholder="e.g., Aarav Sharma">
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="consent" value="1" required>
                <span><strong>Public Display Consent:</strong> I understand that photos I upload will immediately appear on the public event slideshow display.</span>
            </label>
            <button type="submit" class="btn btn-primary">Continue to Upload</button>
        </form>

        <form id="form-returning" class="tab-panel">
            <h2>Welcome Back!</h2>
            <p class="muted">Enter your 8-character Visitor Code (e.g., <code>VST-8K4M9P2X</code>) to restore your previous photos to the live slideshow and upload new ones.</p>
            <label>Visitor Code
                <input type="text" name="visitor_code" maxlength="12" required placeholder="VST-XXXXXXXX" style="text-transform:uppercase;">
            </label>
            <label class="checkbox-row">
                <input type="checkbox" name="consent" value="1" required>
                <span><strong>Confirm Public Display Consent:</strong> I consent to displaying my previous and newly uploaded photos on the public screen.</span>
            </label>
            <button type="submit" class="btn btn-primary">Load My Gallery</button>
        </form>

        <form id="form-withdraw" class="tab-panel">
            <h2>Withdraw Consent & Remove Photos</h2>
            <p class="muted">Enter your Visitor Code to revoke display permission and permanently delete all your photos from the slideshow and server.</p>
            <label>Visitor Code
                <input type="text" name="visitor_code" maxlength="12" required placeholder="VST-XXXXXXXX" style="text-transform:uppercase;">
            </label>
            <button type="submit" class="btn btn-danger">Revoke Consent & Delete My Photos</button>
        </form>

        <div id="identify-alert" class="alert hidden"></div>
    </section>

    <section class="card hidden" id="step-upload">
        <div class="visitor-banner">
            <div>
                <span class="badge">Active Visitor</span>
                <h2 id="active-visitor-name"></h2>
                <p class="muted">Save your Visitor Code to return later or remove photos: <strong id="active-visitor-code" class="code-pill"></strong></p>
            </div>
            <button type="button" id="btn-switch-visitor" class="btn btn-outline">Switch / Leave</button>
        </div>

        <form id="form-upload">
            <label class="dropzone" id="dropzone">
                <input type="file" id="photo-input" name="photos[]" accept="image/jpeg,image/png,image/webp,image/gif" multiple required>
                <strong>Click to select photos or drag & drop here</strong>
                <span class="muted">JPG, PNG, WEBP, GIF • Max <?= $maxFiles ?> photos per batch • Max <?= $maxMb ?> MB each</span>
            </label>

            <div id="progress-wrap" class="progress-wrap hidden">
                <div class="progress-bar"><div id="progress-fill" class="progress-fill"></div></div>
                <span id="progress-text">0%</span>
            </div>

            <button type="submit" class="btn btn-primary" id="btn-upload">Upload to Live Slideshow</button>
        </form>

        <div id="upload-results" class="results-list"></div>

        <h3>Your Uploaded Photos (<span id="gallery-count">0</span>)</h3>
        <div id="visitor-gallery" class="thumb-grid"></div>
    </section>
</main>

<script>
window.APP_CONFIG = {
    csrfToken: <?= json_encode($token) ?>,
    maxFileSizeBytes: <?= $maxMb * 1024 * 1024 ?>,
    maxFilesPerBatch: <?= $maxFiles ?>
};
</script>
<script src="assets/js/visitor.js"></script>
</body>
</html>
