<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Factories\HasFactory;

class Customer extends Model
{
    /** @use HasFactory<\Database\Factories\CustomerFactory> */
    use HasFactory;

    protected $fillable = [
        'shopify_id',
        'shopify_name',
        'facebook_name',
        'level',
    ];

    public function getCustomerLevelSetting(): ?int
    {
        $setting = Setting::first();

        if (! $this->level || ! isset($setting->{$this->level})) {
            return null;
        }

        return $setting->{$this->level};
    }

    public function hasLevelSetting(): bool
    {
        return $this->getCustomerLevelSetting() !== null;
    }

    /**
     * @return HasMany<WaitList, $this>
     */
    public function waitlists(): HasMany
    {
        return $this->hasMany(WaitList::class);
    }
}
