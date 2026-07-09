<?php

namespace Modules\ProrationUpgrades\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\ProrationUpgrades\Database\Factories\UpgradeRequestFactory;

class UpgradeRequest extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): UpgradeRequestFactory
    // {
    //     // return UpgradeRequestFactory::new();
    // }
}
