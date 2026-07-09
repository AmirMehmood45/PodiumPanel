<?php

namespace Modules\ModuleInstaller\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\ModuleInstaller\Database\Factories\InstalledModuleFactory;

class InstalledModule extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): InstalledModuleFactory
    // {
    //     // return InstalledModuleFactory::new();
    // }
}
