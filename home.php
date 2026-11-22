<?php include 'templates/header.php'; ?>
<?php
    $heroCandidates = !empty($home_hero_movies) && is_array($home_hero_movies)
        ? $home_hero_movies
        : (!empty($home_hero_movie) ? array($home_hero_movie) : (!empty($featured_movies) ? array($featured_movies[0]) : array()));

    $heroSlides = array();
    foreach ($heroCandidates as $item) {
        $poster = !empty($item['image_path']) ? $item['image_path'] : 'assets/img/placeholder.svg';
        $tKey = trim(preg_replace('/[^a-z0-9]+/i', '_', strtolower((string) ($item['title'] ?? ''))), '_');
        $localTrailerPath = 'uploads/trailers/' . $tKey . '.mp4';
        $hasLocalTrailer = is_file(__DIR__ . '/../' . $localTrailerPath);
        $tId = !empty($item['trailer_id'])
            ? $item['trailer_id']
            : (!empty($gameController) && method_exists($gameController, 'getTrailerId') ? $gameController->getTrailerId($item['title'] ?? '') : '');
        $tStart = isset($item['trailer_start'])
            ? (int) $item['trailer_start']
            : (!empty($gameController) && method_exists($gameController, 'getTrailerStartTime') ? $gameController->getTrailerStartTime($item['title'] ?? '') : 0);
        $yr = !empty($item['release_date']) ? date('Y', strtotime($item['release_date'])) : '';
        $gn = !empty($item['genres']) ? implode(', ', $item['genres']) : 'Genre unavailable';
        $rt = isset($item['rating']) ? number_format((float) $item['rating'], 1) : '—';
        $heroSlides[] = array(
            'id' => (int) ($item['game_id'] ?? 0),
            'title' => (string) ($item['title'] ?? ''),
            'kicker' => (($item['media_type'] ?? 'movie') === 'tv') ? 'Featured Series' : 'Featured Movie',
            'rating' => $rt,
            'year' => $yr,
            'genres' => $gn,
            'description' => (string) ($item['description'] ?? ''),
            'poster' => $poster,
            'trailerId' => (string) $tId,
            'start' => $tStart,
            'speed' => !empty($item['trailer_speed']) ? (float)$item['trailer_speed'] : 1,
            'localTrailer' => $hasLocalTrailer ? $localTrailerPath : '',
            'detailUrl' => 'index.php?action=detail&id=' . (int) ($item['game_id'] ?? 0) . '#reviews',
        );
    }
    $heroMovie = !empty($heroSlides) ? $heroSlides[0] : null;
    $heroCount = count($heroSlides);

    // =========================================================================
    // DATA PREPARATION FOR MAGAZINE HOME LAYOUT (MATCHING MOCKUP)
    // GUARANTEES ZERO REPEATED / DUPLICATE MOVIES ACROSS ALL SECTIONS
    // =========================================================================
    $allCatalog = !empty($allGames) ? $allGames : (!empty($featured_movies) ? $featured_movies : array());
    $usedMovieIds = array();

    // Helper to pick unique movies without any duplicates
    $pickUnique = function($preferredTitles, $count = 1) use (&$allCatalog, &$usedMovieIds) {
        if (!is_array($preferredTitles)) $preferredTitles = array($preferredTitles);
        $results = array();
        
        // 1. Try preferred titles first
        foreach ($preferredTitles as $t) {
            if (count($results) >= $count) break;
            foreach ($allCatalog as $g) {
                if (!in_array($g['game_id'], $usedMovieIds) && strcasecmp(trim($g['title']), trim($t)) === 0) {
                    $results[] = $g;
                    $usedMovieIds[] = $g['game_id'];
                    break;
                }
            }
        }
        
        // 2. If more items needed, take remaining unused from catalog
        if (count($results) < $count) {
            foreach ($allCatalog as $g) {
                if (count($results) >= $count) break;
                if (!in_array($g['game_id'], $usedMovieIds)) {
                    $results[] = $g;
                    $usedMovieIds[] = $g['game_id'];
                }
            }
        }
        
        return $count === 1 ? ($results[0] ?? null) : $results;
    };

    // 1. Top Rated Movies (5 portrait items)
    $topRatedPool = $allCatalog;
    usort($topRatedPool, function($a, $b) {
        return ((float)($b['rating'] ?? 0) <=> (float)($a['rating'] ?? 0));
    });
    $topRated5 = array();
    foreach ($topRatedPool as $g) {
        if (count($topRated5) >= 5) break;
        $topRated5[] = $g;
        $usedMovieIds[] = $g['game_id'];
    }

    // 2. Explore All Movies (1 large lead + 4 grid cards)
    $exploreLead = $pickUnique(array('Omniscient Reader: The Prophecy', 'Interstellar'));
    $explore4 = $pickUnique(array('Squid Game', 'Attack on Titan', 'The Glory', 'Crash Landing on You', 'Moving'), 4);

    // 3. Spotlight Showcase (1 hero card + 5 playlist cards)
    $spotlightMovie = $pickUnique(array('The Dark Knight', 'Parasite', 'The Godfather'));
    $spotlightPlaylist = $pickUnique(array('Inception', 'Interstellar', 'No Other Choice', 'Forrest Gump', 'The Matrix', 'Pulp Fiction'), 5);

    // 4. Two-Tier Grid (2 Large cards + 4 Compact cards)
    $twoTierLarge = $pickUnique(array('Weak Hero: Class 1', 'Hope', 'The Last of Us', 'Breaking Bad'), 2);
    $twoTierCompact = $pickUnique(array('The King\'s Warden', 'Project Y', 'Dark Nuns', 'Yadang: The Snitch', 'Colony', 'Wall to Wall'), 4);

    // 5. Featured Premiere (1 premiere movie + 4 distinct clip movies)
    $silentNightMovie = $pickUnique(array('Train to Busan', 'All of Us Are Dead', 'Dark'));
    $premiereClips = $pickUnique(array('All of Us Are Dead', 'Death Note', 'Jurassic Park', 'Stranger Things'), 4);

    // 6. Visual Stories (4 vertical portrait cards of real actors)
    $storyActors = array();
    if (!empty($actorsData['actors'])) {
        foreach ($actorsData['actors'] as $actItem) {
            if (!empty($actItem['image']) && file_exists($actItem['image'])) {
                $storyActors[] = $actItem;
                if (count($storyActors) >= 4) break;
            }
        }
    }
    // Fallback if not enough photo actors
    if (count($storyActors) < 4) {
        $storyActors = array_slice($actorsData['actors'] ?? array(), 0, 4);
    }

    // 7. Bottom Showcase Feature (Rocky Aur Rani style: 1 large showcase movie + 4 distinct stills movies)
    $bottomShowcase = $pickUnique(array('Demon Slayer: Infinity Castle', 'Lost in Starlight', 'Arcane'));
    $showcaseStills = $pickUnique(array('Arcane', 'Titanic', 'The Lion King', 'Parasite'), 4);
