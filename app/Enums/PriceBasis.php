<?php

namespace App\Enums;

enum PriceBasis: string
{
    case PerPerson = 'per_person';
    case PerGroup = 'per_group';
    case PerVehicle = 'per_vehicle';

    public function label(): string
    {
        return match ($this) {
            self::PerPerson => 'a persona',
            self::PerGroup => 'per gruppo',
            self::PerVehicle => 'per veicolo',
        };
    }

    /** Admin label (English). label() stays Italian because it is shown on the website. */
    public function adminLabel(): string
    {
        return match ($this) {
            self::PerPerson => 'per person',
            self::PerGroup => 'per group',
            self::PerVehicle => 'per vehicle',
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $s) => [$s->value => ucfirst($s->adminLabel())])->all();
    }
}
