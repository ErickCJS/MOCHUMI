<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class User extends Authenticatable
{
    protected $table = 'usuarios';
    public $timestamps = false;
    protected $fillable = ['username', 'full_name', 'dni', 'email', 'office_id', 'password_hash', 'role', 'active'];
    protected $hidden = ['password_hash'];
    public function getAuthPassword(): string { return $this->password_hash; }
    public function getAuthPasswordName(): string { return 'password_hash'; }
    public function office(): BelongsTo { return $this->belongsTo(Office::class, 'office_id'); }
    public function isAdmin(): bool { return $this->role === 'admin'; }
}
