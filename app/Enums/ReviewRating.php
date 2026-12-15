<?php

namespace App\Enums;

enum ReviewRating: string
{
    case Again = 'again';
    case Hard = 'hard';
    case Good = 'good';
    case Easy = 'easy';

    /**
     * Map the rating to its SM-2 quality score (0-5 scale).
     */
    public function quality(): int
    {
        return match ($this) {
            self::Again => 1,
            self::Hard => 3,
            self::Good => 4,
            self::Easy => 5,
        };
    }
}
