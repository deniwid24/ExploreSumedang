<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Casts\Attribute;

trait HasPublicMapsUrl
{
    /** @return Attribute<string|null, never> */
    protected function mapsUrl(): Attribute
    {
        return Attribute::make(get: function (): ?string {
            $latitude = $this->getRawOriginal('latitude');
            $longitude = $this->getRawOriginal('longitude');

            if (! is_numeric($latitude) || ! is_numeric($longitude)
                || abs((float) $latitude) > 90 || abs((float) $longitude) > 180) {
                return null;
            }

            return 'https://www.google.com/maps/search/?api=1&query='.rawurlencode($this->latitude.','.$this->longitude);
        });
    }
}
