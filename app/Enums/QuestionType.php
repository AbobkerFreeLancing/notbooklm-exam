<?php

namespace App\Enums;

enum QuestionType: string
{
    case MultipleChoice = 'multiple_choice';
    case Translation = 'translation';
    case FillBlank = 'fill_blank';
    case Listening = 'listening';
    case WordMatching = 'word_matching';
    case Dictation = 'dictation';
    case Speaking = 'speaking';
}
