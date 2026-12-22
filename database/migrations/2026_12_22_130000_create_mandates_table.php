<?php

use App\Models\User;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('mandates', function (Blueprint $table) {
            $table->id();
            $table->foreignIdFor(User::class)->constrained()->cascadeOnDelete();
            $table->string('governing_body', 20);
            $table->string('position');
            $table->text('bio')->nullable();
            $table->string('job')->nullable();
            $table->string('linkedin_url')->nullable();
            $table->string('photo_path')->nullable();
            $table->unsignedSmallInteger('sort_order');
            $table->timestamps();

            $table->index(['governing_body', 'sort_order']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('mandates');
    }
};
