<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Asset extends Model
{
    protected $table = 'bienes';
    protected $fillable = ['code', 'internal_code', 'name', 'office', 'responsible', 'organ', 'location', 'address', 'brand', 'model', 'type', 'color', 'serial', 'dimensions', 'processor', 'ram', 'situation', 'state', 'obs', 'assigned_on', 'active'];
    protected $casts = ['active' => 'boolean', 'assigned_on' => 'date'];
    public function movements(): HasMany { return $this->hasMany(AssetMovement::class, 'asset_id'); }
    public function returnRequests(): HasMany { return $this->hasMany(ReturnRequest::class, 'asset_id'); }
}
