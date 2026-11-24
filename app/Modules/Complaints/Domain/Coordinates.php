<?php

namespace App\Modules\Complaints\Domain;

use InvalidArgumentException;

final readonly class Coordinates
{
    public function __construct(public float $latitude, public float $longitude)
    {
        if (! is_finite($latitude) || ! is_finite($longitude)
            || abs($latitude) > 90 || abs($longitude) > 180) {
            throw new InvalidArgumentException('Koordinat berada di luar batas geografis.');
        }
    }

    public function label(): string
    {
        return sprintf('%.6F, %.6F', $this->latitude, $this->longitude);
    }
}
