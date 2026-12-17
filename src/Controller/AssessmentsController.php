<?php
declare(strict_types=1);

namespace App\Controller;

use App\Service\AssessmentScorer;
use Cake\Datasource\EntityInterface;
use Cake\Event\EventInterface;
use Cake\Http\Exception\NotFoundException;
use Cake\I18n\DateTime;
use Cake\I18n\I18n;
use InvalidArgumentException;

/**
 * Student side of the wellness self-assessment: answer 10 questions, see the result.
 */
class AssessmentsController extends AppController
{
    /** The 10 questions of the short form. */
    private const CODES = ['A1', 'A2', 'B1', 'B2', 'A9', 'C1', 'C2', 'C3', 'C4', 'D3'];

    public function beforeFilter(EventInterface $event)
    {
        parent::beforeFilter($event);

        $identity = $this->Authentication->getIdentity();
        if ($identity === null || $identity->get('role') !== 'student') {
            return $this->redirect('/');
        }
        $this->viewBuilder()->setLayout('student');

        return null;
    }

    /** Show the questions, and save the answers when they are submitted. */
    public function take()
    {
        $questions = $this->activeQuestions();
        if (count($questions) !== count(self::CODES)) {
            throw new NotFoundException(__('The assessment is not available right now.'));
        }

        $old = [];
        $error = null;
        if ($this->request->is('post')) {
            $old = (array)$this->request->getData('answers');
            try {
                $assessment = $this->saveAssessment($questions, $old);

                return $this->redirect('/student/assessment/' . $assessment->id);
            } catch (InvalidArgumentException $e) {
                $error = __('Please answer every question before you continue.');
            }
        }

        $latest = $this->fetchTable('Assessments')->find()
            ->where(['student_id' => $this->studentId()])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC'])
            ->first();
        $ms = $this->isMalay();

        $this->set(compact('questions', 'old', 'error', 'latest', 'ms'));

        return null;
    }

    /** Show one result. A student can only open their own. */
    public function result(string $id): void
    {
        $assessment = $this->fetchTable('Assessments')->find()
            ->where(['id' => (int)$id, 'student_id' => $this->studentId()])
            ->first();
        if ($assessment === null) {
            throw new NotFoundException();
        }

        $this->set(compact('assessment'));
    }

    /**
     * Score the answers and save the assessment with its answers in one transaction.
     *
     * @param list<\Cake\Datasource\EntityInterface> $questions
     * @param array<string, mixed> $input Posted answers, by question code
     * @throws \InvalidArgumentException when an answer is missing or not valid
     */
    private function saveAssessment(array $questions, array $input): EntityInterface
    {
        $answers = [];
        foreach ($questions as $question) {
            $code = (string)$question->question_code;
            $answers[$code] = $input[$code] ?? null;
        }
        $result = (new AssessmentScorer())->score($answers);

        $Assessments = $this->fetchTable('Assessments');
        $Answers = $this->fetchTable('AssessmentAnswers');
        $now = DateTime::now();

        return $Assessments->getConnection()->transactional(
            function () use ($Assessments, $Answers, $questions, $answers, $result, $now): EntityInterface {
                $assessment = $Assessments->newEmptyEntity();
                $assessment->set([
                    'student_id' => $this->studentId(),
                    'depression_score' => $result['depression_score'],
                    'anxiety_score' => $result['anxiety_score'],
                    'emotional_score' => $result['emotional_score'],
                    'emotional_band' => $result['emotional_band'],
                    'stress_score' => $result['stress_score'],
                    'stress_band' => $result['stress_band'],
                    'risk_level' => $result['risk_level'],
                    'crisis_flag' => $result['crisis_flag'],
                    'support_answer' => $result['support_answer'],
                    'created' => $now,
                    'modified' => $now,
                ]);
                $Assessments->saveOrFail($assessment);

                foreach ($questions as $question) {
                    $value = $answers[(string)$question->question_code];
                    $row = $Answers->newEmptyEntity();
                    $row->set([
                        'assessment_id' => $assessment->id,
                        'question_id' => $question->id,
                        'score' => $question->is_scored ? (int)$value : null,
                        'answer_value' => $question->is_scored || $value === '' ? null : $value,
                        'created' => $now,
                    ]);
                    $Answers->saveOrFail($row);
                }

                return $assessment;
            },
        );
    }

    /**
     * The active questions of the short form, in the order they are shown.
     *
     * @return list<\Cake\Datasource\EntityInterface>
     */
    private function activeQuestions(): array
    {
        return $this->fetchTable('Questions')->find()
            ->where(['status' => 'active', 'question_code IN' => self::CODES])
            ->orderBy(['order_num' => 'ASC'])
            ->all()
            ->toList();
    }

    private function isMalay(): bool
    {
        return str_starts_with(strtolower(I18n::getLocale()), 'ms');
    }

    private function studentId(): int
    {
        return (int)$this->Authentication->getIdentity()->getIdentifier();
    }
}