<?php
header("Content-Type: application/json; charset=utf-8");

require_once "db.php";

if ($_SERVER["REQUEST_METHOD"] !== "GET") {
    http_response_code(405);
    header("Allow: GET");
    echo json_encode(["success" => false, "message" => "GET request only"]);
    exit;
}

$device_id = trim((string) ($_GET["device_id"] ?? "ESP32-001"));

if ($device_id === "" || strlen($device_id) > 50) {
    http_response_code(422);
    echo json_encode(["success" => false, "message" => "Invalid device ID"]);
    exit;
}

$sql = "SELECT * FROM device_settings WHERE device_id = ?";
$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $device_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $settings = $result->fetch_assoc();

    echo json_encode([
        "success" => true,
        "device_id" => $settings["device_id"],
        "wifi_status" => $settings["wifi_status"],
        "threshold_temp" => (float)$settings["threshold_temp"],
        "threshold_gas" => (int)$settings["threshold_gas"],
        "threshold_light" => (int)$settings["threshold_light"],
        "upload_interval" => (int)$settings["upload_interval"],
        "actuator_status" => $settings["actuator_status"]
    ]);
} else {
    http_response_code(404);
    echo json_encode([
        "success" => false,
        "message" => "Device settings not found"
    ]);
}

$stmt->close();
$conn->close();
