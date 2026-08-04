<?php

declare(strict_types=1);

return [

    /*
    |--------------------------------------------------------------------------
    | Model Paths
    |--------------------------------------------------------------------------
    |
    | Directories scanned for models. Globs are supported, so modular and
    | DDD layouts work, such as a "src/Domain" wildcard pointing at each
    | domain's "Models" directory.
    |
    */

    'paths' => [
        app_path('Models'),
    ],

    /*
    |--------------------------------------------------------------------------
    | Excluded Models
    |--------------------------------------------------------------------------
    |
    | Model classes to leave out of every diagram.
    |
    */

    'exclude_models' => [
        // App\Models\Telemetry::class,
    ],

    /*
    |--------------------------------------------------------------------------
    | Database Connection
    |--------------------------------------------------------------------------
    |
    | Connection to introspect. Null uses your default connection.
    |
    */

    'connection' => null,

    /*
    |--------------------------------------------------------------------------
    | Output File
    |--------------------------------------------------------------------------
    |
    | Default output location, relative to the project root.
    |
    */

    'output' => 'docs/erd.md',

    /*
    |--------------------------------------------------------------------------
    | Output Format
    |--------------------------------------------------------------------------
    |
    | Default renderer format: markdown | mmd.
    |
    */

    'format' => 'markdown',

    /*
    |--------------------------------------------------------------------------
    | Columns
    |--------------------------------------------------------------------------
    |
    | How much column detail each entity carries, and which columns to hide
    | per model. Mode is one of: all | keys | none.
    |
    */

    'columns' => [

        'mode' => 'all',

        'exclude' => [
            // App\Models\User::class => ['remember_token'],
        ],

    ],

    /*
    |--------------------------------------------------------------------------
    | Relations
    |--------------------------------------------------------------------------
    |
    | Relation types to leave out, such as 'through' or 'morph'. When
    | "strict_types_only" is true, only methods with a declared Relation
    | return type are inspected. Off by default so untyped codebases still
    | work.
    |
    */

    'relations' => [

        'exclude' => [],

        'strict_types_only' => false,

    ],

];
