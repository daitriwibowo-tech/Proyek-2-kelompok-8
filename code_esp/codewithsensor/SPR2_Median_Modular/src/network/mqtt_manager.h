#pragma once

#include <Arduino.h>
#include <WiFi.h>
#include <PubSubClient.h>

// ==================== MQTT CLIENT ====================
extern WiFiClient espClient;
extern PubSubClient mqttClient;

// ==================== MQTT TOPICS ====================
extern String claimPingTopic;
extern String claimCommandTopic;
extern String claimResponseTopic;

extern String deviceStatusTopic;
extern String deviceCommandTopic;
extern String deviceResponseTopic;
extern String devicePairingStatusTopic;
extern String sensorTopicPrefix;

extern String calibrationCommandTopic;
extern String calibrationResponseTopic;

extern String targetCommandTopic;
extern String targetResponseTopic;

// ==================== MQTT FUNCTIONS ====================
void setupTopics();
void updateTopicsAfterClaim();
void setupMQTT();
bool connectMQTT();
void maintainMQTTConnection();
void updateSubscriptions();
void mqttCallback(char* topic, byte* payload, unsigned int length);

// ==================== SEND FUNCTIONS ====================
void sendClaimResponse(String requestId, bool success, String errorMessage);
void sendTargetResponse(String requestId, bool success, String errorMessage);
void sendDeviceResponse(String requestId, bool success, String errorMessage);
void sendPairingStatus();
void sendClaimPingPeriodic();
void sendDeviceStatusPeriodic();
void sendSensorDataPeriodic();
