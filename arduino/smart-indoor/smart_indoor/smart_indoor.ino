#include <WiFi.h>
#include <WiFiManager.h>
#include <HTTPClient.h>
#include <ArduinoJson.h>
#include <Wire.h>
#include <Adafruit_GFX.h>
#include <Adafruit_SSD1306.h>
#include <DHT.h>

#define DHT_PIN 4
#define DHT_TYPE DHT11
#define MQ135_PIN 34
#define LDR_PIN 35
#define BUTTON_PIN 25
#define BUZZER_PIN 18

#define SCREEN_WIDTH 128
#define SCREEN_HEIGHT 64
#define OLED_RESET -1

Adafruit_SSD1306 display(SCREEN_WIDTH, SCREEN_HEIGHT, &Wire, OLED_RESET);
DHT dht(DHT_PIN, DHT_TYPE);

// TUKAR IP NI ikut IP laptop baru dari hotspot
String API_BASE = "http://172.20.10.2/smart-indoor/api";
String DEVICE_ID = "ESP32-001";

float temperature = 0;
float humidity = 0;
int gasValue = 0;
int lightValue = 0;
String statusText = "Normal";

float thresholdTemp = 35.0;
int thresholdGas = 700;
// LDR module used here outputs a higher analog value when the room is dark.
int thresholdLight = 2800;
int uploadInterval = 10;
String actuatorStatus = "ON";

unsigned long lastUpload = 0;
unsigned long lastSettingsFetch = 0;
unsigned long lastCommandFetch = 0;
unsigned long lastSensorRead = 0;
unsigned long lastOledRefresh = 0;

const uint8_t TOTAL_DISPLAY_PAGES = 4;
uint8_t displayMode = 0;
const unsigned long debounceDelay = 50;

void setup() {
  Serial.begin(115200);

  pinMode(BUTTON_PIN, INPUT_PULLUP);
  pinMode(BUZZER_PIN, OUTPUT);
  digitalWrite(BUZZER_PIN, LOW);

  dht.begin();
  Wire.begin(21, 22);

  display.begin(SSD1306_SWITCHCAPVCC, 0x3C);
  displayWelcome();

  WiFiManager wm;

  // GUNA SEKALI SAHAJA UNTUK CLEAR WIFI LAMA
  //wm.resetSettings();

  bool connected = wm.autoConnect("ESP32-Smart-Indoor");

  if (!connected) {
    Serial.println("WiFi failed");
    displayMessage("WiFi Failed");
  } else {
    Serial.println("WiFi Connected");
    Serial.println(WiFi.localIP());
    displayMessage("WiFi Connected");
  }

  fetchSettings();
}

void loop() {
  handleButton();

  unsigned long now = millis();

  // Timer tanpa delay supaya button sentiasa responsif.
  if (now - lastSensorRead >= 1000) {
    readSensors();
    checkStatus();
    controlBuzzer();
    lastSensorRead = now;
  }

  if (now - lastOledRefresh >= 200) {
    updateOLED();
    lastOledRefresh = now;
  }

  if (now - lastSettingsFetch >= 10000) {
    fetchSettings();
    lastSettingsFetch = now;
  }

  if (now - lastCommandFetch >= 5000) {
    fetchCommand();
    lastCommandFetch = now;
  }

  if (now - lastUpload >= (unsigned long)uploadInterval * 1000UL) {
    uploadSensorData();
    lastUpload = now;
  }

}

void readSensors() {
  temperature = dht.readTemperature();
  humidity = dht.readHumidity();
  gasValue = analogRead(MQ135_PIN);
  lightValue = analogRead(LDR_PIN);

  if (isnan(temperature) || isnan(humidity)) {
    temperature = 0;
    humidity = 0;
  }

  Serial.println("========== SENSOR ==========");
  Serial.print("Temp: "); Serial.println(temperature);
  Serial.print("Humidity: "); Serial.println(humidity);
  Serial.print("Gas: "); Serial.println(gasValue);
  Serial.print("Light: "); Serial.println(lightValue);
  Serial.print("Status: "); Serial.println(statusText);
}

void checkStatus() {
  if (temperature >= thresholdTemp || gasValue >= thresholdGas) {
    statusText = "Critical";
  } else if (lightValue >= thresholdLight) {
    statusText = "Warning";
  } else {
    statusText = "Normal";
  }
}

void controlBuzzer() {
  if (actuatorStatus == "OFF") {
    digitalWrite(BUZZER_PIN, LOW);
    return;
  }

  digitalWrite(BUZZER_PIN, statusText == "Critical" ? HIGH : LOW);
}

void handleButton() {
  static int lastReading = HIGH;
  static int stableState = HIGH;
  static unsigned long lastDebounceTime = 0;

  int reading = digitalRead(BUTTON_PIN);

  if (reading != lastReading) {
    lastDebounceTime = millis();
  }

  if ((millis() - lastDebounceTime) > debounceDelay) {
    if (reading != stableState) {
      stableState = reading;

      if (stableState == LOW) {
        displayMode = (displayMode + 1) % TOTAL_DISPLAY_PAGES;

        Serial.print("Button pressed. OLED page: ");
        Serial.println(displayMode);

        // Paparkan page baharu serta-merta.
        updateOLED();
        lastOledRefresh = millis();
      }
    }
  }

  lastReading = reading;
}

