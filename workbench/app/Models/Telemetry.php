<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Relations\BelongsTo;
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

    /** @return BelongsTo<User, $this> */
    public function subject(): BelongsTo
    {
        throw new RuntimeException('Telemetry::subject() is not resolvable.');
    }

    public function flush(): void
    {
        self::$sideEffects[] = 'flushed';
    }
}
