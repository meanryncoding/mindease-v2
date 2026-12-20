<?php
declare(strict_types=1);

namespace App\Controller;

use Authentication\PasswordHasher\DefaultPasswordHasher;
use Cake\Core\Configure;
use Cake\Event\EventInterface;

/**
 * Sign in, sign out and registration (Process 1.0, Register Users).
 */
class UsersController extends AppController
{
    /**
     * Invitation code that PPK gives to its counselors. To use another code, add
     * 'MindEase' => ['counselorInviteCode' => '...'] to config/app_local.php.
     */
    private const DEFAULT_INVITE_CODE = 'PPK-UITM-2026';

    public function beforeFilter(EventInterface $event): void
    {
        parent::beforeFilter($event);
        $this->Authentication->allowUnauthenticated(['login', 'register', 'registerCounselor']);
    }

    public function login()
    {
        $this->response = $this->response->withDisabledCache();
        $this->viewBuilder()->setLayout('auth');
        $result = $this->Authentication->getResult();

        if ($result !== null && $result->isValid()) {
            $role = (string)$this->Authentication->getIdentity()->get('role');

            // The account must match the workspace chosen on the form (Student or Counselor).
            if ($this->request->is('post')) {
                $chosen = (string)$this->request->getData('workspace');
                if ($chosen !== $role) {
                    $this->Authentication->logout();
                    $this->set('loginFailed', false);
                    $this->set('wrongWorkspace', $chosen === 'counselor'
                        ? __('This is not a counselor account. Choose Student to sign in.')
                        : __('This is not a student account. Choose Counselor to sign in.'));

                    return null;
                }
            }

            $home = $this->homeFor($role);
            if ($home === null) {
                $this->Authentication->logout();

                return $this->redirect('/');
            }

            return $this->redirect($home);
        }

        $this->set('loginFailed', $this->request->is('post'));
    }

    public function logout()
    {
        $this->Authentication->logout();

        return $this->redirect('/');
    }

    /**
     * The signed-in user's own profile: update details and change the password.
     * Email and student ID are shown but cannot be changed.
     */
    public function profile()
    {
        $this->response = $this->response->withDisabledCache();
        $identity = $this->Authentication->getIdentity();
        $role = (string)$identity->get('role');
        if ($role !== 'student' && $role !== 'counselor') {
            return $this->redirect('/');
        }
        $this->viewBuilder()->setLayout($role);

        $Users = $this->fetchTable('Users');
        $user = $Users->get((int)$identity->getIdentifier());
        $passwordErrors = [];
        $saved = $this->request->getQuery('saved');

        if ($this->request->is(['post', 'put'])) {
            if ($this->request->getData('form') === 'password') {
                // Change password: check the current one first.
                $current = $this->formText('current_password', false);
                $new = $this->formText('new_password', false);
                $confirm = $this->formText('new_password_confirm', false);

                if ($current === '' || !(new DefaultPasswordHasher())->check($current, (string)$user->password)) {
                    $passwordErrors['current_password'] = __('Your current password is not correct.');
                }
                if (mb_strlen($new) < 8) {
                    $passwordErrors['new_password'] = __('Password must be at least 8 characters.');
                }
                if ($new !== $confirm) {
                    $passwordErrors['new_password_confirm'] = __('The two passwords do not match.');
                }

                if ($passwordErrors === []) {
                    $user->set('password', $new);
                    if ($Users->save($user)) {
                        return $this->redirect('/profile?saved=password');
                    }
                    $passwordErrors['new_password'] = __('Your password could not be changed. Please try again.');
                }
            } else {
                // Update details: only these fields are taken from the form.
                $fields = $role === 'student'
                    ? ['name', 'faculty', 'program', 'year_of_study']
                    : ['name', 'specialisation'];
                $data = [];
                foreach ($fields as $field) {
                    $data[$field] = $this->formText($field);
                }
                $user = $Users->patchEntity($user, $data, [
                    'validate' => $role === 'student' ? 'profileStudent' : 'profileCounselor',
                    'fields' => $fields,
                ]);

                if (!$user->hasErrors() && $Users->save($user)) {
                    // Keep the name in the menu up to date.
                    $this->Authentication->setIdentity($user);

                    return $this->redirect('/profile?saved=details');
                }
            }
        }

        $this->set(compact('user', 'role', 'passwordErrors', 'saved'));

        return null;
    }

