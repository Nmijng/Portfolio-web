<section class="contact-container">
    <h2>Contact Us</h2>
    <p class="contact-intro">Have a movie recommendation or feedback? We'd love to hear from you!</p>

    <?php if (!empty($message)): ?>
        <div class="alert success" role="status">
            <?php echo $message; ?>
        </div>
    <?php endif; ?>

    <?php if (!empty($errors)): ?>
        <div class="alert error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="index.php?action=contact" method="POST" class="contact-form">
        <div class="form-group">
            <label for="name">Full Name:</label>
            <input type="text" id="name" name="name" required placeholder="Your name" value="<?php echo isset($old_name) ? htmlspecialchars($old_name) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="email">Email Address:</label>
            <input type="email" id="email" name="email" required placeholder="your@email.com" value="<?php echo isset($old_email) ? htmlspecialchars($old_email) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="message">Message:</label>
            <textarea id="message" name="message" rows="6" required placeholder="Write your message here..."><?php echo isset($old_message) ? htmlspecialchars($old_message) : ''; ?></textarea>
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Send Message</button>
            <a href="index.php?action=movies" class="btn btn-ghost">Back to Movies</a>
        </div>
    </form>

    <div class="contact-social">
        <div class="social-icons">
            <a href="https://github.com/Nmijng" aria-label="GitHub" target="_blank" rel="noopener"><i class="fab fa-github"></i></a>
            <a href="mailto:hm7693d@gre.ac.uk" aria-label="Gmail"><i class="fas fa-envelope"></i></a>
            <a href="https://www.instagram.com/nmjing_/" aria-label="Instagram" target="_blank" rel="noopener"><i class="fab fa-instagram"></i></a>
        </div>
    </div>
</section>

<style>
.contact-container {
    max-width: 600px;
    margin: 0 auto;
    background: var(--card);
    padding: 40px;
    border-radius: var(--radius);
    border: 1px solid var(--border);
    box-shadow: 0 4px 15px rgba(0,0,0,0.35);
}
.contact-container h2 {
    text-align: center;
    color: var(--text);
    margin-bottom: 10px;
}
.contact-intro {
    text-align: center;
    color: var(--text-2);
    margin-bottom: 30px;
}
.contact-form {
    display: flex;
    flex-direction: column;
    gap: 20px;
}
.form-group {
    display: flex;
    flex-direction: column;
    gap: 8px;
}
.form-group label {
    font-weight: 600;
    color: var(--text-2);
}
.form-group input, .form-group textarea {
    padding: 12px;
    border: 1px solid var(--border);
    border-radius: 5px;
    background: var(--input);
    color: var(--text);
    font-size: 1rem;
}
.form-group input:focus, .form-group textarea:focus {
    border-color: var(--accent);
}
.form-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 10px;
}
.alert {
    padding: 15px;
    border-radius: 5px;
    margin-bottom: 20px;
    text-align: center;
}
.alert ul { text-align: left; display: inline-block; margin: 0; padding-left: 20px; }
.alert.success { background-color: rgba(69, 199, 138, 0.12); color: var(--green); border: 1px solid rgba(69, 199, 138, 0.4); }
.alert.error { background-color: rgba(240, 100, 100, 0.12); color: var(--red); border: 1px solid rgba(240, 100, 100, 0.4); }
.contact-social { text-align: center; margin-top: 30px; padding-top: 26px; border-top: 1px solid var(--border); }
.social-icons { display: flex; justify-content: center; gap: 14px; }
.social-icons a { width: 46px; height: 46px; display: inline-flex; align-items: center; justify-content: center; border-radius: 50%; background: var(--panel); border: 1px solid var(--border); color: var(--text-2); font-size: 20px; transition: all 0.2s; }
.social-icons a:hover { background: var(--accent); border-color: var(--accent); color: #fff; transform: translateY(-3px); }
</style>
