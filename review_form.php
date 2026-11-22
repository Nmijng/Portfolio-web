<?php include 'templates/header.php'; ?>

<section class="review-form-section" id="writeReview">
    <h2 class="section-title">Write a Review</h2>

    <?php if (!empty($errors)): ?>
        <div class="alert error" role="alert">
            <ul>
                <?php foreach ($errors as $error): ?>
                    <li><?php echo htmlspecialchars($error); ?></li>
                <?php endforeach; ?>
            </ul>
        </div>
    <?php endif; ?>

    <form class="review-form" id="reviewForm" method="post" action="index.php?action=review&amp;id=<?php echo (int)$game['game_id']; ?><?php echo (isset($editIndex) && $editIndex >= 0) ? '&amp;edit=' . (int)$editIndex : ''; ?>">
        <div class="form-group">
            <label for="reviewTitle">Review Title</label>
            <input type="text" id="reviewTitle" name="reviewTitle" required maxlength="120" placeholder="Sum up your take on the film" value="<?php echo isset($old_title) ? htmlspecialchars($old_title) : ''; ?>">
        </div>
        <div class="form-group">
            <label>Your Rating</label>
            <div class="star-rating-input" id="reviewStarInput" role="radiogroup" aria-label="Your rating" data-value="<?php echo (int)$old_rating; ?>">
                <?php for ($i = 1; $i <= 5; $i++): ?>
                    <button type="button" class="star-btn" data-value="<?php echo $i; ?>" role="radio" aria-checked="false" aria-label="Rate <?php echo $i; ?> out of 5 stars">&#9733;</button>
                <?php endfor; ?>
            </div>
            <input type="hidden" id="reviewRating" name="reviewRating" value="<?php echo isset($old_rating) ? (int)$old_rating : 0; ?>">
        </div>
        <div class="form-group">
            <label for="reviewContent">Review</label>
            <textarea id="reviewContent" name="reviewContent" rows="6" required placeholder="What did you think about the film?"><?php echo isset($old_content) ? htmlspecialchars($old_content) : ''; ?></textarea>
        </div>
        <div class="form-group">
            <label for="reviewStatus">Watch Status</label>
            <select id="reviewStatus" name="reviewStatus" class="select select-full">
                <option value="To Watch" <?php echo (isset($old_status) && $old_status === 'To Watch') ? 'selected' : ''; ?>>To Watch</option>
                <option value="Watching" <?php echo (isset($old_status) && $old_status === 'Watching') ? 'selected' : ''; ?>>Watching</option>
                <option value="Watched" <?php echo (isset($old_status) && $old_status === 'Watched') ? 'selected' : ''; ?>>Watched</option>
                <option value="On Hold" <?php echo (isset($old_status) && $old_status === 'On Hold') ? 'selected' : ''; ?>>On Hold</option>
                <option value="Dropped" <?php echo (isset($old_status) && $old_status === 'Dropped') ? 'selected' : ''; ?>>Dropped</option>
            </select>
        </div>
        <div class="form-group checkbox-group">
            <label>
                <input type="checkbox" name="reviewSpoiler" value="1"> Contains spoilers
            </label>
        </div>
        <div class="form-actions">
            <button type="submit" class="btn btn-primary"><?php echo (isset($editIndex) && $editIndex >= 0) ? 'Update Review' : 'Submit Review'; ?></button>
            <a href="index.php?action=detail&amp;id=<?php echo (int)$game['game_id']; ?>" class="btn btn-dark">Cancel</a>
        </div>
    </form>
</section>
<?php include 'templates/footer.php'; ?>
