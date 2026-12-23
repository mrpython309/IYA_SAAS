<?php

namespace App\Models\Concerns;

trait HasActiveStatus
{
    public const ACTIVE = 'active';

    public const INACTIVE = 'inactive';

    public function scopeActive($query)
    {
        return $query->where($this->getTable().'.status', 'active');
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }
}
