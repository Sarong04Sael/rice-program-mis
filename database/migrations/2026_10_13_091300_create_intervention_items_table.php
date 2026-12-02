<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create("intervention_items", function (Blueprint $table) {
            $table->id();
            $table->enum("category", ["Seeds", "Fertilizer", "Machinery", "Training"]);
            $table->string("name");
            $table->boolean("is_active")->default(true);
            $table->timestamps();

            $table->unique(["category", "name"]);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists("intervention_items");
    }
};

