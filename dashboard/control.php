<?php
require_once __DIR__ . "/../api/db.php";

$device_id = "ESP32-001";

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $value = $_POST["buzzer_status"] ?? "";

    if (!in_array($value, ["ON", "OFF"], true)) {
        header("Location: control.php?error=" . urlencode("Invalid buzzer status."));
        exit;
    }

    $sql = "INSERT INTO control_commands
            (device_id, command, value)
            VALUES (?, 'BUZZER', ?)";

    $conn->begin_transaction();

    try {
        $stmt = $conn->prepare($sql);
        $stmt->bind_param("ss", $device_id, $value);
        $stmt->execute();

    $update = $conn->prepare("
        UPDATE device_settings
        SET actuator_status = ?
        WHERE device_id = ?
    ");

        $update->bind_param("ss", $value, $device_id);
        $update->execute();

        $conn->commit();
    } catch (Throwable $exception) {
        $conn->rollback();
        header("Location: control.php?error=" . urlencode("Unable to send command."));
        exit;
    }

    header("Location: control.php?sent=1");
    exit;
}

$result = $conn->query("SELECT * FROM device_settings WHERE device_id='$device_id'");
$settings = $result->fetch_assoc();
$actuatorStatus = $settings['actuator_status'] ?? 'OFF';
?>

<!DOCTYPE html>
<html>
<head>
  <meta charset="UTF-8">
  <title>Device Control</title>
  <link rel="stylesheet" href="style.css">
</head>

<body>

<div class="container">

<header class="page-header">
  <div>
    <span class="eyebrow">Remote actuator</span>
    <h1>Device Control</h1>
    <p>Manage the ESP32 buzzer from the dashboard.</p>
  </div>
</header>

<?php if (isset($_GET['sent'])): ?>
  <p class="notice success">Command sent successfully.</p>
<?php elseif (isset($_GET['error'])): ?>
  <p class="notice error"><?php echo htmlspecialchars($_GET['error'], ENT_QUOTES, 'UTF-8'); ?></p>
<?php endif; ?>

<div class="form-box">

<h2>Buzzer Control</h2>

<p>Current Buzzer Status:
  <strong><?php echo htmlspecialchars($actuatorStatus, ENT_QUOTES, 'UTF-8'); ?></strong>
</p>

<form method="POST" onsubmit="return confirmCommand()">

  <label>Set Buzzer Status</label>

  <select name="buzzer_status">
    <option value="ON" <?php echo $actuatorStatus === 'ON' ? 'selected' : ''; ?>>ON</option>
    <option value="OFF" <?php echo $actuatorStatus === 'OFF' ? 'selected' : ''; ?>>OFF</option>
  </select>

  <button type="submit">Send Command</button>

</form>

</div>

<div class="menu">
  <a href="index.php"><button>Dashboard</button></a>
  <a href="settings.php"><button>Settings</button></a>
  <a href="history.php"><button>History</button></a>
  <a href="chart.php"><button>Chart</button></a>
</div>

</div>

<script src="script.js"></script>

</body>
</html>