?>

<style>
/* ==========================================================================
   MAGAZINE HOME LAYOUT STYLES (MATCHING USER SCREENSHOT EXACTLY)
   ========================================================================== */

/* Compact Hero Banner Height Override (Reduced height per user request) */
.home-video-hero {
    min-height: 480px !important;
    max-height: 540px !important;
    height: 520px !important;
    padding-top: 50px !important;
}

.home-video-hero-content {
    padding-top: 20px !important;
    padding-bottom: 70px !important;
    max-width: 650px !important;
}

.home-video-hero-title {
    font-size: clamp(1.8rem, 3.2vw, 2.5rem) !important;
    margin-bottom: 8px !important;
}

.home-video-hero-description {
    font-size: 14px !important;
    line-height: 1.5 !important;
    margin-bottom: 16px !important;
    display: -webkit-box;
    -webkit-line-clamp: 3;
    -webkit-box-orient: vertical;
    overflow: hidden;
}

.home-hero-controls {
    bottom: 14px !important;
}

.home-magazine-content {
    padding: 30px 0 80px;
    background-color: #0d1117;
    color: #f0f6fc;
}

.home-mag-section {
    margin-bottom: 54px;
}

.home-mag-heading {
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 6px 0;
    letter-spacing: -0.01em;
}

.home-mag-subtitle {
    font-size: 13px;
    color: #8b949e;
    margin: 0 0 20px 0;
}

/* SECTION 1: Top Rated Movies (5 Portrait Cards Row) */
.mag-top-rated-grid {
    display: grid;
    grid-template-columns: repeat(5, 1fr);
    gap: 18px;
}

@media (max-width: 992px) {
    .mag-top-rated-grid {
        grid-template-columns: repeat(3, 1fr);
        gap: 14px;
    }
}

@media (max-width: 560px) {
    .mag-top-rated-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 10px;
    }
}

.mag-top-card {
    display: flex;
    flex-direction: column;
    text-decoration: none !important;
    transition: transform 0.25s ease;
}

.mag-top-card:hover {
    transform: translateY(-5px);
}

.mag-top-poster-box {
    position: relative;
    width: 100%;
    aspect-ratio: 2 / 3;
    border-radius: 12px;
    overflow: hidden;
    background: #161b22;
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.4);
    margin-bottom: 10px;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.mag-top-poster {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
}

.mag-top-card:hover .mag-top-poster {
    transform: scale(1.05);
}

.mag-top-rating-badge {
    position: absolute;
    bottom: 8px;
    right: 8px;
    background: rgba(13, 17, 23, 0.85);
    backdrop-filter: blur(4px);
    border: 1px solid rgba(255, 255, 255, 0.15);
    color: #f0f6fc;
    font-size: 12px;
    font-weight: 700;
    padding: 3px 8px;
    border-radius: 6px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mag-top-rating-badge i {
    color: #facc15;
    font-size: 11px;
}

.mag-top-title {
    font-size: 14px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0;
    line-height: 1.35;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* SECTION 2: Explore All Movies (Asymmetric Bento Grid) */
.mag-explore-bento {
    display: grid;
    grid-template-columns: 1.1fr 1fr;
    gap: 20px;
    background: #161b22;
    border: 1px solid rgba(255, 255, 255, 0.06);
    border-radius: 16px;
    padding: 20px;
}

@media (max-width: 900px) {
    .mag-explore-bento {
        grid-template-columns: 1fr;
    }
}

.mag-bento-left {
    display: flex;
    flex-direction: column;
    text-decoration: none !important;
}

.mag-bento-left-img-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 12px;
    overflow: hidden;
    background: #0d1117;
    margin-bottom: 14px;
}

.mag-bento-left-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.35s ease;
}

.mag-bento-left:hover .mag-bento-left-img {
    transform: scale(1.04);
}

.mag-bento-left-title {
    font-size: 18px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0 0 4px 0;
}

.mag-bento-left-genre {
    font-size: 13px;
    color: #8b949e;
    margin: 0 0 6px 0;
}

