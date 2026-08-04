<?php

declare(strict_types=1);

namespace Workbench\App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * Abstract base model. Discovery must skip it: it cannot be instantiated and
 * it maps to no table.
 */
abstract class BaseModel extends Model
{
    protected $guarded = [];
}
