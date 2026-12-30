<?php

namespace App\Models;

use App\Observers\AuditObserver;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

#[Fillable(['code', 'name'])]
#[ObservedBy(AuditObserver::class)]
class Province extends Model
{
    use SoftDeletes;

    public function cities(): HasMany
    {
        return $this->hasMany(City::class);
    }
}

// http://127.0.0.1:8000/api/provinces
