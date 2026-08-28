<?php
session_start();

// Helper function to return common vehicle insights and market estimations in FCFA (XAF)
function getVehicleInsights($make, $model, $year) {
    $currentYear = (int)date('Y');
    $age = $currentYear - (int)$year;
    
    $makeKey = strtoupper(trim($make));
    $modelKey = strtoupper(trim($model));
    
    // Known model-specific vulnerabilities
    $knownIssues = [
        'HONDA' => [
            'ACCORD' => 'Automatic transmission wear (2000-2005 models), VCM engine mount wear, power steering hose leaks.',
            'CIVIC' => 'Cracked engine block (2006-2009), front suspension bushing wear, AC compressor failures.'
        ],
        'TOYOTA' => [
            'CAMRY' => 'Excessive oil consumption (2007-2009 2.4L engines), dashboard melting issue, oxygen sensor replacement.',
            'COROLLA' => 'Starter motor wear, automatic transmission lag at high mileage, water pump leaks.'
        ]
    ];
    
    // Default issue summary based on age if model is not specifically listed
    if (isset($knownIssues[$makeKey][$modelKey])) {
        $issues = $knownIssues[$makeKey][$modelKey];
    } elseif ($age >= 15) {
        $issues = 'High risk of rubber hose deterioration, suspension bushing wear, oil leaks (valve cover/oil pan), and rust on undercarriage.';
    } elseif ($age >= 8) {
        $issues = 'Inspect battery health, brake pad/rotor thickness, spark plugs, belt tensioners, and AC refrigerant pressure.';
    } else {
        $issues = 'Generally low mechanical risk. Check routine fluid maintenance records, tire alignment, and battery charge levels.';
    }
    
    // Estimated local market valuation bracket in FCFA (XAF)
    if ($age <= 3) {
        $valBracket = '15,000,000 - 25,000,000 FCFA (High Retained Value)';
    } elseif ($age <= 7) {
        $valBracket = '8,000,000 - 14,000,000 FCFA (Moderate Value)';
    } elseif ($age <= 12) {
        $valBracket = '4,500,000 - 7,500,000 FCFA (Mid Range)';
    } else {
        $valBracket = '2,000,000 - 4,000,000 FCFA (Budget / High-Mileage Range)';
    }
    
    return [
        'issues' => $issues,
        'estimated_value' => $valBracket
    ];
}

// 1. Get and sanitize VIN input
$vin = isset($_GET['vin']) ? strtoupper(trim($_GET['vin'])) : '';

// Validate VIN format (17 characters, alphanumeric except I, O, Q)
if (empty($vin) || !preg_match('/^[A-HJ-NPR-Z0-9]{17}$/i', $vin)) {
    header("Location: index.php?error=" . urlencode("Please enter a valid 17-character VIN."));
    exit;
}

// 2. Fetch data from free NHTSA vPIC API via cURL
$apiUrl = "https://vpic.nhtsa.dot.gov/api/vehicles/decodevin/" . rawurlencode($vin) . "?format=json";

$ch = curl_init();
curl_setopt($ch, CURLOPT_URL, $apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_TIMEOUT, 10);
curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
curl_close($ch);

// Handle connection or HTTP errors
if ($response === false || $httpCode !== 200) {
    header("Location: index.php?error=" . urlencode("Unable to reach the VIN decoding service. Please try again."));
    exit;
}

// 3. Parse JSON Response into key-value map
$data = json_decode($response, true);
$specs = [];

if (isset($data['Results']) && is_array($data['Results'])) {
    foreach ($data['Results'] as $item) {
        if (!empty($item['Value']) && $item['Value'] !== "Not Applicable") {
            $specs[$item['Variable']] = $item['Value'];
        }
    }
}

// Extract primary specifications with flexible fallback checks
$year  = !empty($specs['Model Year']) ? $specs['Model Year'] : 'Unknown';
$make  = !empty($specs['Make']) ? $specs['Make'] : 'Unknown';
$model = !empty($specs['Model']) ? $specs['Model'] : '';

// Vehicle title (avoids showing "HONDA Unknown" if model is missing)
$vehicleTitle = trim("$year $make $model");

$vehicleType  = !empty($specs['Vehicle Type']) ? $specs['Vehicle Type'] : 'N/A';
$plantCountry = !empty($specs['Plant Country']) ? $specs['Plant Country'] : 'N/A';

// Check Engine Displacement across Liters (L), Cubic Centimeters (CC), and Cubic Inches (CI)
if (!empty($specs['Displacement (L)'])) {
    $displacement = $specs['Displacement (L)'] . ' L';
} elseif (!empty($specs['Displacement (CC)'])) {
    $displacement = round($specs['Displacement (CC)'] / 1000, 1) . ' L';
} elseif (!empty($specs['Displacement (CI)'])) {
    $displacement = round($specs['Displacement (CI)'] * 0.0163871, 1) . ' L';
} else {
    $displacement = 'Not Specified';
}

