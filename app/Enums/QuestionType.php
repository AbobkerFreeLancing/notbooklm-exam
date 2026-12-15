<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case Translation = 'translation';
    case FillInBlank = 'fill_in_blank';
    case Listening = 'listening';
}
