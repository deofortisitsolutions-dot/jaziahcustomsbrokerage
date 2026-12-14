<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('legacy_import_commits', function (Blueprint $table) {
            $table->id();
            $table->string('profile', 80);
            $table->string('content_hash', 64);
            $table->foreignId('legacy_import_id')->constrained()->restrictOnDelete();
            $table->timestamp('created_at');
            $table->unique(['profile', 'content_hash']);
        });

        // Protect previous commits as well as uploads made after this migration.
        DB::table('legacy_imports')->whereNotNull('committed_at')->orderBy('id')->chunkById(100, function ($imports) {
            foreach ($imports as $import) {
                $path = Storage::disk('local')->path($import->file_path);
                if (! is_file($path) || ! is_readable($path)) {
                    continue;
                }
                DB::table('legacy_import_commits')->insertOrIgnore([
                    'profile' => $import->profile,
                    'content_hash' => hash_file('sha256', $path),
                    'legacy_import_id' => $import->id,
                    'created_at' => $import->committed_at,
                ]);
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('legacy_import_commits');
    }
};
