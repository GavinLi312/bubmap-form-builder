<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     *
     * Fields live in one JSON document rather than a fields table: order,
     * options and labels are internal structure of a form, so an edit saves
     * as one write and nothing has to be reordered across rows.
     *
     * The author ids carry no foreign key: the users table belongs to the
     * host and may be named or placed differently.
     */
    public function up(): void
    {
        Schema::create(config('form-builder.tables.forms', 'forms'), function (Blueprint $table): void {
            $table->id();

            $table->string('slug')->unique();
            $table->string('name');
            $table->text('description')->nullable();

            $table->string('status')->default('draft');

            $table->json('schema');
            $table->json('settings');

            $table->timestamp('opens_at')->nullable();
            $table->timestamp('closes_at')->nullable();

            $table->unsignedBigInteger('created_by')->nullable();
            $table->unsignedBigInteger('updated_by')->nullable();

            $table->timestamps();

            $table->index(['status', 'opens_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists(config('form-builder.tables.forms', 'forms'));
    }
};
