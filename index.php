<?php
session_start();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>AutoVerify - Vehicle & Diagnostic Platform</title>
    <link rel="stylesheet" href="CSS/style.css">
</head>
<body>

<header class="header">
    <a href="index.php" class="logo">Auto<span>Verify</span></a>
    <nav class="nav">
        <a href="index.php" class="nav-link active">Home</a>
        <a href="obd_lookup.php" class="nav-link">OBD-II Lookup</a>
    </nav>
</header>

<!-- hero and search section -->
<main class="hero-container">
    <h1 class="hero-title">Vehicle Verification & Diagnostics</h1>
    <p class="hero-subtitle">Decode 17-digit VINs instantly for technical specs, origin details, and common mechanical faults.</p> 

    <!-- search card form -->
    <div class="search-card">
        <form action="decode.php" method="GET" class="search-form">
            <input
            type="text"
            name="vin"
            class="vin-input"
            placeholder="ENTER 17-CHARACTER VIN"
            maxlength="17"
            required
            pattern="[A-Ha-hJ-Nj-nPpR-Zr-z0-9]{17}"
            title="Please enter a valid 17-character VIN (letters and numbers excluding I, O, Q)"
            autocomplete="off"
            spellcheck="false"
            >
            <button type="submit" class="btn-submit">Decode VIN</button>
        </form>

        <!-- recent search chips -->
        <?php if (!empty($_SESSION['recent_vins'])): ?>
            <div class="recent-searches">
                <span class="recent-label">Recent Searches:</span>
                <div class="chip-group">
                    <?php foreach ($_SESSION['recent_vins'] as $item): ?>
                        <?php 
                            // Support both array format (VIN + Title) and legacy string format
                            $chipVin   = is_array($item) ? $item['vin'] : $item;
                            $chipLabel = is_array($item) ? $item['title'] : $item;
                        ?>
                        <a href="decode.php?vin=<?php echo urlencode($chipVin); ?>" class="vin-chip">
                            <?php echo htmlspecialchars($chipLabel); ?>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        <?php endif; ?>
    </div>

    <!-- utility links -->
    <div class="quick-tools">
        <a href="obd_lookup.php" class="tool-link">🛠️ Lookup OBD-II Trouble Code</a>
    </div>
</main>
<footer class="footer">
    <div class="footer-container">
        <p>&copy; <?php echo date('Y'); ?> AutoVerify. Built for Vehicle History & Diagnostic Inspection.</p>
    </div>
</footer>
    
</body>
</html>