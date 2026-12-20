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
        $assessments = $this->studentAssessments()
            ->limit(self::CHART_POINTS)
            ->all()
            ->toList();
        $assessments = array_reverse($assessments);

        $this->set(compact('assessments'));

        return null;
    }

    /** All past assessment results of the signed-in student, newest first. */
    public function results()
    {
        $this->viewBuilder()->setLayout('student');

        $redirect = $this->guard('student');
        if ($redirect !== null) {
            return $redirect;
        }

        $assessments = $this->studentAssessments()->all()->toList();
        $this->set(compact('assessments'));

        return null;
    }

    /** Helplines, PPK support and how MindEase keeps information private. */
    public function support()
    {
        $this->viewBuilder()->setLayout('student');

        return $this->guard('student');
    }

    /** A short guided breathing exercise. */
    public function breathing()
    {
        $this->viewBuilder()->setLayout('student');

        return $this->guard('student');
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
     * Assessments of the signed-in student, newest first.
     */
    private function studentAssessments(): \Cake\ORM\Query\SelectQuery
    {
        return $this->fetchTable('Assessments')->find()
            ->select(['id', 'emotional_score', 'stress_score', 'emotional_band', 'stress_band', 'risk_level', 'created'])
            ->where(['student_id' => (int)$this->Authentication->getIdentity()->getIdentifier()])
            ->orderBy(['created' => 'DESC', 'id' => 'DESC']);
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