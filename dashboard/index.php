<?php
require_once __DIR__ . "/../api/db.php";

// Latest sensor data
$sql = "SELECT * FROM sensor_data
        ORDER BY id DESC
        LIMIT 1";

$result = $conn->query($sql);
$row = $result->fetch_assoc();
$hasData = $row !== null;

if (!$hasData) {
    $row = [
        'temperature' => 0,
        'humidity' => 0,
        'gas' => 0,
        'light' => 0,
        'status' => 'No Data',
        'created_at' => '-'
    ];
}

// Total records
$total = $conn->query("SELECT COUNT(*) total FROM sensor_data")
              ->fetch_assoc()['total'];

// Average temperature
$avgTemp = $conn->query("SELECT AVG(temperature) avgTemp FROM sensor_data")
                ->fetch_assoc()['avgTemp'];

// Average humidity
$avgHum = $conn->query("SELECT AVG(humidity) avgHum FROM sensor_data")
               ->fetch_assoc()['avgHum'];

// Maximum gas
$maxGas = $conn->query("SELECT MAX(gas) maxGas FROM sensor_data")
               ->fetch_assoc()['maxGas'];

// Build energy-saving recommendations from the latest reading and thresholds.
$settingsResult = $conn->query("SELECT threshold_temp, threshold_gas, threshold_light
                                FROM device_settings
                                WHERE device_id = 'ESP32-001'
                                LIMIT 1");
$deviceSettings = $settingsResult->fetch_assoc() ?: [
    'threshold_temp' => 35,
    'threshold_gas' => 700,
    'threshold_light' => 2800
];

$recommendations = [];

if (!$hasData) {
    $recommendations[] = [
        'icon' => 'i',
        'title' => 'Waiting for sensor data',
        'message' => 'Connect the ESP32 to receive personalised energy-saving recommendations.'
    ];
} else {
    $temperature = (float) $row['temperature'];
    $humidity = (float) $row['humidity'];
    $gas = (int) $row['gas'];
    $light = (int) $row['light'];
    $temperatureLimit = (float) $deviceSettings['threshold_temp'];
    $gasLimit = (int) $deviceSettings['threshold_gas'];
    $lightLimit = (int) $deviceSettings['threshold_light'];

    if ($light < $lightLimit) {
        $recommendations[] = [
            'icon' => 'L',
            'title' => 'Use available daylight',
            'message' => 'The room is bright enough. Switch off unnecessary lamps and use natural light.'
        ];
    } else {
        $recommendations[] = [
            'icon' => 'L',
            'title' => 'Turn on the light',
            'message' => 'The LDR detects that the room is dark. Turn on an efficient LED light in the occupied area.'
        ];
    }

    if ($temperature >= $temperatureLimit) {
        $recommendations[] = [
            'icon' => 'T',
            'title' => 'Reduce cooling demand',
            'message' => 'Improve airflow and close curtains before lowering the air-conditioner temperature.'
        ];
    } elseif ($temperature >= 24) {
        $recommendations[] = [
            'icon' => 'T',
            'title' => 'Keep cooling efficient',
            'message' => 'Maintain the air-conditioner around 24–26°C and use a fan to circulate cool air.'
        ];
    } else {
        $recommendations[] = [
            'icon' => 'T',
            'title' => 'Cooling may be reduced',
            'message' => 'The room is already cool. Increase the set temperature or switch off cooling temporarily.'
        ];
    }

    if ($humidity >= 45 && $humidity <= 65) {
        $recommendations[] = [
            'icon' => 'H',
            'title' => 'Humidity is efficient',
            'message' => 'Humidity is comfortable, so extra humidifying or dehumidifying is not required.'
        ];
    } else {
        $recommendations[] = [
            'icon' => 'H',
            'title' => 'Ventilate strategically',
            'message' => 'Use short, timed ventilation before running additional humidity-control appliances.'
        ];
    }

    if ($gas >= $gasLimit) {
        $recommendations[] = [
            'icon' => 'G',
            'title' => 'Improve air circulation',
            'message' => "Current MQ-135 reading is {$gas}, above the threshold of {$gasLimit}. Open doors and windows, switch on ventilation, and leave the room if the air feels unsafe."
        ];
    } else {
        $recommendations[] = [
            'icon' => 'G',
            'title' => 'Air quality is under control',
            'message' => "Current MQ-135 reading is {$gas}, below the threshold of {$gasLimit}. Maintain normal ventilation and continue monitoring the room."
        ];
    }
}
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>Smart Indoor Dashboard</title>

<link rel="stylesheet" href="style.css">

<meta http-equiv="refresh" content="5">

</head>

<body>

<div class="container">

<header class="page-header dashboard-header">
  <div>
    <span class="eyebrow">ESP32-001 &middot; Environment Monitor</span>
    <h1>Smart Indoor Dashboard</h1>
    <p>Live indoor conditions and system performance at a glance.</p>
  </div>
  <span class="live-badge"><i></i> Live</span>
</header>

<div class="grid">

<div class="card temperature-card">

<h3><span class="sensor-icon">T</span> Temperature</h3>

<h2>

<?php echo number_format((float) $row['temperature'], 1); ?>

&deg;C

</h2>

</div>

<div class="card humidity-card">

<h3><span class="sensor-icon">H</span> Humidity</h3>

<h2>

<?php echo number_format((float) $row['humidity'], 1); ?>

%

</h2>

</div>

<div class="card gas-card">

<h3><span class="sensor-icon">G</span> Gas Level</h3>

<h2>

<?php echo (int) $row['gas']; ?>

</h2>

</div>

<div class="card light-card">

<h3><span class="sensor-icon">L</span> Light Level</h3>

<h2>

<?php echo (int) $row['light']; ?>

</h2>

</div>

</div>

<section class="recommendations">
  <div class="recommendation-heading">
    <div>
      <span class="eyebrow">Smart insights</span>
      <h2>Recommendations for Energy Saving</h2>
    </div>
    <span class="eco-badge">Energy smart</span>
  </div>

  <div class="recommendation-grid">
    <?php foreach ($recommendations as $recommendation): ?>
      <article class="recommendation-item">
        <span class="recommendation-icon">
          <?php echo htmlspecialchars($recommendation['icon'], ENT_QUOTES, 'UTF-8'); ?>
        </span>
        <div>
          <h3><?php echo htmlspecialchars($recommendation['title'], ENT_QUOTES, 'UTF-8'); ?></h3>
          <p><?php echo htmlspecialchars($recommendation['message'], ENT_QUOTES, 'UTF-8'); ?></p>
        </div>
      </article>
    <?php endforeach; ?>
  </div>
</section>

<div class="status">

<span class="status-label">System status</span>

<?php

$status = $row['status'];

if (!$hasData)
{

echo "<span class='no-data'>No Data</span>";

}
elseif($status=="Normal")
{

echo "<span class='normal'>$status</span>";

}
elseif($status=="Warning")
{

echo "<span class='warning'>$status</span>";

}
else
{

echo "<span class='critical'>$status</span>";

}

?>

</div>

<div class="summary">

<h2>System Analysis</h2>

<table>

<tr>

<td>Total Records</td>

<td><?php echo $total; ?></td>

</tr>

<tr>

<td>Average Temperature</td>

<td><?php echo number_format((float) ($avgTemp ?? 0), 1); ?> &deg;C</td>

</tr>

<tr>

<td>Average Humidity</td>

<td><?php echo number_format((float) ($avgHum ?? 0), 1); ?> %</td>

</tr>

<tr>

<td>Highest Gas Reading</td>

<td><?php echo (int) ($maxGas ?? 0); ?></td>

</tr>

<tr>

<td>Last Update</td>

<td><?php echo htmlspecialchars((string) $row['created_at'], ENT_QUOTES, 'UTF-8'); ?></td>

</tr>

</table>

</div>

<div class="menu">

<a href="settings.php">

<button>

Settings

</button>

</a>

<a href="history.php">

<button>

History

</button>

</a>

<a href="chart.php">

<button>

Chart

</button>

</a>

<a href="control.php">

<button>

Control

</button>

</a>

</div>

</div>

</body>

</html>
