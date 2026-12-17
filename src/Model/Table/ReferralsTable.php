<?php
declare(strict_types=1);

namespace App\Model\Table;

use App\Model\Enum\ReferralStatus;
use Cake\Database\Schema\TableSchemaInterface;
use Cake\Database\Type\EnumType;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Referrals of a student from one counselor to another.
 */
class ReferralsTable extends Table
{
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('referrals');
        $this->setDisplayField('id');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        $this->belongsTo('Students', [
            'className' => 'Users',
            'foreignKey' => 'student_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('FromCounselors', [
            'className' => 'Users',
            'foreignKey' => 'from_counselor_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('ToCounselors', [
            'className' => 'Users',
            'foreignKey' => 'to_counselor_id',
            'joinType' => 'INNER',
        ]);
        $this->belongsTo('Appointments', [
            'foreignKey' => 'appointment_id',
            'joinType' => 'INNER',
        ]);
    }

    /** Map the status column to the ReferralStatus enum. */
    public function getSchema(): TableSchemaInterface
    {
        return parent::getSchema()->setColumnType('status', EnumType::from(ReferralStatus::class));
    }

    /** Validates what the referring counselor types on the referral form. */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->requirePresence('reason', 'create', __('Please tell the student why you suggest this.'))
            ->notEmptyString('reason', __('Please tell the student why you suggest this.'))
            ->maxLength('reason', 500, __('Please keep this under 500 characters.'));

        return $validator;
    }
}