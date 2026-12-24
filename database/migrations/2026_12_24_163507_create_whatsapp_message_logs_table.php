<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('whatsapp_message_logs', function (Blueprint $table) {
            $table->id();

            // لربط كل محاولات الطلب الواحد معاً (مثلاً فشل رقم 1 ثم نجاح رقم 2)
            $table->uuid('correlation_id')->index();

            // بيانات صاحب الطلب والغرض
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->string('user_type', 30)->nullable()->index(); // user, driver, admin
            $table->string('purpose', 40)->default('otp')->index(); // otp_login, otp_register, otp_resend, notification

            // بيانات الجهة والرقم المرسِل (بدون FK صارم لتجنب مشاكل محرك الجداول في البرودكشن)
            $table->unsignedBigInteger('whatsapp_instance_id')->nullable()->index();
            $table->string('provider', 30)->default('evolution')->index(); // evolution, evolution_legacy, meta, none
            $table->string('sender_name', 100)->nullable();
            $table->string('sender_phone', 30)->nullable();

            // بيانات المستلم والرسالة
            $table->string('recipient_phone', 30)->index();
            $table->string('raw_recipient_phone', 40)->nullable();
            $table->text('message_body')->nullable();

            // نتيجة الإرسال ونتيجة الدخول
            $table->string('status', 20)->default('failed')->index(); // sent, failed
            $table->string('auth_outcome', 30)->default('pending')->index(); // pending, verified_with_otp, bypassed_without_otp, not_applicable
            $table->timestamp('verified_at')->nullable();

            // تفاصيل الـ Request و الـ Response
            $table->string('request_url', 255)->nullable();
            $table->json('request_payload')->nullable();
            $table->unsignedSmallInteger('http_status')->nullable();
            $table->longText('response_payload')->nullable();

            // تصنيف الخطأ والأداء والتتبع
            $table->string('error_code', 50)->nullable()->index();
            $table->text('error_message')->nullable();
            $table->unsignedInteger('duration_ms')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('device_id', 120)->nullable();

            $table->timestamps();

            // فهارس مركّبة لتسريع الفلترة والتقارير في لوحة التحكم
            $table->index(['recipient_phone', 'created_at']);
            $table->index(['auth_outcome', 'created_at']);
            $table->index(['status', 'created_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('whatsapp_message_logs');
    }
};
