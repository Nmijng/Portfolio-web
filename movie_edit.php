<section class="movie-form-container">
    <h2>Edit Movie</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form action="index.php?action=edit&amp;id=<?php echo (int)$movie['movie_id']; ?>" method="POST" enctype="multipart/form-data" class="movie-form">
        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
        <!-- Hidden field to keep existing image if no new image is uploaded -->
        <input type="hidden" name="existing_image" value="<?php echo htmlspecialchars($movie['image_path']); ?>">

        <div class="form-group">
            <label for="title">Movie Title:</label>
            <input type="text" id="title" name="title" required value="<?php echo htmlspecialchars($movie['title']); ?>">
        </div>

        <div class="form-group">
            <label for="genre_ids">Genres <small>(Hold Ctrl/Cmd to select multiple)</small>:</label>
            <select id="genre_ids" name="genre_ids[]" multiple size="5" required>
                <?php foreach ($genres as $genre): ?>
                    <?php 
                        $isSelected = in_array((int)$genre['genre_id'], array_map('intval', (array)($movie['genre_ids'] ?? array())));
                    ?>
                    <option value="<?php echo $genre['genre_id']; ?>" <?php echo $isSelected ? 'selected' : ''; ?>>
                        <?php echo htmlspecialchars($genre['genre_name']); ?>
                    </option>
                <?php endforeach; ?>
            </select>
        </div>

        <div class="form-group">
            <label for="description">Description:</label>
            <textarea id="description" name="description" rows="5" required><?php echo htmlspecialchars($movie['description']); ?></textarea>
        </div>

        <div class="form-group">
            <label for="rating">Rating (1-5):</label>
            <?php
                $editStarValue = ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($old['rating']) && $old['rating'] !== '')
                    ? $old['rating']
                    : number_format(min(5, max(0, ((float)($movie['rating'] ?? 0)) / 2)), 1);
            ?>
            <input type="number" id="rating" name="rating" min="1" max="5" step="0.1" required value="<?php echo htmlspecialchars($editStarValue); ?>">
        </div>

        <div class="form-group">
            <label for="image">Update Movie Poster (Leave blank to keep current):</label>
            <?php if ($movie['image_path']): ?>
                <div class="current-image">
                    <p>Current Image:</p>
                    <img src="uploads/<?php echo htmlspecialchars($movie['image_path']); ?>" alt="Current poster" style="max-width: 150px; border-radius: 5px; margin-bottom: 10px;">
                </div>
            <?php endif; ?>
            <input type="file" id="image" name="image" accept="image/*">
        </div>

        <div class="form-actions">
            <button type="submit" class="btn btn-primary">Update Movie</button>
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
.current-image {
    margin-bottom: 10px;
    font-size: 0.9rem;
    color: var(--text-2);
}
.form-actions {
    display: flex;
    gap: 15px;
    justify-content: center;
    margin-top: 10px;
}
</style>