.mag-bento-left-cast {
    font-size: 12px;
    color: #6e7681;
    margin: 0 0 10px 0;
    line-height: 1.4;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.mag-bento-left-rating {
    font-size: 13px;
    font-weight: 700;
    color: #facc15;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mag-bento-right-grid {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 14px;
}

@media (max-width: 500px) {
    .mag-bento-right-grid {
        grid-template-columns: 1fr;
    }
}

.mag-bento-card {
    display: flex;
    flex-direction: column;
    text-decoration: none !important;
    transition: transform 0.2s ease;
}

.mag-bento-card:hover {
    transform: translateY(-3px);
}

.mag-bento-card-media {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 10px;
    overflow: hidden;
    background: #0d1117;
    margin-bottom: 8px;
}

.mag-bento-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mag-bento-card-rating {
    position: absolute;
    bottom: 6px;
    left: 6px;
    background: rgba(13, 17, 23, 0.85);
    backdrop-filter: blur(4px);
    color: #f0f6fc;
    font-size: 11px;
    font-weight: 700;
    padding: 2px 6px;
    border-radius: 4px;
    display: inline-flex;
    align-items: center;
    gap: 3px;
}

.mag-bento-card-rating i {
    color: #facc15;
    font-size: 10px;
}

.mag-bento-card-title {
    font-size: 13px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0 0 2px 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.mag-bento-card-genre {
    font-size: 11px;
    color: #8b949e;
    margin: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* SECTION 3: Spotlight Showcase with Playlist Sidebar */
.mag-spotlight-box {
    display: grid;
    grid-template-columns: 1.8fr 1fr;
    gap: 22px;
    background: #161b22;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 22px;
    align-items: start;
}

@media (max-width: 960px) {
    .mag-spotlight-box {
        grid-template-columns: 1fr;
    }
}

.mag-spotlight-main {
    display: flex;
    flex-direction: column;
}

.mag-spotlight-hero-img-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 12px;
    overflow: hidden;
    background: #0d1117;
    margin-bottom: 14px;
}

.mag-spotlight-hero-img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mag-spotlight-play-overlay {
    position: absolute;
    inset: 0;
    display: flex;
    align-items: center;
    justify-content: center;
    background: rgba(0, 0, 0, 0.35);
    transition: background 0.25s ease;
}

.mag-spotlight-main:hover .mag-spotlight-play-overlay {
    background: rgba(0, 0, 0, 0.15);
}

.mag-play-circle-icon {
    width: 54px;
    height: 54px;
    border-radius: 50%;
    border: 2px solid rgba(255, 255, 255, 0.85);
    background: rgba(13, 17, 23, 0.6);
    backdrop-filter: blur(4px);
    display: flex;
    align-items: center;
    justify-content: center;
    color: #ffffff;
    font-size: 18px;
    padding-left: 3px;
    transition: transform 0.2s, background 0.2s;
}

.mag-spotlight-main:hover .mag-play-circle-icon {
    transform: scale(1.1);
    background: #e11d48;
    border-color: #e11d48;
}

.mag-spotlight-title {
    font-size: 20px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 6px 0;
}

.mag-spotlight-genre {
    font-size: 13px;
    color: #8b949e;
    margin: 0 0 6px 0;
}

.mag-spotlight-cast {
    font-size: 12px;
    color: #6e7681;
    margin: 0 0 10px 0;
    line-height: 1.45;
}

.mag-spotlight-rating {
    font-size: 13px;
    font-weight: 700;
    color: #facc15;
    margin-bottom: 14px;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mag-spotlight-action-btn {
    display: block;
    width: 100%;
    text-align: center;
    background: #21262d;
    border: 1px solid #30363d;
    border-radius: 8px;
    padding: 12px;
    color: #f0f6fc;
    font-weight: 600;
    font-size: 14px;
    text-decoration: none;
    transition: all 0.2s;
    margin-top: 4px;
}

.mag-spotlight-action-btn:hover {
    background: #e11d48;
    border-color: #e11d48;
    color: #ffffff;
}

/* Playlist Sidebar (5 items - compact horizontal video cards) */
.mag-spotlight-playlist {
    display: flex;
    flex-direction: column;
    gap: 10px;
}

.mag-playlist-item {
    position: relative;
    width: 100%;
    height: 90px;
    border-radius: 10px;
    overflow: hidden;
    background: #0d1117;
    text-decoration: none;
    border: 1px solid rgba(255, 255, 255, 0.08);
    transition: transform 0.2s ease, border-color 0.2s ease;
    display: block;
}

.mag-playlist-item:hover {
    transform: translateX(4px);
    border-color: #e11d48;
}

.mag-playlist-item img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 25%;
    display: block;
}

.mag-playlist-item-overlay {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0.1) 0%, rgba(0,0,0,0.85) 100%);
    display: flex;
    align-items: flex-end;
    padding: 8px 12px;
}

.mag-playlist-item-title {
    font-size: 12.5px;
    font-weight: 700;
    color: #ffffff;
    line-height: 1.25;
    text-shadow: 0 1px 4px rgba(0,0,0,0.9);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* SECTION 4: Two-Tier Grid (2 Large + 4 Compact) */
.mag-twotier-top {
    display: grid;
    grid-template-columns: 1fr 1fr;
    gap: 18px;
    margin-bottom: 18px;
}

@media (max-width: 680px) {
    .mag-twotier-top {
        grid-template-columns: 1fr;
    }
}

.mag-large-card {
    display: flex;
    flex-direction: column;
    text-decoration: none !important;
    transition: transform 0.2s ease;
}

.mag-large-card:hover {
    transform: translateY(-4px);
}

.mag-large-card-media {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 12px;
    overflow: hidden;
    background: #161b22;
    margin-bottom: 8px;
    box-shadow: 0 4px 14px rgba(0,0,0,0.3);
}

.mag-large-card-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mag-large-card-title {
    font-size: 15px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0;
}

.mag-twotier-bottom {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 16px;
}

@media (max-width: 860px) {
    .mag-twotier-bottom {
        grid-template-columns: repeat(2, 1fr);
    }
}

.mag-compact-box-card {
    display: flex;
    flex-direction: column;
    border-radius: 12px;
    overflow: hidden;
    background: #161b22;
    border: 1px solid rgba(255, 255, 255, 0.08);
    color: #f0f6fc;
    text-decoration: none !important;
    box-shadow: 0 4px 14px rgba(0, 0, 0, 0.35);
    transition: transform 0.2s ease, border-color 0.2s ease, box-shadow 0.2s ease;
}

.mag-compact-box-card:hover {
    transform: translateY(-4px);
    border-color: #e11d48;
    box-shadow: 0 8px 24px rgba(225, 29, 72, 0.2);
}

.mag-compact-media {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 10;
    overflow: hidden;
    background: #0d1117;
}

.mag-compact-media img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    transition: transform 0.3s ease;
}

.mag-compact-box-card:hover .mag-compact-media img {
    transform: scale(1.05);
}

.mag-compact-info {
    padding: 10px 12px 12px;
    display: flex;
    flex-direction: column;
    background: #161b22;
}

