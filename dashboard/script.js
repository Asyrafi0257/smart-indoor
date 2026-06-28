// Smart Indoor Dashboard JavaScript

console.log("Smart Indoor Dashboard Loaded");

// Optional alert before saving settings
function confirmSave() {
    return confirm("Are you sure you want to save these settings?");
}

// Optional alert before sending control command
function confirmCommand() {
    return confirm("Send this command to ESP32?");
}
