<?php

declare(strict_types=1);

namespace Byrcsc\Cartographer;

use Illuminate\Database\Eloquent\Model;

final readonly class Relationship
{
    /**
     * @param  class-string<Model>|null  $relatedModel
     * @param  class-string<Model>|null  $intermediateModel
     */
    public function __construct(
        public string $name,
        public string $type,
        public ?string $relatedModel,
        public ?string $foreignKey = null,
        public ?string $ownerKey = null,
        public ?string $pivotTable = null,
        public ?string $pivotForeignKey = null,
        public ?string $pivotRelatedKey = null,
        public ?string $morphName = null,
        public ?string $intermediateModel = null,
    ) {}
}
