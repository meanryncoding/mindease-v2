<?php
declare(strict_types=1);

namespace App\Controller;

class DashboardController extends AppController
{
    /** How many past assessments the student dashboard chart shows. */
    private const CHART_POINTS = 8;

    public function student()
    {
        $this->viewBuilder()->setLayout('student');

        $redirect = $this->guard('student');
        if ($redirect !== null) {
            return $redirect;
        }

        // The student's latest assessments, oldest first, for the wellbeing chart.
        $assessments = $this->fetchTable('Assessments')->find()
            ->select(['id', 'emotional_score', 'stress_score', 'risk_level', 'created'])
            ->where(['student_id' => (int)$this->Authentication->getIdentity()->getIdentifier()])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC'])
            ->limit(self::CHART_POINTS)
            ->all()
            ->toList();
        $assessments = array_reverse($assessments);

        $this->set(compact('assessments'));

        return null;
    }

    public function counselor()
    {
        return $this->guard('counselor');
    }

    public function admin()
    {
        return $this->guard('admin');
    }

    /**
     * Send the user back to the front page when their role does not match the page.
     */
    private function guard(string $role)
    {
        if ($this->Authentication->getIdentity()->get('role') !== $role) {
            return $this->redirect('/');
        }

        return null;
    }
}