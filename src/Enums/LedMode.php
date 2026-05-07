<?php

namespace DeptOfScrapyardRobotics\FNK0107\Enums;

enum LedMode: int
{
    case OFF = 0;
    case STATIC = 1;
    case FOLLOWING = 2;
    case BREATHING = 3;
    case RAINBOW = 4;
}
