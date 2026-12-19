<?php
/**
 * GoTogether — Authentication controller
 * Path: app/Controllers/AuthController.php
 *
 * Responsibility: passenger registration, login, logout. Implements:
 *   AUTH-01 server-side validation with field errors
 *   AUTH-02 duplicate email/phone rejected (app check + DB UNIQUE backstop)
 *   AUTH-03 password_hash/password_verify only
 *   AUTH-04 session regeneration + generic "Invalid email or password"
 *   AUTH-05 suspended accounts blocked
 *   AUTH-06 POST-only, CSRF-protected logout that destroys the session
 *   AUTH-07 redirect back to the originally requested URL after login
 *
 * NOTE (approved correction): NO login throttling — deliberately removed.
 * Dependencies: User model, Validator, Session, Csrf, middleware via routes.
 */

declare(strict_types=1);

namespace App\Controllers;

use App\Core\Controller;
use App\Core\Csrf;
use App\Core\Request;
use App\Core\Response;
use App\Core\Session;
use App\Core\Validator;
use App\Models\User;

class AuthController extends Controller
{
    private User $users;

    public function __construct()
    {
        $this->users = new User();
    }

    public function showLogin(Request $request): void
    {
        $this->view('auth/login', [
            'title' => 'Sign in — GoTogether',
            'old'   => Session::pullOld(),
            'errors' => Session::pullErrors(),
        ], 'auth');
    }

    public function login(Request $request): void
    {
        $email = (string)$request->input('email', '');
        $password = (string)$request->input('password', '');

        $errors = Validator::validate(
            ['email' => $email, 'password' => $password],
            ['email' => 'required|email', 'password' => 'required']
        );

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::setOld(['email' => $email]);
            Session::flash('error', 'Please check the highlighted fields.');
            $this->redirect(url('/login'));
        }

        $user = $this->users->attempt($email, $password);

        if ($user === null) {
            // Generic message — no account enumeration (AUTH-04).
            Session::setOld(['email' => $email]);
            Session::flash('error', 'Invalid email or password.');
            $this->redirect(url('/login'));
        }

        if ($user['account_status'] !== 'active') {
            Session::flash('error', 'This account is suspended. Please contact support.');
            $this->redirect(url('/login'));
        }

        // Success: rotate session id + token, store identity in the session only.
        Session::regenerate();
        Csrf::rotate();
        Session::set('user_id', (int)$user['user_id']);
        Session::set('role', $user['role']);
        Session::set('full_name', $user['full_name']);
        $this->users->touchLogin((int)$user['user_id']);

        $intended = Session::get('intended_url');
        Session::forget('intended_url');

        if (is_string($intended) && $intended !== '' && str_starts_with($intended, '/')) {
            $this->redirect(url($intended));
        }

        $this->redirect(url(match ($user['role']) {
            'passenger'  => '/passenger/dashboard',
            'driver'     => '/driver/dashboard',
            'operations' => '/operations/dashboard',
            'admin'      => '/admin/dashboard',
            default      => '/',
        }));
    }

    public function showRegister(Request $request): void
    {
        $this->view('auth/register', [
            'title' => 'Create an account — GoTogether',
            'old'   => Session::pullOld(),
            'errors' => Session::pullErrors(),
        ], 'auth');
    }

    public function register(Request $request): void
    {
        $data = [
            'full_name' => (string)$request->input('full_name', ''),
            'email'     => (string)$request->input('email', ''),
            'phone'     => (string)$request->input('phone', ''),
            'password'  => (string)$request->input('password', ''),
            'password_confirmation' => (string)$request->input('password_confirmation', ''),
            'role'      => 'passenger', // forced — a visitor can never self-assign a role
        ];

        $errors = Validator::validate($data, [
            'full_name' => 'required|min:3|max:120',
            'email'     => 'required|email|max:190',
            'phone'     => 'required|phone',
            'password'  => 'required|min:8|max:72|matches:password_confirmation',
        ]);

        if (!isset($errors['email']) && $this->users->emailExists($data['email'])) {
            $errors['email'] = 'An account with this email already exists.';
        }
        if (!isset($errors['phone']) && $this->users->phoneExists($data['phone'])) {
            $errors['phone'] = 'An account with this phone number already exists.';
        }

        if ($errors !== []) {
            Session::setErrors($errors);
            Session::setOld(['full_name' => $data['full_name'], 'email' => $data['email'], 'phone' => $data['phone']]);
            Session::flash('error', 'Please check the highlighted fields.');
            $this->redirect(url('/register'));
        }

        $this->users->registerPassenger(
            $data['full_name'],
            $data['email'],
            $data['phone'],
            $data['password']
        );

        Session::flash('success', 'Account created. Please sign in.');
        $this->redirect(url('/login'));
    }

    public function logout(Request $request): void
    {
        // Rotate a fresh session so the login page can still show a flash message.
        Session::regenerate();
        $_SESSION = [];
        Session::flash('success', 'You have been signed out.');
        Response::redirect(url('/login'));
    }
}
