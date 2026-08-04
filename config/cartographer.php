<?php

declare(strict_types=1);

return [

    // Directories scanned for models. Globs are supported, so modular and
    // DDD layouts work: 'src/Domain/*/Models'.
    'paths' => [
        app_path('Models'),
    ],

    // Model classes to leave out of every diagram.
    'exclude_models' => [
        // App\Models\Telemetry::class,
    ],

    // Connection to introspect. null uses your default connection.
    'connection' => null,

    // Default output location, relative to the project root.
    'output' => 'docs/erd.md',

    // Default renderer format: markdown | mmd.
    'format' => 'markdown',

    'columns' => [
        // all | keys | none
        'mode' => 'all',

        // Columns to hide per model.
        'exclude' => [
            // App\Models\User::class => ['remember_token'],
        ],
    ],

    'relations' => [
        // Relation types to leave out: 'through', 'morph', ...
        'exclude' => [],

        // When true, only methods with a declared Relation return type are
        // inspected. Off by default so untyped codebases still work.
        'strict_types_only' => false,
    ],
];
