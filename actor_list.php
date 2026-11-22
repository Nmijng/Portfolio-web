<?php
$pageTitle = 'Actors & Cast | MovieReview';
include 'templates/header.php';
?>

<style>
/* Scoped & Bulletproof Styles for Actors List (Matching Image 1) */
.actors-section-wrap {
    padding: 30px 0 70px;
    background-color: #0d1117;
    min-height: calc(100vh - 80px);
}

.actors-top-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 24px;
    flex-wrap: wrap;
    gap: 16px;
}

.actors-page-heading {
    font-size: 26px;
    font-weight: 700;
    color: #ffffff;
    margin: 0;
    letter-spacing: -0.01em;
    display: flex;
    align-items: baseline;
    gap: 10px;
}

.actors-page-heading .actors-badge-count {
    font-size: 14px;
    font-weight: 500;
    color: #8b949e;
}

.actors-search-form {
    display: flex;
    align-items: center;
    gap: 12px;
}

.actors-search-input-wrap {
    position: relative;
    width: 280px;
}

.actors-search-input-wrap i {
    position: absolute;
    left: 14px;
    top: 50%;
    transform: translateY(-50%);
    color: #8b949e;
    font-size: 13px;
    pointer-events: none;
}

.actors-search-input {
    width: 100%;
    background: #161b22;
    border: 1px solid #30363d;
    border-radius: 999px;
    padding: 8px 36px 8px 38px;
    color: #f0f6fc;
    font-size: 14px;
    outline: none;
    transition: border-color 0.2s, box-shadow 0.2s;
}

.actors-search-input:focus {
    border-color: #e11d48;
    box-shadow: 0 0 0 3px rgba(225, 29, 72, 0.25);
}

.actors-search-clear {
    position: absolute;
    right: 12px;
    top: 50%;
    transform: translateY(-50%);
    color: #8b949e;
    text-decoration: none;
    font-size: 18px;
    line-height: 1;
}

.actors-search-clear:hover {
    color: #ffffff;
}

/* 6-Column Card Grid (Matching Image 1) */
.actors-card-grid {
    display: grid;
    grid-template-columns: repeat(6, 1fr);
    gap: 18px;
}

@media (max-width: 1400px) {
    .actors-card-grid {
        grid-template-columns: repeat(5, 1fr);
        gap: 16px;
    }
}

@media (max-width: 1100px) {
    .actors-card-grid {
        grid-template-columns: repeat(4, 1fr);
        gap: 14px;
    }
}

@media (max-width: 800px) {
    .actors-card-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }
}

@media (max-width: 520px) {
    .actors-card-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
}

/* Actor Card (Exact Image 1 Style: Full-height portrait, rounded corners, centered name overlay) */
.actor-portrait-card {
    position: relative;
    display: block;
    aspect-ratio: 3 / 4;
    border-radius: 14px;
    overflow: hidden;
    background: #161b22;
    text-decoration: none !important;
    border: 1px solid rgba(255, 255, 255, 0.06);
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.3);
    transition: transform 0.25s cubic-bezier(0.2, 0, 0, 1), box-shadow 0.25s ease, border-color 0.25s ease;
}

.actor-portrait-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(225, 29, 72, 0.45);
    border-color: rgba(225, 29, 72, 0.5);
}

.actor-card-media-box {
    position: absolute;
    inset: 0;
    width: 100%;
    height: 100%;
}

.actor-card-photo {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 20%;
    display: block;
    transition: transform 0.35s ease;
}

.actor-portrait-card:hover .actor-card-photo {
    transform: scale(1.05);
}

.actor-card-monogram-box {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(145deg, #1f2937, #111827);
    color: #e11d48;
    font-size: 32px;
    font-weight: 800;
    letter-spacing: 1px;
}

/* Subtle dark gradient at bottom of the card (Image 1) */
.actor-gradient-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0, 0, 0, 0) 45%, rgba(0, 0, 0, 0.45) 70%, rgba(0, 0, 0, 0.88) 100%);
    pointer-events: none;
}

