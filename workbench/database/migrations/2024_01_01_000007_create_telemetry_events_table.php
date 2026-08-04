<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('telemetry_events', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->string('name');
            $table->json('payload')->nullable();
            $table->timestamps();
        });

        // No model maps to this table. Discovery must not invent one, and
        // schema introspection must not choke on it.
        Schema::create('legacy_audit_log', function (Blueprint $table): void {
            $table->id();
            $table->string('actor')->nullable();
            $table->string('action');
            $table->timestamp('logged_at')->nullable();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_audit_log');
        Schema::dropIfExists('telemetry_events');
    }
};
