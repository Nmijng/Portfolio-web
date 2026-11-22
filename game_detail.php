<?php include 'templates/header.php'; ?>
<?php if (!empty($_GET['saved']) && $_GET['saved'] === '1'): ?>
    <div class="alert success" role="status">
        <strong>Your review has been submitted successfully and is awaiting admin approval.</strong>
    </div>
<?php endif; ?>
<?php
$detailModFlash = (!empty($gameController) && method_exists($gameController, 'consumeModerationFlash')) ? $gameController->consumeModerationFlash() : null;
?>
<?php if (!empty($detailModFlash) && is_array($detailModFlash)): ?>
    <?php 
        $flashType = $detailModFlash['type'] ?? 'success';
        $alertClass = ($flashType === 'error') ? 'error' : (($flashType === 'info') ? 'info' : 'success');
    ?>
    <div class="alert <?php echo $alertClass; ?>" role="status" style="<?php echo $alertClass === 'info' ? 'background: rgba(56, 189, 248, 0.15); border-color: rgba(56, 189, 248, 0.3); color: #38bdf8;' : ''; ?>">
        <strong><?php echo htmlspecialchars((string) ($detailModFlash['text'] ?? '')); ?></strong>
    </div>
<?php elseif (!empty($_GET['accepted']) && $_GET['accepted'] === '1'): ?>
    <div class="alert success" role="status">
        <strong>Review accepted.</strong> The submitted review has been accepted and is now live.
    </div>
<?php elseif (!empty($_GET['rejected']) && $_GET['rejected'] === '1'): ?>
    <div class="alert success" role="status">
        <strong>Your review has been rejected by the administrator.</strong>
    </div>
<?php elseif (!empty($_GET['deleted']) && $_GET['deleted'] === '1'): ?>
    <div class="alert success" role="status">
        <strong>Your review has been deleted by the administrator.</strong>
    </div>
<?php elseif (!empty($_GET['error']) && $_GET['error'] === '1'): ?>
    <div class="alert error" role="alert">
        <strong>Error:</strong> The requested moderation action is invalid for this review's status.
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

<?php if (!$game): ?>
    <div class="empty-state">
        <h2>Movie not found</h2>
        <p>The movie you are looking for does not exist.</p>
        <a href="index.php?action=movies" class="btn btn-primary">Back to All Reviews</a>
    </div>
<?php else: ?>
<section class="cinematic-hero" style="background: linear-gradient(rgba(7,19,29,0.75), rgba(7,19,29,0.95)), url('<?php echo htmlspecialchars($game['image_path']); ?>') center/cover no-repeat;">
    <div class="container cinematic-hero-wrapper">
        <div class="overview-poster">
            <img src="<?php echo htmlspecialchars($game['image_path']); ?>" alt="<?php echo htmlspecialchars($game['title']); ?>">
        </div>
        <div class="cinematic-hero-left">
            <h1 class="cinematic-hero-title"><?php echo htmlspecialchars($game['title']); ?></h1>
            <p class="cinematic-hero-tagline"><?php echo htmlspecialchars($game['tagline'] ?? ''); ?></p>

            <div class="cinematic-hero-rating-row">
                <div class="rating-score">
                    <span>&#9733;</span> <span><?php echo number_format((float) $avg_rating, 1); ?>/5</span>
                </div>
                <div class="rating-count">Based on <?php echo number_format((int) ($game['review_count'] ?? 0)); ?> ratings</div>
            </div>

            <p class="cinematic-hero-description"><?php echo htmlspecialchars($game['description']); ?></p>

            <div class="cinematic-hero-actions">
                <a href="#reviews" class="btn btn-primary"><i class="fas fa-list" style="margin-right: 8px;"></i> Read Reviews</a>
                <form method="post" action="index.php?action=toggleFavorite" class="favorite-form">
                    <input type="hidden" name="id" value="<?php echo (int)$game['game_id']; ?>">
                    <button type="submit" class="btn btn-dark"><i class="<?php echo !empty($isFavorite) ? 'fas' : 'far'; ?> fa-heart" style="margin-right: 6px; color: var(--accent);"></i> <?php echo !empty($isFavorite) ? 'Saved' : 'Save'; ?></button>
                </form>
                <form method="post" action="index.php?action=toggleWatchlist" class="favorite-form">
                    <input type="hidden" name="id" value="<?php echo (int)$game['game_id']; ?>">
                    <button type="submit" class="btn btn-dark"><i class="fas fa-bookmark" style="margin-right: 6px;"></i> <?php echo !empty($isWatchlisted) ? 'In Watchlist' : 'Watchlist'; ?></button>
                </form>
            </div>
        </div>
    </div>
