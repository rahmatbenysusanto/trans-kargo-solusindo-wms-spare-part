<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Outbound extends Model
{
    use HasFactory;

    protected $table = 'outbound';

    protected $fillable = [
        'category',
        'request_type',
        'ntt_requestor',
        'request_date',
        'sap_po_number',
        'client_id',
        'client_contact',
        'pickup_address',
        'number',
        'ntt_dn_number',
        'tks_dn_number',
        'tks_invoice_number',
        'rma_number',
        'itsm_number',
        'qty',
        'status',
        'shipment_status',
        'outbound_date',
        'outbound_by',
        'from_address',
        'from_contact',
        'to_contact',
        'remarks'
    ];

    public function details(): HasMany
    {
        return $this->hasMany(OutboundDetail::class, 'outbound_id');
    }

    public function invoices(): \Illuminate\Database\Eloquent\Relations\MorphToMany
    {
        return $this->morphToMany(Invoice::class, 'linkable', 'invoice_links');
    }

    public function client()
    {
        return $this->belongsTo(Client::class, 'client_id');
    }
}
