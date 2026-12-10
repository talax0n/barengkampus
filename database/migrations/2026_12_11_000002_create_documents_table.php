<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Uploads live in MySQL because serverless hosts (Vercel) have no persistent disk.
        Schema::create('documents', function (Blueprint $table) {
            $table->string('path')->primary();
            $table->string('mime');
            $table->longText('contents'); // base64
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('documents');
    }
};
