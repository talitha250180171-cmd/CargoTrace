<?php

namespace App\Enums;

enum ExceptionStatus: string
{
    case OPEN = 'OPEN';
    case INVESTIGATING = 'INVESTIGATING';
    case RESOLVED = 'RESOLVED';

    /**
     * Allowed exception lifecycle transitions: OPEN -> INVESTIGATING -> RESOLVED.
     *
     * @return list<self>
     */
    public function allowedTransitions(): array
    {
        return match ($this) {
            self::OPEN => [self::INVESTIGATING, self::RESOLVED],
            self::INVESTIGATING => [self::RESOLVED],
            self::RESOLVED => [],
        };
    }

    public function canTransitionTo(self $target): bool
    {
        return in_array($target, $this->allowedTransitions(), true);
    }
}
