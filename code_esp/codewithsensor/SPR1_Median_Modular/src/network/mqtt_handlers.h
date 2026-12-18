#pragma once

#include <Arduino.h>
#include <ArduinoJson.h>

void handleClaimCommand(String message);
void handleTargetCommand(String message);
void handleDeviceCommand(String message);
void handlePair(String requestId, DynamicJsonDocument& doc);
void handleUnpair(String requestId, DynamicJsonDocument& doc);