.mag-compact-title {
    font-size: 13px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0 0 3px 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.mag-compact-genre {
    font-size: 11px;
    color: #8b949e;
    margin: 0;
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* SECTION 5: Featured Premiere Clip Showcase (Silent Night Style) */
.mag-premiere-box {
    background: #161b22;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 22px;
}

.mag-premiere-top {
    display: grid;
    grid-template-columns: 1fr 1.3fr;
    gap: 24px;
    margin-bottom: 20px;
    align-items: center;
}

@media (max-width: 768px) {
    .mag-premiere-top {
        grid-template-columns: 1fr;
    }
}

.mag-premiere-info {
    display: flex;
    flex-direction: column;
}

.mag-premiere-title {
    font-size: 22px;
    font-weight: 700;
    color: #ffffff;
    margin: 0 0 6px 0;
}

.mag-premiere-genre {
    font-size: 13px;
    color: #8b949e;
    margin: 0 0 10px 0;
}

.mag-premiere-desc {
    font-size: 12px;
    color: #6e7681;
    line-height: 1.5;
    margin: 0 0 14px 0;
}

.mag-premiere-rating {
    font-size: 13px;
    font-weight: 700;
    color: #facc15;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mag-premiere-banner-wrap {
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 12px;
    overflow: hidden;
    background: #0d1117;
}

.mag-premiere-banner-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mag-premiere-clips-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
}

@media (max-width: 600px) {
    .mag-premiere-clips-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.mag-clip-tile {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 8px;
    overflow: hidden;
    background: #0d1117;
    text-decoration: none;
    border: 1px solid rgba(255, 255, 255, 0.08);
}

.mag-clip-tile img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    opacity: 0.85;
    transition: opacity 0.2s;
}

.mag-clip-tile:hover img {
    opacity: 1;
}

.mag-clip-tile-label {
    position: absolute;
    bottom: 6px;
    left: 8px;
    right: 8px;
    font-size: 11px;
    font-weight: 600;
    color: #ffffff;
    text-shadow: 0 2px 4px rgba(0,0,0,0.8);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

/* SECTION 6: Visual Stories (4 Vertical Cards) */
.mag-stories-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 18px;
}

@media (max-width: 860px) {
    .mag-stories-grid {
        grid-template-columns: repeat(2, 1fr);
        gap: 12px;
    }
}

.mag-story-card {
    position: relative;
    aspect-ratio: 9 / 15;
    border-radius: 14px;
    overflow: hidden;
    background: #161b22;
    text-decoration: none !important;
    border: 1px solid rgba(255, 255, 255, 0.08);
    box-shadow: 0 6px 18px rgba(0, 0, 0, 0.4);
    transition: transform 0.25s ease, box-shadow 0.25s ease;
}

.mag-story-card:hover {
    transform: translateY(-6px);
    box-shadow: 0 12px 28px rgba(0, 0, 0, 0.6), 0 0 0 1px rgba(225, 29, 72, 0.5);
}

.mag-story-card-photo {
    width: 100%;
    height: 100%;
    object-fit: cover;
    object-position: center 20%;
    display: block;
    transition: transform 0.35s ease;
}

.mag-story-card:hover .mag-story-card-photo {
    transform: scale(1.05);
}

.mag-story-icon-badge {
    position: absolute;
    top: 10px;
    right: 10px;
    width: 26px;
    height: 26px;
    border-radius: 50%;
    background: rgba(13, 17, 23, 0.7);
    backdrop-filter: blur(4px);
    color: #ffffff;
    font-size: 12px;
    display: flex;
    align-items: center;
    justify-content: center;
    z-index: 2;
}

.mag-story-scrim {
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(0,0,0,0) 40%, rgba(13, 17, 23, 0.7) 70%, rgba(13, 17, 23, 0.98) 100%);
}

.mag-story-content {
    position: absolute;
    bottom: 0;
    left: 0;
    right: 0;
    padding: 14px 12px;
    z-index: 2;
}

.mag-story-title {
    font-size: 13px;
    font-weight: 700;
    color: #ffffff !important;
    margin: 0 0 6px 0;
    line-height: 1.35;
    overflow: hidden;
    text-overflow: ellipsis;
    display: -webkit-box;
    -webkit-line-clamp: 2;
    -webkit-box-orient: vertical;
}

.mag-story-tag {
    font-size: 10px;
    font-weight: 700;
    color: #8b949e;
    text-transform: uppercase;
    letter-spacing: 0.06em;
}

/* SECTION 7: Bottom Editorial Showcase (Rocky Aur Rani Style) */
.mag-showcase-box {
    background: #161b22;
    border: 1px solid rgba(255, 255, 255, 0.08);
    border-radius: 16px;
    padding: 22px;
}

.mag-showcase-hero-wrap {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 7;
    border-radius: 12px;
    overflow: hidden;
    background: #0d1117;
    margin-bottom: 14px;
}

.mag-showcase-hero-wrap img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
}

.mag-showcase-stills-grid {
    display: grid;
    grid-template-columns: repeat(4, 1fr);
    gap: 12px;
    margin-bottom: 16px;
}

@media (max-width: 600px) {
    .mag-showcase-stills-grid {
        grid-template-columns: repeat(2, 1fr);
    }
}

.mag-showcase-still {
    position: relative;
    width: 100%;
    aspect-ratio: 16 / 9;
    border-radius: 8px;
    overflow: hidden;
    background: #0d1117;
    text-decoration: none;
    border: 1px solid rgba(255, 255, 255, 0.06);
}

.mag-showcase-still img {
    width: 100%;
    height: 100%;
    object-fit: cover;
    display: block;
    opacity: 0.85;
}

.mag-showcase-still:hover img {
    opacity: 1;
}

.mag-showcase-still-caption {
    position: absolute;
    bottom: 6px;
    left: 6px;
    right: 6px;
    font-size: 10px;
    color: #f0f6fc;
    text-shadow: 0 1px 3px rgba(0,0,0,0.9);
    overflow: hidden;
    text-overflow: ellipsis;
    white-space: nowrap;
}

.mag-showcase-footer {
    display: flex;
    justify-content: space-between;
    align-items: flex-start;
    flex-wrap: wrap;
    gap: 12px;
}

.mag-showcase-title-row {
    display: flex;
    justify-content: space-between;
    align-items: center;
    width: 100%;
    margin-bottom: 4px;
}

.mag-showcase-title {
    font-size: 18px;
    font-weight: 700;
    color: #ffffff;
    margin: 0;
}

