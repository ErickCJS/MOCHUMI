<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class Responsible extends Model
{
    protected $table = 'responsables';
    public $timestamps = false;
    protected $fillable = ['full_name', 'dni', 'email', 'phone', 'office_id', 'active'];
    public function office(): BelongsTo { return $this->belongsTo(Office::class, 'office_id'); }
}
