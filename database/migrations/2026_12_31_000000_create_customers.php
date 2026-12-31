<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('customers', function (Blueprint $t) {
            $t->id();
            $t->string('name', 120);
            $t->string('phone', 20)->unique(); // forme nationale : 06XXXXXXXX
            $t->string('email', 160)->nullable()->unique();
            $t->string('password');
            $t->string('address', 255)->nullable();
            $t->string('city', 60)->nullable();
            $t->string('lang', 2)->default('fr');
            $t->rememberToken();
            $t->timestamps();
        });
        Schema::table('orders', fn (Blueprint $t) => $t->foreignId('customer_id')->nullable()->constrained()->nullOnDelete());
    }

    public function down(): void
    {
        Schema::table('orders', fn (Blueprint $t) => $t->dropConstrainedForeignId('customer_id'));
        Schema::dropIfExists('customers');
    }
};
