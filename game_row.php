<article class="game-row">
    <a href="index.php?action=detail&amp;id=<?php echo (int)$game['game_id']; ?>" class="game-row-link">
        <div class="game-row-cover">
            <img src="<?php echo htmlspecialchars($game['image_path']); ?>" alt="<?php echo htmlspecialchars($game['title']); ?>" loading="lazy" onerror="this.onerror=null;this.src='assets/img/placeholder.svg';">
            <?php
            $rowAge = !empty($game['platforms'][0]) ? $game['platforms'][0] : 'PG-13';
            $rowAgeClass = strtolower(preg_replace('/[^a-z0-9]+/i', '-', $rowAge));
            ?>
            <span class="game-rating-badge game-rating-badge-sm game-age-badge featured-age-<?php echo htmlspecialchars($rowAgeClass); ?>"><?php echo htmlspecialchars($rowAge); ?></span>
        </div>
        <div class="game-row-info">
            <div class="game-row-head">
                <h3 class="game-row-title"><?php echo htmlspecialchars($game['title']); ?></h3>
                <span class="game-row-stars"><i class="fa-solid fa-star"></i> <?php echo htmlspecialchars($game['rating']); ?>/5</span>
            </div>
            <div class="game-row-meta">
                <span class="game-row-genres">
                    <?php foreach ((array)$game['genres'] as $genreName): ?>
                        <?php $genreClass = 'genre-' . strtolower(preg_replace('/[^a-z0-9]+/i', '-', $genreName)); ?>
                        <span class="genre-tag <?php echo htmlspecialchars($genreClass); ?>"><?php echo htmlspecialchars($genreName); ?></span>
                    <?php endforeach; ?>
                </span>
                <span class="game-row-year"><i class="fa-regular fa-calendar"></i> <?php echo htmlspecialchars($game['release_date']); ?></span>
            </div>
            <p class="game-row-desc"><?php echo htmlspecialchars(!empty($game['description']) ? $game['description'] : ($game['tagline'] ?? '')); ?></p>
            <div class="game-row-footer">
                <span class="game-row-reviews"><i class="fa-regular fa-comment-dots"></i> <?php echo number_format((int)$game['review_count']); ?> community reviews</span>
                <span class="game-row-cta">Read Reviews &amp; Details &rarr;</span>
            </div>
        </div>
    </a>
</article>
