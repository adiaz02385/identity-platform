<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PlatformSetting extends Model
{
    protected $fillable = ['name', 'logo_path'];

    public static function current(): self
    {
        return static::query()->first() ?? new static([
            'name' => config('app.name', 'Identity Platform'),
        ]);
    }

    public function logoUrl(): ?string
    {
        return $this->logo_path ? asset($this->logo_path) : null;
    }
}
