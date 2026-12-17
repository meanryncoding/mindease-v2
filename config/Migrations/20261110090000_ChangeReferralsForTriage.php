<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * A referral now hands a pending request to a colleague, who accepts or declines it.
 * The colleague's reply is stored with the referral, and the old "booked appointment" link goes.
 */
class ChangeReferralsForTriage extends BaseMigration
{
    public function up(): void
    {
        // "booked" no longer exists as a referral status.
        $this->execute("UPDATE referrals SET status = 'accepted' WHERE status = 'booked'");

        $this->table('referrals')
            ->dropForeignKey('booked_appointment_id')
            ->removeColumn('booked_appointment_id')
            ->addColumn('counselor_note', 'text', ['null' => true, 'default' => null, 'after' => 'reason'])
            ->update();
    }

    public function down(): void
    {
        $row = $this->fetchRow(
            "SELECT COLUMN_TYPE AS column_type FROM information_schema.COLUMNS
             WHERE TABLE_SCHEMA = DATABASE() AND TABLE_NAME = 'appointments' AND COLUMN_NAME = 'id'"
        );
        $columnType = strtolower((string)(is_array($row) ? ($row['column_type'] ?? $row[0] ?? '') : ''));

        $this->table('referrals')
            ->removeColumn('counselor_note')
            ->addColumn(
                'booked_appointment_id',
                str_contains($columnType, 'bigint') ? 'biginteger' : 'integer',
                ['signed' => !str_contains($columnType, 'unsigned'), 'null' => true, 'default' => null],
            )
            ->addForeignKey('booked_appointment_id', 'appointments', 'id', ['delete' => 'SET_NULL', 'update' => 'NO_ACTION'])
            ->update();
    }
}