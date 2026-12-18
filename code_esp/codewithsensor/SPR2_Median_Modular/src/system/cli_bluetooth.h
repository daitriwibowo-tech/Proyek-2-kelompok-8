#pragma once

#include <Arduino.h>
#include "BluetoothSerial.h"

extern BluetoothSerial SerialBT;

void initBluetooth();
void printAvailableCommands();
void showStatus();
void processSerialCommands();
void processBluetoothCommands();
