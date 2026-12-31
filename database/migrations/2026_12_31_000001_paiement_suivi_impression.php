<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('order_events', function (Blueprint $t) {
            $t->string('place', 80)->nullable();
            $t->string('note', 160)->nullable();
        });
        Schema::table('print_jobs', fn (Blueprint $t) => $t->string('type', 12)->default('etiquettes'));
        Schema::table('orders', fn (Blueprint $t) => $t->string('payment_ref', 60)->nullable());
    }

    public function down(): void
    {
        Schema::table('order_events', fn (Blueprint $t) => $t->dropColumn(['place', 'note']));
        Schema::table('print_jobs', fn (Blueprint $t) => $t->dropColumn('type'));
        Schema::table('orders', fn (Blueprint $t) => $t->dropColumn('payment_ref'));
    }
};
