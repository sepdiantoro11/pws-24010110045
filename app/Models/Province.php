<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name'])]
class Province extends Model
{
    use SoftDeletes;

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}

// http://127.0.0.1:8000/api/provinces