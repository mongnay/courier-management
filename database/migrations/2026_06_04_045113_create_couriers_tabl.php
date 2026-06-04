<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('couriers', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->string('phone', 20);
            $table->string('nik', 16)->unique()->comment('Nomor Induk Kependudukan');
            $table->tinyInteger('level')->default(1)->comment('Level kurir 1-5');
            $table->enum('vehicle_type', ['motor', 'mobil', 'sepeda'])->default('motor');
            $table->string('vehicle_plate', 15)->comment('Nomor plat kendaraan');
            $table->enum('status', ['active', 'inactive', 'suspended'])->default('active');
            $table->date('joined_at')->comment('Tanggal bergabung');
            $table->timestamps();
            $table->softDeletes();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('couriers');
    }
};
