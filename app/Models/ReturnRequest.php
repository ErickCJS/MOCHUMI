<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class ReturnRequest extends Model
{
    protected $table = 'solicitudes_devolucion';
    public $timestamps = false;
    protected $fillable = ['asset_id', 'requested_by', 'request_notes', 'request_state', 'closed_by', 'closed_at', 'return_state', 'received_by', 'resolution_notes'];
    protected $casts = ['requested_at' => 'datetime', 'closed_at' => 'datetime'];
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function requester(): BelongsTo { return $this->belongsTo(User::class, 'requested_by'); }
}