// Check Horsepower (HP) or convert Kilowatts (KW) to HP
if (!empty($specs['Engine Brake (hp) From'])) {
    $engineHP = $specs['Engine Brake (hp) From'] . ' HP';
} elseif (!empty($specs['Engine Power (KW)'])) {
    $engineHP = round($specs['Engine Power (KW)'] * 1.341) . ' HP';
} else {
    $engineHP = 'Not Specified';
}

$driveType = !empty($specs['Drive Type']) ? $specs['Drive Type'] : 'Not Specified';
$fuelType  = !empty($specs['Fuel Type - Primary']) ? $specs['Fuel Type - Primary'] : 'Not Specified';

$insights = getVehicleInsights($make, $model, $year);
// Check if valid vehicle data was retrieved
$isValidVehicle = ($make !== 'Unknown' || $model !== 'Unknown');

// 4. Update session search history (saves VIN + Vehicle Title)
if ($isValidVehicle) {
    if (!isset($_SESSION['recent_vins'])) {
        $_SESSION['recent_vins'] = [];
    }

    // Prepare item array
    $historyItem = [
        'vin' => $vin,
        'title' => $vehicleTitle ?: "Vehicle ($vin)"
    ];

    // Remove existing entry with the same VIN to prevent duplicates
    $_SESSION['recent_vins'] = array_filter($_SESSION['recent_vins'], function($item) use ($vin) {
        return is_array($item) ? $item['vin'] !== $vin : $item !== $vin;
    });

    // Push new item to the front of the list
    array_unshift($_SESSION['recent_vins'], $historyItem);

    // Keep only the last 5 searches
    $_SESSION['recent_vins'] = array_slice($_SESSION['recent_vins'], 0, 5);
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Decode Results: <?php echo htmlspecialchars($vin); ?> - AutoVerify</title>
    <link rel="stylesheet" href="CSS/style.css">
    <link rel="stylesheet" href="CSS/decode.css">
</head>
<body>

    <header class="header">
        <a href="index.php" class="logo">Auto<span>Verify</span></a>
        <nav>
            <a href="index.php" class="nav-link">Home</a>
            <a href="obd_lookup.php" class="nav-link">OBD-II Lookup</a>
        </nav>
    </header>

    <main class="result-container">
        
        <?php if (!$isValidVehicle): ?>
            <div class="summary-banner error-banner">
                <div>
                    <h2 class="vehicle-title">No Specs Found</h2>
                    <p class="text-muted">The API could not find details for VIN: <?php echo htmlspecialchars($vin); ?></p>
                </div>
                <a href="index.php" class="btn-submit">Try Another VIN</a>
            </div>
        <?php else: ?>

            <!-- Header Vehicle Banner -->
            <div class="summary-banner">
                <div>
                   <h1 class="vehicle-title"><?php echo htmlspecialchars($vehicleTitle); ?></h1>
                    <span class="vin-badge">VIN: <?php echo htmlspecialchars($vin); ?></span>
                </div>
                <button onclick="window.print()" class="btn-submit">📄 Export PDF / Print</button>
            </div>

            <!-- Technical Specifications Grid -->
            <div class="spec-grid">
                <div class="spec-card">
                    <div class="spec-label">Model Year</div>
                    <div class="spec-value"><?php echo htmlspecialchars($year); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Make & Model</div>
                    <div class="spec-value"><?php echo htmlspecialchars(trim("$make $model")); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Vehicle Type</div>
                    <div class="spec-value"><?php echo htmlspecialchars($vehicleType); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Engine Displacement</div>
                    <div class="spec-value"><?php echo htmlspecialchars($displacement); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Horsepower</div>
                    <div class="spec-value"><?php echo htmlspecialchars($engineHP); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Fuel Type</div>
                    <div class="spec-value"><?php echo htmlspecialchars($fuelType); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Drive Type</div>
                    <div class="spec-value"><?php echo htmlspecialchars($driveType); ?></div>
                </div>

                <div class="spec-card">
                    <div class="spec-label">Plant Country</div>
                    <div class="spec-value"><?php echo htmlspecialchars($plantCountry); ?></div>
                </div>

                <!-- Estimated Market Value Card -->
                <div class="spec-card">
                    <div class="spec-label">Estimated Market Value</div>
                    <div class="spec-value spec-value-highlight"><?php echo htmlspecialchars($insights['estimated_value']); ?></div>
                </div>

                <!-- Common Mechanical Points Card -->
                <div class="spec-card spec-card-full">
                    <div class="spec-label">Common Mechanical Points to Inspect</div>
                    <div class="spec-value spec-value-text">
                        <?php echo htmlspecialchars($insights['issues']); ?>
                    </div>
                </div>
            </div>

            <div class="actions-row">
                <a href="index.php" class="btn-secondary">← Decode Another Vehicle</a>
                <a href="obd_lookup.php" class="btn-secondary">🛠️ Run OBD-II Diagnostic Check</a>
                <a href="inspection.php?vin=<?php echo urlencode($vin); ?>" class="btn-secondary">📋 Open Inspection Sheet</a>
            </div>

        <?php endif; ?>

    </main>

</body>
</html>