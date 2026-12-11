<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Tablas de contenido del prototipo V0.1.
 * Cada registro lleva `is_demo` para distinguir contenido demostrativo del oficial.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('specialties', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('slug')->unique();
            $t->string('category', 60);           // medicina, odontologia, diagnostico, cuidado
            $t->string('icon', 60)->default('stethoscope');
            $t->string('image')->nullable();
            $t->string('summary', 280);
            $t->text('description')->nullable();
            $t->json('highlights')->nullable();
            $t->boolean('is_featured')->default(false);
            $t->boolean('is_active')->default(true);
            $t->boolean('is_demo')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('professionals', function (Blueprint $t) {
            $t->id();
            $t->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $t->string('name');
            $t->string('title')->nullable();
            $t->text('bio')->nullable();
            $t->string('photo')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('is_demo')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        Schema::create('promotions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $t->string('title');
            $t->string('summary', 280);
            $t->string('image')->nullable();
            $t->decimal('price', 8, 2)->nullable();   // null = sin precio publicado
            $t->date('starts_at')->nullable();
            $t->date('ends_at')->nullable();
            $t->boolean('is_active')->default(true);
            $t->boolean('is_demo')->default(true);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('slug')->unique();
            $t->string('category', 60);
            $t->string('excerpt', 300);
            $t->longText('body')->nullable();
            $t->string('image')->nullable();
            $t->unsignedSmallInteger('reading_minutes')->default(4);
            $t->timestamp('published_at')->nullable();
            $t->boolean('is_demo')->default(true);
            $t->timestamps();
        });

        Schema::create('faqs', function (Blueprint $t) {
            $t->id();
            $t->string('question');
            $t->text('answer');
            $t->unsignedSmallInteger('sort')->default(0);
            $t->boolean('is_active')->default(true);
            $t->timestamps();
        });

        Schema::create('gallery_images', function (Blueprint $t) {
            $t->id();
            $t->string('title');
            $t->string('area', 60);
            $t->string('image');
            $t->boolean('is_demo')->default(true);
            $t->unsignedSmallInteger('sort')->default(0);
            $t->timestamps();
        });

        // Preparada para la Etapa 6. El prototipo NO escribe en esta tabla.
        Schema::create('appointment_requests', function (Blueprint $t) {
            $t->id();
            $t->foreignId('specialty_id')->nullable()->constrained()->nullOnDelete();
            $t->foreignId('professional_id')->nullable()->constrained()->nullOnDelete();
            $t->date('preferred_date');
            $t->string('preferred_time', 5);
            $t->string('patient_name');
            $t->string('patient_phone', 30);
            $t->string('patient_email')->nullable();
            $t->string('status', 20)->default('pending'); // pending, confirmed, rescheduled, cancelled
            $t->timestamps();
        });
    }

    public function down(): void
    {
        foreach (['appointment_requests', 'gallery_images', 'faqs', 'posts', 'promotions', 'professionals', 'specialties'] as $table) {
            Schema::dropIfExists($table);
        }
    }
};
