<?php include 'templates/header.php'; ?>

<?php
$activeSearch = isset($result['search']) ? trim((string)$result['search']) : '';
$activeGenre = isset($result['genre']) ? trim((string)$result['genre']) : '';
$activePlatform = isset($result['platform']) ? trim((string)$result['platform']) : '';
$activeYear = isset($result['year']) ? trim((string)$result['year']) : '';
$activeType = isset($result['type']) ? trim((string)$result['type']) : '';
$activeSort = isset($result['sort']) ? trim((string)$result['sort']) : 'rating';
$activeView = isset($result['view']) && $result['view'] === 'grid' ? 'grid' : 'list';
$hasActiveFilters = ($activeSearch !== '' || $activeGenre !== '' || $activePlatform !== '' || $activeYear !== '' || $activeType !== '');

$typeLabels = array(
    'movie' => 'Movies',
    'tv' => 'TV Shows',
);

$yearLabels = array(
    '2026' => '2026 Premieres',
    '2025' => '2025 Releases',
    'classics' => '2024 & Earlier',
);

$sortLabels = array(
    'rating' => 'Highest Rated',
    'mostReviewed' => 'Most Reviewed',
    'recent' => 'Recently Added',
    'alpha' => 'Alphabetical (A–Z)',
);

// Title words: First word (accent colored), Second word (white)
if ($activeGenre !== '') {
    $heroWord1 = $activeGenre;
    $heroWord2 = 'Movies';
} elseif ($activeSearch !== '') {
    $heroWord1 = 'Search:';
    $heroWord2 = '"' . $activeSearch . '"';
} else {
    $heroWord1 = 'Explore';
    $heroWord2 = 'Movies';
}

$queryParams = $_GET;
$queryParams['action'] = 'games';
$gridParams = array_merge($queryParams, array('view' => 'grid'));
$listParams = array_merge($queryParams, array('view' => 'list'));
$gridUrl = 'index.php?' . http_build_query($gridParams);
$listUrl = 'index.php?' . http_build_query($listParams);
?>

<!-- GENRE HERO HEADER BANNER (Streaming Category Header) -->
<section class="genre-hero-banner">
    <div class="container genre-hero-container">
        <div class="genre-hero-header">
            <h1 class="genre-hero-title">
                <span class="genre-hero-accent"><?php echo htmlspecialchars($heroWord1); ?></span>
                <span class="genre-hero-main"><?php echo htmlspecialchars($heroWord2); ?></span>
            </h1>
        </div>
    </div>
</section>

