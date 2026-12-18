<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * MR-COR-01: Onboarding lama menyimpan role "viewer", sedangkan seluruh bagian lain
 * aplikasi (register, Google OAuth, admin, factory) memakai "user". Samakan data lama.
 */
return new class extends Migration
{
    public function up(): void
    {
        DB::table('users')->where('role', 'viewer')->update(['role' => 'user']);
    }

    public function down(): void
    {
        // Tidak dapat dibalik: setelah dinormalisasi, user hasil onboarding lama
        // tidak bisa dibedakan dari user yang memang ber-role "user".
    }
};
