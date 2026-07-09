<?php

namespace Modules\SupportImapPiping\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\SupportImapPiping\Database\Factories\EmailPipeLogFactory;

class EmailPipeLog extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): EmailPipeLogFactory
    // {
    //     // return EmailPipeLogFactory::new();
    // }
}
