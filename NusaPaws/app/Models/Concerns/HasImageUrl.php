<?php

namespace App\Models\Concerns;

use Illuminate\Support\Str;

trait HasImageUrl
{
    /**
     * Resolve the public URL for an asset stored in public/images or storage/app/public.
     */
    public function imageUrl(): ?string
    {
        if (empty($this->image_path)) {
            return null;
        }

        if (Str::startsWith($this->image_path, ['http://', 'https://'])) {
            return $this->image_path;
        }

        if (Str::startsWith($this->image_path, 'images/')) {
            return asset($this->image_path);
        }

        return asset('storage/'.$this->image_path);
    }
}
