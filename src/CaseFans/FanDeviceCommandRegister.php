<?php

namespace DeptOfScrapyardRobotics\FNK0107\CaseFans;

enum FanDeviceCommandRegister: int
{
    // Write registers
    case I2C_ADDRESS = 0x00;
    case LED_SPECIFIED = 0x01;
    case LED_ALL = 0x02;
    case LED_MODE = 0x03;
    case FAN_MODE = 0x04;
    case FAN_FREQUENCY = 0x05;
    case FAN_DUTY = 0x06;
    case FAN_THRESHOLD = 0x07;
    case POWER_ON_CHECK = 0x08;
    case FAN_TEMP_MODE_SPEED = 0x09;
    case FAN_POWER_SWITCH = 0x0A;
    case FAN_PI_FOLLOWING = 0x0B;
    case SAVE_FLASH = 0xFF;

    // Read registers
    case READ_FAN_POWER_SWITCH = 0xF0;
    case READ_FAN_TEMP_MODE_SPEED = 0xF1;
    case READ_MOTOR_SPEED = 0xF2;
    case READ_I2C_ADDRESS = 0xF3;
    case READ_LED_SPECIFIED = 0xF4;
    case READ_LED_ALL = 0xF5;
    case READ_LED_MODE = 0xF6;
    case READ_FAN_MODE = 0xF7;
    case READ_FAN_FREQUENCY = 0xF8;
    case READ_FAN_DUTY = 0xF9;
    case READ_FAN_PI_FOLLOWING = 0xFA;
    case READ_FAN_THRESHOLD = 0xFB;
    case READ_TEMP = 0xFC;
    case READ_BRAND = 0xFD;
    case READ_VERSION = 0xFE;
}
