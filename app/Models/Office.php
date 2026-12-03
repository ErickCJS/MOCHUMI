<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
class Office extends Model
{
    protected $table = 'oficinas';
    public $timestamps = false;
    protected $fillable = ['name', 'organ', 'location', 'address', 'manager', 'dni', 'email', 'phone', 'active'];
    protected $casts = ['active' => 'boolean'];
    public function users(): HasMany { return $this->hasMany(User::class, 'office_id'); }
    public function responsibles(): HasMany { return $this->hasMany(Responsible::class, 'office_id'); }
}
