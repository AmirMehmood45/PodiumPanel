<?php

namespace Modules\InvoicingTaxation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\InvoicingTaxation\Database\Factories\TaxRuleFactory;

class TaxRule extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): TaxRuleFactory
    // {
    //     // return TaxRuleFactory::new();
    // }
}
