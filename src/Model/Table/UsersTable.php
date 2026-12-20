<?php
declare(strict_types=1);

namespace App\Model\Table;

use Cake\ORM\Query\SelectQuery;
use Cake\ORM\RulesChecker;
use Cake\ORM\Table;
use Cake\Validation\Validator;

/**
 * Users Model
 *
 * @method \App\Model\Entity\User newEmptyEntity()
 * @method \App\Model\Entity\User newEntity(array $data, array $options = [])
 * @method array<\App\Model\Entity\User> newEntities(array $data, array $options = [])
 * @method \App\Model\Entity\User get(mixed $primaryKey, array|string $finder = 'all', \Psr\SimpleCache\CacheInterface|string|null $cache = null, \Closure|string|null $cacheKey = null, mixed ...$args)
 * @method \App\Model\Entity\User findOrCreate($search, ?callable $callback = null, array $options = [])
 * @method \App\Model\Entity\User patchEntity(\Cake\Datasource\EntityInterface $entity, array $data, array $options = [])
 * @method array<\App\Model\Entity\User> patchEntities(iterable $entities, array $data, array $options = [])
 * @method \App\Model\Entity\User|false save(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method \App\Model\Entity\User saveOrFail(\Cake\Datasource\EntityInterface $entity, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User>|false saveMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User> saveManyOrFail(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User>|false deleteMany(iterable $entities, array $options = [])
 * @method iterable<\App\Model\Entity\User>|\Cake\Datasource\ResultSetInterface<\App\Model\Entity\User> deleteManyOrFail(iterable $entities, array $options = [])
 *
 * @mixin \Cake\ORM\Behavior\TimestampBehavior
 */
class UsersTable extends Table
{
    /**
     * Initialize method
     *
     * @param array<string, mixed> $config The configuration for the Table.
     * @return void
     */
    public function initialize(array $config): void
    {
        parent::initialize($config);

        $this->setTable('users');
        $this->setDisplayField('name');
        $this->setPrimaryKey('id');

        $this->addBehavior('Timestamp');

        // Appointments, availability slots and notifications
        $this->hasMany('StudentAppointments', [
            'className' => 'Appointments',
            'foreignKey' => 'student_id',
        ]);
        $this->hasMany('CounselorAppointments', [
            'className' => 'Appointments',
            'foreignKey' => 'counselor_id',
        ]);
        $this->hasMany('CounselorAvailability', ['foreignKey' => 'counselor_id']);
        $this->hasMany('Notifications', ['foreignKey' => 'user_id']);
    }

