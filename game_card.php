<article class="game-card">
    <a href="index.php?action=detail&amp;id=<?php echo (int)$game['game_id']; ?>" class="game-card-link">
        <div class="game-card-cover">
            <img src="<?php echo htmlspecialchars($game['image_path']); ?>" alt="<?php echo htmlspecialchars($game['title']); ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">
            <?php
            $cardAge = !empty($game['platforms'][0]) ? $game['platforms'][0] : 'PG-13';
            $cardAgeClass = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $cardAge));
            $releaseRaw = isset($game['release_date']) ? (string)$game['release_date'] : '';
            $releaseYear = ($releaseRaw !== '' && strtotime($releaseRaw) !== false) ? date('Y', strtotime($releaseRaw)) : $releaseRaw;
            ?>
            <span class="game-rating-badge game-age-badge featured-age-<?php echo htmlspecialchars($cardAgeClass); ?>"><?php echo htmlspecialchars($cardAge); ?></span>
            <span class="game-card-score-pill" aria-hidden="true">
                <i class="fa-solid fa-star"></i> <?php echo htmlspecialchars($game['rating']); ?>
            </span>
            <span class="game-card-overlay">
                <span class="game-card-play-icon" aria-hidden="true"><i class="fa-solid fa-play"></i></span>
                <span class="game-card-view">View Details &rarr;</span>
            </span>
        </div>
        <div class="game-card-info">
            <h3 class="game-card-title" title="<?php echo htmlspecialchars($game['title']); ?>"><?php echo htmlspecialchars($game['title']); ?></h3>
            <div class="game-card-meta">
                <?php if ($releaseYear !== ''): ?>
                    <span class="game-card-year"><?php echo htmlspecialchars($releaseYear); ?></span>
                <?php endif; ?>
                <?php if (!empty($game['genres'][0])): ?>
                    <span class="genre-tag"><?php echo htmlspecialchars($game['genres'][0]); ?></span>
                <?php endif; ?>
                <span class="game-card-reviews" title="<?php echo number_format((int)$game['review_count']); ?> community reviews">
                    <i class="fa-regular fa-comment-dots" aria-hidden="true"></i> <?php echo number_format((int)$game['review_count']); ?>
                </span>
            </div>
        </div>
    </a>
</article>
