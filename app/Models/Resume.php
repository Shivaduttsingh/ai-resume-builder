<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;

class Resume extends Model
{
    use HasFactory, SoftDeletes;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'user_id',
        'title',
        'slug',
        'summary',
        'template',
        'status',
        'metadata',
    ];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'metadata' => 'array',
        ];
    }

    // ─── Relationships ─────────────────────────────

    /**
     * A Resume belongs to a User.
     */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /**
     * A Resume has many Experiences.
     */
    public function experiences(): HasMany
    {
        return $this->hasMany(ResumeExperience::class);
    }

    /**
     * A Resume has many Educations.
     */
    public function educations(): HasMany
    {
        return $this->hasMany(ResumeEducation::class);
    }

    /**
     * A Resume has many Skills.
     */
    public function skills(): HasMany
    {
        return $this->hasMany(ResumeSkill::class);
    }
}
