<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use RuntimeException;

/**
 * A model with a hostile surface: one relation method throws, and one public
 * zero argument method has a side effect. Detection must survive both.
 */
final class Telemetry extends BaseModel
{
    protected $table = 'telemetry_events';

    /** @var list<string> */
    public static array $sideEffects = [];

    public static bool $alternateAsHasOne = false;

    /** @return BelongsTo<User, $this> */
    public function subject(): BelongsTo
    {
        throw new RuntimeException('Telemetry::subject() is not resolvable.');
    }

    /** @return BelongsTo<User, $this> */
    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** @return BelongsTo<User, $this>|HasOne<User, $this> */
    public function alternateUser(): BelongsTo|HasOne
    {
        if (self::$alternateAsHasOne) {
            return $this->hasOne(User::class, 'id', 'user_id');
        }

        return $this->belongsTo(User::class, 'user_id');
    }

    /** @return BelongsTo<User, $this> */
    public function untypedUser()
    {
        self::$sideEffects[] = 'untypedUser';

        return $this->belongsTo(User::class, 'user_id');
    }

    public function flush(): void
    {
        self::$sideEffects[] = 'flushed';
    }
}
