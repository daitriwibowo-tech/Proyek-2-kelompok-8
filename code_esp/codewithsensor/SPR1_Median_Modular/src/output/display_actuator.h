#pragma once

#include <Arduino.h>

void initOutputs();
void updateLEDStatus();
void setRelayIndicator(float moisture, float target);
void ekstrakDigit(float nilai, byte *digits);
void tampilkanSevenSegment(float soil, float suhuGabah, float suhuRuang, float humRuang, float target);
String getMoistureStatus(float percentage);
void displayIndicator(float percentage);
