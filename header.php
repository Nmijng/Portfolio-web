<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>MovieReview | Movie Reviews &amp; Ratings</title>
    <link rel="stylesheet" href="assets/css/style.css?v=<?php echo @filemtime(__DIR__ . '/../assets/css/style.css') ?: time(); ?>">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
    <style>
        .nav-badge {
            display: inline-flex;
            align-items: center;
            justify-content: center;
            background: #e11d48;
            color: #ffffff;
            font-size: 11px;
            font-weight: 700;
            padding: 0 6px;
            border-radius: 999px;
            margin-left: 6px;
            min-width: 18px;
            height: 18px;
            line-height: 18px;
            vertical-align: middle;
        }
    </style>
</head>
<?php
    $currentAction = isset($_GET['action']) ? $_GET['action'] : 'home';
    $isHeroHeaderPage = in_array($currentAction, array('home', 'account'), true) || ($currentAction === 'detail' && !isset($result));
    $isMoviesPage = in_array($currentAction, array('movies', 'games', 'detail', 'review', 'list', 'add', 'edit', 'delete'), true);
    $isGenresPage = in_array($currentAction, array('movies', 'games'), true) && !empty($_GET['genre']);
    $isManagePage = in_array($currentAction, array('list', 'add', 'edit', 'delete'), true);
    $isManageReviewsPage = ($currentAction === 'manageReviews');
    $isMessagesPage = ($currentAction === 'messages');
    $isAdminNav = (!empty($authController) && method_exists($authController, 'isAdmin') && $authController->isAdmin())
        || (!empty($_SESSION['user']['username']) && in_array(strtolower(trim((string)$_SESSION['user']['username'])), array('admin', 'adminn'), true));

    $unreadMsgCount = 0;
    if ($isAdminNav) {
        global $pdo;
        $navDb = $pdo ?? ($this->pdo ?? null);
        if (!$navDb) {
            @include_once __DIR__ . '/../config/db.php';
            $navDb = $pdo ?? null;
        }
        if ($navDb) {
            try {
                $unreadStmt = $navDb->query("SELECT COUNT(*) FROM contact_messages WHERE is_read = 0");
                if ($unreadStmt) { $unreadMsgCount = (int)$unreadStmt->fetchColumn(); }
            } catch (\Throwable $e) {}
        }
    }

    $currentGenreNav = isset($_GET['genre']) ? trim($_GET['genre']) : '';
    $navGenreList = array('Action', 'Adventure', 'Animation', 'Comedy', 'Crime', 'Drama', 'Horror', 'Romance', 'Sci-Fi', 'Thriller');
