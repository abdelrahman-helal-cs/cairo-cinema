<?php
declare(strict_types=1);

namespace App\Controllers;

use App\Core\Auth;
use App\Core\Controller;
use App\Core\Flash;
use App\Services\AuthService;

final class AuthController extends Controller
{
    public function showLogin(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::homePath());
        }
        $this->view('auth/login', ['title' => 'Sign in']);
    }

    public function login(): void
    {
        $this->requirePost();
        $service = new AuthService();
        $result  = $service->login((string) $this->input('email', ''), (string) $this->input('password', ''));

        if (!$result['ok']) {
            Flash::set('error', $result['message']);
            $this->view('auth/login', ['title' => 'Sign in', 'email' => $this->input('email', '')]);
            return;
        }

        $intended = $_SESSION['intended'] ?? null;
        unset($_SESSION['intended']);
        Flash::set('success', 'Welcome back, ' . $result['user']['name'] . '.');

        if (is_string($intended) && $intended !== '' && strpos($intended, 'logout') === false) {
            $base = \App\Core\App::$base;
            $path = $intended;
            if ($base !== '' && strpos($path, $base) === 0) {
                $path = substr($path, strlen($base));
            }
            redirect(ltrim($path, '/'));
        }
        $this->redirect(Auth::homePath());
    }

    public function showRegister(): void
    {
        if (Auth::check()) {
            $this->redirect(Auth::homePath());
        }
        $this->view('auth/register', ['title' => 'Create an account']);
    }

    public function register(): void
    {
        $this->requirePost();
        $service = new AuthService();
        $result  = $service->register([
            'name'     => (string) $this->input('name', ''),
            'email'    => (string) $this->input('email', ''),
            'phone'    => (string) $this->input('phone', ''),
            'password' => (string) $this->input('password', ''),
        ]);

        if (!$result['ok']) {
            $this->view('auth/register', [
                'title'  => 'Create an account',
                'errors' => $result['errors'],
                'old'    => ['name' => $this->input('name', ''), 'email' => $this->input('email', ''), 'phone' => $this->input('phone', '')],
            ]);
            return;
        }

        $login = $service->login((string) $this->input('email', ''), (string) $this->input('password', ''));
        Flash::set('success', 'Your account is ready. Pick a movie and book your seats.');
        $this->redirect($login['ok'] ? Auth::homePath() : 'login');
    }

    public function logout(): void
    {
        $this->requirePost();
        Auth::logout();
        Flash::set('success', 'You have been signed out.');
        $this->redirect('movies');
    }
}