<!-- Filter & Search Toolbar -->
<section class="toolbar movies-toolbar-wrap">
    <form class="toolbar-form movies-toolbar-form" id="moviesFilterForm" action="index.php" method="get">
        <div class="toolbar-row movies-toolbar-row">
            <input type="hidden" name="action" value="games">
            <input type="hidden" name="view" value="<?php echo htmlspecialchars($activeView); ?>">
            <input type="hidden" name="search" value="<?php echo htmlspecialchars($activeSearch); ?>">

            <div class="movies-select-group">
                <label class="movies-select-wrap">
                    <i class="fa-solid fa-masks-theater" aria-hidden="true"></i>
                    <select name="genre" class="select" aria-label="Filter by genre">
                        <option value="">All Genres</option>
                        <?php foreach ($result['genres'] as $g): ?>
                            <option value="<?php echo htmlspecialchars($g); ?>" <?php echo ($activeGenre === $g) ? 'selected' : ''; ?>><?php echo htmlspecialchars($g); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="movies-select-wrap">
                    <i class="fa-solid fa-certificate" aria-hidden="true"></i>
                    <select name="platform" class="select" aria-label="Filter by age rating">
                        <option value="">All Age Ratings</option>
                        <?php foreach ($result['platforms'] as $p): ?>
                            <option value="<?php echo htmlspecialchars($p); ?>" <?php echo ($activePlatform === $p) ? 'selected' : ''; ?>>Rated <?php echo htmlspecialchars($p); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="movies-select-wrap">
                    <i class="fa-solid fa-tv" aria-hidden="true"></i>
                    <select name="type" class="select" aria-label="Filter by format">
                        <option value="">Movies &amp; TV</option>
                        <?php foreach ($typeLabels as $tVal => $tLabel): ?>
                            <option value="<?php echo htmlspecialchars($tVal); ?>" <?php echo ($activeType === $tVal) ? 'selected' : ''; ?>><?php echo htmlspecialchars($tLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="movies-select-wrap">
                    <i class="fa-solid fa-calendar-days" aria-hidden="true"></i>
                    <select name="year" class="select" aria-label="Filter by release era">
                        <option value="">All Years</option>
                        <?php foreach ($yearLabels as $yVal => $yLabel): ?>
                            <option value="<?php echo htmlspecialchars($yVal); ?>" <?php echo ($activeYear === (string)$yVal) ? 'selected' : ''; ?>><?php echo htmlspecialchars($yLabel); ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>

                <label class="movies-select-wrap">
                    <i class="fa-solid fa-arrow-down-wide-short" aria-hidden="true"></i>
                    <select name="sort" class="select" aria-label="Sort movies">
                        <option value="rating" <?php echo ($activeSort === 'rating') ? 'selected' : ''; ?>>Highest Rated</option>
                        <option value="mostReviewed" <?php echo ($activeSort === 'mostReviewed') ? 'selected' : ''; ?>>Most Reviewed</option>
                        <option value="recent" <?php echo ($activeSort === 'recent') ? 'selected' : ''; ?>>Recently Added</option>
                        <option value="alpha" <?php echo ($activeSort === 'alpha') ? 'selected' : ''; ?>>Alphabetical</option>
                    </select>
                </label>
            </div>

            <div class="movies-toolbar-actions">
                <button type="submit" class="btn btn-primary filter-submit">
                    <i class="fa-solid fa-sliders" style="margin-right: 6px;"></i> Apply Filters
                </button>
                <?php if ($hasActiveFilters): ?>
                    <a href="index.php?action=movies&amp;view=<?php echo urlencode($activeView); ?>" class="btn btn-ghost btn-sm movies-reset-btn">
                        <i class="fa-solid fa-rotate-left" style="margin-right: 5px;"></i> Reset
                    </a>
                <?php endif; ?>
            </div>
        </div>
    </form>

    <!-- Results Status Bar -->
    <div class="movies-results-meta">
        <div class="movies-results-count">
            <span>Showing <strong><?php echo count($result['games']); ?></strong> of <strong><?php echo (int)$result['total_games']; ?></strong> movies</span>
            <span class="movies-meta-sep">•</span>
            <span>Sorted by <strong><?php echo htmlspecialchars($sortLabels[$activeSort] ?? 'Highest Rated'); ?></strong></span>
        </div>
        <div class="movies-results-right" style="display: flex; align-items: center; gap: 12px; margin-left: auto;">
            <?php if ($hasActiveFilters): ?>
                <div class="movies-active-chips">
                    <?php if ($activeGenre !== ''): ?>
                        <span class="movies-active-chip"><i class="fa-solid fa-tag"></i> Genre: <?php echo htmlspecialchars($activeGenre); ?></span>
                    <?php endif; ?>
                    <?php if ($activePlatform !== ''): ?>
                        <span class="movies-active-chip"><i class="fa-solid fa-shield-halved"></i> Rated: <?php echo htmlspecialchars($activePlatform); ?></span>
                    <?php endif; ?>
                    <?php if ($activeYear !== ''): ?>
                        <span class="movies-active-chip"><i class="fa-solid fa-calendar-days"></i> <?php echo htmlspecialchars($yearLabels[$activeYear] ?? $activeYear); ?></span>
                    <?php endif; ?>
                    <?php if ($activeType !== ''): ?>
                        <span class="movies-active-chip"><i class="fa-solid fa-tv"></i> <?php echo htmlspecialchars($typeLabels[$activeType] ?? $activeType); ?></span>
                    <?php endif; ?>
                    <?php if ($activeSearch !== ''): ?>
                        <?php
                            $clearSearchParams = $queryParams;
                            unset($clearSearchParams['search']);
                            $clearSearchUrl = 'index.php?' . http_build_query($clearSearchParams);
                        ?>
                        <span class="movies-active-chip">
                            <i class="fa-solid fa-magnifying-glass"></i> "<?php echo htmlspecialchars($activeSearch); ?>"
                            <a href="<?php echo htmlspecialchars($clearSearchUrl); ?>" title="Clear search filter" style="margin-left: 6px; color: inherit; text-decoration: none; font-weight: bold; opacity: 0.75;">&times;</a>
                        </span>
                    <?php endif; ?>
                </div>
            <?php endif; ?>
            <div class="view-toggle movies-view-toggle" role="group" aria-label="View mode">
                <a href="<?php echo htmlspecialchars($gridUrl); ?>" class="view-btn <?php echo ($activeView === 'grid') ? 'active' : ''; ?>" aria-label="Grid view" title="Grid View">
                    <i class="fa-solid fa-grip"></i>
                </a>
                <a href="<?php echo htmlspecialchars($listUrl); ?>" class="view-btn <?php echo ($activeView === 'list') ? 'active' : ''; ?>" aria-label="List view" title="List View">
                    <i class="fa-solid fa-list"></i>
                </a>
            </div>
        </div>
    </div>
</section>

<!-- Movies Catalogue Listing -->
<section class="section movies-catalogue-section">
    <div class="container">
        <?php if (empty($result['games'])): ?>
            <div class="empty-state movies-empty-state">
                <div class="movies-empty-icon"><i class="fa-solid fa-film"></i></div>
                <h2>No movies found</h2>
                <p>Try adjusting your search keywords or clearing your active genre and rating filters.</p>
                <a href="index.php?action=movies" class="btn btn-primary" style="margin-top: 12px;">Show All Movies</a>
            </div>
        <?php elseif ($activeView === 'list'): ?>
            <div class="game-list movies-list-view">
                <?php foreach ($result['games'] as $game): ?>
                    <?php include 'templates/game_row.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php else: ?>
            <div class="game-grid movies-catalogue-grid">
                <?php foreach ($result['games'] as $game): ?>
                    <?php include 'templates/game_card.php'; ?>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>

        <?php if ($result['total_pages'] > 1): ?>
        <nav class="pagination movies-pagination" aria-label="Pagination">
            <?php
            $pageBase = array(
                'action' => 'games',
                'search' => $result['search'],
                'genre' => $result['genre'],
                'platform' => $result['platform'],
                'year' => $activeYear,
                'type' => $activeType,
                'sort' => $result['sort'],
                'view' => $result['view'],
            );
            $pageQs = http_build_query(array_filter($pageBase, function ($v) { return $v !== '' && $v !== null; }));
            $pageUrl = 'index.php?' . $pageQs;
            $prevUrl = ($result['page'] <= 1) ? null : $pageUrl . '&page=' . max(1, $result['page'] - 1);
            $nextUrl = ($result['page'] >= $result['total_pages']) ? null : $pageUrl . '&page=' . min($result['total_pages'], $result['page'] + 1);
            ?>
            <?php if ($prevUrl): ?>
                <a href="<?php echo htmlspecialchars($prevUrl); ?>" class="page-btn page-nav-btn <?php echo ($result['page'] <= 1) ? 'disabled' : ''; ?>">
                    <i class="fa-solid fa-chevron-left"></i> <span>Previous</span>
                </a>
            <?php else: ?>
                <span class="page-btn page-nav-btn disabled"><i class="fa-solid fa-chevron-left"></i> <span>Previous</span></span>
            <?php endif; ?>
            <?php foreach ($result['pages'] as $p): ?>
                <?php $pInt = (int)$p; ?>
                <?php if ($pInt === (int)$result['page']): ?>
                    <span class="page-btn active" aria-current="page"><?php echo $pInt; ?></span>
                <?php else: ?>
                    <a href="<?php echo htmlspecialchars($pageUrl . '&page=' . $pInt); ?>" class="page-btn"><?php echo $pInt; ?></a>
                <?php endif; ?>
            <?php endforeach; ?>
            <?php if ($nextUrl): ?>
                <a href="<?php echo htmlspecialchars($nextUrl); ?>" class="page-btn page-nav-btn <?php echo ($result['page'] >= $result['total_pages']) ? 'disabled' : ''; ?>">
                    <span>Next</span> <i class="fa-solid fa-chevron-right"></i>
                </a>
            <?php else: ?>
                <span class="page-btn page-nav-btn disabled"><span>Next</span> <i class="fa-solid fa-chevron-right"></i></span>
            <?php endif; ?>
        </nav>
        <?php endif; ?>
    </div>
</section>

<?php include 'templates/footer.php'; ?>
