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
        Schema::table('companies', function (Blueprint $table) {
            if (! Schema::hasColumn('companies', 'trade_name')) {
                $table->string('trade_name')->nullable()->after('name')->comment('Trade name (nome fantasia)');
            }

            if (! Schema::hasColumn('companies', 'state_registration')) {
                $table->string('state_registration')->nullable()->after('tax_id')->comment('State registration (inscrição estadual)');
            }

            if (! Schema::hasColumn('companies', 'municipal_registration')) {
                $table->string('municipal_registration')->nullable()->after('state_registration')->comment('Municipal registration (inscrição municipal)');
            }

            if (! Schema::hasColumn('companies', 'tax_regime')) {
                $table->string('tax_regime')->nullable()->after('municipal_registration')->comment('Tax regime (regime tributário)');
            }

            if (! Schema::hasColumn('companies', 'cnae')) {
                $table->string('cnae')->nullable()->after('tax_regime')->comment('Main economic activity (CNAE)');
            }

            if (! Schema::hasColumn('companies', 'neighborhood')) {
                $table->string('neighborhood')->nullable()->after('street2')->comment('Neighborhood (bairro)');
            }
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('companies', function (Blueprint $table) {
            $table->dropColumn([
                'trade_name',
                'state_registration',
                'municipal_registration',
                'tax_regime',
                'cnae',
                'neighborhood',
            ]);
        });
    }
};
