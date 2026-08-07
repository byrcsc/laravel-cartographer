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
    | Export
    |--------------------------------------------------------------------------
    |
    | The "svg" and "png" formats render through a locally installed
    | mermaid-cli, which is never a dependency of this package. Null searches
    | "node_modules/.bin/mmdc" in your project and then your PATH; set a path
    | to point at a specific binary.
    |
    */

    'export' => [

        'mermaid_cli' => null,

        // Visual preset for an export: light | dracula, or one of your own
        // from the "themes" section below.
        'theme' => 'light',

        // Font stack: mono | sans | default. Null uses the theme's own.
        'font' => null,

    ],

    /*
    |--------------------------------------------------------------------------
    | Themes
    |--------------------------------------------------------------------------
    |
    | Your own export presets, selectable by name exactly like the built-in
    | "light" and "dracula". Reusing a built-in name replaces it. Themes apply
    | to svg and png only: Markdown and mmd output stays theme-neutral so
    | hosted renderers can theme it themselves.
    |
    */

    'themes' => [
        // 'midnight' => [
        //     'themeVariables' => [
        //         'background' => '#11131a',
        //         'textColor' => '#e6edf3',
        //     ],
        //     'font' => 'sans',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Groups
    |--------------------------------------------------------------------------
    |
    | Named subsets that each get their own committed diagram, written beside
    | the main one: "docs/erd.md" gives "docs/erd/billing.md". A relation
    | leaving a group keeps its edge, and the foreign entity is drawn as an
    | empty box. Pass an "output" key to place a group's file elsewhere.
    |
    */

    'groups' => [
        // 'billing' => [App\Models\Invoice::class, App\Models\Payment::class],
        // 'sales' => [
        //     'models' => [App\Models\Order::class],
        //     'output' => 'docs/sales-erd.md',
        // ],
    ],

    /*
    |--------------------------------------------------------------------------
    | Renderer Limits
    |--------------------------------------------------------------------------
    |
    | Hosted Mermaid renderers refuse to draw diagrams past these limits. The
    | generated file is never changed to fit them; the command only warns when
    | a diagram crosses one. Set a limit to null to switch that check off, for
    | self-hosted renderers configured with raised limits.
    |
    */

    'limits' => [

        'max_text_size' => 50000,

        'max_edges' => 500,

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
