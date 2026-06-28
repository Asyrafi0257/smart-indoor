<?php
require_once __DIR__ . "/../api/db.php";

$sql = "SELECT * FROM sensor_data ORDER BY id DESC";
$result = $conn->query($sql);
?>

<!DOCTYPE html>
<html>

<head>

<meta charset="UTF-8">

<title>Sensor History</title>

<link rel="stylesheet" href="style.css">

</head>

<body>

<div class="container">

<header class="page-header">
  <div>
    <span class="eyebrow">Recorded readings</span>
    <h1>Sensor History</h1>
    <p>Scroll inside the table to browse all sensor records.</p>
  </div>
</header>

<div class="history-table">

<table>

<tr>

<th>ID</th>

<th>Device</th>

<th>Temperature (&deg;C)</th>

<th>Humidity (%)</th>

<th>Gas</th>

<th>Light</th>

<th>Status</th>

<th>Date & Time</th>

</tr>

<?php

if ($result->num_rows === 0) {
    echo '<tr><td colspan="8" class="empty-state">No sensor data available.</td></tr>';
}

while($row = $result->fetch_assoc())
{

?>

<tr>

<td><?php echo $row["id"]; ?></td>

<td><?php echo htmlspecialchars($row["device_id"], ENT_QUOTES, 'UTF-8'); ?></td>

<td><?php echo $row["temperature"]; ?></td>

<td><?php echo $row["humidity"]; ?></td>

<td><?php echo $row["gas"]; ?></td>

<td><?php echo $row["light"]; ?></td>

<td>

<?php

if($row["status"]=="Normal")
{

echo "<span class='normal'>Normal</span>";

}
elseif($row["status"]=="Warning")
{

echo "<span class='warning'>Warning</span>";

}
else
{

echo "<span class='critical'>Critical</span>";

}

?>

</td>

<td><?php echo htmlspecialchars($row["created_at"], ENT_QUOTES, 'UTF-8'); ?></td>

</tr>

<?php

}

?>

</table>

</div>

<br>

<div class="menu">

<a href="index.php">

<button>Dashboard</button>

</a>

<a href="settings.php">

<button>Settings</button>

</a>

<a href="chart.php">

<button>Chart</button>

</a>

<a href="control.php">

<button>Control</button>

</a>

</div>

</div>

</body>

</html>
