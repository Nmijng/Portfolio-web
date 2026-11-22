<?php
$actorName = $actor['name'] ?? 'Actor Profile';
$pageTitle = htmlspecialchars($actorName) . ' - Profile & Filmography | MovieReview';
include 'templates/header.php';

$actImg = trim((string)($actor['image'] ?? ''));
$hasPhoto = !empty($actImg) && file_exists($actImg);
$nameParts = preg_split('/\s+/', trim($actorName));
$initials = '';
foreach ($nameParts as $np) {
    if ($np !== '' && strlen($initials) < 2) {
        $initials .= strtoupper(substr($np, 0, 1));
    }
}
if ($initials === '') { $initials = 'AC'; }

$movies = $actor['movies'] ?? array();
?>

<style>
/* Scoped & Bulletproof Styles for Actor Profile (Matching Image 2 - English Version) */
.actor-detail-section {
    padding: 30px 0 80px;
    background-color: #0d1117;
    min-height: calc(100vh - 80px);
}

.actor-back-nav {
    margin-bottom: 24px;
}

.actor-back-link {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    color: #8b949e;
    text-decoration: none;
    font-size: 14px;
    font-weight: 500;
    transition: color 0.2s;
}

.actor-back-link:hover {
    color: #ffffff;
}

/* Two-column layout (Image 2) */
.actor-detail-layout {
    display: flex;
    gap: 48px;
    align-items: flex-start;
}

@media (max-width: 960px) {
    .actor-detail-layout {
        flex-direction: column;
        gap: 32px;
    }
}

/* Left Column: Actor Bio Sidebar (Image 2) */
.actor-info-col {
    width: 250px;
    flex-shrink: 0;
}

@media (max-width: 960px) {
    .actor-info-col {
        width: 100%;
        max-width: 450px;
    }
}

.actor-avatar-box {
    width: 200px;
    height: 200px;
    border-radius: 26px;
    overflow: hidden;
    background: #161b22;
    border: 1px solid rgba(255, 255, 255, 0.1);
    box-shadow: 0 10px 24px rgba(0, 0, 0, 0.4);
    margin-bottom: 18px;
}

.actor-avatar-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 20%;
    display: block;
}

.actor-avatar-fallback {
    width: 100%;
    height: 100%;
    display: flex;
    align-items: center;
    justify-content: center;
    background: linear-gradient(135deg, #1f2937, #111827);
    color: #e11d48;
    font-size: 40px;
    font-weight: 800;
}

.actor-display-name {
    font-size: 26px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 16px 0;
    line-height: 1.2;
}

/* Share Button (Exact pill style from Image 2) */
.actor-share-btn {
    display: inline-flex;
    align-items: center;
    gap: 8px;
    background: #21262d;
    border: 1px solid #30363d;
    border-radius: 999px;
    padding: 7px 18px;
    color: #f0f6fc;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: background-color 0.2s, border-color 0.2s, transform 0.15s;
    margin-bottom: 26px;
    outline: none;
}

.actor-share-btn:hover {
    background: #30363d;
    border-color: #8b949e;
    transform: translateY(-1px);
}

.actor-toast-msg {
    display: none;
    background: #238636;
    color: #ffffff;
    padding: 8px 14px;
    border-radius: 6px;
    font-size: 13px;
    font-weight: 600;
    margin-bottom: 16px;
}

.actor-toast-msg.show {
    display: inline-flex;
    align-items: center;
    gap: 6px;
}

/* Metadata list (Exact items from Image 2 - English) */
.actor-meta-block {
    display: flex;
    flex-direction: column;
    gap: 16px;
}

.actor-meta-row {
    display: flex;
    flex-direction: column;
    gap: 4px;
}

.actor-meta-row-label {
    font-size: 14px;
    font-weight: 700;
    color: #ffffff;
}

.actor-meta-row-value {
    font-size: 14px;
    color: #8b949e;
    line-height: 1.5;
}

.actor-native-script {
    color: #c9d1d9;
    font-size: 15px;
}

/* Right Column: Filmography (Image 2 - English) */
.actor-filmography-col {
    flex: 1;
    min-width: 0;
}

.filmography-head-bar {
    display: flex;
    justify-content: space-between;
    align-items: center;
    margin-bottom: 22px;
    flex-wrap: wrap;
    gap: 14px;
}

.filmography-head-title {
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
    margin: 0;
}

/* Filter tabs matching Image 2 ("All Titles", "Release Year") */
.filmography-tabs {
    display: flex;
    gap: 8px;
}

.film-tab-btn {
    background: #161b22;
    border: 1px solid #30363d;
    color: #c9d1d9;
    padding: 6px 16px;
    border-radius: 8px;
    font-size: 13px;
    font-weight: 600;
    cursor: pointer;
    transition: all 0.2s;
    outline: none;
}

.film-tab-btn:hover {
    background: #21262d;
    color: #ffffff;
}

.film-tab-btn.active {
    background: #ffffff;
    border-color: #ffffff;
    color: #0d1117;
    font-weight: 700;
}

/* Filmography Movie Cards Grid */
.filmography-movie-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 16px;
}

