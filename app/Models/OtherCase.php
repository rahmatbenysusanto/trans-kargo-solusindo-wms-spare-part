<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OtherCase extends Model
{
    protected $table = 'other_cases';

    protected $fillable = [
        'dn_number',
        'direction',
        'case_type',
        'client_id',
        'recipient_name',
        'recipient_address',
        'outbound_date',
        'outbound_by',
        'qty',
        'remarks',
        'status',
    ];

    public function details(): HasMany
    {
        return $this->hasMany(OtherCaseDetail::class, 'other_case_id');
    }

    public function client(): BelongsTo
    {
        return $this->belongsTo(Client::class, 'client_id');
    }
}
