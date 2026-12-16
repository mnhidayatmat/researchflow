<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TemplateMilestone extends Model
{
    protected $fillable = ['name', 'description', 'sort_order', 'week_offset'];
}