?>
<body class="<?php echo $isHeroHeaderPage ? 'has-hero-header' : 'has-solid-header'; ?>">
    <header class="site-header" id="siteHeader">
        <nav class="container nav">
            <div class="nav-left">
                <a href="index.php?action=home" class="logo" aria-label="MovieReview home">
                    <img src="uploads/logo2.png" alt="MovieReview Logo" class="logo-img">
                    <span class="logo-text">Movie<em>Review</em></span>
                </a>
            </div>
            <ul class="nav-menu" id="navMenu">
                <li><a href="index.php?action=home" class="<?php echo $currentAction === 'home' ? 'active' : ''; ?>" data-nav="home" aria-current="<?php echo $currentAction === 'home' ? 'page' : 'false'; ?>">Home</a></li>
                <li><a href="index.php?action=discover" class="<?php echo $currentAction === 'discover' ? 'active' : ''; ?>" data-nav="discover" aria-current="<?php echo $currentAction === 'discover' ? 'page' : 'false'; ?>">Discover</a></li>
                <li><a href="index.php?action=movies" class="<?php echo ($isMoviesPage && !$isGenresPage && !$isManagePage) ? 'active' : ''; ?>" data-nav="movies" aria-current="<?php echo ($isMoviesPage && !$isGenresPage && !$isManagePage) ? 'page' : 'false'; ?>">Movies</a></li>
                <li class="nav-genres-item">
                    <button type="button" class="nav-genres-btn" id="navGenresBtn" aria-haspopup="true" aria-expanded="false" aria-controls="navGenresMenu">Genres <i class="fas fa-chevron-down" aria-hidden="true"></i></button>
                    <ul class="nav-genres-menu" id="navGenresMenu">
                        <li><a href="index.php?action=movies"<?php echo $currentGenreNav === '' ? ' class="active"' : ''; ?>>All Genres</a></li>
                        <?php foreach ($navGenreList as $navGenre): ?>
                            <li><a href="index.php?action=movies&genre=<?php echo urlencode($navGenre); ?>"<?php echo strcasecmp(trim($navGenre), trim($currentGenreNav)) === 0 ? ' class="active"' : ''; ?>><?php echo htmlspecialchars($navGenre); ?></a></li>
                        <?php endforeach; ?>
                    </ul>
                </li>
                <li><a href="index.php?action=actors" class="<?php echo in_array($currentAction, array('actors', 'actor'), true) ? 'active' : ''; ?>" data-nav="actors" aria-current="<?php echo in_array($currentAction, array('actors', 'actor'), true) ? 'page' : 'false'; ?>">Actors</a></li>
                <?php if ($isAdminNav): ?>
                    <li><a href="index.php?action=list" class="<?php echo $isManagePage ? 'active' : ''; ?>" data-nav="manage" aria-current="<?php echo $isManagePage ? 'page' : 'false'; ?>">Manage Movies</a></li>
                    <li><a href="index.php?action=manageReviews" class="<?php echo $isManageReviewsPage ? 'active' : ''; ?>" data-nav="manageReviews" aria-current="<?php echo $isManageReviewsPage ? 'page' : 'false'; ?>">Manage Reviews</a></li>
                    <li><a href="index.php?action=messages" class="<?php echo $isMessagesPage ? 'active' : ''; ?>" data-nav="messages" aria-current="<?php echo $isMessagesPage ? 'page' : 'false'; ?>"><i class="fa-solid fa-envelope" style="margin-right: 4px;"></i> Messages<?php if ($unreadMsgCount > 0): ?><span class="nav-badge"><?php echo $unreadMsgCount; ?></span><?php endif; ?></a></li>
                <?php endif; ?>
            </ul>
            <div class="nav-right">
                <form class="nav-search" action="index.php" method="get" role="search">
                    <input type="hidden" name="action" value="games">
                    <?php if (!empty($_GET['genre'])): ?>
                        <input type="hidden" name="genre" value="<?php echo htmlspecialchars($_GET['genre']); ?>">
                    <?php endif; ?>
                    <?php if (!empty($_GET['view'])): ?>
                        <input type="hidden" name="view" value="<?php echo htmlspecialchars($_GET['view']); ?>">
                    <?php endif; ?>
                    <input type="search" name="search" list="movieSuggestions" placeholder="Search movies..." aria-label="Search movies" autocomplete="off" value="<?php echo isset($_GET['search']) ? htmlspecialchars($_GET['search']) : ''; ?>">
                    <datalist id="movieSuggestions">
                        <option value="The Dark Knight">
                        <option value="Inception">
                        <option value="Interstellar">
                        <option value="The Godfather">
                        <option value="Parasite">
                        <option value="Pulp Fiction">
                        <option value="The Matrix">
                        <option value="Forrest Gump">
                        <option value="The Silence of the Lambs">
                        <option value="Titanic">
                        <option value="Jurassic Park">
                        <option value="The Lion King">
                        <option value="Train to Busan">
                        <option value="Demon Slayer: Infinity Castle">
                        <option value="Death Note">
                        <option value="The King's Warden">
                        <option value="HUMINT">
                        <option value="Project Y">
                        <option value="Pavane">
                        <option value="Hope">
                        <option value="Colony">
                        <option value="Salmokji: Whispering Water">
                        <option value="No Other Choice">
                        <option value="Yadang: The Snitch">
                        <option value="My Daughter Is a Zombie">
                        <option value="Dark Nuns">
                        <option value="Hitman 2">
                        <option value="Omniscient Reader: The Prophecy">
                        <option value="Holy Night: Demon Hunters">
                        <option value="Wall to Wall">
                        <option value="The Great Flood">
                        <option value="Lost in Starlight">
                        <option value="Mantis">
                        <option value="Secret: Untold Melody">
                        <option value="The Match">
                    </datalist>
                    <button type="submit" class="nav-search-btn" aria-label="Search">
                        <svg viewBox="0 0 24 24" width="16" height="16" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="11" cy="11" r="8"></circle><line x1="21" y1="21" x2="16.65" y2="16.65"></line></svg>
                    </button>
                </form>
                <?php $navUserHref = (!empty($authController) && method_exists($authController, 'isAdmin') && $authController->isAdmin()) ? 'index.php?action=manageReviews' : 'index.php?action=account'; ?>
                <?php if (!empty($_SESSION['user'])): ?>
                    <a href="<?php echo $navUserHref; ?>" class="nav-user" id="navUser">
                        <span class="nav-user-avatar" aria-hidden="true"><?php echo strtoupper(substr(htmlspecialchars($_SESSION['user']['username']), 0, 1)); ?></span>
                        <span class="nav-user-name"><?php echo htmlspecialchars($_SESSION['user']['username']); ?></span>
                    </a>
                    <a href="index.php?action=logout" class="btn btn-ghost btn-sm">Logout</a>
                <?php else: ?>
                    <a href="index.php?action=login" class="btn btn-ghost btn-sm">Login</a>
                    <a href="index.php?action=register" class="btn btn-primary btn-sm">Register</a>
                <?php endif; ?>
            </div>
            <button class="nav-toggle" id="navToggle" aria-label="Toggle navigation" aria-expanded="false" aria-controls="navMenu">
                <span></span>
                <span></span>
                <span></span>
            </button>
        </nav>
    </header>

    <main class="site-main">
