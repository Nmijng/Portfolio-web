<section class="movie-form-container">
    <h2>Add New Movie</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="index.php?action=add" method="POST" enctype="multipart/form-data" class="movie-form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        <div class="form-group">
            <label for="title">Movie Title:</label>
            <input type="text" id="title" name="title" required placeholder="Enter movie title" value="<?php echo isset($old['title']) ? htmlspecialchars($old['title']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="genre_ids">Genres <small>(Hold Ctrl/Cmd to select multiple)</small>:</label>
            <select id="genre_ids" name="genre_ids[]" multiple size="5" required>
                <?php foreach ($genres as $genre): ?>
                    <option value="<?php echo $genre['genre_id']; ?>" <?php echo (in_array((int)$genre['genre_id'], array_map('intval', (array)($old['genre_ids'] ?? array())))) ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($genre['genre_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description" rows="5" required placeholder="Write a brief review..."><?php echo isset($old['description']) ? htmlspecialchars($old['description']) : ''; ?></textarea>
        </div>

        <div class="form-group">
            <label for="rating">Rating (1-5):</label>
            <input type="number" id="rating" name="rating" min="1" max="5" step="0.1" required value="<?php echo isset($old['rating']) ? htmlspecialchars($old['rating']) : ''; ?>">
        </div>

        <div class="form-group">
            <label for="image">Movie Poster:</label>
            <input type="file" id="image" name="image" accept="image/*">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Save Movie</button>
            <a href="index.php?action=list" class="btn">Cancel</a>
        </div>
    </form>
</section>

<style>
.movie-form-container {
    max-width: 600px;
    margin: 0 auto;
    background: var(--card);
    padding: 30px;
    border-radius: var(--radius);
    border: 1px solid var(--border);
    box-shadow: 0 4px 15px rgba(0,0,0,0.35);
}
.movie-form-container h2 {
    text-align: center;
    color: var(--text);
    margin-bottom: 25px;
}
.movie-form {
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
.form-group input, .form-group select, .form-group textarea {
    padding: 10px;
    border: 1px solid var(--border);
    border-radius: 5px;
    background: var(--input);
    color: var(--text);
    font-size: 1rem;
}
.form-group input:focus, .form-group select:focus, .form-group textarea:focus {
    border-color: var(--accent);
}
.form-group textarea { resize: vertical; }
.form-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 10px;
}
</style>
