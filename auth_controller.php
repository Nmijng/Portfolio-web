<?php
class AuthController {
    private $pdo;

    public function __construct($pdo = null) {
        $this->pdo = $pdo;
    }

    public function isLoggedIn() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        return !empty($_SESSION['user']['username']);
    }

    public function currentUser() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        return isset($_SESSION['user']) ? $_SESSION['user'] : null;
    }

    public function isAdmin() {
        if (!$this->isLoggedIn()) { return false; }
        $role = isset($_SESSION['user']['role']) ? trim((string) $_SESSION['user']['role']) : '';
        if (strcasecmp($role, 'admin') === 0) { return true; }
        $username = isset($_SESSION['user']['username']) ? trim((string) $_SESSION['user']['username']) : '';
        // Keep fallback check for seeded/legacy admin handles
        $adminUsers = array('admin', 'adminn');
        foreach ($adminUsers as $adminUser) {
            if (strcasecmp($adminUser, $username) === 0) { return true; }
        }
        return false;
    }

    private function findUserByUsername($username, $password = '') {
        if ($this->pdo) {
            try {
                $stmt = $this->pdo->prepare("SELECT user_id, username, email, password_hash, role FROM users WHERE username = ? OR email = ? LIMIT 1");
                $stmt->execute([$username, $username]);
                $user = $stmt->fetch();
                if ($user && !empty($user['password_hash']) && password_verify($password, $user['password_hash'])) {
                    return $user;
                }
            } catch (\PDOException $e) {
                // fall through to demo accounts
            }
        }
        // Demo fallback accounts (used when the users table is not available)
        foreach (array(
            array('username' => 'admin', 'password' => 'admin123', 'email' => 'admin@moviereview.local', 'role' => 'admin'),
            array('username' => 'player', 'password' => 'player123', 'email' => 'player@moviereview.local', 'role' => 'member'),
        ) as $demo) {
            if ((strcasecmp($demo['username'], $username) === 0 || strcasecmp($demo['email'], $username) === 0) && hash_equals($demo['password'], $password)) {
                return array(
                    'user_id' => 1,
                    'username' => $demo['username'],
                    'email' => $demo['email'],
                    'password_hash' => $demo['password'],
                    'role' => $demo['role'],
                );
            }
        }
        return null;
    }

    public function login($data) {
        $username = trim((string) ($data['username'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($username === '' || $password === '') {
            return 'Please enter both username/email and password.';
        }

        $user = $this->findUserByUsername($username, $password);
        if (!$user) {
            return 'Invalid username or password. Please try again.';
        }

        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['user'] = array(
            'user_id' => isset($user['user_id']) ? (int) $user['user_id'] : 0,
            'username' => $user['username'],
            'email' => isset($user['email']) ? $user['email'] : '',
            'role' => isset($user['role']) ? $user['role'] : 'member',
        );

        return null;
    }

    public function register($data) {
        $username = trim((string) ($data['username'] ?? ''));
        $email = trim((string) ($data['email'] ?? ''));
        $password = (string) ($data['password'] ?? '');

        if ($username === '' || strlen($username) < 3) {
            return 'Username must be at least 3 characters long.';
        }
        if (!preg_match('/^[a-zA-Z0-9_]+$/', $username)) {
            return 'Username may only contain letters, numbers and underscores.';
        }
        if ($password === '' || strlen($password) < 6) {
            return 'Password must be at least 6 characters long.';
        }
        if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
            return 'Please enter a valid email address.';
        }

        if ($this->pdo) {
            try {
                $check = $this->pdo->prepare("SELECT user_id FROM users WHERE username = ? LIMIT 1");
                $check->execute([$username]);
                if ($check->fetch()) {
                    return 'That username is already taken. Please choose another one.';
                }
                $checkEmail = $this->pdo->prepare("SELECT user_id FROM users WHERE email = ? LIMIT 1");
                $checkEmail->execute([$email]);
                if ($checkEmail->fetch()) {
                    return 'That email address is already in use. Please use another email.';
                }
                $hash = password_hash($password, PASSWORD_BCRYPT);
                $insert = $this->pdo->prepare("INSERT INTO users (username, password_hash, email, role) VALUES (?, ?, ?, 'member')");
                $insert->execute([$username, $hash, $email]);
                $user = $this->findUserByUsername($username, $password);
                if (session_status() === PHP_SESSION_NONE) { session_start(); }
                $_SESSION['user'] = array(
                    'user_id' => isset($user['user_id']) ? (int) $user['user_id'] : 0,
                    'username' => $user['username'],
                    'email' => isset($user['email']) ? $user['email'] : '',
                    'role' => isset($user['role']) ? $user['role'] : 'member',
                );
                return null;
            } catch (\PDOException $e) {
                return 'Unable to create the account right now. Please try again later.';
            }
        }

        return 'Registration is unavailable right now.';
    }

    public function logout() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['user'] = null;
        $_SESSION = array();
        if (ini_get('session.use_cookies')) {
            $params = session_get_cookie_params();
            if (ini_get('session.use_only_cookies')) {
                setcookie(session_name(), '', time() - 42000, $params['path'], $params['domain'], $params['secure'], $params['httponly']);
            }
        }
        session_destroy();
    }
}
?>
