<?php
session_start();

// 1. Get VIN from query parameter
$vin = isset($_GET['vin']) ? strtoupper(trim($_GET['vin'])) : '';
$vehicleTitle = "Vehicle Inspection Checklist";

// 2. Fetch VIN details if a valid VIN is provided
if (!empty($vin) && preg_match('/^[A-HJ-NPR-Z0-9]{17}$/i', $vin)) {
    $apiUrl = "https://vpic.nhtsa.dot.gov/api/vehicles/decodevin/" . rawurlencode($vin) . "?format=json";

    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $apiUrl);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 5);
    curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, true);

    $response = curl_exec($ch);
    curl_close($ch);

    if ($response) {
        $data = json_decode($response, true);
        $specs = [];
        if (isset($data['Results'])) {
            foreach ($data['Results'] as $item) {
                if (!empty($item['Value']) && $item['Value'] !== "Not Applicable") {
                    $specs[$item['Variable']] = $item['Value'];
                }
            }
        }
        $year = $specs['Model Year'] ?? '';
        $make = $specs['Make'] ?? '';
        $model = $specs['Model'] ?? '';
        if ($make || $model) {
            $vehicleTitle = trim("$year $make $model") . " Inspection";
        }
    }
}

// Checklist Categories
$checklistItems = [
    'Exterior & Body Work' => [
        'Body Panels & Paint Condition (scratches, dents, rust)',
        'Windshield, Windows, & Side Mirrors (cracks, chips)',
        'Headlights, Taillights, & Turn Signals',
        'Tire Tread Depth & Sidewall Condition'
    ],
    'Under the Hood (Engine Bay)' => [
        'Engine Oil Level & Fluid Quality',
        'Brake Fluid, Coolant, & Power Steering Levels',
        'Drive Belts & Hoses (cracks, wear)',
        'Battery Terminals & Cable Connections'
    ],
    'Interior & Electrical' => [
        'Air Conditioning & Heating Operation',
        'Dashboard Warning Lights (ABS, Airbag, Check Engine)',
        'Power Windows, Locks, & Mirror Controls',
        'Seatbelts & Steering Wheel Alignment'
    ],
    'Undercarriage & Mechanical' => [
        'Exhaust System (leaks, excessive rust)',
        'Brake Rotor & Pad Wear',
        'Shock Absorbers & Suspension Components',
        'Fluid Leaks Under Vehicle (oil, transmission, coolant)'
    ]
];
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Vehicle Inspection Sheet - AutoVerify</title>
    <link rel="stylesheet" href="CSS/style.css">
    <link rel="stylesheet" href="CSS/inspection.css">
</head>
<body>

    <header class="header">
        <a href="index.php" class="logo">Auto<span>Verify</span></a>
        <nav class="nav">
            <a href="index.php" class="nav-link">Home</a>
            <a href="obd_lookup.php" class="nav-link">OBD-II Lookup</a>
        </nav>
    </header>

    <main class="inspection-container">

        <div class="inspection-header">
            <div>
                <h1 class="inspection-title"><?php echo htmlspecialchars($vehicleTitle); ?></h1>
                <?php if ($vin): ?>
                    <span class="vin-badge">VIN: <?php echo htmlspecialchars($vin); ?></span>
                <?php else: ?>
                    <p class="inspection-subtitle">General Pre-Purchase Physical Checklist</p>
                <?php endif; ?>
            </div>
            <button onclick="window.print()" class="btn-submit">📄 Print Checklist</button>
        </div>

        <form action="#" method="POST">
            <?php foreach ($checklistItems as $category => $items): ?>
                <div class="checklist-group">
                    <h3 class="group-title"><?php echo htmlspecialchars($category); ?></h3>
                    <?php foreach ($items as $item): ?>
                        <div class="check-item">
                            <span class="check-label"><?php echo htmlspecialchars($item); ?></span>
                            <div class="status-options">
                                <label class="radio-label"><input type="radio" name="item_<?php echo md5($item); ?>" value="pass"> ✅ Pass</label>
                                <label class="radio-label"><input type="radio" name="item_<?php echo md5($item); ?>" value="fail"> ❌ Fail</label>
                                <label class="radio-label"><input type="radio" name="item_<?php echo md5($item); ?>" value="na" checked> ⚪ N/A</label>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endforeach; ?>
        </form>

    </main>

</body>
</html>