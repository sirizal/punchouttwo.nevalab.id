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
        Schema::table('units', function (Blueprint $table) {
            $table->string('cxml_uom', 10)->nullable()->after('precision');
        });

        Schema::create('punchout_connections', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('environment', 20)->default('test')->index();
            $table->string('buyer_identity');
            $table->string('buyer_domain')->default('DUNS');
            $table->string('supplier_identity');
            $table->string('supplier_domain')->default('DUNS');
            $table->text('shared_secret');
            $table->string('coupa_base_url');
            $table->json('allowed_return_hosts')->nullable();
            $table->string('logo_path')->nullable();
            $table->boolean('is_active')->default(true)->index();
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();
        });

        Schema::create('punchout_sessions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('punchout_connection_id')->constrained()->cascadeOnDelete();
            $table->string('token', 80)->unique();
            $table->string('operation', 20)->default('create')->index();
            $table->string('status', 20)->default('pending')->index();
            $table->boolean('is_read_only')->default(false);
            $table->string('deployment_mode', 20)->default('test');
            $table->string('payload_id')->nullable()->index();
            $table->text('buyer_cookie')->nullable();
            $table->text('browser_form_post')->nullable();
            $table->string('user_email')->nullable();
            $table->string('user_name')->nullable();
            $table->string('business_unit')->nullable();
            $table->string('selected_sku')->nullable();
            $table->json('extrinsics')->nullable();
            $table->json('payload')->nullable();
            $table->timestamp('expires_at')->nullable()->index();
            $table->timestamp('started_at')->nullable();
            $table->timestamp('returned_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupa_orders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('punchout_session_id')->nullable()->constrained()->nullOnDelete();
            $table->string('order_id')->index();
            $table->string('requisition_id')->nullable()->index();
            $table->string('payload_id')->nullable()->index();
            $table->string('deployment_mode', 20)->default('production');
            $table->timestamp('order_date')->nullable();
            $table->string('type', 20)->default('new');
            $table->string('status', 20)->default('received')->index();
            $table->string('currency', 3)->default('IDR');
            $table->decimal('total', 15, 2)->default(0);
            $table->json('ship_to')->nullable();
            $table->json('bill_to')->nullable();
            $table->longText('raw_request')->nullable();
            $table->timestamps();
        });

        Schema::create('coupa_order_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupa_order_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('line_number');
            $table->foreignId('product_id')->nullable()->constrained()->nullOnDelete();
            $table->string('sku')->nullable();
            $table->string('description')->nullable();
            $table->decimal('quantity', 15, 4)->default(0);
            $table->string('uom', 10)->nullable();
            $table->decimal('unit_price', 15, 4)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->string('unspsc', 20)->nullable();
            $table->string('confirmation_status', 20)->nullable()->index();
            $table->decimal('confirmed_quantity', 15, 4)->nullable();
            $table->timestamp('promised_date')->nullable();
            $table->timestamps();

            $table->unique(['coupa_order_id', 'line_number']);
        });

        Schema::create('coupa_ship_notices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupa_order_id')->constrained()->cascadeOnDelete();
            $table->string('shipment_id')->index();
            $table->string('operation', 20)->default('new');
            $table->string('status', 20)->default('draft')->index();
            $table->string('carrier')->nullable();
            $table->string('tracking_number')->nullable();
            $table->timestamp('shipped_at')->nullable();
            $table->longText('payload')->nullable();
            $table->text('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamps();
        });

        Schema::create('coupa_ship_notice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupa_ship_notice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupa_order_line_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 15, 4)->default(0);
            $table->string('uom', 10)->nullable();
            $table->timestamps();
        });

        Schema::create('coupa_invoices', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupa_order_id')->constrained()->cascadeOnDelete();
            $table->string('invoice_number')->index();
            $table->date('invoice_date')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->decimal('subtotal', 15, 2)->default(0);
            $table->decimal('total', 15, 2)->default(0);
            $table->string('currency', 3)->default('IDR');
            $table->longText('payload')->nullable();
            $table->text('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });

        Schema::create('coupa_invoice_lines', function (Blueprint $table) {
            $table->id();
            $table->foreignId('coupa_invoice_id')->constrained()->cascadeOnDelete();
            $table->foreignId('coupa_order_line_id')->nullable()->constrained()->nullOnDelete();
            $table->decimal('quantity', 15, 4)->default(0);
            $table->decimal('unit_price', 15, 4)->default(0);
            $table->decimal('line_total', 15, 2)->default(0);
            $table->timestamps();
        });

        Schema::create('coupa_messages', function (Blueprint $table) {
            $table->id();
            $table->string('direction', 10)->index();
            $table->string('document_type', 40)->index();
            $table->string('payload_id')->nullable()->index();
            $table->string('related_type')->nullable();
            $table->unsignedBigInteger('related_id')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->longText('request_body')->nullable();
            $table->longText('response_body')->nullable();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('coupa_messages');
        Schema::dropIfExists('coupa_invoice_lines');
        Schema::dropIfExists('coupa_invoices');
        Schema::dropIfExists('coupa_ship_notice_lines');
        Schema::dropIfExists('coupa_ship_notices');
        Schema::dropIfExists('coupa_order_lines');
        Schema::dropIfExists('coupa_orders');
        Schema::dropIfExists('punchout_sessions');
        Schema::dropIfExists('punchout_connections');

        Schema::table('units', function (Blueprint $table) {
            $table->dropColumn('cxml_uom');
        });
    }
};
