<?php

namespace Modules\HostingModule\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\HostingModule\Database\Factories\HostingAccountFactory;

class HostingAccount extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): HostingAccountFactory
    // {
    //     // return HostingAccountFactory::new();
    // }
}
