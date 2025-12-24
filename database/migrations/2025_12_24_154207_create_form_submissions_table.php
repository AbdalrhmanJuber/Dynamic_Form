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
        Schema::create('form_submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('form_id')
                  ->constrained()
                  ->cascadeOnDelete();
            $table->json('data');
            /* {"fields": [{ "key": "customer_type", "type": "select", "required": true,"options": ["individual", "company"] },
                         * { "key": "company_name", "type": "text", "required": false },
                         * { "key": "age", "type": "number", "required": true },
                         * { "key": "discount", "type": "number", "required": false }]} */
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('form_submissions');
    }
};
