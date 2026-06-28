<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class KnowledgebaseArticle extends Model
{
    protected $fillable = [
        'title',
        'slug',
        'category',
        'content',
        'views',
        'is_published',
    ];
}
