<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['code', 'name'])]
class Locale extends Model
{
    public function texts(): HasMany
    {
        return $this->hasMany(TranslationText::class);
    }
}
