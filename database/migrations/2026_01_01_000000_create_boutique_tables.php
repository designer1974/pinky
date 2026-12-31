<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $t) {
            $t->string('role', 20)->default('commandes');
            $t->boolean('active')->default(true);
        });
        Schema::create('products', function (Blueprint $t) {
            $t->id();
            $t->string('slug', 80)->unique();
            $t->string('category', 40)->index();
            $t->string('brand', 80);
            $t->json('name');
            $t->json('desc');
            $t->string('unit', 10);
            $t->float('serving')->default(0);
            $t->json('photos');
            $t->json('data');
            $t->boolean('available')->default(false);
            $t->boolean('is_new')->default(false);
            $t->boolean('visible')->default(true);
            $t->unsignedInteger('position')->default(0);
            $t->timestamps();
        });
        Schema::create('formats', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('size');
            $t->unsignedInteger('price'); // dirhams
            $t->unsignedInteger('stock')->nullable(); // null = stock non suivi
            $t->string('barcode', 20)->nullable();
            $t->string('photo')->nullable();
            $t->unique(['product_id', 'size']);
        });
        Schema::create('orders', function (Blueprint $t) {
            $t->id();
            $t->string('number', 20)->unique();
            $t->string('token', 40)->unique();
            $t->string('invoice_number', 20)->nullable()->unique();
            $t->timestamp('invoiced_at')->nullable();
            $t->string('status', 20)->default('nouvelle')->index();
            $t->string('pay_method', 10);
            $t->boolean('paid')->default(false);
            $t->string('name', 120);
            $t->string('phone', 20);
            $t->string('email', 160)->nullable();
            $t->string('address', 255);
            $t->string('city', 60);
            $t->string('city_ar', 60);
            $t->string('postal_code', 5);
            $t->string('note', 255)->nullable();
            $t->string('lang', 2)->default('fr');
            $t->unsignedInteger('subtotal');
            $t->unsignedInteger('discount')->default(0);
            $t->unsignedInteger('shipping');
            $t->unsignedInteger('total');
            $t->date('eta_from');
            $t->date('eta_to');
            $t->string('carrier', 60)->nullable();
            $t->string('tracking_number', 60)->nullable();
            $t->timestamps();
        });
        Schema::create('order_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->json('name');
            $t->json('format');
            $t->unsignedInteger('size');
            $t->string('barcode', 20)->nullable();
            $t->string('photo')->nullable();
            $t->unsignedInteger('price');
            $t->unsignedInteger('qty');
        });
        Schema::create('order_events', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('status', 20);
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('print_jobs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('order_id')->constrained()->cascadeOnDelete();
            $t->timestamp('taken_at')->nullable();
            $t->timestamp('printed_at')->nullable();
            $t->timestamp('created_at')->useCurrent();
        });
        Schema::create('alerts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('product_id')->constrained()->cascadeOnDelete();
            $t->unsignedInteger('size');
            $t->string('whatsapp', 20)->nullable();
            $t->string('email', 160)->nullable();
            $t->string('lang', 2)->default('fr');
            $t->timestamp('notified_at')->nullable();
            $t->timestamps();
        });
        // Audience anonyme : identifiant aléatoire par visite, ni nom ni adresse IP
        Schema::create('visits', function (Blueprint $t) {
            $t->id();
            $t->string('vid', 36)->unique();
            $t->string('page', 120);
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->string('lang', 2);
            $t->string('device', 12);
            $t->unsignedInteger('cart')->default(0);
            $t->timestamp('created_at')->useCurrent();
            $t->timestamp('last_seen')->index();
        });
        Schema::create('page_views', function (Blueprint $t) {
            $t->id();
            $t->foreignId('visit_id')->constrained()->cascadeOnDelete();
            $t->string('page', 120);
            $t->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $t->timestamp('created_at')->useCurrent()->index();
        });
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 40)->primary();
            $t->json('value');
        });
    }

    public function down(): void
    {
        foreach (['settings', 'page_views', 'visits', 'alerts', 'print_jobs', 'order_events', 'order_items', 'orders', 'formats', 'products'] as $t) {
            Schema::dropIfExists($t);
        }
        Schema::table('users', fn (Blueprint $t) => $t->dropColumn(['role', 'active']));
    }
};
