<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class ActivityLog extends Model
{
    protected $table = 'registro_actividades';
    public $timestamps = false;
    protected $fillable = ['user_id', 'action', 'entity', 'entity_id', 'before_data', 'after_data'];
    protected $casts = ['before_data' => 'array', 'after_data' => 'array'];
}
