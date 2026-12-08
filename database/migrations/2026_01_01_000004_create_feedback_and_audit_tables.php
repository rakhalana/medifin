<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Create unified guestbook/feedback, audit logs, and AI chatbot query logs tables.
     */
    public function up(): void
    {
        Schema::create('feedback_entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('type', 20)->default('guestbook'); // guestbook | feedback
            $table->string('author_name', 120);
            $table->string('author_email', 160)->nullable();
            $table->unsignedTinyInteger('rating')->nullable(); // 1..5 optional for feedback
            $table->text('message');
            $table->timestamps();

            $table->index(['type', 'created_at']);
        });

        Schema::create('audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('actor_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 80);
            $table->string('entity_type', 80)->nullable();
            $table->string('entity_id', 64)->nullable();
            $table->json('old_values')->nullable();
            $table->json('new_values')->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('request_id', 64)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['action', 'created_at']);
            $table->index(['entity_type', 'entity_id']);
            $table->index('created_at');
        });

        Schema::create('ai_chat_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('role_scope', 20); // visitor | buyer | vendor | admin
            $table->string('question', 400);
            $table->string('provider', 32)->nullable();
            $table->string('model', 80)->nullable();
            $table->text('generated_sql')->nullable();
            $table->string('status', 24); // ok | out_of_scope | blocked | timeout | llm_error
            $table->unsignedInteger('row_count')->default(0);
            $table->unsignedInteger('duration_ms')->default(0);
            $table->string('ip_address', 45)->nullable();
            $table->timestamp('created_at')->useCurrent();

            $table->index(['role_scope', 'created_at']);
            $table->index(['status', 'created_at']);
        });

        if (DB::getDriverName() === 'pgsql') {
            DB::statement("ALTER TABLE feedback_entries ADD CONSTRAINT feedback_type_check CHECK (type IN ('guestbook', 'feedback'))");
            DB::statement('ALTER TABLE feedback_entries ADD CONSTRAINT feedback_rating_check CHECK (rating IS NULL OR (rating >= 1 AND rating <= 5))');
            DB::statement("ALTER TABLE ai_chat_logs ADD CONSTRAINT ai_role_scope_check CHECK (role_scope IN ('visitor', 'buyer', 'vendor', 'admin'))");
            DB::statement("ALTER TABLE ai_chat_logs ADD CONSTRAINT ai_status_check CHECK (status IN ('ok', 'out_of_scope', 'blocked', 'timeout', 'llm_error'))");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('ai_chat_logs');
        Schema::dropIfExists('audit_logs');
        Schema::dropIfExists('feedback_entries');
    }
};
