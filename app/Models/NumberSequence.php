<?php

namespace App\Models;

use App\Models\Concerns\BelongsToCompany;
use Illuminate\Database\Eloquent\Model;

class NumberSequence extends Model
{
    use BelongsToCompany;

    protected $fillable = ['company_id', 'name', 'period', 'last_number'];

    protected function casts(): array
    {
        return [
            'last_number' => 'integer',
        ];
    }
}
