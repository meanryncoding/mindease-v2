<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Stores each completed self-assessment.
 *
 * assessments        one row per student attempt: the scores, bands and risk level worked out on submit
 * assessment_answers one row per question answered in that attempt
 *
 * Scores are saved with the attempt, so a later change to the scoring rules never rewrites old results.
 */
class CreateAssessments extends BaseMigration
{
    public function up(): void
    {
        $users = $this->keyColumn('users');

        $this->table('assessments')
            ->addColumn('student_id', $users[0], $users[1])
            ->addColumn('depression_score', 'smallinteger', ['default' => 0])   // A1 + A2, 0 to 6
            ->addColumn('anxiety_score', 'smallinteger', ['default' => 0])      // B1 + B2, 0 to 6
            ->addColumn('emotional_score', 'smallinteger', ['default' => 0])    // A1 + A2 + B1 + B2, 0 to 12
            ->addColumn('emotional_band', 'string', ['limit' => 20])            // normal, mild, moderate, severe
            ->addColumn('stress_score', 'smallinteger', ['default' => 0])       // C1 to C4, 0 to 16
            ->addColumn('stress_band', 'string', ['limit' => 20])               // low, moderate, high
            ->addColumn('risk_level', 'string', ['limit' => 20])                // low, mild, moderate, high, crisis
            ->addColumn('crisis_flag', 'boolean', ['default' => false])         // A9 answered 1 or more
            ->addColumn('support_answer', 'string', ['limit' => 30, 'null' => true, 'default' => null]) // D3, context only
            ->addColumn('created', 'datetime')
            ->addColumn('modified', 'datetime')
            ->addIndex(['student_id', 'created'])
            ->addIndex(['risk_level'])
            ->addForeignKey('student_id', 'users', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
            ->create();

        $assessments = $this->keyColumn('assessments');
        $questions = $this->keyColumn('questions');

        $this->table('assessment_answers')
            ->addColumn('assessment_id', $assessments[0], $assessments[1])
            ->addColumn('question_id', $questions[0], $questions[1])
            ->addColumn('score', 'smallinteger', ['null' => true, 'default' => null])               // scored questions
            ->addColumn('answer_value', 'string', ['limit' => 30, 'null' => true, 'default' => null]) // choice questions
            ->addColumn('created', 'datetime')
            ->addIndex(['assessment_id', 'question_id'], ['unique' => true])
            ->addIndex(['question_id'])
            ->addForeignKey('assessment_id', 'assessments', 'id', ['delete' => 'CASCADE', 'update' => 'NO_ACTION'])
            ->addForeignKey('question_id', 'questions', 'id', ['delete' => 'RESTRICT', 'update' => 'NO_ACTION'])
            ->create();
    }

    public function down(): void
    {
        $this->table('assessment_answers')->drop()->save();
        $this->table('assessments')->drop()->save();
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