<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Table;

/**
 * Completed self-assessments (D5 in the DFD): one row per student attempt.
 *
 * The controller sets `created` and `modified` itself, so no Timestamp behaviour is added.
 */
class AssessmentsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('assessments');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->belongsTo('Students', [
            'className' => 'Users',
            'foreignKey' => 'student_id',
            'joinType' => 'INNER',
        ]);
        $this->hasMany('AssessmentAnswers', [
            'foreignKey' => 'assessment_id',
            'dependent' => true,
        ]);
    }
}