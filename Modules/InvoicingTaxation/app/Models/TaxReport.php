<?php

namespace Modules\InvoicingTaxation\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
// use Modules\InvoicingTaxation\Database\Factories\TaxReportFactory;

class TaxReport extends Model
{
    use HasFactory;

    /**
     * The attributes that are mass assignable.
     */
    protected $fillable = [];

    // protected static function newFactory(): TaxReportFactory
    // {
    //     // return TaxReportFactory::new();
    // }
}
