<?php

namespace App\Enums;

enum InquiryStatus: string
{
    case New = 'new';
    case Opened = 'opened';
    case InProgress = 'in_progress';
    case Replied = 'replied';
    case Closed = 'closed';

    public function label(): string
    {
        return match ($this) {
            self::New => 'New',
            self::Opened => 'Opened',
            self::InProgress => 'In progress',
            self::Replied => 'Replied',
            self::Closed => 'Closed',
        };
    }

    public function badge(): string
    {
        return match ($this) {
            self::New => 'amber',
            self::Opened => 'sky',
            self::InProgress => 'violet',
            self::Replied => 'emerald',
            self::Closed => 'slate',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => $s->label()])->all();
    }
}
