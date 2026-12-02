<?php

namespace App\Enums;

enum MenuAction: string
{
    case Read = 'read';
    case Write = 'write';
    case Modify = 'modify';
    case Delete = 'delete';
    case Approve = 'approve';

    /**
     * All possible action values as a flat array of strings.
     *
     * @return string[]
     */
    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}