void updateOLED() {
  display.clearDisplay();
  display.setTextColor(SSD1306_WHITE);
  display.setTextSize(1);

  if (displayMode == 0) {
    display.setCursor(0, 0);
    display.println("1/4  OVERVIEW");
    display.setCursor(0, 15);
    display.print("Temp: "); display.print(temperature); display.println(" C");
    display.setCursor(0, 28);
    display.print("Hum : "); display.print(humidity); display.println(" %");
    display.setCursor(0, 42);
    display.print("Status: "); display.println(statusText);
  }

  else if (displayMode == 1) {
    display.setCursor(0, 0);
    display.println("2/4  GAS SENSOR");
    display.setCursor(0, 18);
    display.print("Gas: "); display.println(gasValue);
    display.setCursor(0, 35);
    display.print("Limit: "); display.println(thresholdGas);
    display.setCursor(0, 50);
    display.print("Status: "); display.println(statusText);
  }

  else if (displayMode == 2) {
    display.setCursor(0, 0);
    display.println("3/4  LIGHT SENSOR");
    display.setCursor(0, 18);
    display.print("Light: "); display.println(lightValue);
    display.setCursor(0, 35);
    display.print("Limit: "); display.println(thresholdLight);
    display.setCursor(0, 50);
    if (lightValue >= thresholdLight) {
      display.println("Tip: Turn light ON");
    } else {
      display.println("Tip: Light not needed");
    }
  }

  else if (displayMode == 3) {
    display.setCursor(0, 0);
    display.println("4/4  DEVICE INFO");
    display.setCursor(0, 15);
    display.print("ID: "); display.println(DEVICE_ID);
    display.setCursor(0, 30);
    display.print("WiFi: ");
    display.println(WiFi.status() == WL_CONNECTED ? "OK" : "Lost");
    display.setCursor(0, 45);
    display.print("IP: ");
    display.println(WiFi.localIP());
  }

  display.display();
}

void fetchSettings() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  String url = API_BASE + "/settings.php?device_id=" + DEVICE_ID;

  Serial.println("GET Settings:");
  Serial.println(url);

  http.begin(url);
  http.setTimeout(10000);
  http.setReuse(false);

  int httpCode = http.GET();

  if (httpCode == 200) {
    String payload = http.getString();
    Serial.println(payload);

    StaticJsonDocument<512> doc;
    DeserializationError error = deserializeJson(doc, payload);

    if (!error && doc["success"] == true) {
      thresholdTemp = doc["threshold_temp"];
      thresholdGas = doc["threshold_gas"];
      thresholdLight = doc["threshold_light"];
      uploadInterval = doc["upload_interval"];
      actuatorStatus = doc["actuator_status"].as<String>();

      Serial.println("Settings updated");
    }
  } else {
    Serial.print("Settings failed. HTTP Code: ");
    Serial.println(httpCode);
    Serial.print("Reason: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();
}

void fetchCommand() {
  if (WiFi.status() != WL_CONNECTED) return;

  HTTPClient http;
  String url = API_BASE + "/command.php?device_id=" + DEVICE_ID;

  http.begin(url);
  http.setTimeout(10000);
  http.setReuse(false);

  int httpCode = http.GET();

  if (httpCode == 200) {
    String payload = http.getString();
    Serial.println("Command:");
    Serial.println(payload);

    StaticJsonDocument<256> doc;
    DeserializationError error = deserializeJson(doc, payload);

    if (!error && doc["success"] == true) {
      String command = doc["command"].as<String>();
      String value = doc["value"].as<String>();

      if (command == "BUZZER") {
        actuatorStatus = value;
      }
    }
  } else {
    Serial.print("Command failed: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();
}

void uploadSensorData() {
  if (WiFi.status() != WL_CONNECTED) {
    Serial.println("WiFi not connected");
    return;
  }

  HTTPClient http;
  String url = API_BASE + "/sensor.php";

  http.begin(url);
  http.setTimeout(10000);
  http.setReuse(false);
  http.addHeader("Content-Type", "application/json");

  StaticJsonDocument<256> doc;
  doc["device_id"] = DEVICE_ID;
  doc["temperature"] = temperature;
  doc["humidity"] = humidity;
  doc["gas"] = gasValue;
  doc["light"] = lightValue;
  doc["status"] = statusText;

  String jsonData;
  serializeJson(doc, jsonData);

  Serial.println("POST Sensor:");
  Serial.println(url);
  Serial.println(jsonData);

  int httpCode = http.POST(jsonData);

  Serial.print("HTTP Code: ");
  Serial.println(httpCode);

  if (httpCode > 0) {
    Serial.println(http.getString());
  } else {
    Serial.print("Upload failed: ");
    Serial.println(http.errorToString(httpCode));
  }

  http.end();
}

void displayWelcome() {
  display.clearDisplay();
  display.setTextColor(SSD1306_WHITE);
  display.setTextSize(1);
  display.setCursor(0, 10);
  display.println("Smart Indoor");
  display.setCursor(0, 25);
  display.println("Environment");
  display.setCursor(0, 40);
  display.println("Monitoring System");
  display.display();
  delay(2000);
}

void displayMessage(String msg) {
  display.clearDisplay();
  display.setTextColor(SSD1306_WHITE);
  display.setTextSize(1);
  display.setCursor(0, 20);
  display.println(msg);
  display.display();
  delay(1500);
}
