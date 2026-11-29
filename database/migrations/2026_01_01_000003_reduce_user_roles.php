<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
return new class extends Migration { public function up(): void { if (DB::getDriverName() !== 'mysql') { Schema::table('users', fn (Blueprint $t) => $t->string('role', 20)->default('author')->change()); DB::table('users')->whereIn('role', ['editor','penulis','pembaca'])->update(['role' => 'admin']); DB::table('users')->where('role', 'media')->update(['role' => 'admin']); return; } DB::statement("UPDATE users SET role = 'admin' WHERE role IN ('editor','penulis','pembaca')"); DB::statement("ALTER TABLE users MODIFY role ENUM('admin','media') NOT NULL DEFAULT 'media'"); } public function down(): void { if (DB::getDriverName() !== 'mysql') return; DB::statement("ALTER TABLE users MODIFY role ENUM('admin','editor','penulis','pembaca') NOT NULL DEFAULT 'pembaca'"); } };
