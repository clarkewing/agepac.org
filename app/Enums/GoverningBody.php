<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum GoverningBody: string implements HasLabel
{
    case BOARD = 'board';
    case COUNCIL = 'council';

    public function getLabel(): string
    {
        return __('mandates.governing_bodies.'.$this->value);
    }

    /**
     * The size photos are stored at, which is also the smallest crop accepted.
     * The public team page frames each governing body's photos for this shape.
     *
     * @return array{width: int, height: int} In pixels.
     */
    public function photoSize(): array
    {
        return match ($this) {
            self::BOARD => ['width' => 1600, 'height' => 1200],
            self::COUNCIL => ['width' => 400, 'height' => 400],
        };
    }
}
