<?php include 'templates/header.php'; ?>

<section class="auth-container">
    <div class="auth-card">
        <h2 class="auth-title">Join MovieReview</h2>
        <p class="auth-sub">Create an account to start rating and reviewing movies.</p>

        <?php if (!empty($registerError)): ?>
            <div class="alert error" role="alert">
                <i class="fas fa-exclamation-circle" aria-hidden="true"></i>
                <div>
                    <strong>Registration failed:</strong> <?php echo htmlspecialchars($registerError); ?>
                </div>
            </div>
        <?php endif; ?>

        <form class="auth-form" method="post" action="index.php?action=register">
            <div class="form-group">
                <label for="regUsername">Username</label>
                <input type="text" id="regUsername" name="username" required minlength="3" placeholder="Pick a username" value="<?php echo isset($_POST['username']) ? htmlspecialchars($_POST['username']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="regEmail">Email</label>
                <input type="email" id="regEmail" name="email" required placeholder="you@email.com" value="<?php echo isset($_POST['email']) ? htmlspecialchars($_POST['email']) : ''; ?>">
            </div>
            <div class="form-group">
                <label for="regPassword">Password</label>
                <input type="password" id="regPassword" name="password" required minlength="6" placeholder="At least 6 characters">
            </div>
            <div class="form-actions">
                <button type="submit" class="btn btn-primary btn-block">Create Account</button>
            </div>
        </form>

        <p class="auth-switch">Already have an account? <a href="index.php?action=login">Log in</a></p>
    </div>
</section>
<?php include 'templates/footer.php'; ?>
