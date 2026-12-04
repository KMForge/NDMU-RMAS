<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::statement('ALTER TABLE title_presentations ADD CONSTRAINT title_presentations_approved_number_check CHECK (approved_title_number IS NULL OR approved_title_number BETWEEN 1 AND 3)');
        DB::statement(<<<'SQL'
            ALTER TABLE research_group_adviser_change_requests
                ADD CONSTRAINT adviser_change_status_check CHECK (status IN ('submitted', 'approved', 'rejected', 'cancelled')),
                ADD CONSTRAINT adviser_change_distinct_advisers_check CHECK (previous_adviser_id <> requested_adviser_id),
                ADD UNIQUE INDEX adviser_change_one_pending_per_group ((CASE WHEN status = 'submitted' THEN research_class_group_id END))
            SQL);

        foreach (['UPDATE', 'DELETE'] as $operation) {
            DB::unprepared("CREATE TRIGGER audit_logs_block_{$operation} BEFORE {$operation} ON audit_logs FOR EACH ROW SIGNAL SQLSTATE '45000' SET MESSAGE_TEXT = 'audit logs are append-only'");
        }
    }

    public function down(): void
    {
        if (DB::getDriverName() !== 'mysql') {
            return;
        }

        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_block_UPDATE');
        DB::unprepared('DROP TRIGGER IF EXISTS audit_logs_block_DELETE');
        DB::statement(<<<'SQL'
            ALTER TABLE research_group_adviser_change_requests
                DROP INDEX adviser_change_one_pending_per_group,
                DROP CHECK adviser_change_distinct_advisers_check,
                DROP CHECK adviser_change_status_check
            SQL);
        DB::statement('ALTER TABLE title_presentations DROP CHECK title_presentations_approved_number_check');
    }
};
