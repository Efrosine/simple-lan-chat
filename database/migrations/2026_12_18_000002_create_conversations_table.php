<?php

use Illuminate\\Database\\Migrations\\Migration;
use Illuminate\\Database\\Schema\\Blueprint;
use Illuminate\\Support\\Facades\\DB;
use Illuminate\\Support\\Facades\\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_low_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('user_high_id')->constrained('users')->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_low_id', 'user_high_id']);
        });

        if (DB::getDriverName() === 'mysql') {
            DB::statement(
                'ALTER TABLE conversations ADD CONSTRAINT conversations_user_pair_order_check CHECK (user_low_id < user_high_id)'
            );

            return;
        }

        if (DB::getDriverName() === 'sqlite') {
            DB::unprepared(<<<'SQL'
                CREATE TRIGGER conversations_user_pair_order_insert
                BEFORE INSERT ON conversations
                FOR EACH ROW
                WHEN NEW.user_low_id >= NEW.user_high_id
                BEGIN
                    SELECT RAISE(ABORT, 'conversation user IDs must be ordered');
                END
            SQL);

            DB::unprepared(<<<'SQL'
                CREATE TRIGGER conversations_user_pair_order_update
                BEFORE UPDATE OF user_low_id, user_high_id ON conversations
                FOR EACH ROW
                WHEN NEW.user_low_id >= NEW.user_high_id
                BEGIN
                    SELECT RAISE(ABORT, 'conversation user IDs must be ordered');
                END
            SQL);

            return;
        }

        throw new RuntimeException('Unsupported database driver for conversation pair ordering.');
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