    /** Student registration form. */
    public function register()
    {
        $this->response = $this->response->withDisabledCache();
        $this->viewBuilder()->setLayout('auth');

        $signedIn = $this->redirectIfSignedIn();
        if ($signedIn !== null) {
            return $signedIn;
        }

        $Users = $this->fetchTable('Users');
        $user = $Users->newEmptyEntity();
        $saveFailed = false;

        if ($this->request->is('post')) {
            // Only these fields are taken from the form, so a visitor cannot send a role or status.
            $user = $Users->newEntity([
                'name' => $this->formText('name'),
                'email' => mb_strtolower($this->formText('email')),
                'student_id' => $this->formText('student_id'),
                'faculty' => $this->formText('faculty'),
                'program' => $this->formText('program'),
                'year_of_study' => $this->formText('year_of_study'),
                'password' => $this->formText('password', false),
                'password_confirm' => $this->formText('password_confirm', false),
            ], [
                'validate' => 'registerStudent',
                'fields' => ['name', 'email', 'password', 'student_id', 'faculty', 'program', 'year_of_study'],
            ]);

            if (!$user->getErrors()) {
                $user->role = 'student';
                $user->status = 'active';
                if ($Users->save($user)) {
                    return $this->redirect('/?registered=1');
                }
                $saveFailed = true;
            }
        }

        $this->set(compact('user', 'saveFailed'));
    }

    /** Counselor registration form. A counselor needs the invitation code from PPK. */
    public function registerCounselor()
    {
        $this->response = $this->response->withDisabledCache();
        $this->viewBuilder()->setLayout('auth');

        $signedIn = $this->redirectIfSignedIn();
        if ($signedIn !== null) {
            return $signedIn;
        }

        $Users = $this->fetchTable('Users');
        $user = $Users->newEmptyEntity();
        $saveFailed = false;

        if ($this->request->is('post')) {
            $user = $Users->newEntity([
                'name' => $this->formText('name'),
                'email' => mb_strtolower($this->formText('email')),
                'specialisation' => $this->formText('specialisation'),
                'password' => $this->formText('password', false),
                'password_confirm' => $this->formText('password_confirm', false),
            ], [
                'validate' => 'registerCounselor',
                'fields' => ['name', 'email', 'password', 'specialisation'],
            ]);

            if (!$this->inviteCodeIsValid($this->formText('invitation_code'))) {
                $user->setError('invitation_code', __('The invitation code is not correct. Please ask PPK for the code.'));
            }

            if (!$user->getErrors()) {
                $user->role = 'counselor';
                $user->status = 'active';
                if ($Users->save($user)) {
                    return $this->redirect('/?registered=1');
                }
                $saveFailed = true;
            }
        }

        $this->set(compact('user', 'saveFailed'));
    }

    /** True when the code matches PPK's invitation code (capital letters do not matter). */
    private function inviteCodeIsValid(string $code): bool
    {
        $expected = trim((string)Configure::read('MindEase.counselorInviteCode', self::DEFAULT_INVITE_CODE));
        if ($expected === '' || $code === '') {
            return false;
        }

        return hash_equals(strtoupper($expected), strtoupper($code));
    }

    /** One value from the submitted form as text, or an empty string if it is missing or not text. */
    private function formText(string $field, bool $trim = true): string
    {
        $value = $this->request->getData($field);
        if (!is_string($value)) {
            return '';
        }

        return $trim ? trim($value) : $value;
    }

    /** A signed-in user has no use for the registration pages, so send them home. */
    private function redirectIfSignedIn()
    {
        $identity = $this->Authentication->getIdentity();
        if ($identity === null) {
            return null;
        }
        $home = $this->homeFor((string)$identity->get('role'));

        return $this->redirect($home ?? '/');
    }

    private function homeFor(string $role): ?string
    {
        return match ($role) {
            'student' => '/student',
            'counselor' => '/counselor',
            'admin' => '/admin',
            default => null,
        };
    }
}