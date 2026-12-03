<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class AssetMovement extends Model
{
    protected $table = 'movimientos_bienes';
    public $timestamps = false;
    protected $fillable = ['asset_id', 'movement_type', 'recipient', 'office', 'organ', 'location', 'address', 'movement_date', 'notes', 'return_state', 'received_by', 'before_data', 'after_data', 'created_by'];
    protected $casts = ['before_data' => 'array', 'after_data' => 'array', 'movement_date' => 'date'];
    public function asset(): BelongsTo { return $this->belongsTo(Asset::class); }
    public function creator(): BelongsTo { return $this->belongsTo(User::class, 'created_by'); }
}