/* Actor Name centered at bottom of card in white bold font (Image 1) */
.actor-name-caption {
    position: absolute;
    bottom: 14px;
    left: 8px;
    right: 8px;
    text-align: center;
    color: #ffffff !important;
    font-weight: 700;
    font-size: 15px;
    line-height: 1.25;
    text-shadow: 0 2px 6px rgba(0, 0, 0, 0.95);
    z-index: 2;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
    margin: 0;
    padding: 0;
}

.actor-title-count-pill {
    position: absolute;
    top: 8px;
    right: 8px;
    background: rgba(13, 17, 23, 0.75);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #f43f5e;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 999px;
    z-index: 2;
}

/* Empty state */
.actors-empty-banner {
    text-align: center;
    padding: 60px 20px;
    background: #161b22;
    border: 1px dashed #30363d;
    border-radius: 14px;
    color: #8b949e;
}

.actors-empty-banner h3 {
    color: #ffffff;
    margin-bottom: 8px;
}
</style>

<div class="actors-section-wrap">
    <div class="container">
        <!-- Top Toolbar: Actors heading + Search (All English) -->
        <div class="actors-top-bar">
            <h1 class="actors-page-heading">
                Actors &amp; Cast
                <span class="actors-badge-count">(<?php echo (int)$totalActors; ?>)</span>
            </h1>

            <form action="index.php" method="get" class="actors-search-form" role="search">
                <input type="hidden" name="action" value="actors">
                <div class="actors-search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i>
                    <input type="search" name="search" class="actors-search-input" placeholder="Search actors by name..." value="<?php echo htmlspecialchars($actorSearch ?? ''); ?>" autocomplete="off">
                    <?php if (!empty($actorSearch)): ?>
                        <a href="index.php?action=actors" class="actors-search-clear" title="Clear">&times;</a>
                    <?php endif; ?>
                </div>
            </form>
        </div>

        <!-- 6-Column Card Grid (Matching Image 1) -->
        <?php if (!empty($actors)): ?>
            <div class="actors-card-grid">
                <?php foreach ($actors as $act): ?>
                    <?php
                        $actImg = trim((string)($act['image'] ?? ''));
                        $hasPhoto = !empty($actImg) && file_exists($actImg);
                        $actName = $act['name'];
                        $actUrl = 'index.php?action=actor&name=' . urlencode($actName);

                        $nameParts = preg_split('/\s+/', trim($actName));
                        $initials = '';
                        foreach ($nameParts as $np) {
                            if ($np !== '' && strlen($initials) < 2) {
                                $initials .= strtoupper(substr($np, 0, 1));
                            }
                        }
                        if ($initials === '') { $initials = 'AC'; }
                    ?>
                    <a href="<?php echo htmlspecialchars($actUrl); ?>" class="actor-portrait-card" title="View <?php echo htmlspecialchars($actName); ?>'s profile">
                        <div class="actor-card-media-box">
                            <?php if ($hasPhoto): ?>
                                <img src="<?php echo htmlspecialchars($actImg); ?>" alt="<?php echo htmlspecialchars($actName); ?>" class="actor-card-photo" loading="lazy">
                            <?php else: ?>
                                <div class="actor-card-monogram-box">
                                    <span><?php echo htmlspecialchars($initials); ?></span>
                                </div>
                            <?php endif; ?>
                            
                            <div class="actor-gradient-scrim"></div>

                            <?php if ($act['movies_count'] > 1): ?>
                                <span class="actor-title-count-pill" title="<?php echo (int)$act['movies_count']; ?> titles in catalog"><?php echo (int)$act['movies_count']; ?></span>
                            <?php endif; ?>

                            <div class="actor-name-caption"><?php echo htmlspecialchars($actName); ?></div>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="actors-empty-banner">
                <i class="fa-solid fa-user-slash" style="font-size: 38px; color: #6e7681; margin-bottom: 14px;"></i>
                <h3>No actors found</h3>
                <p>No performers found matching "<strong><?php echo htmlspecialchars($actorSearch ?? ''); ?></strong>".</p>
                <a href="index.php?action=actors" class="btn btn-primary" style="margin-top: 10px; display: inline-block;">View All Actors</a>
            </div>
        <?php endif; ?>
    </div>
</div>

<?php include 'templates/footer.php'; ?>