.mag-showcase-rating {
    font-size: 13px;
    font-weight: 700;
    color: #facc15;
    display: inline-flex;
    align-items: center;
    gap: 4px;
}

.mag-showcase-meta {
    font-size: 12px;
    color: #8b949e;
    margin: 0 0 6px 0;
}

.mag-showcase-cast-line {
    font-size: 12px;
    color: #6e7681;
    margin: 0;
    line-height: 1.4;
}
</style>

<?php if ($heroMovie): ?>
<section class="home-video-hero<?php echo ($heroMovie['trailerId'] !== '' || $heroMovie['localTrailer'] !== '') ? ' has-video' : ''; ?>"
         id="homeVideoHero"
         style="--home-hero-poster: url('<?php echo htmlspecialchars($heroMovie['poster']); ?>')"
         data-hero-slides="<?php echo htmlspecialchars(json_encode($heroSlides, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE), ENT_QUOTES, 'UTF-8'); ?>"
         aria-labelledby="featuredMovieTitle">
    <iframe class="home-video-hero-youtube"
            id="homeHeroYoutubeFrame"
            src="<?php echo $heroMovie['trailerId'] !== '' ? ('https://www.youtube-nocookie.com/embed/' . htmlspecialchars($heroMovie['trailerId']) . '?autoplay=1&mute=1&loop=1&playlist=' . htmlspecialchars($heroMovie['trailerId']) . '&controls=0&playsinline=1&rel=0&showinfo=0&iv_load_policy=3&modestbranding=1&disablekb=1&enablejsapi=1' . ($heroMovie['start'] > 0 ? ('&start=' . (int)$heroMovie['start']) : '')) : 'about:blank'; ?>"
            <?php echo $heroMovie['trailerId'] === '' ? 'hidden ' : ''; ?>title=""
            aria-hidden="true"
            tabindex="-1"
            allow="autoplay; encrypted-media"
            referrerpolicy="strict-origin-when-cross-origin"></iframe>
    <?php if ($heroMovie['trailerId'] === '' && $heroMovie['localTrailer'] !== ''): ?>
        <video class="home-video-hero-media" autoplay muted loop playsinline preload="metadata" aria-hidden="true">
            <source src="<?php echo htmlspecialchars($heroMovie['localTrailer']); ?>" type="video/mp4">
        </video>
    <?php endif; ?>
    <div class="home-video-hero-overlay" aria-hidden="true"></div>
    <div class="container home-video-hero-content" id="homeHeroContent">
        <h1 class="home-video-hero-title" id="featuredMovieTitle"><?php echo htmlspecialchars($heroMovie['title']); ?></h1>
        <p class="home-video-hero-meta" id="homeHeroMeta">
            <span class="home-video-hero-rating"><i class="fas fa-star" aria-hidden="true"></i> <span id="homeHeroRatingValue"><?php echo htmlspecialchars($heroMovie['rating']); ?></span>/5</span>
            <span id="homeHeroYearValue"<?php echo $heroMovie['year'] === '' ? ' hidden' : ''; ?>><?php echo htmlspecialchars($heroMovie['year']); ?></span>
            <span id="homeHeroGenresValue"><?php echo htmlspecialchars($heroMovie['genres']); ?></span>
        </p>
        <p class="home-video-hero-description" id="homeHeroDescription"><?php echo htmlspecialchars($heroMovie['description']); ?></p>
        <div class="home-video-hero-actions">
            <a href="<?php echo htmlspecialchars($heroMovie['detailUrl']); ?>" class="btn btn-primary" id="homeHeroAction">See Reviews</a>
        </div>
    </div>

    <?php if ($heroCount > 1): ?>
    <div class="container home-hero-controls">
        <div class="home-hero-controls-top">
            <div class="home-hero-slide-caption">
                <span class="home-hero-slide-counter" id="homeHeroCounter">01 / <?php echo str_pad((string) $heroCount, 2, '0', STR_PAD_LEFT); ?></span>
                <span class="home-hero-slide-name" id="homeHeroActiveName"><?php echo htmlspecialchars($heroMovie['title']); ?></span>
            </div>
            <div class="home-hero-arrows">
                <button type="button" class="home-hero-arrow" data-hero-prev aria-label="Previous featured movie">
                    <i class="fas fa-chevron-left" aria-hidden="true"></i>
                </button>
                <button type="button" class="home-hero-arrow" data-hero-next aria-label="Next featured movie">
                    <i class="fas fa-chevron-right" aria-hidden="true"></i>
                </button>
            </div>
        </div>
        <div class="home-hero-progress" style="--hero-slides: <?php echo (int) $heroCount; ?>" role="tablist" aria-label="Featured movies showcase">
            <?php foreach ($heroSlides as $sIdx => $slide): ?>
                <button type="button"
                        class="home-hero-progress-seg<?php echo $sIdx === 0 ? ' is-active' : ''; ?>"
                        role="tab"
                        aria-selected="<?php echo $sIdx === 0 ? 'true' : 'false'; ?>"
                        aria-label="Show <?php echo htmlspecialchars($slide['title']); ?>"
                        title="<?php echo htmlspecialchars($slide['title']); ?>"
                        data-hero-seg="<?php echo (int) $sIdx; ?>">
                    <span class="home-hero-progress-track">
                        <span class="home-hero-progress-fill"></span>
                    </span>
                </button>
            <?php endforeach; ?>
        </div>
    </div>
    <?php endif; ?>
</section>
<?php endif; ?>

<!-- =========================================================================
     HOME CONTENT SECTIONS (MATCHING MOCKUP LAYOUT WITH EXISTING MOVIES)
     ========================================================================= -->
