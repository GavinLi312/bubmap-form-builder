<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * A submission keeps the schema snapshot it was answered against so a
     * later edit to the form never relabels or reorders an entry that was
     * already filed. The submitter's user id carries no foreign key for the
     * same reason the author ids do not.
     */
    public function up(): void
    {
        Schema::create(config('form-builder.tables.form_submissions', 'form_submissions'), function (Blueprint $table): void {
            $table->id();

            $table->foreignId('form_id')
                ->constrained(config('form-builder.tables.forms', 'forms'))
                ->cascadeOnDelete();

            $table->json('data');
            $table->json('schema_snapshot');

            $table->string('status')->default('new');

            $table->unsignedBigInteger('user_id')->nullable();
            $table->string('email')->nullable();
            $table->string('ip', 45)->nullable();
            $table->string('user_agent', 512)->nullable();

            $table->timestamps();

            $table->index(['form_id', 'created_at']);
            $table->index(['form_id', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('form-builder.tables.form_submissions', 'form_submissions'));
    }
};
