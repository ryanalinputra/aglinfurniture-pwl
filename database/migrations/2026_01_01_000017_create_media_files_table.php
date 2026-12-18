<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_files', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('mime_type', 64);
            $table->unsignedInteger('size_bytes');
            if (DB::getDriverName() !== 'mysql') {
                $table->binary('data');
            }
            $table->timestamps();
        });

        // MySQL/TiDB: Laravel binary() hanya membuat BLOB (64 KB); MEDIUMBLOB menampung hingga 16 MB.
        if (DB::getDriverName() === 'mysql') {
            DB::statement('ALTER TABLE media_files ADD COLUMN data MEDIUMBLOB NOT NULL AFTER size_bytes');
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('media_files');
    }
};
