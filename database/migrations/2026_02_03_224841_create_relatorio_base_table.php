<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
            /*
            |--------------------------------------------------------------------------
            | Crear esquemas
            |--------------------------------------------------------------------------
            */
            DB::statement('CREATE SCHEMA IF NOT EXISTS auth');
            DB::statement('CREATE SCHEMA IF NOT EXISTS core');
            DB::statement('CREATE SCHEMA IF NOT EXISTS catalog');
            DB::statement('CREATE SCHEMA IF NOT EXISTS record');

            /*
            |--------------------------------------------------------------------------
            | Estatus (catálogo)
            |--------------------------------------------------------------------------
            */
            Schema::create('catalog.statuses', function (Blueprint $table) {
                  $table->id();
                  $table->string('name')->unique(); // activo, inactivo, eliminado
                  $table->timestamps();
                  $table->comment('Tabla para almacenar los estados de los registros');
            });

            /*
            |--------------------------------------------------------------------------
            | Sedes
            |--------------------------------------------------------------------------
            */
            Schema::create('core.sedes', function (Blueprint $table) {
                  $table->id();
                  $table->string('name');
                  $table->string('short_name')->index();
                  $table->string('location')->nullable();
                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();
                  $table->timestamps();
                  $table->comment('Tabla donde se almacenan los sitios u sedes de la empresa. Esta dividira la información central');
            });

            /*
            |--------------------------------------------------------------------------
            | Roles
            |--------------------------------------------------------------------------
            */
            Schema::create('auth.roles', function (Blueprint $table) {
                  $table->id();
                  $table->string('name')->unique();
                  $table->string('description')->nullable();
                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();
                  $table->timestamps();
                  $table->comment('Tabla para gestionar los roles en el sistema');
            });

            /*
            |--------------------------------------------------------------------------
            | Permisos
            |--------------------------------------------------------------------------
            */
            Schema::create('auth.permissions', function (Blueprint $table) {
                  $table->id();
                  $table->string('name')->unique();
                  $table->string('description')->nullable();
                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();
                  $table->timestamps();
                  $table->comment('Tabla para gestionar todos los permisos disponibles en el sistema');
            });

            /*
            |--------------------------------------------------------------------------
            | Role ↔ Permission
            |--------------------------------------------------------------------------
            */
            Schema::create('auth.role_has_permissions', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('role_id')
                  ->constrained('auth.roles')
                  ->cascadeOnDelete();
                  $table->foreignId('permission_id')
                  ->constrained('auth.permissions')
                  ->cascadeOnDelete();

                  $table->unique(['role_id', 'permission_id']);
                  $table->index('role_id');
                  $table->index('permission_id');
                  $table->comment('Tabla para relacionar todos los permisos a los roles');
            });

            /*
            |--------------------------------------------------------------------------
            | Usuarios
            |--------------------------------------------------------------------------
            */
            Schema::create('auth.users', function (Blueprint $table) {
                  $table->id();

                  $table->string('name');
                  $table->string('last_name');
                  $table->string('second_last_name')->nullable();

                  $table->string('email')->unique();
                  $table->timestamp('email_verified_at')->nullable();

                  $table->enum('auth_type', ['office365', 'credentials'])
                  ->default('office365');

                  $table->string('password')->nullable();

                  // contexto activo
                  $table->foreignId('active_role_id')
                  ->constrained('auth.roles')
                  ->restrictOnDelete();

                  $table->foreignId('active_sede_id')
                  ->constrained('core.sedes')
                  ->restrictOnDelete();

                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();

                  $table->timestamps();

                  $table->index(['active_role_id', 'active_sede_id']);
                  $table->comment('Tabla para almacenar los usuarios disponibles en el sistema');
            });

            /*
            |--------------------------------------------------------------------------
            | User ↔ Role (muchos a muchos)
            |--------------------------------------------------------------------------
            */
            Schema::create('auth.user_has_roles', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('user_id')
                  ->constrained('auth.users')
                  ->cascadeOnDelete();
                  $table->foreignId('role_id')
                  ->constrained('auth.roles')
                  ->cascadeOnDelete();

                  $table->unique(['user_id', 'role_id']);
                  $table->index('user_id');
                  $table->index('role_id');
                  $table->comment('Tabla para relacionar los usuarios con roles');
            });

            /*
            |--------------------------------------------------------------------------
            | User ↔ Permission (override directo)
            |--------------------------------------------------------------------------
            */
            Schema::create('auth.user_has_permissions', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('user_id')
                  ->constrained('auth.users')
                  ->cascadeOnDelete();
                  $table->foreignId('permission_id')
                  ->constrained('auth.permissions')
                  ->cascadeOnDelete();

                  $table->unique(['user_id', 'permission_id']);
                  $table->index('user_id');
                  $table->index('permission_id');
                  $table->comment('Tabla para relacionar los usuarios con roles');
            });

            /*
            |--------------------------------------------------------------------------
            | User ↔ Sede
            |--------------------------------------------------------------------------
            */
            Schema::create('core.user_sede', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('user_id')
                  ->constrained('auth.users')
                  ->cascadeOnDelete();
                  $table->foreignId('sede_id')
                  ->constrained('core.sedes')
                  ->cascadeOnDelete();

                  $table->unique(['user_id', 'sede_id']);
                  $table->index('user_id');
                  $table->index('sede_id');
            });

            /*
            |--------------------------------------------------------------------------
            | Secciones
            |--------------------------------------------------------------------------
            */
            Schema::create('core.sections', function (Blueprint $table) {
                  $table->id();
                  $table->string('name');
                  $table->integer('order')->default(0);
                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();
                  $table->timestamps();
            });

            /*
            |--------------------------------------------------------------------------
            | Módulos
            |--------------------------------------------------------------------------
            */
            Schema::create('core.modules', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('section_id')
                  ->constrained('core.sections')
                  ->cascadeOnDelete();
                  $table->string('name');
                  $table->string('route')->nullable();
                  $table->integer('order')->default(0);
                  $table->string('permission_name');
                  $table->boolean('visible_menu')->default(true);
                  $table->boolean('visible_menu')->default(true);
                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();
                  $table->timestamps();

                  $table->index('section_id');
            });

            /*
            |--------------------------------------------------------------------------
            | Submódulos
            |--------------------------------------------------------------------------
            */
            Schema::create('core.submodules', function (Blueprint $table) {
                  $table->id();
                  $table->foreignId('module_id')
                  ->constrained('core.modules')
                  ->cascadeOnDelete();
                  $table->string('name');
                  $table->string('route')->nullable();
                  $table->integer('order')->default(0);
                  $table->foreignId('status_id')
                  ->constrained('catalog.statuses')
                  ->restrictOnDelete();
                  $table->timestamps();

                  $table->index('module_id');
            });
      }

      public function down(): void
      {
            Schema::dropIfExists('core.user_sede');
            Schema::dropIfExists('auth.user_has_permission');
            Schema::dropIfExists('auth.user_has_roles');
            Schema::dropIfExists('auth.role_has_permissions');
            Schema::dropIfExists('auth.users');
            Schema::dropIfExists('auth.permissions');
            Schema::dropIfExists('auth.roles');
            Schema::dropIfExists('core.submodules');
            Schema::dropIfExists('core.modules');
            Schema::dropIfExists('core.sections');
            Schema::dropIfExists('core.sedes');
            Schema::dropIfExists('catalog.statuses');

            DB::statement('DROP SCHEMA IF EXISTS auth CASCADE');
            DB::statement('DROP SCHEMA IF EXISTS core CASCADE');
            DB::statement('DROP SCHEMA IF EXISTS catalog CASCADE');
      }
};
