<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * A counselor refers a student to a colleague.
 *
 * One row per referral. It also serves as the audit trail for referrals: who referred whom,
 * to whom, when, and how it ended. Clinical notes are never copied here.
 */
class CreateReferrals extends BaseMigration
{
    public function up(): void
    {
        $users = $this->keyColumn('users');
        $appointments = $this->keyColumn('appointments');

        $this->table('referrals')
            ->addColumn('student_id', $users[0], $users[1])
            ->addColumn('from_counselor_id', $users[0], $users[1])
            ->addColumn('to_counselor_id', $users[0], $users[1])
            ->addColumn('appointment_id', $appointments[0], $appointments[1])
            ->addColumn('reason', 'text')
            ->addColumn('status', 'string', ['limit' => 20, 'default' => 'pending'])
            ->addColumn('responded_at', 'datetime', ['null' => true, 'default' => null])
            ->addColumn('booked_appointment_id', $appointments[0], $appointments[1] + ['null' => true, 'default' => null])
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addIndex(['student_id', 'status'])
            ->addIndex(['to_counselor_id', 'status'])
            ->addIndex(['from_counselor_id', 'status'])
            ->addIndex(['appointment_id'])
            ->addForeignKey('student_id', 'users', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
            ->addForeignKey('from_counselor_id', 'users', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
            ->addForeignKey('to_counselor_id', 'users', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
            ->addForeignKey('appointment_id', 'appointments', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
            ->addForeignKey('booked_appointment_id', 'appointments', 'id', ['delete' => 'SET_NULL', 'update' => 'NO_ACTION'])
            ->create();
    }

    public function down(): void
    {
        $this->table('referrals')->drop()->save();
    }

    /**
     * Type and options for a foreign key column that must match `<table>.id` exactly
     * (signed or unsigned, int or bigint).
     *
     * @return array{0: string, 1: array<string, mixed>}
     */
    private function keyColumn(string $table): array
    {
        $row = $this->fetchRow(
            "SELECT COLUMN_TYPE AS column_type FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = '{$table}' AND COLUMN_NAME = 'id'"
        );
        $columnType = strtolower((string)(is_array($row) ? ($row['column_type'] ?? $row[0] ?? '') : ''));

        return [
            str_contains($columnType, 'bigint') ? 'biginteger' : 'integer',
            ['signed' => !str_contains($columnType, 'unsigned')],
        ];
    }
}