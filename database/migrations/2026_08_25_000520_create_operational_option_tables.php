<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('selectivity_options', function (Blueprint $table) {
            $table->id();
            $table->string('code', 50)->unique();
            $table->string('name', 100);
            $table->string('color', 7)->default('#3973A5');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
        });

        Schema::create('workflow_statuses', function (Blueprint $table) {
            $table->id();
            $table->string('scope', 30);
            $table->string('code', 50);
            $table->string('name', 100);
            $table->string('color', 7)->default('#3973A5');
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->boolean('is_system')->default(false);
            $table->timestamps();
            $table->unique(['scope', 'code']);
        });

        $now = now();
        DB::table('selectivity_options')->insert([
            ['code' => 'GREEN', 'name' => 'Green', 'color' => '#15803D', 'sort_order' => 10, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'YELLOW', 'name' => 'Yellow', 'color' => '#FACC15', 'sort_order' => 20, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'ORANGE', 'name' => 'Orange', 'color' => '#F97316', 'sort_order' => 30, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['code' => 'RED', 'name' => 'Red', 'color' => '#DC2626', 'sort_order' => 40, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);

        DB::table('workflow_statuses')->insert([
            ['scope' => 'SHIPMENT', 'code' => 'ON PROCESS', 'name' => 'On Process', 'color' => '#C6A45A', 'sort_order' => 10, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'SHIPMENT', 'code' => 'PENDING', 'name' => 'Pending', 'color' => '#FACC15', 'sort_order' => 20, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'SHIPMENT', 'code' => 'RELEASED', 'name' => 'Released', 'color' => '#15803D', 'sort_order' => 30, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'SHIPMENT', 'code' => 'CLOSED', 'name' => 'Closed', 'color' => '#6C6B66', 'sort_order' => 40, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'CUSTOMS ENTRY', 'code' => 'ON PROCESS', 'name' => 'On Process', 'color' => '#C6A45A', 'sort_order' => 10, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'CUSTOMS ENTRY', 'code' => 'PENDING', 'name' => 'Pending', 'color' => '#FACC15', 'sort_order' => 20, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'CUSTOMS ENTRY', 'code' => 'HOLD', 'name' => 'Hold', 'color' => '#F97316', 'sort_order' => 30, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'CUSTOMS ENTRY', 'code' => 'RELEASED', 'name' => 'Released', 'color' => '#15803D', 'sort_order' => 40, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
            ['scope' => 'CUSTOMS ENTRY', 'code' => 'CLOSED', 'name' => 'Closed', 'color' => '#6C6B66', 'sort_order' => 50, 'is_active' => true, 'is_system' => true, 'created_at' => $now, 'updated_at' => $now],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_statuses');
        Schema::dropIfExists('selectivity_options');
    }
};
