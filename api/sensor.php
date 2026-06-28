<?php
// ============================================
// Receive Sensor Data from ESP32
// ============================================

header("Content-Type: application/json; charset=utf-8");

require_once "db.php";

// Only allow POST request
if ($_SERVER["REQUEST_METHOD"] != "POST") {
    http_response_code(405);
    header("Allow: POST");
    echo json_encode([
        "success" => false,
        "message" => "POST request only"
    ]);
    exit;
}

// Read JSON data
$data = json_decode(file_get_contents("php://input"), true);

if (!is_array($data) || json_last_error() !== JSON_ERROR_NONE) {
    http_response_code(400);
    echo json_encode([
        "success" => false,
        "message" => "Invalid JSON"
    ]);
    exit;
}

// Read data
$device_id = trim((string) ($data["device_id"] ?? ""));
$temp = filter_var($data["temperature"] ?? null, FILTER_VALIDATE_FLOAT);
$humidity = filter_var($data["humidity"] ?? null, FILTER_VALIDATE_FLOAT);
$gas = filter_var($data["gas"] ?? null, FILTER_VALIDATE_INT);
$light = filter_var($data["light"] ?? null, FILTER_VALIDATE_INT);
$status = (string) ($data["status"] ?? "Normal");

if (
    $device_id === "" || strlen($device_id) > 50 ||
    $temp === false || $temp < -40 || $temp > 125 ||
    $humidity === false || $humidity < 0 || $humidity > 100 ||
    $gas === false || $gas < 0 ||
    $light === false || $light < 0 ||
    !in_array($status, ["Normal", "Warning", "Critical"], true)
) {
    http_response_code(422);
    echo json_encode([
        "success" => false,
        "message" => "Invalid sensor data"
    ]);
    exit;
}

// Insert sensor data
$sql = "INSERT INTO sensor_data
(device_id,temperature,humidity,gas,light,status)
VALUES (?,?,?,?,?,?)";

$stmt = $conn->prepare($sql);

$stmt->bind_param(
    "sddiis",
    $device_id,
    $temp,
    $humidity,
    $gas,
    $light,
    $status
);

if($stmt->execute()){

    // Update WiFi Status
    $update = $conn->prepare("
        UPDATE device_settings
        SET wifi_status='connected'
        WHERE device_id=?
    ");

    $update->bind_param("s",$device_id);
    $update->execute();

    http_response_code(201);
    echo json_encode([
        "success"=>true,
        "message"=>"Sensor data saved"
    ]);

}else{

    http_response_code(500);
    echo json_encode([
        "success"=>false,
        "message"=>"Unable to save sensor data"
    ]);

}

$stmt->close();
$conn->close();
