<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class TemplateStage extends Model
{
    protected $fillable = ['name', 'description', 'sort_order', 'duration_weeks'];

    public function milestones(): HasMany { return $this->hasMany(TemplateMilestone::class)->orderBy('sort_order'); }
}
