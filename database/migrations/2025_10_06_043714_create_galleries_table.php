<?php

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
        Schema::create('news', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('content');
            $table->date('date');
            $table->string('author')->nullable(); // Penulis berita
            $table->enum('status', ['draft', 'published'])->default('draft'); // Status untuk CMS
            $table->boolean('is_featured')->default(false); // Berita unggulan
            $table->timestamps();
        });

        Schema::create('news_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('news_id')->constrained('news')->onDelete('cascade');
            $table->string('file'); // Path file
            $table->string('original_name')->nullable(); // Nama file asli
            $table->string('alt_text')->nullable(); // Alt text untuk accessibility
            $table->enum('type', ['image', 'video', 'document']); // Tambah document
            $table->integer('sort_order')->default(0); // Urutan tampil
            $table->timestamps();
        });

        Schema::create('experiences', function (Blueprint $table) {
            $table->id();
            $table->integer('month')->array_range(1, 12);
            $table->integer('year');
            $table->date('date_start');
            $table->date('date_end');
            $table->text('title')->nullable();
            $table->text('description')->nullable();
            $table->timestamps();
        });

        Schema::create('experience_files', function (Blueprint $table) {
            $table->id();
            $table->foreignId('experience_id')->constrained('experiences');
            $table->string('file');
            $table->enum('type', ['image', 'video']);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('experience_files');
        Schema::dropIfExists('experiences');
        Schema::dropIfExists('news_files');
        Schema::dropIfExists('news');
    }
};
