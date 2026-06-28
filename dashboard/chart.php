<?php
require_once __DIR__ . "/../api/db.php";

$sql = "SELECT * FROM (
          SELECT * FROM sensor_data ORDER BY id DESC LIMIT 30
        ) AS latest_readings ORDER BY id ASC";
$result = $conn->query($sql);

$labels = [];
$temp = [];
$humidity = [];
$gas = [];
$light = [];

while($row = $result->fetch_assoc()) {
    $labels[] = $row["created_at"];
    $temp[] = $row["temperature"];
    $humidity[] = $row["humidity"];
    $gas[] = $row["gas"];
    $light[] = $row["light"];
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Sensor Chart</title>
  <link rel="stylesheet" href="style.css?v=20260628-2">
  <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>

<body>

<div class="container">

<header class="page-header">
  <div>
    <span class="eyebrow">Latest 30 readings</span>
    <h1>Sensor Data Chart</h1>
    <p>Compare recent environmental changes over time.</p>
  </div>
</header>

<div class="chart-grid">
  <section class="chart-panel">
    <h2>Temperature</h2>
    <canvas id="temperatureChart"></canvas>
  </section>
  <section class="chart-panel">
    <h2>Humidity</h2>
    <canvas id="humidityChart"></canvas>
  </section>
  <section class="chart-panel">
    <h2>Gas Level</h2>
    <canvas id="gasChart"></canvas>
  </section>
  <section class="chart-panel">
    <h2>Light Level</h2>
    <canvas id="lightChart"></canvas>
  </section>
</div>

<div class="menu">
  <a href="index.php"><button>Dashboard</button></a>
  <a href="history.php"><button>History</button></a>
  <a href="settings.php"><button>Settings</button></a>
  <a href="control.php"><button>Control</button></a>
</div>

</div>

<script>
const labels = <?php echo json_encode($labels); ?>;

function createSensorChart(canvasId, label, data, unit, color, suggestedMax = null) {
  const yScale = {
    beginAtZero: true,
    title: {
      display: true,
      text: unit
    }
  };

  if (suggestedMax !== null) {
    yScale.suggestedMax = suggestedMax;
  }

  return new Chart(document.getElementById(canvasId), {
    type: 'line',
    data: {
      labels: labels,
      datasets: [{
        label: label,
        data: data,
        borderColor: color,
        backgroundColor: color + '22',
        borderWidth: 2,
        pointRadius: 2,
        tension: 0.25,
        fill: true
      }]
    },
    options: {
      responsive: true,
      maintainAspectRatio: false,
      scales: {
        x: {
          title: {
            display: true,
            text: 'Date & Time'
          }
        },
        y: yScale
      }
    }
  });
}

createSensorChart('temperatureChart', 'Temperature', <?php echo json_encode($temp); ?>, 'Temperature (\u00b0C)', '#ef4444', 50);
createSensorChart('humidityChart', 'Humidity', <?php echo json_encode($humidity); ?>, 'Humidity (%)', '#3b82f6', 100);
createSensorChart('gasChart', 'Gas', <?php echo json_encode($gas); ?>, 'Analog Value', '#f59e0b', 4095);
createSensorChart('lightChart', 'Light', <?php echo json_encode($light); ?>, 'Analog Value', '#8b5cf6', 4095);
</script>

</body>
</html>
