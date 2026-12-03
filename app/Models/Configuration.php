<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Configuration extends Model
{
    protected $table = 'configuraciones';
    protected $primaryKey = 'config_key';
    public $incrementing = false;
    protected $keyType = 'string';
    public $timestamps = false;
    protected $fillable = ['config_key', 'config_value'];
}
