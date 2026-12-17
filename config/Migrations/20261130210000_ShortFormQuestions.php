<?php
declare(strict_types=1);

use Migrations\BaseMigration;

/**
 * Short form self-assessment: 10 questions for every student.
 *
 * - adds a Malay text column, a "scored" flag and an options column (for the choice question)
 * - inserts or updates the 10 questions by question_code
 * - retires every other question (status = inactive); nothing is deleted
 */
class ShortFormQuestions extends BaseMigration
{
    public function up(): void
    {
        $this->table('questions')
            ->addColumn('question_text_ms', 'text', ['null' => true, 'after' => 'question_text'])
            ->addColumn('is_scored', 'boolean', ['null' => false, 'default' => true, 'after' => 'max_score'])
            ->addColumn('options', 'text', ['null' => true, 'after' => 'is_scored'])
            ->update();

        $support = json_encode([
            ['value' => 'always', 'en' => 'Yes, always', 'ms' => 'Ya, sentiasa'],
            ['value' => 'sometimes', 'en' => 'Sometimes', 'ms' => 'Kadang-kadang'],
            ['value' => 'rarely', 'en' => 'Rarely', 'ms' => 'Jarang'],
            ['value' => 'alone', 'en' => 'No, I feel alone', 'ms' => 'Tidak, saya rasa keseorangan'],
        ], JSON_UNESCAPED_UNICODE);

        // code, section, order, type, max score, crisis, scored, English, Malay, options
        $rows = [
            ['A1', 'A', 1, 'scale_0_3', 3, 0, 1, 'Little interest or pleasure in doing things', 'Kurang minat atau keseronokan untuk melakukan sesuatu', null],
            ['A2', 'A', 2, 'scale_0_3', 3, 0, 1, 'Feeling down, depressed, or hopeless', 'Berasa murung, sedih atau putus asa', null],
            ['B1', 'B', 3, 'scale_0_3', 3, 0, 1, 'Feeling nervous, anxious, or on edge', 'Berasa gelisah, cemas atau tegang', null],
            ['B2', 'B', 4, 'scale_0_3', 3, 0, 1, 'Not being able to stop or control worrying', 'Tidak dapat menghentikan atau mengawal kebimbangan', null],
            ['A9', 'A', 5, 'scale_0_3', 3, 1, 1, 'Thoughts of hurting yourself or being better off dead', 'Terfikir untuk mencederakan diri sendiri atau berfikir lebih baik jika tiada lagi', null],
            ['C1', 'C', 6, 'scale_0_4', 4, 0, 1, 'Been upset because of something that happened unexpectedly', 'Berasa kecewa kerana sesuatu yang berlaku di luar jangkaan', null],
            ['C2', 'C', 7, 'scale_0_4', 4, 0, 1, 'Felt unable to control the important things in your life', 'Berasa tidak mampu mengawal perkara penting dalam hidup', null],
            ['C3', 'C', 8, 'scale_0_4', 4, 0, 1, 'Felt nervous and stressed', 'Berasa gementar dan tertekan', null],
            ['C4', 'C', 9, 'scale_0_4', 4, 0, 1, 'Felt difficulties were piling up so high you could not overcome them', 'Berasa kesukaran bertimbun sehingga tidak dapat diatasi', null],
            ['D3', 'D', 10, 'dropdown', 0, 0, 0, 'Someone to talk to when feeling down', 'Ada orang untuk berbual apabila berasa sedih', $support],
        ];

        $codes = [];
        foreach ($rows as [$code, $section, $order, $type, $max, $crisis, $scored, $en, $ms, $options]) {
            $codes[] = "'" . $this->esc($code) . "'";
            $exists = $this->fetchRow(
                "SELECT id FROM questions WHERE question_code = '" . $this->esc($code) . "'"
            );
            $optionsSql = $options === null ? 'NULL' : "'" . $this->esc($options) . "'";
            if ($exists) {
                $this->execute(
                    "UPDATE questions SET section = '{$section}', question_text = '" . $this->esc($en) . "', " .
                    "question_text_ms = '" . $this->esc($ms) . "', response_type = '{$type}', max_score = {$max}, " .
                    "is_scored = {$scored}, options = {$optionsSql}, is_crisis_trigger = {$crisis}, " .
                    "order_num = {$order}, status = 'active' WHERE question_code = '" . $this->esc($code) . "'"
                );
            } else {
                $this->execute(
                    "INSERT INTO questions (section, question_code, question_text, question_text_ms, response_type, " .
                    "max_score, is_scored, options, is_crisis_trigger, order_num, status) VALUES (" .
                    "'{$section}', '" . $this->esc($code) . "', '" . $this->esc($en) . "', '" . $this->esc($ms) . "', " .
                    "'{$type}', {$max}, {$scored}, {$optionsSql}, {$crisis}, {$order}, 'active')"
                );
            }
        }

        // Retire every question that is not part of the short form.
        $this->execute(
            "UPDATE questions SET status = 'inactive' WHERE question_code NOT IN (" . implode(', ', $codes) . ')'
        );
    }

    public function down(): void
    {
        // Only the added columns are removed. Question rows are kept as they are.
        $this->table('questions')
            ->removeColumn('options')
            ->removeColumn('is_scored')
            ->removeColumn('question_text_ms')
            ->update();
    }

    private function esc(string $value): string
    {
        return str_replace(['\\', "'"], ['\\\\', "''"], $value);
    }
}