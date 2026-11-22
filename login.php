<?php include 'templates/header.php'; ?>

<section class="auth-container">
    <div class="auth-card">
        <h2 class="auth-title">Welcome Back</h2>
        <p class="auth-sub">Log in to MovieReview to rate, review, and bookmark movies.</p>

        <?php if (!empty($loginError)): ?>
            <div class="alert error" role="alert">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                <div>
                    <strong>Login failed:</strong> <?php echo htmlspecialchars($loginError); ?>
                </div>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="index.php?action=login">
            <div class="form-group">
                <label for="loginUsername">Username or Email</label>
                <input type="text" id="loginUsername" name="username" required autofocus placeholder="Username or email" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="loginPassword">Password</label>
                <input type="password" id="loginPassword" name="password" required placeholder="Your password">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Login</button>
            </div>
        </form>

        <p class="auth-switch">New to MovieReview? <a href="index.php?action=register">Create an account</a></p>

        <div class="auth-demo-hint">
            <strong><i class="fas fa-key" aria-hidden="true"></i> Demo Credentials:</strong>
            <div>Admin: <code>admin</code> / <code>admin123</code></div>
            <div>Player: <code>player</code> / <code>player123</code></div>
        </div>
    </div>
</section>
<?php include 'templates/footer.php'; ?>
