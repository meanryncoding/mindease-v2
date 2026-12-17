<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Questions of the wellness self-assessment (D2 in the DFD).
 *
 * Only the 10 short-form questions are active; older questions are kept as inactive.
 */
class QuestionsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('questions');
        $this->setDisplayField('question_code');
        $this->setPrimaryKey('id');

        $this->hasMany('AssessmentAnswers', [
            'foreignKey' => 'question_id',
        ]);
    }
}