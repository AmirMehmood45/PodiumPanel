<?php

namespace Modules\MultiRegistrarDomain\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\MultiRegistrarDomain\Database\Factories\RegistrarFactory;

class Registrar extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): RegistrarFactory
    // {
    //     // return RegistrarFactory::new();
    // }
}
