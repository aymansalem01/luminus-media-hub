<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Once;

class Role extends Model
{
    public const ADMIN = 'admin';

    public const INSTRUCTOR = 'instructor';

    public const STUDENT = 'student';

    public $timestamps = false;

    protected $fillable = ['code', 'name_en', 'name_ar'];

    /**
     * All role codes, ordered from most to least privileged.
     *
     * @return array<int, string>
     */
    public static function codes(): array
    {
        return [self::ADMIN, self::INSTRUCTOR, self::STUDENT];
    }

    /**
     * The id of a role by its code, looked up once per request.
     */
    public static function idFor(string $code): ?int
    {
        $idsByCode = once(fn () => self::query()->pluck('id', 'code')->map(fn ($id) => (int) $id)->all());

        return $idsByCode[$code] ?? null;
    }

    /**
     * Forget the memoised role ids, e.g. after seeding roles.
     */
    public static function flushCache(): void
    {
        Once::flush();
    }

    /** @return HasMany<User, $this> */
    public function users(): HasMany
    {
        return $this->hasMany(User::class);
    }
}
