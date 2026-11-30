<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class OtherCaseDetail extends Model
{
    protected $table = 'other_case_details';

    protected $fillable = [
        'other_case_id',
        'part_name',
        'part_number',
        'description',
        'qty',
        'serial_number',
    ];

    public function otherCase(): BelongsTo
    {
        return $this->belongsTo(OtherCase::class, 'other_case_id');
    }
}
