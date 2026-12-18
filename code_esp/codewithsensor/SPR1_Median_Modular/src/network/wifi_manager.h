#pragma once

#include <Arduino.h>

void setupWiFiFromPreferences();
void handleWifiConfiguration(String input);
void maintainWiFiConnection();

String getCurrentTimestamp();
String getCurrentDate();
String getCurrentTime();
bool isTimeToSendSensorData();
