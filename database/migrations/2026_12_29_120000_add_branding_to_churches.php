<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    private const COLUMNS = [
        'cover_image', 'tagline', 'about', 'primary_color', 'accent_color', 'theme_mode', 'heading_font', 'corner_style',
        'service_times', 'social_links', 'hidden_sections',
    ];

    public function up(): void
    {
        Schema::table('churches', function (Blueprint $table) {
            // `logo` already exists and holds a file path on the public disk.
            $table->string('cover_image')->nullable();
            $table->string('tagline', 120)->nullable();
            $table->text('about')->nullable();
            $table->string('primary_color', 7)->default('#000261');
            $table->string('accent_color', 7)->default('#007580');
            $table->string('theme_mode', 10)->default('system');
            $table->string('heading_font', 10)->default('sans');
            $table->string('corner_style', 10)->default('soft');
            $table->json('service_times')->nullable();
            $table->json('social_links')->nullable();
            $table->json('hidden_sections')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('churches', fn (Blueprint $table) => $table->dropColumn(self::COLUMNS));
    }
};
