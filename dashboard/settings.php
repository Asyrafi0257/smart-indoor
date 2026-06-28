<?php
require_once __DIR__ . "/../api/db.php";

$device_id = "ESP32-001";

$sql = "SELECT * FROM device_settings WHERE device_id='$device_id'";
$result = $conn->query($sql);
$settings = $result->fetch_assoc();

if (!$settings) {
    $settings = [
        'threshold_temp' => 35,
        'threshold_gas' => 700,
        'threshold_light' => 2800,
        'upload_interval' => 10,
        'actuator_status' => 'ON'
    ];
}
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Device Settings</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

<header class="page-header">
  <div>
    <span class="eyebrow">Device configuration</span>
    <h1>Device Settings</h1>
    <p>Adjust thresholds, upload frequency and alert behaviour.</p>
  </div>
</header>

<?php if (isset($_GET['updated'])): ?>
  <p class="notice success">Settings updated successfully.</p>
<?php elseif (isset($_GET['error'])): ?>
  <p class="notice error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<div class="form-box">

<form action="../api/update_settings.php" method="POST" onsubmit="return confirmSave()">

  <input type="hidden" name="device_id" value="ESP32-001">

  <label>Temperature Threshold</label>
  <input type="number" step="0.1" min="-40" max="125" name="threshold_temp" required
         value="<?php echo $settings['threshold_temp']; ?>">

  <label>Gas Threshold</label>
  <input type="number" min="0" max="4095" name="threshold_gas" required
         value="<?php echo $settings['threshold_gas']; ?>">

  <label>Light Threshold</label>
  <input type="number" min="0" max="4095" name="threshold_light" required
         value="<?php echo $settings['threshold_light']; ?>">

  <label>Upload Interval (seconds)</label>
  <input type="number" min="1" max="3600" name="upload_interval" required
         value="<?php echo $settings['upload_interval']; ?>">

  <label>Buzzer / Alert Status</label>
  <select name="actuator_status">
    <option value="ON" <?php if($settings['actuator_status']=="ON") echo "selected"; ?>>
      ON
    </option>
    <option value="OFF" <?php if($settings['actuator_status']=="OFF") echo "selected"; ?>>
      OFF
    </option>
  </select>

  <button type="submit">Save Settings</button>

</form>

</div>

<div class="menu">
  <a href="index.php"><button>Back Dashboard</button></a>
</div>

</div>

<script src="script.js"></script>

</body>
</html>
