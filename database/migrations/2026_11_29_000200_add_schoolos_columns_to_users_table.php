<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['email']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->foreignId('school_id')->nullable()->after('id')->constrained('schools')->cascadeOnDelete();
            $table->string('email')->nullable()->change();
            $table->unique('email');
            $table->text('phone_encrypted')->nullable()->after('email');
            $table->string('phone_hash', 64)->nullable()->index()->after('phone_encrypted');
            $table->boolean('is_super_admin')->default(false)->after('password');
            $table->string('super_admin_role', 32)->nullable()->after('is_super_admin');
            $table->boolean('is_active')->default(true)->after('super_admin_role');
            $table->boolean('require_2fa')->default(false)->after('is_active');
            $table->text('two_factor_secret')->nullable()->after('require_2fa');
            $table->text('two_factor_recovery_codes')->nullable()->after('two_factor_secret');
            $table->timestamp('two_factor_confirmed_at')->nullable()->after('two_factor_recovery_codes');
            $table->string('locale', 10)->default('en')->after('two_factor_confirmed_at');
            $table->boolean('dark_mode')->default(false)->after('locale');
            $table->timestamp('last_login_at')->nullable()->after('dark_mode');
            $table->string('last_login_ip', 45)->nullable()->after('last_login_at');
            $table->softDeletes();

            $table->index(['school_id', 'is_active']);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropIndex(['school_id', 'is_active']);
            $table->dropForeign(['school_id']);
            $table->dropSoftDeletes();
            $table->dropColumn([
                'school_id',
                'phone_encrypted',
                'phone_hash',
                'is_super_admin',
                'super_admin_role',
                'is_active',
                'require_2fa',
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
                'locale',
                'dark_mode',
                'last_login_at',
                'last_login_ip',
            ]);
        });
    }
};
