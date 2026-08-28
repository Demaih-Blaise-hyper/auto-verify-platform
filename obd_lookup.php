<?php
session_start();

// Sample dataset of common OBD-II Diagnostic Trouble Codes (DTCs)
$obdDatabase = [
    'P0300' => [
        'title' => 'Random/Multiple Cylinder Misfire Detected',
        'category' => 'Powertrain',
        'severity' => 'High',
        'description' => 'The engine control module (ECM) detects that multiple cylinders are misfiring during operation.',
        'causes' => ['Worn or fouled spark plugs', 'Failing ignition coils', 'Low fuel pressure or clogged fuel injectors', 'Vacuum leaks'],
        'symptoms' => ['Rough idling', 'Engine hesitation or sputtering', 'Reduced fuel economy', 'Flashing Check Engine Light']
    ],
    'P0420' => [
        'title' => 'Catalyst System Efficiency Below Threshold (Bank 1)',
        'category' => 'Powertrain',
        'severity' => 'Medium',
        'description' => 'The catalyst system is operating at an efficiency level below acceptable manufacturer parameters.',
        'causes' => ['Failing catalytic converter', 'Faulty downstream oxygen (O2) sensor', 'Exhaust leak before the catalyst', 'Engine misfires spilling raw fuel into exhaust'],
        'symptoms' => ['Check Engine Light illuminated', 'Slight loss of engine performance', 'Sulfur or rotten egg smell from exhaust']
    ],
    'P0171' => [
        'title' => 'System Too Lean (Bank 1)',
        'category' => 'Powertrain',
        'severity' => 'Medium',
        'description' => 'Too much air or too little fuel is entering the engine cylinder for proper combustion.',
        'causes' => ['Dirty or failing Mass Air Flow (MAF) sensor', 'Vacuum leaks in intake manifold', 'Weak fuel pump or clogged fuel filter', 'Faulty O2 sensor'],
        'symptoms' => ['Engine hesitation upon acceleration', 'Rough idle', 'Lack of power']
    ],
    'P0442' => [
        'title' => 'Evaporative Emission System Leak Detected (Small Leak)',
        'category' => 'Powertrain',
        'severity' => 'Low',
        'description' => 'The EVAP system has detected a small leak in fuel vapor containment.',
        'causes' => ['Loose, damaged, or missing gas cap', 'Deteriorated EVAP hose lines', 'Faulty purge or vent solenoid valve'],
        'symptoms' => ['Check Engine Light illuminated (usually no noticeable driving symptoms)']
    ],
    'P0500' => [
        'title' => 'Vehicle Speed Sensor "A" Malfunction',
        'category' => 'Powertrain',
        'severity' => 'Medium',
        'description' => 'The ECM is receiving erratic or missing speed readings from the Vehicle Speed Sensor.',
        'causes' => ['Failing speed sensor', 'Damaged sensor wiring harness', 'Faulty ABS module or ECM'],
        'symptoms' => ['Inoperative or erratic speedometer', 'Abnormal transmission shift patterns', 'ABS / Traction control lights on']
    ],
    'B0001' => [
        'title' => 'Driver Frontal Stage 1 Control Circuit',
        'category' => 'Body (Supplemental Restraint System)',
        'severity' => 'High',
        'description' => 'A open circuit or high resistance in the driver steering wheel airbag circuit.',
        'causes' => ['Failing steering wheel clock spring', 'Damaged airbag wiring', 'Disconnected airbag harness'],
        'symptoms' => ['Airbag / SRS warning light illuminated']
    ],
    'C0035' => [
        'title' => 'Left Front Wheel Speed Circuit Malfunction',
        'category' => 'Chassis (ABS / Traction)',
        'severity' => 'Medium',
        'description' => 'The Anti-Lock Brake System (ABS) module detects a fault in the front left wheel speed signal.',
        'causes' => ['Faulty wheel speed sensor', 'Damaged tone ring / wheel bearing', 'Corroded wiring connector'],
        'symptoms' => ['ABS Light on', 'Traction control system disabled']
    ],
    'U0100' => [
        'title' => 'Lost Communication With ECM / PCM "A"',
        'category' => 'Network / CAN Bus',
        'severity' => 'High',
        'description' => 'The vehicle modules have lost communication with the main engine control module across the CAN bus.',
        'causes' => ['Blown ECM fuse', 'Dead battery or loose ground strap', 'Damaged CAN bus wiring', 'Failed ECM'],
        'symptoms' => ['Car will not start (no crank)', 'Multiple warning lights', 'Gauges non-responsive']
    ]
];

// Handle search input
$searchCode = isset($_GET['code']) ? strtoupper(trim($_GET['code'])) : '';
$result = null;

