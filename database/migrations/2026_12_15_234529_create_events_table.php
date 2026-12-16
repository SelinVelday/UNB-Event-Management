<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->dateTime('event_date');
            $table->string('location');
            $table->foreignId('unit_id')->nullable()->constrained('units')->nullOnDelete();
            $table->string('organizer_unit');
            $table->string('speaker');
            $table->string('poster')->nullable();
            $table->string('certificate_template')->nullable();
            $table->decimal('price', 12, 2)->default(0.00);
            $table->unsignedInteger('max_participants');
            $table->enum('status', ['open', 'closed', 'finished'])->default('open');
            $table->foreignId('created_by')->constrained('users')->cascadeOnUpdate();
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};