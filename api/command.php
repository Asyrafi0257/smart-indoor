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

$sql = "SELECT * FROM control_commands
        WHERE device_id = ? AND executed = 0
        ORDER BY id DESC
        LIMIT 1";

$stmt = $conn->prepare($sql);
$stmt->bind_param("s", $device_id);
$stmt->execute();

$result = $stmt->get_result();

if ($result->num_rows > 0) {
    $command = $result->fetch_assoc();

    $update = $conn->prepare("UPDATE control_commands SET executed = 1 WHERE id = ?");
    $update->bind_param("i", $command["id"]);
    $update->execute();

    echo json_encode([
        "success" => true,
        "command" => $command["command"],
        "value" => $command["value"]
    ]);
} else {
    echo json_encode([
        "success" => false,
        "command" => "NONE",
        "value" => "NONE"
    ]);
}

$stmt->close();
$conn->close();