if (!empty($searchCode)) {
    if (isset($obdDatabase[$searchCode])) {
        $result = $obdDatabase[$searchCode];
        $result['code'] = $searchCode;
    } else {
        // Fallback for codes not in hardcoded array (descriptive breakdown by standard OBD-II prefix)
        $prefix = substr($searchCode, 0, 1);
        $categoryMap = [
            'P' => 'Powertrain (Engine, Transmission, Fuel System)',
            'B' => 'Body (Interior, Climate Control, Airbags, Electrical)',
            'C' => 'Chassis (Brakes, Steering, Suspension, ABS)',
            'U' => 'Network (CAN Bus, Communications, Module Interconnection)'
        ];

        $category = $categoryMap[$prefix] ?? 'Standard OBD-II Code';

        $result = [
            'code' => $searchCode,
            'title' => 'Generic Fault Code Record',
            'category' => $category,
            'severity' => 'Variable',
            'description' => "Code $searchCode belongs to the $category system. Consult a vehicle repair manual or scan tool for model-specific diagnostic procedures.",
            'causes' => ['Wiring or connector fault', 'Failing component/sensor in circuit', 'Module communication interruption'],
            'symptoms' => ['Check Engine / Malfunction Indicator Light (MIL) active']
        ];
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>OBD-II Fault Code Lookup - AutoVerify</title>
    <link rel="stylesheet" href="CSS/style.css">
    <link rel="stylesheet" href="obd_lookup.php"
</head>
<body>

    <header class="header">
        <a href="index.php" class="logo">Auto<span>Verify</span></a>
        <nav>
            <a href="index.php" class="nav-link">Home</a>
            <a href="obd_lookup.php" class="nav-link active">OBD-II Lookup</a>
        </nav>
    </header>

    <main class="obd-container">

        <div style="text-align: center; margin-bottom: 30px;">
            <h1 class="hero-title">OBD-II Trouble Code Search</h1>
            <p class="hero-subtitle">Look up generic powertrain, body, chassis, and network diagnostic codes.</p>
        </div>

        <!-- Code Search Form -->
        <div class="search-card">
            <form action="obd_lookup.php" method="GET" class="search-form">
                <input 
                    type="text" 
                    name="code" 
                    class="vin-input" 
                    placeholder="ENTER DTC CODE (e.g. P0300, P0420)" 
                    maxlength="5" 
                    value="<?php echo htmlspecialchars($searchCode); ?>"
                    required 
                    pattern="[PBCUpbcu][0-9]{4}"
                    title="Enter a 5-character OBD code starting with P, B, C, or U followed by 4 digits (e.g., P0300)"
                    autocomplete="off"
                >
                <button type="submit" class="btn-submit">Search Code</button>
            </form>

            <div class="preset-chips">
                <span style="color: var(--text-muted); font-size: 0.85rem; align-self: center;">Popular:</span>
                <?php foreach (array_keys($obdDatabase) as $code): ?>
                    <a href="obd_lookup.php?code=<?php echo urlencode($code); ?>" class="chip-link"><?php echo $code; ?></a>
                <?php endforeach; ?>
            </div>
        </div>

        <!-- Code Results Display -->
        <?php if ($result): ?>
            <div class="detail-card">
                <div class="code-header">
                    <div>
                        <span class="code-pill"><?php echo htmlspecialchars($result['code']); ?></span>
                        <span class="badge-severity severity-<?php echo htmlspecialchars($result['severity']); ?>" style="margin-left: 10px;">
                            Severity: <?php echo htmlspecialchars($result['severity']); ?>
                        </span>
                    </div>
                    <span style="color: var(--text-muted); font-size: 0.9rem;">Category: <?php echo htmlspecialchars($result['category']); ?></span>
                </div>

                <h2 class="code-title"><?php echo htmlspecialchars($result['title']); ?></h2>
                <p style="color: var(--text-muted); margin-top: 8px; border-bottom: 1px solid var(--border); padding-bottom: 16px;">
                    <?php echo htmlspecialchars($result['description']); ?>
                </p>

                <div style="display: grid; grid-template-columns: repeat(auto-fit, minmax(280px, 1fr)); gap: 24px;">
                    <div>
                        <h3 class="section-heading">⚠️ Common Causes</h3>
                        <ul class="list-styled">
                            <?php foreach ($result['causes'] as $cause): ?>
                                <li><?php echo htmlspecialchars($cause); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>

                    <div>
                        <h3 class="section-heading">🔔 Driving Symptoms</h3>
                        <ul class="list-styled">
                            <?php foreach ($result['symptoms'] as $symptom): ?>
                                <li><?php echo htmlspecialchars($symptom); ?></li>
                            <?php endforeach; ?>
                        </ul>
                    </div>
                </div>
            </div>
        <?php endif; ?>

    </main>


</body>
</html>