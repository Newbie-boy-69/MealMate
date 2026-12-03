<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'provider_authorization_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->string('provider_authorization_status')->nullable();
            });
        }

        DB::table('users')
            ->where('role', 'provider')
            ->whereNull('provider_authorization_status')
            ->update(['provider_authorization_status' => 'Approved']);
    }

    public function down(): void
    {
        if (Schema::hasColumn('users', 'provider_authorization_status')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn('provider_authorization_status');
            });
        }
    }
};