</section>

<div class="container cinematic-detail">
    <?php if (!empty($game['cast'])): ?>
    <section class="cast-section" aria-labelledby="castTitle">
        <div class="section-head"><h2 id="castTitle" class="section-title">Cast</h2></div>
        <div class="cast-grid">
            <?php foreach ($game['cast'] as $castMember): ?>
                <?php
                    $castImg = trim((string)($castMember['img'] ?? ''));
                    $nameParts = preg_split('/\s+/', trim((string)($castMember['name'] ?? '')));
                    $initials = '';
                    foreach ($nameParts as $np) {
                        if ($np !== '' && strlen($initials) < 2) {
                            $initials .= strtoupper(substr($np, 0, 1));
                        }
                    }
                    if ($initials === '') { $initials = 'MV'; }
                ?>
                <a href="index.php?action=actor&name=<?php echo urlencode($castMember['name']); ?>" class="cast-card cast-card-link" title="View <?php echo htmlspecialchars($castMember['name']); ?>'s profile">
                    <?php if ($castImg !== '' && $castImg !== 'assets/img/placeholder.svg'): ?>
                        <img src="<?php echo htmlspecialchars($castImg); ?>" alt="<?php echo htmlspecialchars($castMember['name']); ?>" onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">
                    <?php else: ?>
                        <span class="cast-monogram" aria-hidden="true"><?php echo htmlspecialchars($initials); ?></span>
                    <?php endif; ?>
                    <div><h3><?php echo htmlspecialchars($castMember['name']); ?></h3><p><?php echo htmlspecialchars($castMember['role']); ?></p></div>
                </a>
            <?php endforeach; ?>
        </div>
    </section>
    <?php endif; ?>
    <section id="reviews" class="reviews-section">
        <div class="reviews-header">
            <h2 class="section-title">Audience reviews</h2>
            <div class="reviews-actions">
                <?php $currentReviewSort = isset($_GET['sort']) ? $_GET['sort'] : 'recent'; ?>
                <select name="reviewSort" id="reviewSort" class="select" data-game-id="<?php echo (int)$game['game_id']; ?>">
                    <option value="recent" <?php echo $currentReviewSort === 'recent' ? 'selected' : ''; ?>>Most Recent</option>
                    <option value="highest" <?php echo $currentReviewSort === 'highest' ? 'selected' : ''; ?>>Highest Rated</option>
                    <option value="lowest" <?php echo $currentReviewSort === 'lowest' ? 'selected' : ''; ?>>Lowest Rated</option>
                    <option value="helpful" <?php echo $currentReviewSort === 'helpful' ? 'selected' : ''; ?>>Most Helpful</option>
                </select>
                <a href="index.php?action=review&amp;id=<?php echo (int)$game['game_id']; ?>" class="btn btn-primary">Write a Review</a>
            </div>
        </div>

        <div class="review-summary" aria-label="Audience rating summary">
            <div class="review-summary-score"><strong><?php echo number_format((float) $avg_rating, 1); ?></strong><span class="summary-star">&#9733;</span><b>Excellent</b><small>Based on <?php echo number_format((int) ($game['review_count'] ?? $total_ratings)); ?> audience ratings</small></div>
            <div class="review-summary-bars">
                <?php foreach (array(5, 4, 3, 2, 1) as $stars): ?>
                    <?php $percent = isset($distribution[$stars]) ? (float)$distribution[$stars]['percent'] : 0; ?><button type="button" class="rating-bar-row" data-rating-filter="<?php echo $stars; ?>" aria-pressed="false" title="Filter reviews by <?php echo $stars; ?> stars"><span><?php echo $stars; ?> <i class="fas fa-star" aria-hidden="true"></i></span><div class="rating-bar"><i style="width: <?php echo $percent; ?>%"></i></div><b><?php echo number_format($percent, 0); ?>%</b></button>
                <?php endforeach; ?>
            </div>
        </div>
        <div class="rating-filter-bar" id="ratingFilterBar" hidden>
            <span class="rating-filter-label">Filtering reviews by <strong id="ratingFilterText"></strong></span>
            <button type="button" class="btn btn-ghost btn-sm" data-rating-clear>All ratings</button>
        </div>

        <?php $isAdminUser = !empty($authController) && method_exists($authController, 'isAdmin') && $authController->isAdmin(); ?>
        <?php if ($isAdminUser && !empty($gameController) && method_exists($gameController, 'getPendingSubmittedReviews')): ?>
            <?php $pendingReviews = $gameController->getPendingSubmittedReviews((int) $game['game_id']); ?>
            <div class="admin-moderation">
                <h3>Reviews awaiting moderation</h3>
                <?php if (!empty($pendingReviews)): ?>
                    <p>Admin access: the following submitted reviews are waiting to be accepted.</p>
                    <?php foreach ($pendingReviews as $pr): ?>
                        <div class="moderation-item">
                            <div class="moderation-info">
                                <strong><?php echo htmlspecialchars($pr['title']); ?></strong>
                                <span>by <?php echo htmlspecialchars($pr['user']); ?> • <?php echo (int) $pr['rating']; ?>/5</span>
                            </div>
                            <a href="index.php?action=acceptReview&amp;id=<?php echo (int) $pr['game_id']; ?>&amp;index=<?php echo (int) $pr['review_index']; ?>" class="btn btn-primary btn-sm">Accept</a>
                        </div>
                    <?php endforeach; ?>
                <?php else: ?>
                    <p>No submitted reviews are waiting for moderation right now.</p>
                <?php endif; ?>
            </div>
        <?php endif; ?>

        <div class="empty-state" id="ratingFilterEmpty" hidden><h3>No reviews match this star rating</h3><p>No reviews on this page have that rating. Try another star tier or view all ratings.</p></div>
        <div class="reviews-list">
            <?php if (empty($reviews)): ?>
                <div class="empty-state"><h3>No reviews yet</h3><p>Be the first to share your thoughts!</p></div>
            <?php else: ?>
                <?php foreach ($reviews as $r): ?>
                    <?php include 'templates/review_card.php'; ?>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
        <?php if (count($reviews) > 3): ?><button type="button" class="btn btn-ghost review-show-more" data-review-show-more>Show more reviews</button><?php endif; ?>
        <?php if (!empty($totalReviewPages) && $totalReviewPages > 1): ?>
            <nav class="review-pagination" aria-label="Review pages">
                <?php for ($rp = 1; $rp <= $totalReviewPages; $rp++): ?>
                    <a href="index.php?action=detail&amp;id=<?php echo (int)$game['game_id']; ?>&amp;sort=<?php echo urlencode($currentReviewSort); ?>&amp;reviewPage=<?php echo $rp; ?>#reviews" class="page-btn <?php echo $rp === (int)$reviewPage ? 'active' : ''; ?>"><?php echo $rp; ?></a>
                <?php endfor; ?>
            </nav>
        <?php endif; ?>
    </section>

    <?php if (!empty($relatedGames)): ?>
    <section class="related-section"><div class="section-head"><h2 class="section-title">Related movies</h2></div><div class="game-grid"><?php foreach ($relatedGames as $game): ?><?php include 'templates/game_card.php'; ?><?php endforeach; ?></div></section>
    <?php endif; ?>
</div>

<!-- Trailer Modal -->
<div id="trailerModal" class="trailer-modal">
    <div class="trailer-modal-content">
        <span class="close-trailer" onclick="closeTrailer()">&times;</span>
        <div class="video-container">
            <iframe id="trailerVideo" src="" frameborder="0" allowfullscreen></iframe>
        </div>
    </div>
</div>

<script>
function openTrailer() {
    const modal = document.getElementById('trailerModal');
    const video = document.getElementById('trailerVideo');
    // Replace this URL with a real trailer link from database if available
    video.src = "https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=1";
    modal.style.display = "flex";
    document.body.style.overflow = "hidden";
}
function closeTrailer() {
    const modal = document.getElementById('trailerModal');
    const video = document.getElementById('trailerVideo');
    video.src = "";
    modal.style.display = "none";
    document.body.style.overflow = "auto";
}
window.onclick = function(event) {
    if (event.target == document.getElementById('trailerModal')) {
        closeTrailer();
    }
}
</script>

<?php endif; ?>
<?php include 'templates/footer.php'; ?>
