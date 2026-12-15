<?php

namespace App\Enums;

enum LessonStatus: string
{
    case Locked = 'locked';
    case Unlocked = 'unlocked';
    case Completed = 'completed';
}