@media (max-width: 1300px) {
    .filmography-movie-grid {
        grid-template-columns: repeat(4, 1fr);
    }
}

@media (max-width: 860px) {
    .filmography-movie-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 12px;
    }
}

@media (max-width: 500px) {
    .filmography-movie-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
}

.film-item-card {
    display: flex;
    flex-direction: column;
    text-decoration: none !important;
    transition: transform 0.2s ease;
}

.film-item-card:hover {
    transform: translateY(-5px);
}

.film-item-poster-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 2 / 3;
    border-radius: 12px;
    overflow: hidden;
    background: #161b22;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.4);
    margin-bottom: 8px;
}

.film-item-poster {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
}

.film-item-card:hover .film-item-poster {
    transform: scale(1.05);
}

.film-item-badge {
    position: absolute;
    bottom: 8px;
    right: 8px;
    background: rgba(13, 17, 23, 0.85);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.2);
    color: #ffffff;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 7px;
    border-radius: 6px;
}

.film-item-title {
    font-size: 14px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0 0 2px 0;
    line-height: 1.3;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.film-item-sub {
    font-size: 12px;
    color: #8b949e;
    margin: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}
</style>

<div class="actor-detail-section">
    <div class="container">
        <!-- Back Navigation -->
        <div class="actor-back-nav">
            <a href="index.php?action=actors" class="actor-back-link">
                <i class="fa-solid fa-arrow-left"></i> Back to Actors
            </a>
        </div>

        <!-- Two-column Layout Matching Image 2 (All English) -->
        <div class="actor-detail-layout">
            <!-- Left Column: Avatar + Name + Share + Meta (Image 2) -->
            <aside class="actor-info-col">
                <div class="actor-avatar-box">
                    <?php if ($hasPhoto): ?>
                        <img src="<?php echo htmlspecialchars($actImg); ?>" alt="<?php echo htmlspecialchars($actorName); ?>" class="actor-avatar-img">
                    <?php else: ?>
                        <div class="actor-avatar-fallback">
                            <span><?php echo htmlspecialchars($initials); ?></span>
                        </div>
                    <?php endif; ?>
                </div>

                <h1 class="actor-display-name"><?php echo htmlspecialchars($actorName); ?></h1>

                <button type="button" class="actor-share-btn" onclick="copyActorUrl()">
                    <i class="fa-solid fa-paper-plane"></i> <span>Share Profile</span>
                </button>
                <div id="copyToast" class="actor-toast-msg" role="status">
                    <i class="fa-solid fa-circle-check"></i> Link copied to clipboard!
                </div>

                <div class="actor-meta-block">
                    <div class="actor-meta-row">
                        <span class="actor-meta-row-label">Also Known As:</span>
                        <span class="actor-meta-row-value actor-native-script">
                            <?php echo htmlspecialchars(!empty($actor['native_name']) ? $actor['native_name'] : $actorName); ?>
                        </span>
                    </div>

                    <div class="actor-meta-row">
                        <span class="actor-meta-row-label">Biography:</span>
                        <span class="actor-meta-row-value">
                            <?php echo htmlspecialchars(!empty($actor['bio']) ? $actor['bio'] : 'Information being updated.'); ?>
                        </span>
                    </div>

                    <div class="actor-meta-row">
                        <span class="actor-meta-row-label">Gender:</span>
                        <span class="actor-meta-row-value">
                            <?php echo htmlspecialchars(!empty($actor['gender']) ? $actor['gender'] : 'Updating...'); ?>
                        </span>
                    </div>

                    <div class="actor-meta-row">
                        <span class="actor-meta-row-label">Birthday:</span>
                        <span class="actor-meta-row-value">
                            <?php echo htmlspecialchars(!empty($actor['birthday']) ? $actor['birthday'] : 'Updating...'); ?>
                        </span>
                    </div>

                    <?php if (!empty($actor['nationality'])): ?>
                    <div class="actor-meta-row">
                        <span class="actor-meta-row-label">Nationality:</span>
                        <span class="actor-meta-row-value"><?php echo htmlspecialchars($actor['nationality']); ?></span>
                    </div>
                    <?php endif; ?>

                    <div class="actor-meta-row">
                        <span class="actor-meta-row-label">Catalog Titles:</span>
                        <span class="actor-meta-row-value">
                            <?php echo count($movies); ?> <?php echo count($movies) === 1 ? 'title' : 'titles'; ?> in database
                        </span>
                    </div>
                </div>
            </aside>

            <!-- Right Column: Filmography (Image 2) -->
            <main class="actor-filmography-col">
                <div class="filmography-head-bar">
                    <h2 class="filmography-head-title">Filmography</h2>

                    <div class="filmography-tabs" role="tablist">
                        <button type="button" class="film-tab-btn active" onclick="sortFilms('all', this)">All Titles</button>
                        <button type="button" class="film-tab-btn" onclick="sortFilms('time', this)">Release Year</button>
                    </div>
                </div>

                <?php if (!empty($movies)): ?>
                    <div class="filmography-movie-grid" id="actorMoviesGrid">
                        <?php foreach ($movies as $movie): ?>
                            <?php
                                $mPoster = trim((string)($movie['image_path'] ?? ''));
                                $hasPoster = !empty($mPoster) && file_exists($mPoster);
                                $mDetailUrl = 'index.php?action=detail&id=' . (int)$movie['game_id'];
                                $badge = !empty($movie['platforms']) ? $movie['platforms'][0] : 'HD';
                                $mYear = '';
                                if (!empty($movie['release_date'])) {
                                    if (preg_match('/(\d{4})/', $movie['release_date'], $yMatch)) {
                                        $mYear = $yMatch[1];
                                    }
                                }
                            ?>
                            <a href="<?php echo htmlspecialchars($mDetailUrl); ?>" class="film-item-card" data-year="<?php echo (int)$mYear; ?>">
                                <div class="film-item-poster-wrap">
                                    <?php if ($hasPoster): ?>
                                        <img src="<?php echo htmlspecialchars($mPoster); ?>" alt="<?php echo htmlspecialchars($movie['title']); ?>" class="film-item-poster" loading="lazy">
                                    <?php else: ?>
                                        <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;color:#484f58;font-size:24px;">
                                            <i class="fa-solid fa-film"></i>
                                        </div>
                                    <?php endif; ?>
                                    <span class="film-item-badge"><?php echo htmlspecialchars($badge); ?></span>
                                </div>
                                <h3 class="film-item-title"><?php echo htmlspecialchars($movie['title']); ?></h3>
                                <p class="film-item-sub"><?php echo htmlspecialchars(!empty($movie['role']) ? $movie['role'] : ($mYear ?: 'Feature Film')); ?></p>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div style="text-align:center;padding:50px 20px;color:#8b949e;background:#161b22;border-radius:12px;">
                        <p>No catalog titles available for this actor.</p>
                    </div>
                <?php endif; ?>
            </main>
        </div>
    </div>
</div>

<script>
function copyActorUrl() {
    const url = window.location.href;
    if (navigator.clipboard && navigator.clipboard.writeText) {
        navigator.clipboard.writeText(url).then(showActorToast).catch(() => fallbackCopyActor(url));
    } else {
        fallbackCopyActor(url);
    }
}

function fallbackCopyActor(text) {
    const temp = document.createElement('input');
    temp.value = text;
    document.body.appendChild(temp);
    temp.select();
    document.execCommand('copy');
    document.body.removeChild(temp);
    showActorToast();
}

function showActorToast() {
    const toast = document.getElementById('copyToast');
    if (toast) {
        toast.classList.add('show');
        setTimeout(() => toast.classList.remove('show'), 2500);
    }
}

function sortFilms(type, btn) {
    const tabs = document.querySelectorAll('.film-tab-btn');
    tabs.forEach(t => t.classList.remove('active'));
    btn.classList.add('active');

    const grid = document.getElementById('actorMoviesGrid');
    if (!grid) return;
    const cards = Array.from(grid.querySelectorAll('.film-item-card'));

    if (type === 'time') {
        cards.sort((a, b) => parseInt(b.dataset.year || 0) - parseInt(a.dataset.year || 0));
    } else {
        // default order
        cards.sort((a, b) => 0);
    }

    cards.forEach(card => grid.appendChild(card));
}
</script>

<?php include 'templates/footer.php'; ?>
