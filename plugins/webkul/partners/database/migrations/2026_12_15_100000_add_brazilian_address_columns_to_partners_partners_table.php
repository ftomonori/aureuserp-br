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
        Schema::table('partners_partners', function (Blueprint $table) {
            if (! Schema::hasColumn('partners_partners', 'neighborhood')) {
                $table->string('neighborhood')->nullable()->after('street2')->comment('Neighborhood (bairro)');
            }

            if (! Schema::hasColumn('partners_partners', 'is_foreign')) {
                $table->boolean('is_foreign')->default(false)->after('tax_id')->comment('Contact outside Brazil: no CPF/CNPJ rules');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('partners_partners', function (Blueprint $table) {
            $table->dropColumn(['neighborhood', 'is_foreign']);
        });
    }
};