    /**
     * Default validation rules.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationDefault(Validator $validator): Validator
    {
        $validator
            ->scalar('name')
            ->maxLength('name', 100)
            ->requirePresence('name', 'create')
            ->notEmptyString('name');

        $validator
            ->email('email')
            ->requirePresence('email', 'create')
            ->notEmptyString('email')
            ->add('email', 'unique', ['rule' => 'validateUnique', 'provider' => 'table']);

        $validator
            ->scalar('password')
            ->maxLength('password', 255)
            ->requirePresence('password', 'create')
            ->notEmptyString('password');

        $validator
            ->scalar('role')
            ->maxLength('role', 20)
            ->notEmptyString('role');

        $validator
            ->scalar('status')
            ->maxLength('status', 20)
            ->notEmptyString('status');

        $validator
            ->scalar('student_id')
            ->maxLength('student_id', 20)
            ->allowEmptyString('student_id');

        $validator
            ->scalar('faculty')
            ->maxLength('faculty', 100)
            ->allowEmptyString('faculty');

        $validator
            ->scalar('program')
            ->maxLength('program', 100)
            ->allowEmptyString('program');

        $validator
            ->integer('year_of_study')
            ->allowEmptyString('year_of_study');

        $validator
            ->scalar('specialisation')
            ->maxLength('specialisation', 100)
            ->allowEmptyString('specialisation');

        return $validator;
    }

    /**
     * Rules for the student registration form (Process 1.0, Register Users).
     *
     * Used with newEntity($data, ['validate' => 'registerStudent']).
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationRegisterStudent(Validator $validator): Validator
    {
        $validator = $this->signUpRules($validator);

        $validator
            ->requirePresence('student_id', 'create', __('Please enter your student ID.'))
            ->notEmptyString('student_id', __('Please enter your student ID.'))
            ->regex('student_id', '/^\d{10}$/', __('Student ID must be 10 digits, for example 2024123456.'))
            ->add('student_id', 'unique', [
                'rule' => 'validateUnique',
                'provider' => 'table',
                'message' => __('This student ID is already registered.'),
            ]);

        $validator
            ->requirePresence('faculty', 'create', __('Please enter your faculty.'))
            ->notEmptyString('faculty', __('Please enter your faculty.'));

        $validator
            ->requirePresence('program', 'create', __('Please enter your program.'))
            ->notEmptyString('program', __('Please enter your program.'));

        $validator
            ->requirePresence('year_of_study', 'create', __('Please choose your year of study.'))
            ->notEmptyString('year_of_study', __('Please choose your year of study.'))
            ->range('year_of_study', [1, 8], __('Please choose your year of study.'));

        return $validator;
    }

    /**
     * Rules for the counselor registration form. The invitation code is checked in the controller.
     *
     * Used with newEntity($data, ['validate' => 'registerCounselor']).
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationRegisterCounselor(Validator $validator): Validator
    {
        $validator = $this->signUpRules($validator);

        $validator
            ->requirePresence('specialisation', 'create', __('Please enter your specialisation.'))
            ->notEmptyString('specialisation', __('Please enter your specialisation.'));

        return $validator;
    }

    /**
     * Rules for a student updating their own profile. Email and student ID cannot be changed here.
     *
     * Used with patchEntity($user, $data, ['validate' => 'profileStudent']).
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationProfileStudent(Validator $validator): Validator
    {
        $validator = $this->validationDefault($validator);

        $validator->notEmptyString('name', __('Please enter your full name.'));
        $validator->notEmptyString('faculty', __('Please enter your faculty.'));
        $validator->notEmptyString('program', __('Please enter your program.'));
        $validator
            ->notEmptyString('year_of_study', __('Please choose your year of study.'))
            ->range('year_of_study', [1, 8], __('Please choose your year of study.'));

        return $validator;
    }

    /**
     * Rules for a counselor updating their own profile.
     *
     * Used with patchEntity($user, $data, ['validate' => 'profileCounselor']).
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    public function validationProfileCounselor(Validator $validator): Validator
    {
        $validator = $this->validationDefault($validator);

        $validator->notEmptyString('name', __('Please enter your full name.'));
        $validator->notEmptyString('specialisation', __('Please enter your specialisation.'));

        return $validator;
    }

    /**
     * Rules both registration forms share: a name, a new email address and a confirmed password.
     *
     * @param \Cake\Validation\Validator $validator Validator instance.
     * @return \Cake\Validation\Validator
     */
    private function signUpRules(Validator $validator): Validator
    {
        $validator = $this->validationDefault($validator);

        // The default email rules are replaced by the same rules with friendlier messages.
        $validator->remove('email', 'email');
        $validator->remove('email', 'unique');

        $validator
            ->requirePresence('name', 'create', __('Please enter your full name.'))
            ->notEmptyString('name', __('Please enter your full name.'));

        $validator
            ->requirePresence('email', 'create', __('Please enter your email address.'))
            ->notEmptyString('email', __('Please enter your email address.'))
            ->email('email', false, __('Please enter a valid email address.'))
            ->add('email', 'unique', [
                'rule' => 'validateUnique',
                'provider' => 'table',
                'message' => __('This email address is already registered.'),
            ]);

        $validator
            ->requirePresence('password', 'create', __('Please enter a password.'))
            ->notEmptyString('password', __('Please enter a password.'))
            ->minLength('password', 8, __('Password must be at least 8 characters.'));

        $validator
            ->requirePresence('password_confirm', 'create', __('Please repeat the password.'))
            ->notEmptyString('password_confirm', __('Please repeat the password.'))
            ->sameAs('password_confirm', 'password', __('The two passwords do not match.'));

        return $validator;
    }

    /**
     * Returns a rules checker object that will be used for validating
     * application integrity.
     *
     * @param \Cake\ORM\RulesChecker $rules The rules object to be modified.
     * @return \Cake\ORM\RulesChecker
     */
    public function buildRules(RulesChecker $rules): RulesChecker
    {
        $rules->add($rules->isUnique(['email']), ['errorField' => 'email']);

        return $rules;
    }
}