<div class="home-magazine-content">
    <div class="container">

        <!-- SECTION 1: Top Rated Movies (5 Portrait Cards Row) -->
        <section class="home-mag-section">
            <h2 class="home-mag-heading">Top Rated Movies</h2>
            <div class="mag-top-rated-grid">
                <?php foreach ($topRated5 as $topM): ?>
                    <?php
                        $mPoster = !empty($topM['image_path']) ? $topM['image_path'] : 'assets/img/placeholder.svg';
                        $mUrl = 'index.php?action=detail&id=' . (int)$topM['game_id'];
                    ?>
                    <a href="<?php echo htmlspecialchars($mUrl); ?>" class="mag-top-card" title="<?php echo htmlspecialchars($topM['title']); ?>">
                        <div class="mag-top-poster-box">
                            <img src="<?php echo htmlspecialchars($mPoster); ?>" alt="<?php echo htmlspecialchars($topM['title']); ?>" class="mag-top-poster" loading="lazy">
                            <span class="mag-top-rating-badge">
                                <i class="fa-solid fa-star"></i> <?php echo number_format((float)($topM['rating'] ?? 0), 1); ?>
                            </span>
                        </div>
                        <h3 class="mag-top-title"><?php echo htmlspecialchars($topM['title']); ?></h3>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- SECTION 2: Explore All Movies (Bento Grid: 1 Large Left + 4 Right) -->
        <?php if ($exploreLead): ?>
        <section class="home-mag-section">
            <h2 class="home-mag-heading">Explore all movies</h2>
            <p class="home-mag-subtitle">Dive into the cinematic delights of our curated catalog</p>

            <div class="mag-explore-bento">
                <!-- Left Large Lead Card -->
                <?php
                    $leadPoster = !empty($exploreLead['image_path']) ? $exploreLead['image_path'] : 'assets/img/placeholder.svg';
                    $leadUrl = 'index.php?action=detail&id=' . (int)$exploreLead['game_id'];
                    $leadGenres = !empty($exploreLead['genres']) ? implode(' | ', $exploreLead['genres']) : 'Cinema';
                    $leadCast = !empty($exploreLead['cast']) ? implode(', ', array_slice(array_column($exploreLead['cast'], 'name'), 0, 4)) : '';
                ?>
                <a href="<?php echo htmlspecialchars($leadUrl); ?>" class="mag-bento-left">
                    <div class="mag-bento-left-img-wrap">
                        <img src="<?php echo htmlspecialchars($leadPoster); ?>" alt="<?php echo htmlspecialchars($exploreLead['title']); ?>" class="mag-bento-left-img" loading="lazy">
                    </div>
                    <h3 class="mag-bento-left-title"><?php echo htmlspecialchars($exploreLead['title']); ?></h3>
                    <p class="mag-bento-left-genre"><?php echo htmlspecialchars($leadGenres); ?></p>
                    <?php if ($leadCast !== ''): ?>
                        <p class="mag-bento-left-cast"><?php echo htmlspecialchars($leadCast); ?></p>
                    <?php endif; ?>
                    <span class="mag-bento-left-rating">
                        <i class="fa-solid fa-star"></i> <?php echo number_format((float)($exploreLead['rating'] ?? 0), 1); ?>
                    </span>
                </a>

                <!-- Right 2x2 Grid -->
                <div class="mag-bento-right-grid">
                    <?php foreach ($explore4 as $bCard): ?>
                        <?php if (!$bCard) continue; ?>
                        <?php
                            $bPoster = !empty($bCard['image_path']) ? $bCard['image_path'] : 'assets/img/placeholder.svg';
                            $bUrl = 'index.php?action=detail&id=' . (int)$bCard['game_id'];
                            $bGenre = !empty($bCard['genres']) ? implode(' | ', array_slice($bCard['genres'], 0, 2)) : 'Feature';
                        ?>
                        <a href="<?php echo htmlspecialchars($bUrl); ?>" class="mag-bento-card" title="<?php echo htmlspecialchars($bCard['title']); ?>">
                            <div class="mag-bento-card-media">
                                <img src="<?php echo htmlspecialchars($bPoster); ?>" alt="<?php echo htmlspecialchars($bCard['title']); ?>" loading="lazy">
                                <span class="mag-bento-card-rating">
                                    <i class="fa-solid fa-star"></i> <?php echo number_format((float)($bCard['rating'] ?? 0), 1); ?>
                                </span>
                            </div>
                            <h4 class="mag-bento-card-title"><?php echo htmlspecialchars($bCard['title']); ?></h4>
                            <p class="mag-bento-card-genre"><?php echo htmlspecialchars($bGenre); ?></p>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECTION 3: Spotlight Showcase with Playlist Sidebar -->
        <?php if ($spotlightMovie): ?>
        <section class="home-mag-section">
            <?php
                $spotPoster = !empty($spotlightMovie['image_path']) ? $spotlightMovie['image_path'] : 'assets/img/placeholder.svg';
                $spotUrl = 'index.php?action=detail&id=' . (int)$spotlightMovie['game_id'];
                $spotGenres = !empty($spotlightMovie['genres']) ? implode(' | ', $spotlightMovie['genres']) : 'Feature Film';
                $spotCast = !empty($spotlightMovie['cast']) ? implode(', ', array_slice(array_column($spotlightMovie['cast'], 'name'), 0, 5)) : '';
            ?>
            <div class="mag-spotlight-box">
                <!-- Left Spotlight Main Card -->
                <div class="mag-spotlight-main">
                    <a href="<?php echo htmlspecialchars($spotUrl); ?>" class="mag-spotlight-hero-img-wrap" title="Watch spotlight: <?php echo htmlspecialchars($spotlightMovie['title']); ?>">
                        <img src="<?php echo htmlspecialchars($spotPoster); ?>" alt="<?php echo htmlspecialchars($spotlightMovie['title']); ?>" class="mag-spotlight-hero-img" loading="lazy">
                        <div class="mag-spotlight-play-overlay">
                            <span class="mag-play-circle-icon"><i class="fa-solid fa-play"></i></span>
                        </div>
                    </a>

                    <h3 class="mag-spotlight-title"><?php echo htmlspecialchars($spotlightMovie['title']); ?></h3>
                    <p class="mag-spotlight-genre"><?php echo htmlspecialchars($spotGenres); ?></p>
                    <?php if ($spotCast !== ''): ?>
                        <p class="mag-spotlight-cast"><?php echo htmlspecialchars($spotCast); ?></p>
                    <?php endif; ?>
                    <span class="mag-spotlight-rating">
                        <i class="fa-solid fa-star"></i> <?php echo number_format((float)($spotlightMovie['rating'] ?? 0), 1); ?>
                    </span>

                    <a href="<?php echo htmlspecialchars($spotUrl); ?>#reviews" class="mag-spotlight-action-btn">
                        Read Detailed Review
                    </a>
                </div>

                <!-- Right Playlist Column (5 Stacked items) -->
                <div class="mag-spotlight-playlist">
                    <?php foreach ($spotlightPlaylist as $playItem): ?>
                        <?php if (!$playItem) continue; ?>
                        <?php
                            $pPoster = !empty($playItem['image_path']) ? $playItem['image_path'] : 'assets/img/placeholder.svg';
                            $pUrl = 'index.php?action=detail&id=' . (int)$playItem['game_id'];
                        ?>
                        <a href="<?php echo htmlspecialchars($pUrl); ?>" class="mag-playlist-item" title="<?php echo htmlspecialchars($playItem['title']); ?>">
                            <img src="<?php echo htmlspecialchars($pPoster); ?>" alt="<?php echo htmlspecialchars($playItem['title']); ?>" loading="lazy">
                            <div class="mag-playlist-item-overlay">
                                <span class="mag-playlist-item-title"><?php echo htmlspecialchars($playItem['title']); ?></span>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECTION 4: Two-Tier Grid (2 Large + 4 Compact) -->
        <section class="home-mag-section">
            <!-- Tier 1: 2 Large Cards -->
            <div class="mag-twotier-top">
                <?php foreach ($twoTierLarge as $lgItem): ?>
                    <?php if (!$lgItem) continue; ?>
                    <?php
                        $lgPoster = !empty($lgItem['image_path']) ? $lgItem['image_path'] : 'assets/img/placeholder.svg';
                        $lgUrl = 'index.php?action=detail&id=' . (int)$lgItem['game_id'];
                    ?>
                    <a href="<?php echo htmlspecialchars($lgUrl); ?>" class="mag-large-card" title="<?php echo htmlspecialchars($lgItem['title']); ?>">
                        <div class="mag-large-card-media">
                            <img src="<?php echo htmlspecialchars($lgPoster); ?>" alt="<?php echo htmlspecialchars($lgItem['title']); ?>" loading="lazy">
                            <span class="mag-top-rating-badge" style="bottom: 8px; left: 8px; right: auto;">
                                <i class="fa-solid fa-star"></i> <?php echo number_format((float)($lgItem['rating'] ?? 0), 1); ?>
                            </span>
                        </div>
                        <h4 class="mag-large-card-title"><?php echo htmlspecialchars($lgItem['title']); ?></h4>
                    </a>
                <?php endforeach; ?>
            </div>

            <!-- Tier 2: 4 Compact Cards with White Box info -->
            <div class="mag-twotier-bottom">
                <?php foreach ($twoTierCompact as $cpItem): ?>
                    <?php if (!$cpItem) continue; ?>
                    <?php
                        $cpPoster = !empty($cpItem['image_path']) ? $cpItem['image_path'] : 'assets/img/placeholder.svg';
                        $cpUrl = 'index.php?action=detail&id=' . (int)$cpItem['game_id'];
                        $cpGenre = !empty($cpItem['genres']) ? implode(' | ', array_slice($cpItem['genres'], 0, 2)) : 'Feature';
                    ?>
                    <a href="<?php echo htmlspecialchars($cpUrl); ?>" class="mag-compact-box-card" title="<?php echo htmlspecialchars($cpItem['title']); ?>">
                        <div class="mag-compact-media">
                            <img src="<?php echo htmlspecialchars($cpPoster); ?>" alt="<?php echo htmlspecialchars($cpItem['title']); ?>" loading="lazy">
                            <span class="mag-bento-card-rating">
                                <i class="fa-solid fa-star"></i> <?php echo number_format((float)($cpItem['rating'] ?? 0), 1); ?>
                            </span>
                        </div>
                        <div class="mag-compact-info">
                            <h5 class="mag-compact-title"><?php echo htmlspecialchars($cpItem['title']); ?></h5>
                            <p class="mag-compact-genre"><?php echo htmlspecialchars($cpGenre); ?></p>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>

        <!-- SECTION 5: Featured Premiere Clip Showcase (Silent Night Style) -->
        <?php if ($silentNightMovie): ?>
        <section class="home-mag-section">
            <?php
                $snPoster = !empty($silentNightMovie['image_path']) ? $silentNightMovie['image_path'] : 'assets/img/placeholder.svg';
                $snUrl = 'index.php?action=detail&id=' . (int)$silentNightMovie['game_id'];
                $snGenres = !empty($silentNightMovie['genres']) ? implode(' | ', $silentNightMovie['genres']) : 'Action | Thriller';
                $snCast = !empty($silentNightMovie['cast']) ? implode(', ', array_slice(array_column($silentNightMovie['cast'], 'name'), 0, 5)) : '';
            ?>
            <div class="mag-premiere-box">
                <div class="mag-premiere-top">
                    <div class="mag-premiere-info">
                        <h3 class="mag-premiere-title"><?php echo htmlspecialchars($silentNightMovie['title']); ?></h3>
                        <p class="mag-premiere-genre"><?php echo htmlspecialchars($snGenres); ?></p>
                        <?php if ($snCast !== ''): ?>
                            <p class="mag-premiere-desc"><?php echo htmlspecialchars($snCast); ?></p>
                        <?php endif; ?>
                        <span class="mag-premiere-rating">
                            <i class="fa-solid fa-star"></i> <?php echo number_format((float)($silentNightMovie['rating'] ?? 0), 1); ?>
                        </span>
                    </div>

                    <a href="<?php echo htmlspecialchars($snUrl); ?>" class="mag-premiere-banner-wrap" title="<?php echo htmlspecialchars($silentNightMovie['title']); ?>">
                        <img src="<?php echo htmlspecialchars($snPoster); ?>" alt="<?php echo htmlspecialchars($silentNightMovie['title']); ?>" loading="lazy">
                    </a>
                </div>

                <!-- 4 Horizontal Clip Tiles (Each with UNIQUE image from catalog!) -->
                <div class="mag-premiere-clips-grid">
                    <?php
                        $clipLabels = array('Official Trailer', 'Opening Scenes', 'Photos & Stills', 'Behind The Scenes');
                        foreach ($premiereClips as $cIdx => $cMovie):
                            $cPoster = !empty($cMovie['image_path']) ? $cMovie['image_path'] : $snPoster;
                            $cUrl = 'index.php?action=detail&id=' . (int)$cMovie['game_id'];
                            $cLabel = $clipLabels[$cIdx] ?? 'Exclusive Clip';
                    ?>
                        <a href="<?php echo htmlspecialchars($cUrl); ?>" class="mag-clip-tile" title="<?php echo htmlspecialchars($cMovie['title']); ?> - <?php echo htmlspecialchars($cLabel); ?>">
                            <img src="<?php echo htmlspecialchars($cPoster); ?>" alt="<?php echo htmlspecialchars($cMovie['title']); ?>" loading="lazy">
                            <span class="mag-clip-tile-label">
                                <?php if ($cIdx === 0): ?><i class="fa-solid fa-play"></i> <?php endif; ?>
                                <?php echo htmlspecialchars($cLabel); ?>: <?php echo htmlspecialchars($cMovie['title']); ?>
                            </span>
                        </a>
                    <?php endforeach; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECTION 6: Visual Stories (4 Vertical Cards) -->
        <?php if (!empty($storyActors)): ?>
        <section class="home-mag-section">
            <h2 class="home-mag-heading">Visual Stories</h2>
            <div class="mag-stories-grid">
                <?php foreach ($storyActors as $sIdx => $storyAct): ?>
                    <?php
                        $sImg = !empty($storyAct['image']) ? $storyAct['image'] : 'assets/img/placeholder.svg';
                        $sUrl = 'index.php?action=actor&name=' . urlencode($storyAct['name']);
                        $tag = ($sIdx % 2 === 0) ? 'ENTERTAINMENT' : 'CINEMA STAR';
                    ?>
                    <a href="<?php echo htmlspecialchars($sUrl); ?>" class="mag-story-card" title="View <?php echo htmlspecialchars($storyAct['name']); ?>'s stories">
                        <span class="mag-story-icon-badge" aria-hidden="true"><i class="fa-solid fa-clone"></i></span>
                        <img src="<?php echo htmlspecialchars($sImg); ?>" alt="<?php echo htmlspecialchars($storyAct['name']); ?>" class="mag-story-card-photo" loading="lazy">
                        <div class="mag-story-scrim"></div>
                        <div class="mag-story-content">
                            <h4 class="mag-story-title"><?php echo htmlspecialchars($storyAct['name']); ?> in catalog favorites</h4>
                            <span class="mag-story-tag"><?php echo htmlspecialchars($tag); ?></span>
                        </div>
                    </a>
                <?php endforeach; ?>
            </div>
        </section>
        <?php endif; ?>

        <!-- SECTION 7: Bottom Editorial Showcase (Rocky Aur Rani Style) -->
        <?php if ($bottomShowcase): ?>
        <section class="home-mag-section">
            <?php
                $bsPoster = !empty($bottomShowcase['image_path']) ? $bottomShowcase['image_path'] : 'assets/img/placeholder.svg';
                $bsUrl = 'index.php?action=detail&id=' . (int)$bottomShowcase['game_id'];
                $bsGenres = !empty($bottomShowcase['genres']) ? implode(' | ', $bottomShowcase['genres']) : 'Feature Film';
                $bsCast = !empty($bottomShowcase['cast']) ? implode(', ', array_slice(array_column($bottomShowcase['cast'], 'name'), 0, 6)) : '';
                $stillCaptions = array('On the sets', 'Exclusive stills', 'Photos', 'Iconic moments');
            ?>
            <div class="mag-showcase-box">
                <!-- Large Top Banner -->
                <a href="<?php echo htmlspecialchars($bsUrl); ?>" class="mag-showcase-hero-wrap" title="<?php echo htmlspecialchars($bottomShowcase['title']); ?>">
                    <img src="<?php echo htmlspecialchars($bsPoster); ?>" alt="<?php echo htmlspecialchars($bottomShowcase['title']); ?>" loading="lazy">
                </a>

                <!-- 4 Mini Stills Strip (Each with UNIQUE image from catalog!) -->
                <div class="mag-showcase-stills-grid">
                    <?php foreach ($showcaseStills as $sIdx => $sMovie):
                        $sPoster = !empty($sMovie['image_path']) ? $sMovie['image_path'] : $bsPoster;
                        $sUrl = 'index.php?action=detail&id=' . (int)$sMovie['game_id'];
                        $sCaption = $stillCaptions[$sIdx] ?? 'Production Still';
                    ?>
                        <a href="<?php echo htmlspecialchars($sUrl); ?>" class="mag-showcase-still" title="<?php echo htmlspecialchars($sMovie['title']); ?> - <?php echo htmlspecialchars($sCaption); ?>">
                            <img src="<?php echo htmlspecialchars($sPoster); ?>" alt="<?php echo htmlspecialchars($sMovie['title']); ?>" loading="lazy">
                            <span class="mag-showcase-still-caption"><?php echo htmlspecialchars($sCaption); ?></span>
                        </a>
                    <?php endforeach; ?>
                </div>

                <!-- Title & Meta Footer -->
                <div class="mag-showcase-footer">
                    <div class="mag-showcase-title-row">
                        <h3 class="mag-showcase-title"><?php echo htmlspecialchars($bottomShowcase['title']); ?></h3>
                        <span class="mag-showcase-rating">
                            <i class="fa-solid fa-star"></i> <?php echo number_format((float)($bottomShowcase['rating'] ?? 0), 1); ?>
                        </span>
                    </div>
                    <p class="mag-showcase-meta"><?php echo htmlspecialchars($bsGenres); ?></p>
                    <?php if ($bsCast !== ''): ?>
                        <p class="mag-showcase-cast-line"><?php echo htmlspecialchars($bsCast); ?></p>
                    <?php endif; ?>
                </div>
            </div>
        </section>
        <?php endif; ?>

    </div>
</div>

<?php include 'templates/footer.php'; ?>
