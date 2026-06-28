<?php
require_once "db.php";

function redirectWithError(string $message): void
{
    header("Location: ../dashboard/settings.php?error=" . urlencode($message));
    exit;
}

// Hanya benarkan POST
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    header("Allow: POST");
    header("Content-Type: application/json; charset=utf-8");
    echo json_encode([
        "success" => false,
        "message" => "POST request only"
    ]);
    exit;
}

// Ambil data daripada form/dashboard
$device_id = trim((string) ($_POST["device_id"] ?? "ESP32-001"));
$threshold_temp = filter_input(INPUT_POST, "threshold_temp", FILTER_VALIDATE_FLOAT);
$threshold_gas = filter_input(INPUT_POST, "threshold_gas", FILTER_VALIDATE_INT);
$threshold_light = filter_input(INPUT_POST, "threshold_light", FILTER_VALIDATE_INT);
$upload_interval = filter_input(INPUT_POST, "upload_interval", FILTER_VALIDATE_INT);
$actuator_status = (string) ($_POST["actuator_status"] ?? "");

if ($device_id === "" || strlen($device_id) > 50) {
    redirectWithError("Invalid device ID.");
}

if ($threshold_temp === false || $threshold_temp < -40 || $threshold_temp > 125) {
    redirectWithError("Temperature threshold must be between -40 and 125.");
}

if ($threshold_gas === false || $threshold_gas < 0 || $threshold_gas > 4095) {
    redirectWithError("Gas threshold must be between 0 and 4095.");
}

if ($threshold_light === false || $threshold_light < 0 || $threshold_light > 4095) {
    redirectWithError("Light threshold must be between 0 and 4095.");
}

if ($upload_interval === false || $upload_interval < 1 || $upload_interval > 3600) {
    redirectWithError("Upload interval must be between 1 and 3600 seconds.");
}

if (!in_array($actuator_status, ["ON", "OFF"], true)) {
    redirectWithError("Invalid buzzer status.");
}

// Update database
$sql = "INSERT INTO device_settings
        (device_id, threshold_temp, threshold_gas, threshold_light, upload_interval, actuator_status)
        VALUES (?, ?, ?, ?, ?, ?)
        ON DUPLICATE KEY UPDATE
            threshold_temp=VALUES(threshold_temp),
            threshold_gas=VALUES(threshold_gas),
            threshold_light=VALUES(threshold_light),
            upload_interval=VALUES(upload_interval),
            actuator_status=VALUES(actuator_status)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sdiiis",
    $device_id,
    $threshold_temp,
    $threshold_gas,
    $threshold_light,
    $upload_interval,
    $actuator_status
);

$stmt->execute();

$stmt->close();
$conn->close();

header("Location: ../dashboard/settings.php?updated=1");
exit;
