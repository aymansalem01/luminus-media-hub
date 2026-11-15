<?php

namespace App\Models\Lms;

use App\Models\Concerns\HasTranslations;
use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Program extends Model
{
    use HasTranslations;

    protected $table = 'lms_programs';

    protected $fillable = ['code', 'name_en', 'name_ar', 'description_en', 'description_ar'];

    /** @return HasMany<User, $this> */
    public function students(): HasMany
    {
        return $this->hasMany(User::class, 'lms_program_id');
    }

    /** @return HasMany<Course, $this> */
    public function courses(): HasMany
    {
        return $this->hasMany(Course::class);
    }
}
