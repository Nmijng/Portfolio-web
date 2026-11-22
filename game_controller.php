<?php
class GameController {
    private $pdo;
    private $cachedGames = null;

    public function __construct($pdo = null) {
        $this->pdo = $pdo;
        $this->ensureInteractionTables();
    }

    private function ensureInteractionTables() {
        if (!$this->pdo) { return; }
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS movie_genres (
            movie_id INT UNSIGNED NOT NULL,
            genre_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (movie_id, genre_id),
            CONSTRAINT fk_mg_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_mg_genre FOREIGN KEY (genre_id) REFERENCES genres(genre_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS submitted_reviews (
            review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            movie_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            title VARCHAR(120) NOT NULL,
            content TEXT NOT NULL,
            rating TINYINT UNSIGNED NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Pending',
            moderation_reason VARCHAR(255) NULL,
            spoiler TINYINT(1) NOT NULL DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX(status),
            INDEX idx_reviews_user (user_id),
            CONSTRAINT fk_reviews_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS movie_favorites (
            user_id INT UNSIGNED NOT NULL,
            movie_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY(user_id, movie_id),
            CONSTRAINT fk_favs_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_favs_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS review_likes (
            user_id INT UNSIGNED NOT NULL,
            review_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, review_id),
            CONSTRAINT fk_likes_review FOREIGN KEY (review_id) REFERENCES submitted_reviews(review_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_likes_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS movie_watchlist (
            user_id INT UNSIGNED NOT NULL,
            movie_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, movie_id),
            CONSTRAINT fk_watch_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_watch_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS review_comments (
            comment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
            review_id INT UNSIGNED NOT NULL,
            user_id INT UNSIGNED NOT NULL,
            content TEXT NOT NULL,
            status VARCHAR(20) NOT NULL DEFAULT 'Approved',
            moderation_reason VARCHAR(255) NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            INDEX idx_comments_status (status),
            INDEX idx_comments_user (user_id),
            CONSTRAINT fk_comments_review FOREIGN KEY (review_id) REFERENCES submitted_reviews(review_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS user_profiles (
            user_id INT UNSIGNED NOT NULL PRIMARY KEY,
            biography VARCHAR(500) NOT NULL DEFAULT '',
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS user_favorite_genres (
            user_id INT UNSIGNED NOT NULL,
            genre_id INT UNSIGNED NOT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            PRIMARY KEY (user_id, genre_id),
            CONSTRAINT fk_ufg_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
            CONSTRAINT fk_ufg_genre FOREIGN KEY (genre_id) REFERENCES genres(genre_id) ON DELETE CASCADE ON UPDATE CASCADE
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci");

        // Idempotent migrations for existing installations
        try {
            $this->pdo->exec("ALTER TABLE review_comments ADD COLUMN status VARCHAR(20) NOT NULL DEFAULT 'Approved'");
        } catch (Exception $e) {}
        try {
            $this->pdo->exec("ALTER TABLE review_comments ADD COLUMN moderation_reason VARCHAR(255) NULL");
        } catch (Exception $e) {}
        try {
            $this->pdo->exec("ALTER TABLE review_comments ADD INDEX idx_comments_status (status)");
        } catch (Exception $e) {}
        try {
            $this->pdo->exec("ALTER TABLE submitted_reviews ADD COLUMN moderation_reason VARCHAR(255) NULL");
        } catch (Exception $e) {}
    }

    public function normalizeModerationStatus($status) {
        $normalized = ucfirst(strtolower(trim((string) $status)));
        if (in_array($normalized, array('Pending', 'Accepted', 'Rejected'), true)) {
            return $normalized;
        }
        return 'Pending';
    }

    private function setModerationFlash($type, $text) {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $_SESSION['moderation_flash'] = array(
            'type' => $type,
            'text' => $text,
        );
    }

    public function consumeModerationFlash() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $flash = $_SESSION['moderation_flash'] ?? null;
        unset($_SESSION['moderation_flash']);
        return $flash;
    }

    public function getSessionUserId() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!empty($_SESSION['user']['user_id'])) {
            return (int) $_SESSION['user']['user_id'];
        }
        if (!empty($_SESSION['user']['username']) && $this->pdo) {
            $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE username = ? LIMIT 1");
            $stmt->execute([$_SESSION['user']['username']]);
            $uid = $stmt->fetchColumn();
            if ($uid) {
                $_SESSION['user']['user_id'] = (int) $uid;
                return (int) $uid;
            }
        }
        return 0;
    }

    public function resolveUserId($usernameOrId) {
        if (!$this->pdo) { return 0; }
        if (is_numeric($usernameOrId) && (int)$usernameOrId > 0) {
            return (int) $usernameOrId;
        }
        $name = trim((string) $usernameOrId);
        if ($name === '') {
            return $this->getSessionUserId();
        }
        if (isset($_SESSION['user']['username']) && strcasecmp($_SESSION['user']['username'], $name) === 0 && !empty($_SESSION['user']['user_id'])) {
            return (int) $_SESSION['user']['user_id'];
        }
        $stmt = $this->pdo->prepare("SELECT user_id FROM users WHERE username = ? LIMIT 1");
        $stmt->execute([$name]);
        $uid = $stmt->fetchColumn();
        return $uid ? (int) $uid : 0;
    }

    private function getSubmittedReviewsForGame($gameId) {
        if ($this->pdo) {
            $statement = $this->pdo->prepare("
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.status, r.spoiler, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                WHERE r.movie_id = ? AND r.status <> 'Rejected'
                ORDER BY r.created_at DESC
            ");
            $statement->execute(array((int)$gameId));
            return array_map(function ($review) {
                $likes = $this->countReviewLikes((int)$review['review_id']);
                $modStatus = $this->normalizeModerationStatus($review['status']);
                return array(
                    'review_id' => (int)$review['review_id'],
                    'user' => $review['username'],
                    'rating' => (int)$review['rating'],
                    'title' => $review['title'],
                    'content' => $review['content'],
                    'date' => date('Y-m-d', strtotime($review['created_at'])),
                    'status' => $modStatus,
                    'helpful' => $likes,
                    'likes' => $likes,
                    'spoiler' => (bool)$review['spoiler'],
                    'submitted' => $modStatus === 'Pending',
                );
            }, $statement->fetchAll());
        }
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (isset($_SESSION['submitted_reviews'][$gameId]) && is_array($_SESSION['submitted_reviews'][$gameId])) {
            return $_SESSION['submitted_reviews'][$gameId];
        }
        return array();
    }

    private function addSubmittedReview($gameId, $review) {
        if ($this->pdo) {
            $userId = !empty($review['user_id']) ? (int)$review['user_id'] : $this->resolveUserId($review['user'] ?? '');
            if ($userId <= 0) {
                $userId = $this->getSessionUserId();
            }
            if ($userId <= 0) {
                return false;
            }
            $statement = $this->pdo->prepare('INSERT INTO submitted_reviews (movie_id, user_id, title, content, rating, status, spoiler, moderation_reason) VALUES (?, ?, ?, ?, ?, ?, ?, ?)');
            return $statement->execute(array((int)$gameId, $userId, $review['title'], $review['content'], (int)$review['rating'], $review['status'], !empty($review['spoiler']) ? 1 : 0, $review['moderation_reason'] ?? null));
        }
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['submitted_reviews'][$gameId]) || !is_array($_SESSION['submitted_reviews'][$gameId])) {
            $_SESSION['submitted_reviews'][$gameId] = array();
        }
        $_SESSION['submitted_reviews'][$gameId][] = $review;
        return true;
    }

    private function getSessionUsername() {
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        return !empty($_SESSION['user']['username']) ? $_SESSION['user']['username'] : 'You';
    }

    public function synchronizeCatalog() {
        if (!$this->pdo) {
            return;
        }

        $this->pdo->exec("CREATE TABLE IF NOT EXISTS app_settings (
            setting_key VARCHAR(100) PRIMARY KEY,
            setting_value VARCHAR(255) NOT NULL
        ) ENGINE=InnoDB");

        $colCheck = $this->pdo->query("SHOW COLUMNS FROM movies LIKE 'media_type'");
        if ($colCheck && $colCheck->fetch() === false) {
            $this->pdo->exec("ALTER TABLE movies ADD COLUMN media_type VARCHAR(16) NOT NULL DEFAULT 'movie' AFTER image_path");
        }

        $check = $this->pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
        $check->execute(array('catalogue_seeded_v1'));
        if ($check->fetchColumn() === false) {
            $this->insertCatalogMovies($this->getFallbackGames());
            $this->pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute(array('catalogue_seeded_v1', '1'));
        }

        $checkKr = $this->pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
        $checkKr->execute(array('korean_2025_2026_seeded_v1'));
        if ($checkKr->fetchColumn() === false) {
            $this->insertCatalogMovies($this->getKorean20252026Catalog());
            $this->seedReviewsMap($this->getKorean20252026SeedReviews());
            $this->pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute(array('korean_2025_2026_seeded_v1', '1'));
        }

        $checkTv = $this->pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
        $checkTv->execute(array('tv_shows_top10_seeded_v1'));
        if ($checkTv->fetchColumn() === false) {
            $this->pdo->prepare("UPDATE movies SET media_type = 'tv' WHERE title = ?")->execute(array('Death Note'));
            $this->insertCatalogMovies($this->getTvShowsCatalog());
            $this->seedReviewsMap($this->getTvShowsSeedReviews());
            $this->pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute(array('tv_shows_top10_seeded_v1', '1'));
        }

        $checkDs = $this->pdo->prepare("SELECT setting_value FROM app_settings WHERE setting_key = ?");
        $checkDs->execute(array('demon_slayer_infinity_castle_v1'));
        if ($checkDs->fetchColumn() === false) {
            $this->insertCatalogMovies(array($this->getDemonSlayerMovie()));
            $this->seedReviewsMap($this->getDemonSlayerSeedReviews());
            $this->pdo->prepare("INSERT INTO app_settings (setting_key, setting_value) VALUES (?, ?) ON DUPLICATE KEY UPDATE setting_value = VALUES(setting_value)")
                ->execute(array('demon_slayer_infinity_castle_v1', '1'));
        }
    }

    private function insertCatalogMovies(array $catalog) {
        $findGenre = $this->pdo->prepare("SELECT genre_id FROM genres WHERE genre_name = ?");
        $addGenre = $this->pdo->prepare("INSERT IGNORE INTO genres (genre_name) VALUES (?)");
        $findMovie = $this->pdo->prepare("SELECT movie_id FROM movies WHERE title = ? LIMIT 1");
        $addMovie = $this->pdo->prepare("INSERT INTO movies (title, description, rating, image_path, media_type) VALUES (?, ?, ?, ?, ?)");
        $addMovieGenre = $this->pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");

        foreach ($catalog as $game) {
            $genreNames = !empty($game['genres']) && is_array($game['genres']) ? $game['genres'] : array($game['genres'] ?? 'Other');
            $genreIds = array();
            foreach ($genreNames as $gName) {
                $addGenre->execute(array($gName));
                $findGenre->execute(array($gName));
                $gid = (int) $findGenre->fetchColumn();
                if ($gid > 0) { $genreIds[] = $gid; }
            }

            $findMovie->execute(array($game['title']));
            $existingMovieId = $findMovie->fetchColumn();
            if ($existingMovieId !== false) {
                $movieId = (int) $existingMovieId;
            } else {
                $imagePath = $game['image_path'] ?? null;
                if ($imagePath && str_starts_with($imagePath, 'uploads/')) {
                    $imagePath = basename($imagePath);
                }
                $mediaType = ($game['media_type'] ?? 'movie') === 'tv' ? 'tv' : 'movie';
                $addMovie->execute(array(
                    $game['title'],
                    $game['description'],
                    min(10, max(1, (float) $game['rating'] * 2)),
                    $imagePath,
                    $mediaType,
                ));
                $movieId = (int) $this->pdo->lastInsertId();
            }

            foreach ($genreIds as $gid) {
                $addMovieGenre->execute(array($movieId, $gid));
            }
        }
    }

    private function seedReviewsMap(array $reviewsMap) {
        $seedUsers = array(
            array('minji_film', 'minji@kcinema.local'),
            array('hyun_cinema', 'hyun@kcinema.local'),
            array('seoul_critic', 'seoul@kcinema.local'),
            array('jihoon_k', 'jihoon@kcinema.local'),
            array('haneul_rev', 'haneul@kcinema.local'),
        );
        $addUser = $this->pdo->prepare("INSERT IGNORE INTO users (username, password_hash, email, role) VALUES (?, ?, ?, 'member')");
        $defaultHash = '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK';
        foreach ($seedUsers as $u) {
            $addUser->execute(array($u[0], $defaultHash, $u[1]));
        }

        $findUser = $this->pdo->prepare("SELECT user_id FROM users WHERE username = ? LIMIT 1");
        $findMovie = $this->pdo->prepare("SELECT movie_id FROM movies WHERE title = ? LIMIT 1");
        $checkReview = $this->pdo->prepare("SELECT review_id FROM submitted_reviews WHERE movie_id = ? AND user_id = ? AND title = ? LIMIT 1");
        $addReview = $this->pdo->prepare("INSERT INTO submitted_reviews (movie_id, user_id, title, content, rating, status, spoiler, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");

        foreach ($reviewsMap as $movieTitle => $reviews) {
            $findMovie->execute(array($movieTitle));
            $movieId = (int) $findMovie->fetchColumn();
            if ($movieId <= 0) {
                continue;
            }
            foreach ($reviews as $rev) {
                $findUser->execute(array($rev['user']));
                $userId = (int) $findUser->fetchColumn();
                if ($userId <= 0) {
                    continue;
                }
                $checkReview->execute(array($movieId, $userId, $rev['title']));
                if ($checkReview->fetchColumn() !== false) {
                    continue;
                }
                $addReview->execute(array(
                    $movieId,
                    $userId,
                    $rev['title'],
                    $rev['content'],
                    (int) $rev['rating'],
                    $rev['status'],
                    !empty($rev['spoiler']) ? 1 : 0,
                    $rev['created_at'],
                ));
            }
        }
    }

    private function getGames() {
        if ($this->cachedGames !== null) {
            return $this->cachedGames;
        }
        if (!$this->pdo) {
            $this->cachedGames = $this->withLiveReviewStats($this->getFallbackGames());
            return $this->cachedGames;
        }

        try {
            $this->synchronizeCatalog();
            $rows = $this->pdo->query("
                SELECT m.*, GROUP_CONCAT(DISTINCT g.genre_name ORDER BY g.genre_name ASC SEPARATOR ', ') AS genre_names
                FROM movies m
                LEFT JOIN movie_genres mg ON m.movie_id = mg.movie_id
                LEFT JOIN genres g ON g.genre_id = mg.genre_id
                GROUP BY m.movie_id
                ORDER BY m.movie_id ASC
            ")->fetchAll();
            $fallbackByTitle = array();
            foreach ($this->getFallbackGames() as $fallback) {
                $fallbackByTitle[$fallback['title']] = $fallback;
            }

            $games = array();
            foreach ($rows as $row) {
                $game = $fallbackByTitle[$row['title']] ?? array(
                    'slug' => strtolower(preg_replace('/[^a-z0-9]+/i', '_', $row['title'])),
                    'tagline' => 'Community movie review.',
                    'release_date' => date('M d, Y', strtotime($row['created_at'])),
                    'developer' => 'MovieReview community',
                    'publisher' => 'MovieReview',
                    'review_count' => 0,
                    'platforms' => array('PG-13'),
                    'featured' => false,
                    'recently_added' => true,
                    'most_reviewed' => false,
                );
                $imagePath = $row['image_path'] ?: 'assets/img/placeholder.svg';
                if (!str_contains($imagePath, '/')) {
                    $imagePath = 'uploads/' . $imagePath;
                }
                $game['game_id'] = (int) $row['movie_id'];
                $game['title'] = $row['title'];
                $game['description'] = $row['description'];
                $game['rating'] = (float) $row['rating'] / 2;
                $game['image_path'] = $imagePath;
                $game['genres'] = !empty($row['genre_names']) ? array_filter(array_map('trim', explode(',', $row['genre_names']))) : array('Other');
                $game['media_type'] = !empty($row['media_type']) ? $row['media_type'] : ($game['media_type'] ?? 'movie');
                $games[] = $game;
            }
            $this->cachedGames = $this->withLiveReviewStats($games);
            return $this->cachedGames;
        } catch (\PDOException $e) {
            $this->cachedGames = $this->withLiveReviewStats($this->getFallbackGames());
            return $this->cachedGames;
        }
    }

    /* Card totals and scores always come from the stored review records. */
    private function withLiveReviewStats($games) {
        foreach ($games as &$game) {
            $reviews = $this->getReviewsForGame((int) $game['game_id']);
            $game['review_count'] = count($reviews);
            if (!empty($reviews)) {
                $sum = 0;
                foreach ($reviews as $review) { $sum += (int) $review['rating']; }
                $game['rating'] = round($sum / count($reviews), 1);
            }
        }
        unset($game);
        return $games;
    }

    private function getFallbackGames() {
        $legacyGames = array(
            array(
                'game_id' => 1,
                'title' => 'The Dark Knight',
                'slug' => 'dark_knight',
                'tagline' => 'Why so serious?',
                'description' => 'When the menace known as the Joker wreaks havoc and chaos on the people of Gotham, Batman must accept one of the greatest psychological and physical tests of his ability to fight injustice.',
                'release_date' => 'Jul 18, 2008',
                'developer' => 'Christopher Nolan',
                'publisher' => 'Warner Bros. Pictures',
                'image_path' => 'uploads/dark_knight.jpg',
                'rating' => 4.9,
                'review_count' => 3120,
                'genres' => array('Action', 'Crime', 'Drama'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Christopher Nolan'),
                    array('role' => 'Producer', 'person' => 'Charles Roven'),
                    array('role' => 'Writer', 'person' => 'Jonathan Nolan & Christopher Nolan'),
                    array('role' => 'Composer', 'person' => 'Hans Zimmer'),
                ),
                'cast' => array(
                    array('name' => 'Christian Bale', 'role' => 'Bruce Wayne / Batman', 'img' => ''),
                    array('name' => 'Heath Ledger', 'role' => 'The Joker', 'img' => ''),
                    array('name' => 'Aaron Eckhart', 'role' => 'Harvey Dent / Two-Face', 'img' => ''),
                    array('name' => 'Michael Caine', 'role' => 'Alfred Pennyworth', 'img' => ''),
                    array('name' => 'Gary Oldman', 'role' => 'James Gordon', 'img' => ''),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => true,
            ),
            array(
                'game_id' => 2,
                'title' => 'Inception',
                'slug' => 'inception',
                'tagline' => 'Your mind is the scene of the crime.',
                'description' => 'A thief who steals corporate secrets through the use of dream-sharing technology is given the inverse task of planting an idea into the mind of a CEO.',
                'release_date' => 'Jul 16, 2010',
                'developer' => 'Christopher Nolan',
                'publisher' => 'Warner Bros. Pictures',
                'image_path' => 'uploads/inception.jpg',
                'rating' => 4.8,
                'review_count' => 4210,
                'genres' => array('Sci-Fi', 'Action', 'Thriller'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Christopher Nolan'),
                    array('role' => 'Producer', 'person' => 'Emma Thomas'),
                    array('role' => 'Writer', 'person' => 'Christopher Nolan'),
                    array('role' => 'Composer', 'person' => 'Hans Zimmer'),
                ),
                'cast' => array(
                    array('name' => 'Leonardo DiCaprio', 'role' => 'Dom Cobb', 'img' => ''),
                    array('name' => 'Joseph Gordon-Levitt', 'role' => 'Arthur', 'img' => ''),
                    array('name' => 'Elliot Page', 'role' => 'Ariadne', 'img' => ''),
                    array('name' => 'Tom Hardy', 'role' => 'Eames', 'img' => ''),
                    array('name' => 'Ken Watanabe', 'role' => 'Saito', 'img' => ''),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => true,
            ),
            array(
                'game_id' => 3,
                'title' => 'Interstellar',
                'slug' => 'interstellar',
                'tagline' => 'Mankind was born on Earth. It was never meant to die here.',
                'description' => 'A team of explorers travel through a wormhole in space in an attempt to ensure humanity survival.',
                'release_date' => 'Nov 7, 2014',
                'developer' => 'Christopher Nolan',
                'publisher' => 'Paramount Pictures',
                'image_path' => 'uploads/interstellar.jpg',
                'rating' => 4.7,
                'review_count' => 2890,
                'genres' => array('Sci-Fi', 'Adventure', 'Drama'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Christopher Nolan'),
                    array('role' => 'Producer', 'person' => 'Emma Thomas'),
                    array('role' => 'Writer', 'person' => 'Jonathan Nolan & Christopher Nolan'),
                    array('role' => 'Composer', 'person' => 'Hans Zimmer'),
                ),
                'cast' => array(
                    array('name' => 'Matthew McConaughey', 'role' => 'Joseph Cooper', 'img' => ''),
                    array('name' => 'Anne Hathaway', 'role' => 'Dr. Amelia Brand', 'img' => ''),
                    array('name' => 'Jessica Chastain', 'role' => 'Murphy Cooper', 'img' => ''),
                    array('name' => 'Michael Caine', 'role' => 'Prof. Brand', 'img' => ''),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 4,
                'title' => 'The Godfather',
                'slug' => 'the_godfather',
                'tagline' => 'An offer you can\'t refuse.',
                'description' => 'The aging patriarch of an organized crime dynasty transfers control of his clandestine empire to his reluctant son.',
                'release_date' => 'Mar 24, 1972',
                'developer' => 'Francis Ford Coppola',
                'publisher' => 'Paramount Pictures',
                'image_path' => 'uploads/godfather.jpg',
                'rating' => 5.0,
                'review_count' => 3876,
                'genres' => array('Crime', 'Drama'),
                'platforms' => array('R'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Francis Ford Coppola'),
                    array('role' => 'Producer', 'person' => 'Albert S. Ruddy'),
                    array('role' => 'Writer', 'person' => 'Mario Puzo & Francis Ford Coppola'),
                    array('role' => 'Composer', 'person' => 'Nino Rota'),
                ),
                'cast' => array(
                    array('name' => 'Marlon Brando', 'role' => 'Don Vito Corleone', 'img' => ''),
                    array('name' => 'Al Pacino', 'role' => 'Michael Corleone', 'img' => ''),
                    array('name' => 'James Caan', 'role' => 'Sonny Corleone', 'img' => ''),
                    array('name' => 'Robert Duvall', 'role' => 'Tom Hagen', 'img' => ''),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => true,
            ),
            array(
                'game_id' => 5,
                'title' => 'Parasite',
                'slug' => 'parasite',
                'tagline' => 'Act like you own the place.',
                'description' => 'Greed and class discrimination threaten the newly formed symbiotic relationship between the wealthy Park family and the destitute Kim clan.',
                'release_date' => 'May 30, 2019',
                'developer' => 'Bong Joon-ho',
                'publisher' => 'CJ Entertainment',
                'image_path' => 'uploads/parasite.jpg',
                'rating' => 4.9,
                'review_count' => 1987,
                'genres' => array('Thriller', 'Drama'),
                'platforms' => array('R'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Bong Joon-ho'),
                    array('role' => 'Producer', 'person' => 'Bong Joon-ho & Lee Joon'),
                    array('role' => 'Writer', 'person' => 'Bong Joon-ho & Han Jin-won'),
                    array('role' => 'Composer', 'person' => 'Jung Jae-il'),
                ),
                'cast' => array(
                    array('name' => 'Song Kang-ho', 'role' => 'Kim Ki-taek', 'img' => ''),
                    array('name' => 'Lee Sun-kyun', 'role' => 'Park Dong-ik', 'img' => ''),
                    array('name' => 'Cho Yeo-jeong', 'role' => 'Choi Yeon-gyo', 'img' => ''),
                    array('name' => 'Choi Woo-shik', 'role' => 'Kim Ki-woo', 'img' => 'uploads/cast_Choi_Woo_shik.jpg'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 6,
                'title' => 'Pulp Fiction',
                'slug' => 'pulp_fiction',
                'tagline' => 'You won\'t know the facts until you\'re in too deep.',
                'description' => 'Five interwoven tales of violence and redemption unfold in Los Angeles: a burger-loving hitman, a boxer, a mob boss\'s wife, and a pair of small-time crooks.',
                'release_date' => 'Oct 14, 1994',
                'developer' => 'Quentin Tarantino',
                'publisher' => 'Miramax',
                'image_path' => 'uploads/pulp_fiction.jpg',
                'rating' => 4.8,
                'review_count' => 5120,
                'genres' => array('Crime', 'Thriller'),
                'platforms' => array('R'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Quentin Tarantino'),
                    array('role' => 'Producer', 'person' => 'Miramax'),
                    array('role' => 'Writer', 'person' => 'Quentin Tarantino & Roger Avary'),
                    array('role' => 'Composer', 'person' => 'Quentin Tarantino'),
                ),
                'cast' => array(
                    array('name' => 'John Travolta', 'role' => 'Vincent Vega', 'img' => ''),
                    array('name' => 'Samuel L. Jackson', 'role' => 'Jules Winnfield', 'img' => ''),
                    array('name' => 'Uma Thurman', 'role' => 'Mia Wallace', 'img' => ''),
                    array('name' => 'Bruce Willis', 'role' => 'Butch Coolidge', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 7,
                'title' => 'The Matrix',
                'slug' => 'the_matrix',
                'tagline' => 'Free your mind.',
                'description' => 'A computer hacker learns from mysterious rebels about the true nature of his reality and his power to free his mind.',
                'release_date' => 'Mar 31, 1999',
                'developer' => 'Lana Wachowski',
                'publisher' => 'Warner Bros. Pictures',
                'image_path' => 'uploads/the_matrix.jpg',
                'rating' => 4.7,
                'review_count' => 4455,
                'genres' => array('Sci-Fi', 'Action'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lana Wachowski & Lilly Wachowski'),
                    array('role' => 'Producer', 'person' => 'Lana Wachowski & Lilly Wachowski'),
                    array('role' => 'Writer', 'person' => 'Lana Wachowski & Lilly Wachowski'),
                    array('role' => 'Composer', 'person' => 'Don Davis'),
                ),
                'cast' => array(
                    array('name' => 'Keanu Reeves', 'role' => 'Neo', 'img' => ''),
                    array('name' => 'Laurence Fishburne', 'role' => 'Morpheus', 'img' => ''),
                    array('name' => 'Carrie-Anne Moss', 'role' => 'Trinity', 'img' => ''),
                    array('name' => 'Hugo Weaving', 'role' => 'Agent Smith', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 8,
                'title' => 'Forrest Gump',
                'slug' => 'forrest_gump',
                'tagline' => 'Life is like a box of chocolates.',
                'description' => 'The presidencies of Kennedy and Johnson, the Vietnam War, and the Apollo missions — Forrest Gump weaves together the defining moments of the 20th century through the eyes of a kind man with a simple heart.',
                'release_date' => 'Jul 6, 1994',
                'developer' => 'Robert Zemeckis',
                'publisher' => 'Paramount Pictures',
                'image_path' => 'uploads/forrest_gump.jpg',
                'rating' => 4.6,
                'review_count' => 4987,
                'genres' => array('Drama', 'Adventure'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Robert Zemeckis'),
                    array('role' => 'Producer', 'person' => 'Douglas Wick'),
                    array('role' => 'Writer', 'person' => 'Winston Groom & Eric Roth'),
                    array('role' => 'Composer', 'person' => 'Alan Silvestri'),
                ),
                'cast' => array(
                    array('name' => 'Tom Hanks', 'role' => 'Forrest Gump', 'img' => ''),
                    array('name' => 'Robin Wright', 'role' => 'Jenny Curran', 'img' => ''),
                    array('name' => 'Gary Sinise', 'role' => 'Lieutenant Dan', 'img' => ''),
                    array('name' => 'Sally Field', 'role' => 'Mrs. Gump', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 9,
                'title' => 'The Silence of the Lambs',
                'slug' => 'the_silence_of_the_lambs',
                'tagline' => 'To enter the mind of a killer, she must challenge the mind of a madman.',
                'description' => 'A young FBI cadet must receive the help of an incarcerated and manipulative cannibal killer to catch another serial killer who skins his victims.',
                'release_date' => 'Feb 14, 1991',
                'developer' => 'Jonathan Demme',
                'publisher' => 'Conspiracy International',
                'image_path' => 'assets/img/placeholder.svg',
                'rating' => 4.8,
                'review_count' => 2654,
                'genres' => array('Thriller', 'Horror', 'Drama'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Jonathan Demme'),
                    array('role' => 'Producer', 'person' => 'Dino De Laurentiis'),
                    array('role' => 'Writer', 'person' => 'Thomas Harris & Ted Tally'),
                    array('role' => 'Composer', 'person' => 'Laurence Rosenthal'),
                ),
                'cast' => array(
                    array('name' => 'Jodie Foster', 'role' => 'Clarice Starling', 'img' => ''),
                    array('name' => 'Anthony Hopkins', 'role' => 'Hannibal Lecter', 'img' => ''),
                    array('name' => 'Scott Glenn', 'role' => 'Jack Crawford', 'img' => ''),
                    array('name' => 'Ted Levine', 'role' => 'Buffalo Bill', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 10,
                'title' => 'Titanic',
                'slug' => 'titanic',
                'tagline' => 'I\'m the king of the world!',
                'description' => 'A seventeen-year-old aristocrat falls in love with a kind but poor artist aboard the luxurious, ill-fated R.M.S. Titanic.',
                'release_date' => 'Dec 19, 1997',
                'developer' => 'James Cameron',
                'publisher' => 'Paramount Pictures',
                'image_path' => 'assets/img/placeholder.svg',
                'rating' => 4.5,
                'review_count' => 4332,
                'genres' => array('Romance', 'Drama'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'James Cameron'),
                    array('role' => 'Producer', 'person' => 'Jon Landers & James Cameron'),
                    array('role' => 'Writer', 'person' => 'James Cameron'),
                    array('role' => 'Composer', 'person' => 'James Horner'),
                ),
                'cast' => array(
                    array('name' => 'Leonardo DiCaprio', 'role' => 'Jack Dawson', 'img' => ''),
                    array('name' => 'Kate Winslet', 'role' => 'Rose DeWitt Bukater', 'img' => ''),
                    array('name' => 'Billy Zane', 'role' => 'Cal Hockley', 'img' => ''),
                    array('name' => 'Kathy Bates', 'role' => 'Ruth DeWitt Bukater', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 11,
                'title' => 'Jurassic Park',
                'slug' => 'jurassic_park',
                'tagline' => 'Life finds a way.',
                'description' => 'A pragmatic paleontologist touring an almost complete theme park on an island must protect a couple of kids when the power fails and the dinosaurs run loose.',
                'release_date' => 'Jun 11, 1993',
                'developer' => 'Steven Spielberg',
                'publisher' => 'Universal Pictures',
                'image_path' => 'assets/img/placeholder.svg',
                'rating' => 4.7,
                'review_count' => 5678,
                'genres' => array('Adventure', 'Sci-Fi'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Steven Spielberg'),
                    array('role' => 'Producer', 'person' => 'Kathleen Kennedy'),
                    array('role' => 'Writer', 'person' => 'Michael Crichton & David Koepp'),
                    array('role' => 'Composer', 'person' => 'John Williams'),
                ),
                'cast' => array(
                    array('name' => 'Sam Neill', 'role' => 'Dr. Alan Grant', 'img' => ''),
                    array('name' => 'Laura Dern', 'role' => 'Dr. Ellie Sattler', 'img' => ''),
                    array('name' => 'Jeff Goldblum', 'role' => 'Dr. Ian Malcolm', 'img' => ''),
                    array('name' => 'Richard Attenborough', 'role' => 'John Hammond', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 12,
                'title' => 'The Lion King',
                'slug' => 'the_lion_king',
                'tagline' => 'The circle of life.',
                'description' => 'Lion prince Simba flees his kingdom after the tragedy of his father\'s death, only to learn the true meaning of responsibility, bravery and belonging.',
                'release_date' => 'Jun 15, 1994',
                'developer' => 'Roger Allers',
                'publisher' => 'Walt Disney Pictures',
                'image_path' => 'assets/img/placeholder.svg',
                'rating' => 4.7,
                'review_count' => 3456,
                'genres' => array('Animation', 'Adventure'),
                'platforms' => array('G'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Roger Allers & Rob Minkoff'),
                    array('role' => 'Producer', 'person' => 'Don Hahn'),
                    array('role' => 'Writer', 'person' => 'Irene Mecchi & Jonathan Roberts'),
                    array('role' => 'Composer', 'person' => 'Hans Zimmer'),
                ),
                'cast' => array(
                    array('name' => 'Matthew Broderick', 'role' => 'Simba', 'img' => ''),
                    array('name' => 'Jeremy Irons', 'role' => 'Scar', 'img' => ''),
                    array('name' => 'James Earl Jones', 'role' => 'Mufasa', 'img' => ''),
                    array('name' => 'Nathan Lane', 'role' => 'Timon', 'img' => ''),
                    array('name' => 'Ernie Sabella', 'role' => 'Pumbaa', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 13,
                'title' => 'Train to Busan',
                'slug' => 'train_to_busan',
                'tagline' => 'A deadly outbreak turns a speeding train into a fight for survival.',
                'description' => 'A workaholic and his wife struggle to protect their daughter when a mysterious zombie outbreak spreads through South Korea, turning a high-speed train into a death trap.',
                'release_date' => 'Aug 26, 2016',
                'developer' => 'Yeon Sang-ho',
                'publisher' => 'Next Entertainment World',
                'image_path' => 'uploads/train_to_busan.jpg',
                'rating' => 4.3,
                'review_count' => 1245,
                'genres' => array('Horror', 'Action'),
                'platforms' => array('TV-MA'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Yeon Sang-ho'),
                    array('role' => 'Producer', 'person' => 'Next Entertainment World'),
                    array('role' => 'Writer', 'person' => 'Yeon Sang-ho & Bong Joon-ho'),
                    array('role' => 'Composer', 'person' => 'Jung Jae-il'),
                ),
                'cast' => array(
                    array('name' => 'Gong Yoo', 'role' => 'Seok-ju', 'img' => 'uploads/cast_Gong_Yoo_commons.jpg'),
                    array('name' => 'Ma Dong-seok', 'role' => 'Sang-hwa', 'img' => 'uploads/cast_Ma_Dong_seok_commons.jpg'),
                    array('name' => 'Choi Woo-shik', 'role' => 'Dong-hwa', 'img' => 'uploads/cast_Choi_Woo_shik_commons.png'),
                ),
                'featured' => false,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 14,
                'title' => 'Death Note',
                'slug' => 'death_note',
                'tagline' => 'A genius finds a notebook that kills anyone in its name.',
                'description' => 'A brilliant high school student discovers a supernatural notebook that grants the power to kill any person by writing their name in it, and sets a dangerous game with the world\'s greatest detective.',
                'release_date' => 'Jun 25, 2006',
                'developer' => 'Madhouse',
                'publisher' => 'Warner Bros. Pictures Japan',
                'image_path' => 'uploads/death_note.jpg',
                'rating' => 4.4,
                'review_count' => 1987,
                'genres' => array('Thriller', 'Crime'),
                'platforms' => array('PG-13'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Robert Luketic'),
                    array('role' => 'Producer', 'person' => 'Madhouse'),
                    array('role' => 'Writer', 'person' => 'Tsutomu Ito & Robert Luketic'),
                    array('role' => 'Composer', 'person' => 'Shiro Sagisu'),
                ),
                'cast' => array(
                    array('name' => 'Nishio Yuya', 'role' => 'Light Yagami', 'img' => ''),
                    array('name' => 'Kira Amano', 'role' => 'Misa Amane', 'img' => ''),
                    array('name' => 'Takaoka Ryo', 'role' => 'L', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
                'media_type' => 'tv',
            ),
        );

        return array_merge($legacyGames, array($this->getDemonSlayerMovie()), $this->getKorean20252026Catalog(), $this->getTvShowsCatalog());
    }

    public function getDemonSlayerMovie() {
        return array(
            'game_id' => 99,
            'title' => 'Demon Slayer: Infinity Castle',
            'slug' => 'demon_slayer_infinity_castle',
            'tagline' => 'Enter the infinite fortress. The final battle begins.',
            'description' => 'Tanjiro and the Demon Slayer Corps plunge into Muzan Kibutsuji\'s terrifying Infinity Castle for the definitive, world-shaking final war against the Upper Rank demons.',
            'release_date' => 'Oct 16, 2024',
            'developer' => 'Haruo Sotozaki',
            'publisher' => 'ufotable / Aniplex / Toho',
            'image_path' => 'uploads/demon_slayer_infinity_castle.jpg',
            'rating' => 4.9,
            'review_count' => 8,
            'genres' => array('Animation', 'Action', 'Adventure'),
            'platforms' => array('PG-13'),
            'media_type' => 'movie',
            'crew' => array(
                array('role' => 'Director', 'person' => 'Haruo Sotozaki'),
                array('role' => 'Animation Studio', 'person' => 'ufotable'),
                array('role' => 'Composer', 'person' => 'Yuki Kajiura & Go Shiina'),
                array('role' => 'Original Creator', 'person' => 'Koyoharu Gotouge'),
            ),
            'cast' => array(
                array('name' => 'Natsuki Hanae', 'role' => 'Tanjiro Kamado', 'img' => ''),
                array('name' => 'Akari Kito', 'role' => 'Nezuko Kamado', 'img' => ''),
                array('name' => 'Hiro Shimono', 'role' => 'Zenitsu Agatsuma', 'img' => ''),
                array('name' => 'Yoshitsugu Matsuoka', 'role' => 'Inosuke Hashibira', 'img' => ''),
            ),
            'featured' => true,
            'recently_added' => true,
            'most_reviewed' => true,
        );
    }

    private function getDemonSlayerSeedReviews() {
        return array(
            'Demon Slayer: Infinity Castle' => array(
                array(
                    'user' => 'minji_film',
                    'title' => 'ufotable achieves absolute animation perfection',
                    'content' => 'The Infinity Castle sequences defy imagination. The multidimensional camera choreography, lighting, and visceral emotion make this a cinematic milestone.',
                    'rating' => 5,
                    'status' => 'Accepted',
                    'spoiler' => 0,
                    'created_at' => '2024-10-18 14:20:00',
                ),
                array(
                    'user' => 'seoul_critic',
                    'title' => 'An epic escalation for the Demon Slayer Corps',
                    'content' => 'Heart-pounding sound design and relentless pacing. The confrontation between Hashira and Upper Rank demons delivers on every promise.',
                    'rating' => 5,
                    'status' => 'Accepted',
                    'spoiler' => 0,
                    'created_at' => '2024-10-20 18:45:00',
                ),
            ),
        );
    }

    private function getTvShowsCatalog() {
        return array(
            array(
                'game_id' => 37,
                'slug' => 'breaking_bad',
                'title' => 'Breaking Bad',
                'tagline' => 'A mild-mannered chemistry teacher turns crystal empire mastermind.',
                'description' => 'After a terminal lung cancer diagnosis, high school chemistry teacher Walter White teams up with former student Jesse Pinkman in Albuquerque to secure his family\'s future—slowly losing his soul across five razor-sharp seasons.',
                'release_date' => 'Jan 20, 2008',
                'developer' => 'Vince Gilligan',
                'publisher' => 'AMC / Sony Pictures Television',
                'image_path' => 'uploads/tv_breaking_bad.jpg',
                'rating' => 4.9,
                'review_count' => 7,
                'genres' => array('Crime', 'Drama'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creator', 'person' => 'Vince Gilligan'),
                    array('role' => 'Cinematography', 'person' => 'Michael Slovis'),
                    array('role' => 'Composer', 'person' => 'Dave Porter'),
                ),
                'cast' => array(
                    array('name' => 'Bryan Cranston', 'role' => 'Walter White', 'img' => ''),
                    array('name' => 'Aaron Paul', 'role' => 'Jesse Pinkman', 'img' => ''),
                    array('name' => 'Bob Odenkirk', 'role' => 'Saul Goodman', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 38,
                'slug' => 'attack_on_titan',
                'title' => 'Attack on Titan',
                'tagline' => 'Behind three towering walls, humanity confronts monstrous truth.',
                'description' => 'When colossal Titans shatter Shiganshina District, young Eren Yeager enlists in the Scout Regiment—uncovering political conspiracies, ancestral trauma, and devastating moral warfare across an epic four-season anime milestone.',
                'release_date' => 'Apr 07, 2013',
                'developer' => 'Wit Studio / MAPPA',
                'publisher' => 'Kodansha / NHK',
                'image_path' => 'uploads/tv_attack_on_titan.jpg',
                'rating' => 4.8,
                'review_count' => 6,
                'genres' => array('Action', 'Drama'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creator', 'person' => 'Hajime Isayama'),
                    array('role' => 'Composer', 'person' => 'Hiroyuki Sawano'),
                ),
                'cast' => array(
                    array('name' => 'Yuki Kaji', 'role' => 'Eren Yeager', 'img' => 'uploads/cast_kaji_yuki.png'),
                    array('name' => 'Yui Ishikawa', 'role' => 'Mikasa Ackerman', 'img' => ''),
                    array('name' => 'Hiroshi Kamiya', 'role' => 'Levi Ackerman', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 39,
                'slug' => 'better_call_saul',
                'title' => 'Better Call Saul',
                'tagline' => 'Before Heisenberg, Jimmy McGill learned how far compromises stretch.',
                'description' => 'Tracking scrappy public defender Jimmy McGill\'s six-season transformation into flamboyant cartel lawyer Saul Goodman alongside legal strategist Kim Wexler and enforcer Mike Ehrmantraut.',
                'release_date' => 'Feb 08, 2015',
                'developer' => 'Vince Gilligan & Peter Gould',
                'publisher' => 'AMC',
                'image_path' => 'uploads/tv_better_call_saul.jpg',
                'rating' => 4.8,
                'review_count' => 5,
                'genres' => array('Crime', 'Drama'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creators', 'person' => 'Vince Gilligan & Peter Gould'),
                    array('role' => 'Composer', 'person' => 'Dave Porter'),
                ),
                'cast' => array(
                    array('name' => 'Bob Odenkirk', 'role' => 'Jimmy McGill', 'img' => ''),
                    array('name' => 'Rhea Seehorn', 'role' => 'Kim Wexler', 'img' => ''),
                    array('name' => 'Jonathan Banks', 'role' => 'Mike Ehrmantraut', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 40,
                'slug' => 'arcane',
                'title' => 'Arcane',
                'tagline' => 'Two sisters stand on opposite sides of a war between Piltover and Zaun.',
                'description' => 'Set across gilded innovation hub Piltover and suffocating undercity Zaun, sisters Vi and Jinx are torn apart by volatile arcane science, political betrayal, and breathtaking painterly animation.',
                'release_date' => 'Nov 06, 2021',
                'developer' => 'Fortiche / Riot Games',
                'publisher' => 'Netflix',
                'image_path' => 'uploads/tv_arcane.jpg',
                'rating' => 4.8,
                'review_count' => 4,
                'genres' => array('Animation', 'Sci-Fi'),
                'platforms' => array('TV-14'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creators', 'person' => 'Christian Linke & Alex Yee'),
                    array('role' => 'Animation Studio', 'person' => 'Fortiche Production'),
                ),
                'cast' => array(
                    array('name' => 'Hailee Steinfeld', 'role' => 'Vi', 'img' => ''),
                    array('name' => 'Ella Purnell', 'role' => 'Jinx', 'img' => ''),
                    array('name' => 'Kevin Alejandro', 'role' => 'Jayce Talis', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 41,
                'slug' => 'squid_game',
                'title' => 'Squid Game',
                'tagline' => '456 desperate players risk everything for childhood games.',
                'description' => 'Deeply indebted citizens accept a mysterious invitation to compete in lethal twists on Korean childhood games for a 45.6 billion won prize—while Seong Gi-hun fights to dismantle the system from within.',
                'release_date' => 'Sep 17, 2021',
                'developer' => 'Hwang Dong-hyuk',
                'publisher' => 'Netflix / Siren Pictures',
                'image_path' => 'uploads/tv_squid_game.jpg',
                'rating' => 4.7,
                'review_count' => 6,
                'genres' => array('Thriller', 'Drama'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creator', 'person' => 'Hwang Dong-hyuk'),
                    array('role' => 'Composer', 'person' => 'Jung Jae-il'),
                ),
                'cast' => array(
                    array('name' => 'Lee Jung-jae', 'role' => 'Seong Gi-hun', 'img' => ''),
                    array('name' => 'Lee Byung-hun', 'role' => 'Front Man', 'img' => 'uploads/cast_lee_byung_hun.jpg'),
                    array('name' => 'HoYeon Jung', 'role' => 'Kang Sae-byeok', 'img' => 'uploads/cast_hoyeon_jung.jpg'),
                    array('name' => 'Park Hae-soo', 'role' => 'Cho Sang-woo', 'img' => 'uploads/cast_park_hae_soo.jpg'),
                    array('name' => 'Gong Yoo', 'role' => 'The Salesman (Recruiter)', 'img' => 'uploads/cast_Gong_Yoo_commons.jpg'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 42,
                'slug' => 'weak_hero',
                'title' => 'Weak Hero: Class 1',
                'tagline' => 'Brilliance, physics, and silent fury shatter brutal school hierarchies.',
                'description' => 'Quiet top student Yeon Si-eun uses razor-sharp observation, everyday objects, and loyalty to two unlikely friends to confront escalating high-school violence head-on.',
                'release_date' => 'Nov 18, 2022',
                'developer' => 'You Su-min',
                'publisher' => 'Wavve / Netflix',
                'image_path' => 'uploads/tv_weak_hero.jpg',
                'rating' => 4.6,
                'review_count' => 5,
                'genres' => array('Action', 'Drama'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Director', 'person' => 'You Su-min'),
                    array('role' => 'Creator', 'person' => 'Han Jun-hee'),
                ),
                'cast' => array(
                    array('name' => 'Park Ji-hoon', 'role' => 'Yeon Si-eun', 'img' => 'uploads/cast_park_ji_hoon.jpg'),
                    array('name' => 'Choi Hyun-wook', 'role' => 'Ahn Su-ho', 'img' => ''),
                    array('name' => 'Hong Kyung', 'role' => 'Oh Beom-seok', 'img' => 'uploads/cast_hong_kyung.jpg'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 43,
                'slug' => 'moving',
                'title' => 'Moving',
                'tagline' => 'Superpowered parents fight to protect their children from cold-war ghosts.',
                'description' => 'High schoolers hiding inherited superhuman abilities cross paths with retired Black Ops parents when ruthless foreign assassins resurface across modern Seoul.',
                'release_date' => 'Aug 09, 2023',
                'developer' => 'Park In-je & Kang Full',
                'publisher' => 'Disney+ / Studio&NEW',
                'image_path' => 'uploads/tv_moving.jpg',
                'rating' => 4.6,
                'review_count' => 5,
                'genres' => array('Action', 'Sci-Fi'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Writer', 'person' => 'Kang Full'),
                    array('role' => 'Director', 'person' => 'Park In-je'),
                ),
                'cast' => array(
                    array('name' => 'Zo In-sung', 'role' => 'Kim Doo-sik', 'img' => 'uploads/cast_zo_in_sung.jpg'),
                    array('name' => 'Ryu Seung-ryong', 'role' => 'Jang Ju-won', 'img' => ''),
                    array('name' => 'Han Hyo-joo', 'role' => 'Lee Mi-hyun', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 44,
                'slug' => 'the_glory',
                'title' => 'The Glory',
                'tagline' => 'Years after brutal school abuse, every move on the Go board closes in.',
                'description' => 'Surviving horrific teenage bullying, Moon Dong-eun dedicates nearly twenty years to orchestrating meticulous psychological retribution against her tormentors and those who enabled them.',
                'release_date' => 'Dec 30, 2022',
                'developer' => 'Kim Eun-sook & Ahn Gil-ho',
                'publisher' => 'Netflix / Hwa&Dam Pictures',
                'image_path' => 'uploads/tv_the_glory.jpg',
                'rating' => 4.5,
                'review_count' => 4,
                'genres' => array('Drama', 'Thriller'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Writer', 'person' => 'Kim Eun-sook'),
                    array('role' => 'Director', 'person' => 'Ahn Gil-ho'),
                ),
                'cast' => array(
                    array('name' => 'Song Hye-kyo', 'role' => 'Moon Dong-eun', 'img' => 'uploads/cast_song_hye_kyo.jpg'),
                    array('name' => 'Yeom Hye-ran', 'role' => 'Kang Hyeon-nam', 'img' => 'uploads/cast_yeom_hye_ran.jpg'),
                    array('name' => 'Lim Ji-yeon', 'role' => 'Park Yeon-jin', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 45,
                'slug' => 'dark',
                'title' => 'Dark',
                'tagline' => 'The question is not where the missing child went, but when.',
                'description' => 'When two children vanish in small German town Winden, four estranged families uncover a labyrinth of time cycles, nuclear secrets, and generational paradoxes spanning 1921 to 2053.',
                'release_date' => 'Dec 01, 2017',
                'developer' => 'Baran bo Odar & Jantje Friese',
                'publisher' => 'Netflix',
                'image_path' => 'uploads/tv_dark.jpg',
                'rating' => 4.5,
                'review_count' => 4,
                'genres' => array('Sci-Fi', 'Thriller'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creators', 'person' => 'Baran bo Odar & Jantje Friese'),
                    array('role' => 'Composer', 'person' => 'Ben Frost'),
                ),
                'cast' => array(
                    array('name' => 'Louis Hofmann', 'role' => 'Jonas Kahnwald', 'img' => ''),
                    array('name' => 'Lisa Vicari', 'role' => 'Martha Nielsen', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 46,
                'slug' => 'stranger_things',
                'title' => 'Stranger Things',
                'tagline' => 'Hawkins lights flicker whenever the Upside Down bleeds into the 1980s.',
                'description' => 'Following the disappearance of young Will Byers, a tight-knit band of Hawkins kids teams up with telekinetic escapee Eleven against government labs and Lovecraftian terrors.',
                'release_date' => 'Jul 15, 2016',
                'developer' => 'The Duffer Brothers',
                'publisher' => 'Netflix',
                'image_path' => 'uploads/tv_stranger_things.jpg',
                'rating' => 4.4,
                'review_count' => 5,
                'genres' => array('Sci-Fi', 'Horror'),
                'platforms' => array('TV-14'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creators', 'person' => 'Matt & Ross Duffer'),
                    array('role' => 'Composers', 'person' => 'Kyle Dixon & Michael Stein'),
                ),
                'cast' => array(
                    array('name' => 'Millie Bobby Brown', 'role' => 'Eleven', 'img' => ''),
                    array('name' => 'David Harbour', 'role' => 'Jim Hopper', 'img' => ''),
                    array('name' => 'Winona Ryder', 'role' => 'Joyce Byers', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 47,
                'slug' => 'the_last_of_us',
                'title' => 'The Last of Us',
                'tagline' => 'In fungal ruin across America, survival demands carrying hope.',
                'description' => 'Hardened smuggler Joel escorts resilient teenager Ellie across quarantined wastelands—forging a fiercely tender paternal bond amid infected horrors and desperate survivors.',
                'release_date' => 'Jan 15, 2023',
                'developer' => 'Craig Mazin & Neil Druckmann',
                'publisher' => 'HBO',
                'image_path' => 'uploads/tv_the_last_of_us.jpg',
                'rating' => 4.4,
                'review_count' => 5,
                'genres' => array('Drama', 'Sci-Fi'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Creators', 'person' => 'Craig Mazin & Neil Druckmann'),
                    array('role' => 'Composer', 'person' => 'Gustavo Santaolalla'),
                ),
                'cast' => array(
                    array('name' => 'Pedro Pascal', 'role' => 'Joel Miller', 'img' => ''),
                    array('name' => 'Bella Ramsey', 'role' => 'Ellie Williams', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 48,
                'slug' => 'crash_landing_on_you',
                'title' => 'Crash Landing on You',
                'tagline' => 'A freak paragliding storm sweeps an heiress across the DMZ.',
                'description' => 'South Korean fashion mogul Yoon Se-ri crash-lands inside North Korea straight into Captain Ri Jeong-hyeok\'s patrol—igniting an unforgettable forbidden romance full of humor and heartache.',
                'release_date' => 'Dec 14, 2019',
                'developer' => 'Lee Jeong-hyo & Park Ji-eun',
                'publisher' => 'tvN / Studio Dragon',
                'image_path' => 'uploads/tv_crash_landing_on_you.jpg',
                'rating' => 4.2,
                'review_count' => 5,
                'genres' => array('Romance', 'Comedy'),
                'platforms' => array('TV-14'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Writer', 'person' => 'Park Ji-eun'),
                    array('role' => 'Director', 'person' => 'Lee Jeong-hyo'),
                ),
                'cast' => array(
                    array('name' => 'Son Ye-jin', 'role' => 'Yoon Se-ri', 'img' => 'uploads/cast_son_ye_jin.png'),
                    array('name' => 'Hyun Bin', 'role' => 'Ri Jeong-hyeok', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 49,
                'slug' => 'game_of_thrones',
                'title' => 'Game of Thrones',
                'tagline' => 'Nine noble houses bleed for the Iron Throne while winter awakens.',
                'description' => 'Spanning treacherous courts of King\'s Landing, icy nights atop the Wall, and dragons soaring across Essos, George R.R. Martin\'s saga reshaped television scale forever.',
                'release_date' => 'Apr 17, 2011',
                'developer' => 'David Benioff & D.B. Weiss',
                'publisher' => 'HBO',
                'image_path' => 'uploads/tv_game_of_thrones.jpg',
                'rating' => 4.2,
                'review_count' => 5,
                'genres' => array('Adventure', 'Drama'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Source', 'person' => 'George R.R. Martin'),
                    array('role' => 'Composer', 'person' => 'Ramin Djawadi'),
                ),
                'cast' => array(
                    array('name' => 'Emilia Clarke', 'role' => 'Daenerys Targaryen', 'img' => ''),
                    array('name' => 'Kit Harington', 'role' => 'Jon Snow', 'img' => ''),
                    array('name' => 'Peter Dinklage', 'role' => 'Tyrion Lannister', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 50,
                'slug' => 'all_of_us_are_dead',
                'title' => 'All of Us Are Dead',
                'tagline' => 'Trapped inside Hyosan High, classmates fight a sudden zombie outbreak.',
                'description' => 'When a failed science experiment turns Hyosan High into ground zero of a fast-spreading zombie virus, unarmed students fight with classroom desks and fierce loyalty to survive until rescue.',
                'release_date' => 'Jan 28, 2022',
                'developer' => 'Lee Jae-kyoo',
                'publisher' => 'Netflix / JTBC Studios',
                'image_path' => 'uploads/tv_all_of_us_are_dead.jpg',
                'rating' => 4.0,
                'review_count' => 4,
                'genres' => array('Horror', 'Thriller'),
                'platforms' => array('TV-MA'),
                'media_type' => 'tv',
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lee Jae-kyoo'),
                    array('role' => 'Writer', 'person' => 'Chun Sung-il'),
                ),
                'cast' => array(
                    array('name' => 'Park Ji-hu', 'role' => 'Nam On-jo', 'img' => ''),
                    array('name' => 'Yoon Chan-young', 'role' => 'Lee Cheong-san', 'img' => ''),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
        );
    }

    private function getTvShowsSeedReviews() {
        return array(
            'Breaking Bad' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Television tragedy perfected across five immaculate seasons', 'content' => 'Every visual cue, desert framing, and escalating lie hits like classical Shakespeare. Bryan Cranston and Aaron Paul set the gold standard.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-12 20:10:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Ozymandias remains the single finest hour ever aired', 'content' => 'Unflinching character consequence with zero filler episodes once the pace locks in.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-20 19:00:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Tightest writing room in prestige TV history', 'content' => 'Every cold open tease pays off seamlessly months later.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-02 21:30:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Giancarlo Esposito as Gus Fring chills the room silently', 'content' => 'Season 4\'s cat-and-mouse chess match alone earns timeless five-star status.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-14 18:45:00'),
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Zero wasted arcs from pilot to Felina', 'content' => 'Rare series that improves on every single rewatch.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-26 20:15:00'),
                array('user' => 'player', 'rating' => 5, 'title' => 'Unmatched tension even when you think Walter cannot escape', 'content' => 'Chemistry lessons turned into edge-of-your-seat crime drama.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-08 22:00:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Early domestic scenes take patience before exploding', 'content' => 'Once Tuco enters the picture, the entire series becomes completely magnetic.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-15 16:40:00'),
            ),
            'Attack on Titan' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'An epic war mystery that transforms completely every season', 'content' => 'What starts as kinetic survival horror blooms into devastating geopolitical tragedy. Sawano\'s choir hits straight to the spine.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-18 20:30:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Season 3 Part 2 in Shiganshina is peak animated storytelling', 'content' => 'Erwin\'s cavalry charge and Levi\'s rooftop sprint remain untouchable.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-01 19:45:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Relentless foreshadowing laid out from Episode 1', 'content' => 'Rewatching early episodes reveals twists hidden right in plain sight.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-16 21:10:00'),
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Emotionally exhausting in the best way', 'content' => 'Refuses clean heroes and villains by the final rumbling arc.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-01 18:20:00'),
                array('user' => 'player', 'rating' => 5, 'title' => '3D maneuver gear sequences set a new bar for action anime', 'content' => 'Every blade slash carries desperate physical momentum.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-19 20:05:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Bleak late-season pacing rewards committed viewers', 'content' => 'Heavy philosophical debates slow the pace slightly yet deepen every tragedy.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-01 15:30:00'),
            ),
            'Better Call Saul' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Arguably even richer character study than Breaking Bad', 'content' => 'Rhea Seehorn as Kim Wexler brings heartbreaking nuance to every courtroom glance and diner conversation.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-25 19:20:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Chicanery and Plan and Execution are landmark television', 'content' => 'Turns mundane elder law and bar hearings into agonizing suspense.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-09 21:00:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Masterful visual storytelling with barely any wasted dialogue', 'content' => 'The black-and-white epilogue brings Jimmy\'s story full circle with rare honesty.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-24 20:40:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Tony Dalton\'s Lalo Salamanca electrifies Season 5–6', 'content' => 'Charming and terrifying inside a single smile.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-10 18:15:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Slow-burn legal opening blooms into masterwork crime drama', 'content' => 'Demands patience in Season 1, then delivers five unforgettable follow-ups.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-27 22:10:00'),
            ),
            'Arcane' => array(
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Every frame looks like an oil painting brought vividly to life', 'content' => 'Fortiche crafts staggering facial acting and kinetic fight choreography without ever losing Jinx and Vi\'s heartbreak.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-14 21:00:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Zero League knowledge needed to fall in love with Piltover and Zaun', 'content' => 'Episode 3\'s ending alone locks Arcane into modern animation history.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-05 20:20:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Silco is one of animation\'s most compelling antagonists', 'content' => 'Every line drips with tragic conviction and crooked tenderness.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-22 19:35:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Season 2 hurtles along at breakneck visual speed', 'content' => 'Slightly crowded subplots late on, yet its ambition dwarfs almost every animated series out there.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-18 17:50:00'),
            ),
            'Squid Game' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Global Korean phenomenon with razor-sharp social critique', 'content' => 'Red Light, Green Light and Marbles turn playground nostalgia into devastating emotional tests of class desperation.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-08 19:50:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Lee Jung-jae and Lee Byung-hun command every psychological duel', 'content' => 'Pastel staircases and Jung Jae-il\'s haunting flutes linger in memory forever.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-28 21:15:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Gganbu episode breaks you completely in 60 minutes', 'content' => 'Unbearable human choice anchored by extraordinary ensemble acting.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-11 20:30:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Gong Yoo\'s subway recruiter steals every scene effortlessly', 'content' => 'Lean, brightly lit terror that never hides from grotesque greed.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-03 18:40:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Brutal survival premise carried by genuine empathy', 'content' => 'VIP dialogue feels stiff compared to the Korean cast\'s brilliant realism.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-21 22:05:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Binge-worthy thriller you finish in one sleepless weekend', 'content' => 'Every cliffhanger drops right when your pulse peaks.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-04 19:10:00'),
            ),
            'Weak Hero: Class 1' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Park Ji-hoon delivers haunting precision in brutal action', 'content' => 'Eight tight episodes of raw teenage friendship and heartbreaking betrayal that stick with you long after the finale.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-19 20:00:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Street fights choreographed with vicious realism and smarts', 'content' => 'Watching Si-eun weaponize pens, curtains, and Newton\'s laws makes every confrontation electric.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-08 19:25:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Chemistry between Si-eun, Su-ho, and Beom-seok is tragic gold', 'content' => 'Choi Hyun-wook lights up the screen before tragedy shatters their bond.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-27 21:40:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Taut pacing with zero filler across every single episode', 'content' => 'Bleak high-school underworld drama elevated by extraordinary young acting.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-14 20:15:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Instant K-drama binge favorite from Episode 1', 'content' => 'Hits hard emotionally as well as physically.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-29 22:30:00'),
            ),
            'Moving' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Superhero storytelling anchored by aching Korean parental love', 'content' => 'Spend seven quiet episodes loving the kids, then watch Kang Full weave their parents\' covert pasts into towering cinema.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-21 19:15:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Zo In-sung and Han Hyo-joo give superhero romance real soul', 'content' => 'Their Namsan secret romance episodes feel like a lush theatrical melodrama.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-10 20:45:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Ryu Seung-ryong\'s pork-cutlet dad backstory ruins you gently', 'content' => 'Visceral R-rated brawl physics balanced by enormous tenderness.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-28 21:20:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'School hallway climax is breathtaking blockbuster spectacle', 'content' => 'Twenty episodes fly past effortlessly thanks to richly drawn supporting agents.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-16 18:55:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Best Korean superhero series made so far', 'content' => 'Balances earnest teen warmth with spy-thriller grit.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-02 20:05:00'),
            ),
            'The Glory' => array(
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Song Hye-kyo reinvents herself in ice-cold vengeance drama', 'content' => 'Zero romantic detours—just patient, razor-focused dismantling of unapologetic cruelty.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-17 20:30:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Yeom Hye-ran steals every single car-ride check-in scene', 'content' => 'Her unlikely alliance with Dong-eun gives the series vital humanity.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-07 19:10:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Addictive chessboard plotting and chilling villain turns', 'content' => 'Lim Ji-yeon makes Park Yeon-jin effortlessly detestable without turning cartoonish.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-25 21:50:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Satisfying payoff across both parts', 'content' => 'Dark, cathartic, and impossibly bingeable once Dong-eun springs the trap.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-17 22:15:00'),
            ),
            'Dark' => array(
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'The smartest time-travel puzzle ever constructed on screen', 'content' => 'Every casting choice across three eras looks uncannily identical, and Ben Frost\'s drone score oozes dread.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-22 21:15:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Three tightly planned seasons that stick a miraculous landing', 'content' => 'Zero loose threads despite juggling dozens of Winden bloodlines.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-15 20:00:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Bring a notebook for Season 2 family trees and embrace the ride', 'content' => 'Hypnotic German sci-fi tragedy about grief disguised as knot theory.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-05 19:30:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Haunting, labyrinthine, and deeply fatalistic', 'content' => 'Unmatched atmosphere from the first rainstorm over Winden caves.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-22 20:40:00'),
            ),
            'Stranger Things' => array(
                array('user' => 'player', 'rating' => 5, 'title' => 'Pure 1980s Amblin adventure magic infused with horror thrills', 'content' => 'Running Up That Hill in Season 4 alone makes this series iconic pop culture.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-11 19:00:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Season 1 and Season 4 are peak blockbuster nostalgia', 'content' => 'Joyful kid camaraderie makes every Upside Down peril feel personal.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-04 20:20:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Lush synth score and lovable Hawkins ensemble', 'content' => 'Steve Harrington\'s babysitter evolution remains one of TV\'s best turns.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-21 18:50:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Sprawling, loud, and endlessly entertaining monster sci-fi', 'content' => 'Runtime balloons in later seasons, yet Hawkins still charms effortlessly.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-12 21:05:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Crisp genre pastiche carried by earnest young actors', 'content' => 'Ideal Friday night sci-fi horror comfort viewing.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-30 22:00:00'),
            ),
            'The Last of Us' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Video game adaptation finally reaches prestige HBO heights', 'content' => 'Long, Long Time stops time completely while Pedro Pascal and Bella Ramsey anchor Joel and Ellie with aching tenderness.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-16 20:30:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Devastating moral horror wrapped inside a quiet road journey', 'content' => 'Every spore-choked street and fragile quiet dinner lands emotionally.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-13 19:15:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Faithful soul with smart expansions to Bill and Frank', 'content' => 'Leaner on Clicker encounters late on, yet devastating on character stakes.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-02 20:45:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Gustavo Santaolalla\'s lonely acoustic strings break your heart', 'content' => 'Bella Ramsey nails Ellie\'s fierce humor and vulnerability alike.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-20 18:30:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Unforgettable post-apocalyptic drama that avoids zombie clichés', 'content' => 'Every surviving settlement feels chillingly believable.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-05 21:10:00'),
            ),
            'Crash Landing on You' => array(
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Peak romantic K-drama magic with tears, laughter, and longing', 'content' => 'Son Ye-jin and Hyun Bin spark magic in every gaze, while Captain Ri\'s squad provides endless warmth.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-13 20:00:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Sweeping Swiss lakes meet cozy village sisterhood', 'content' => 'Unashamedly romantic and impossibly charming from Episode 1.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-06 19:30:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Hilarious culture-clash comedy turning deeply moving', 'content' => 'Supporting village aunties and loyal soldiers make every rewatch cozy.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-23 21:00:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Unstoppable chemistry across impossible borders', 'content' => 'Episodes run long yet fly right past in pure melodrama bliss.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-15 20:10:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Gateway K-drama romance that knows exactly why fans adore it', 'content' => 'Rich humor balances the soaring orchestral romance.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-31 18:20:00'),
            ),
            'Game of Thrones' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Seasons 1–4 reshaped television drama and political stakes forever', 'content' => 'Tyrion\'s trial, Blackwater Bay, and Hardhome stand as monumental high-fantasy filmmaking.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-23 21:00:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Battle of the Bastards and The Winds of Winter soar musically', 'content' => 'Ramin Djawadi\'s Light of the Seven creates unforgettable opera suspense.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-12 20:15:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Rich Westeros intrigue nobody else has matched since', 'content' => 'Clever writing shines whenever sharp dialogue dictates war.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-04 19:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Peter Dinklage and Charles Dance own every council chamber', 'content' => 'Unforgettable ensemble towering above standard fantasy tropes.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-23 21:45:00'),
                array('user' => 'player', 'rating' => 3, 'title' => 'Rushed final stretch cannot erase six peak seasons of glory', 'content' => 'Worth every second of the early King\'s Landing chess match.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-06 20:20:00'),
            ),
            'All of Us Are Dead' => array(
                array('user' => 'hyun_cinema', 'rating' => 4, 'title' => 'Kinetic one-take cafeteria outbreak launches a wild binge', 'content' => 'Turns desks, archery bows, and rainy construction sites into inventive survival thrills.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-27 21:20:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Teen loyalty hits surprisingly hard amidst relentless bites', 'content' => 'Cho Yi-hyun and Park Solomon command their scenes effortlessly.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-19 20:05:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Inventive vertical high-school geography keeps chases fresh', 'content' => 'Library bookshelves and rooftop barricades pulse with adrenaline.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-09 19:40:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Fast-paced Korean zombie horror built for late-night marathons', 'content' => 'Brutal, chaotic, and packed with emotional farewells.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-28 22:10:00'),
            ),
        );
    }

    private function getKorean20252026Catalog() {
        return array(
            array(
                'game_id' => 17,
                'slug' => 'the_kings_warden',
                'title' => "The King's Warden",
                'tagline' => 'Even in exile, loyalty binds a deposed monarch and his keeper.',
                'description' => 'In Joseon-era Yeongwol, village headman Eom Heung-do reluctantly guards the deposed young King Danjong during his mountain exile. What begins as a guarded duty evolves into an unforgettable bond of compassion, quiet defiance, and devotion against royal intrigue.',
                'release_date' => 'Feb 04, 2026',
                'developer' => 'Jang Hang-jun',
                'publisher' => 'Showbox / B.A. Entertainment',
                'image_path' => 'uploads/kr_kings_warden.png',
                'rating' => 4.8,
                'review_count' => 6,
                'genres' => array('Drama', 'History'),
                'platforms' => array('12+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Jang Hang-jun'),
                    array('role' => 'Studio', 'person' => 'B.A. Entertainment & Ondah Works'),
                    array('role' => 'Distributor', 'person' => 'Showbox'),
                    array('role' => 'Language', 'person' => 'Korean'),
                ),
                'cast' => array(
                    array('name' => 'Yoo Hae-jin', 'role' => 'Eom Heung-do', 'img' => 'uploads/cast_yoo_hae_jin.png'),
                    array('name' => 'Park Ji-hoon', 'role' => 'King Danjong', 'img' => 'uploads/cast_park_ji_hoon.jpg'),
                    array('name' => 'Yoo Ji-tae', 'role' => 'Han Myung-hoe', 'img' => 'uploads/cast_yoo_ji_tae.jpg'),
                    array('name' => 'Jeon Mi-do', 'role' => 'Mae-hwa', 'img' => 'uploads/cast_jeon_mi_do.jpg'),
                ),
                'featured' => true,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 18,
                'slug' => 'humint',
                'title' => 'HUMINT',
                'tagline' => 'Trust is the deadliest currency at the northern border.',
                'description' => 'In the frozen port city of Vladivostok, operatives from South and North Korean intelligence cross paths while investigating a brutal cross-border human-trafficking ring, forcing uneasy alliances amid subzero gunfights and double crosses.',
                'release_date' => 'Feb 11, 2026',
                'developer' => 'Ryoo Seung-wan',
                'publisher' => 'Next Entertainment World / Filmmaker R&K',
                'image_path' => 'uploads/kr_humint.png',
                'rating' => 4.5,
                'review_count' => 6,
                'genres' => array('Action', 'Thriller'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Ryoo Seung-wan'),
                    array('role' => 'Producer', 'person' => 'Kang Hye-jeong'),
                    array('role' => 'Distributor', 'person' => 'Next Entertainment World (NEW)'),
                    array('role' => 'Cinematography', 'person' => 'Choi Young-hwan'),
                ),
                'cast' => array(
                    array('name' => 'Zo In-sung', 'role' => 'Manager Jo', 'img' => 'uploads/cast_zo_in_sung.jpg'),
                    array('name' => 'Park Jeong-min', 'role' => 'Park Geon', 'img' => 'uploads/cast_park_jeong_min.jpg'),
                    array('name' => 'Shin Se-kyung', 'role' => 'Chae Seon-hwa', 'img' => 'uploads/cast_shin_se_kyung.png'),
                ),
                'featured' => true,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 19,
                'slug' => 'project_y',
                'title' => 'Project Y',
                'tagline' => 'Two outcasts. Eight billion won. One reckless night in Seoul.',
                'description' => 'Desperate to escape the neon underworld of Gangnam, lifelong friends Mi-seon and Do-kyung plot to steal hidden gold bullion and dirty cash from a ruthless syndicate boss, triggering an explosive nocturnal chase across Seoul.',
                'release_date' => 'Jan 21, 2026',
                'developer' => 'Lee Hwan',
                'publisher' => 'Plus M Entertainment / Climax Studio',
                'image_path' => 'uploads/kr_project_y.jpg',
                'rating' => 4.4,
                'review_count' => 5,
                'genres' => array('Crime', 'Thriller'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lee Hwan'),
                    array('role' => 'Production', 'person' => 'Climax Studio & Wowpoint'),
                    array('role' => 'Distributor', 'person' => 'Plus M Entertainment'),
                    array('role' => 'Music', 'person' => 'Gray'),
                ),
                'cast' => array(
                    array('name' => 'Han So-hee', 'role' => 'Yoon Mi-seon', 'img' => 'uploads/cast_han_so_hee.jpg'),
                    array('name' => 'Jeon Jong-seo', 'role' => 'Lee Do-kyung', 'img' => 'uploads/cast_jeon_jong_seo.png'),
                ),
                'featured' => true,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 20,
                'slug' => 'pavane',
                'title' => 'Pavane',
                'tagline' => 'Even in the shadows of a crowded city, gentle hearts find light.',
                'description' => 'Working in the basement stockroom of a Seoul department store, guarded Mi-jung, witty Yo-han, and quiet part-timer Kyung-rok gradually dismantle each other\'s loneliness in this tender romance adapted from Park Min-gyu\'s beloved novel.',
                'release_date' => 'Feb 20, 2026',
                'developer' => 'Lee Jong-pil',
                'publisher' => 'Netflix / The Lamp',
                'image_path' => 'uploads/kr_pavane.png',
                'rating' => 4.3,
                'review_count' => 4,
                'genres' => array('Romance', 'Drama'),
                'platforms' => array('12+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lee Jong-pil'),
                    array('role' => 'Source Novel', 'person' => 'Park Min-gyu'),
                    array('role' => 'Distributor', 'person' => 'Netflix'),
                    array('role' => 'Studio', 'person' => 'The Lamp'),
                ),
                'cast' => array(
                    array('name' => 'Go Ah-sung', 'role' => 'Kim Mi-jung', 'img' => 'uploads/cast_ko_a_sung.jpg'),
                    array('name' => 'Byun Yo-han', 'role' => 'Park Yo-han', 'img' => 'uploads/cast_byun_yo_han.png'),
                    array('name' => 'Moon Sang-min', 'role' => 'Lee Kyung-rok', 'img' => 'uploads/cast_moon_sang_min.png'),
                ),
                'featured' => false,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 21,
                'slug' => 'hope',
                'title' => 'Hope',
                'tagline' => 'Something beyond human comprehension has arrived at Hopo Port.',
                'description' => 'When an inexplicable entity is discovered on the outskirts of isolated Hopo Port near the DMZ, local constable Bum-seok and suspicious villagers confront paranoia, fear, and first-contact chaos in Na Hong-jin\'s visionary sci-fi thriller.',
                'release_date' => 'Jul 15, 2026',
                'developer' => 'Na Hong-jin',
                'publisher' => 'Plus M Entertainment / Forged Films',
                'image_path' => 'uploads/kr_hope.png',
                'rating' => 4.6,
                'review_count' => 5,
                'genres' => array('Sci-Fi', 'Thriller'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director & Writer', 'person' => 'Na Hong-jin'),
                    array('role' => 'Cinematography', 'person' => 'Hong Kyung-pyo'),
                    array('role' => 'Distributor', 'person' => 'Plus M Entertainment'),
                    array('role' => 'Production', 'person' => 'Forged Films'),
                ),
                'cast' => array(
                    array('name' => 'Hwang Jung-min', 'role' => 'Bum-seok', 'img' => 'uploads/cast_hwang_jung_min.jpg'),
                    array('name' => 'Zo In-sung', 'role' => 'Sung-ki', 'img' => 'uploads/cast_zo_in_sung.jpg'),
                    array('name' => 'HoYeon Jung', 'role' => 'Sung-ae', 'img' => 'uploads/cast_hoyeon_jung.jpg'),
                ),
                'featured' => true,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 22,
                'slug' => 'colony',
                'title' => 'Colony',
                'tagline' => 'Quarantine protocols cannot contain what keeps evolving.',
                'description' => 'After an unidentified pathogen turns an entire biotechnology complex into a sealed lethal labyrinth, biotechnologist Se-jung, squad commander Choi, and security lead Seok-tae fight through shifting mutated threats to survive until dawn.',
                'release_date' => 'May 21, 2026',
                'developer' => 'Yeon Sang-ho',
                'publisher' => 'Showbox / Wowpoint',
                'image_path' => 'uploads/kr_colony.png',
                'rating' => 4.4,
                'review_count' => 5,
                'genres' => array('Horror', 'Action'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Yeon Sang-ho'),
                    array('role' => 'Studio', 'person' => 'Wowpoint'),
                    array('role' => 'Distributor', 'person' => 'Showbox'),
                    array('role' => 'VFX Supervisor', 'person' => 'Jung Hwang-su'),
                ),
                'cast' => array(
                    array('name' => 'Jun Ji-hyun', 'role' => 'Kwon Se-jung', 'img' => 'uploads/cast_jun_ji_hyun.png'),
                    array('name' => 'Koo Kyo-hwan', 'role' => 'Seo Young-chul', 'img' => 'uploads/cast_koo_kyo_hwan.jpg'),
                    array('name' => 'Ji Chang-wook', 'role' => 'Choi Hyun-seok', 'img' => 'uploads/cast_ji_chang_wook.jpg'),
                ),
                'featured' => true,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 23,
                'slug' => 'salmokji_whispering_water',
                'title' => 'Salmokji: Whispering Water',
                'tagline' => 'Never step near the reservoir when the fog stops moving.',
                'description' => 'Sent to reshoot corrupted road-view footage around the remote Salmokji Reservoir, director Su-in and her small film crew uncover drowned secrets and a creeping waterborne curse that refuses to let any witness leave.',
                'release_date' => 'Apr 08, 2026',
                'developer' => 'Lee Sang-min',
                'publisher' => 'Showbox / The Lamp',
                'image_path' => 'uploads/kr_salmokji.jpg',
                'rating' => 4.0,
                'review_count' => 5,
                'genres' => array('Horror', 'Mystery'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lee Sang-min'),
                    array('role' => 'Studio', 'person' => 'The Lamp'),
                    array('role' => 'Distributor', 'person' => 'Showbox'),
                    array('role' => 'Sound Design', 'person' => 'Park Yong-ki'),
                ),
                'cast' => array(
                    array('name' => 'Kim Hye-yoon', 'role' => 'Su-in', 'img' => 'uploads/cast_kim_hye_yoon.jpg'),
                    array('name' => 'Lee Jong-won', 'role' => 'Ki-tae', 'img' => 'uploads/kr_salmokji.jpg'),
                ),
                'featured' => false,
                'recently_added' => true,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 24,
                'slug' => 'no_other_choice',
                'title' => 'No Other Choice',
                'tagline' => 'Desperation sharpens the sharpest dark satire of the decade.',
                'description' => 'Abruptly fired after 25 years of loyal service at a paper mill, desperate family man Man-soo conceives an absurd yet chilling scheme to eliminate his job rivals one by one in Park Chan-wook\'s razor-sharp black comedy thriller.',
                'release_date' => 'Sep 24, 2025',
                'developer' => 'Park Chan-wook',
                'publisher' => 'CJ ENM / Moho Film',
                'image_path' => 'uploads/kr_no_other_choice.jpg',
                'rating' => 4.7,
                'review_count' => 6,
                'genres' => array('Thriller', 'Drama'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Park Chan-wook'),
                    array('role' => 'Writers', 'person' => 'Park Chan-wook, Lee Kyoung-mi'),
                    array('role' => 'Composer', 'person' => 'Jo Yeong-wook'),
                    array('role' => 'Distributor', 'person' => 'CJ ENM'),
                ),
                'cast' => array(
                    array('name' => 'Lee Byung-hun', 'role' => 'Yoo Man-soo', 'img' => 'uploads/cast_lee_byung_hun.jpg'),
                    array('name' => 'Son Ye-jin', 'role' => 'Mi-ri', 'img' => 'uploads/cast_son_ye_jin.png'),
                    array('name' => 'Park Hee-soon', 'role' => 'Choi Seon-chul', 'img' => 'uploads/cast_park_hee_soon.jpg'),
                    array('name' => 'Yeom Hye-ran', 'role' => 'Ah-ra', 'img' => 'uploads/cast_yeom_hye_ran.jpg'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 25,
                'slug' => 'yadang_the_snitch',
                'title' => 'Yadang: The Snitch',
                'tagline' => 'Prosecutors hunt headlines. Informants sell the truth.',
                'description' => 'Operating in the shadows between drug cartels and law enforcement, street informant Lee Kang-soo strikes a volatile partnership with ambitious prosecutor Gu Gwan-hee—until a high-profile scandal puts a target on every player\'s back.',
                'release_date' => 'Apr 16, 2025',
                'developer' => 'Hwang Byeong-gug',
                'publisher' => 'Plus M Entertainment / Hive Media Corp',
                'image_path' => 'uploads/kr_yadang.jpg',
                'rating' => 4.3,
                'review_count' => 6,
                'genres' => array('Crime', 'Action'),
                'platforms' => array('18+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Hwang Byeong-gug'),
                    array('role' => 'Producer', 'person' => 'Hive Media Corp'),
                    array('role' => 'Distributor', 'person' => 'Plus M Entertainment'),
                    array('role' => 'Screenplay', 'person' => 'Kim Hyo-seok'),
                ),
                'cast' => array(
                    array('name' => 'Kang Ha-neul', 'role' => 'Lee Kang-soo', 'img' => 'uploads/cast_kang_ha_neul.jpg'),
                    array('name' => 'Yoo Hae-jin', 'role' => 'Prosecutor Gu Gwan-hee', 'img' => 'uploads/cast_yoo_hae_jin.png'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 26,
                'slug' => 'my_daughter_is_a_zombie',
                'title' => 'My Daughter Is a Zombie',
                'tagline' => 'Parenting is hard enough—especially when your teen bites.',
                'description' => 'When his beloved teenage daughter Su-a becomes the last surviving zombie after a nationwide outbreak, doting animal trainer Jung-hwan flees to a coastal village to secretly train her table manners and keep his family intact.',
                'release_date' => 'Jul 30, 2025',
                'developer' => 'Pil Kam-sung',
                'publisher' => 'Next Entertainment World / Studio N',
                'image_path' => 'uploads/kr_zombie_daughter.jpg',
                'rating' => 4.5,
                'review_count' => 4,
                'genres' => array('Comedy', 'Drama'),
                'platforms' => array('12+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Pil Kam-sung'),
                    array('role' => 'Original Webtoon', 'person' => 'Lee Yun-chang'),
                    array('role' => 'Studio', 'person' => 'Studio N'),
                    array('role' => 'Distributor', 'person' => 'Next Entertainment World (NEW)'),
                ),
                'cast' => array(
                    array('name' => 'Jo Jung-suk', 'role' => 'Lee Jung-hwan', 'img' => 'uploads/cast_jo_jung_suk.png'),
                    array('name' => 'Lee Jung-eun', 'role' => 'Bam-sun', 'img' => 'uploads/cast_lee_jung_eun.png'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 27,
                'slug' => 'dark_nuns',
                'title' => 'Dark Nuns',
                'tagline' => 'When ordained rituals are forbidden, faith breaks every rule.',
                'description' => 'Determined to save young Hee-joon from a vicious demonic possession that defies psychiatric care, fiercely pragmatic Sister Junia joins forces with conflicted Sister Michaela in an illicit exorcism set in the universe of The Priests.',
                'release_date' => 'Jan 24, 2025',
                'developer' => 'Kwon Hyeok-jae',
                'publisher' => 'Next Entertainment World / Zip Cinema',
                'image_path' => 'uploads/kr_dark_nuns.png',
                'rating' => 4.0,
                'review_count' => 5,
                'genres' => array('Horror', 'Thriller'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Kwon Hyeok-jae'),
                    array('role' => 'Production', 'person' => 'Zip Cinema'),
                    array('role' => 'Distributor', 'person' => 'Next Entertainment World (NEW)'),
                    array('role' => 'Music', 'person' => 'Kim Tae-seong'),
                ),
                'cast' => array(
                    array('name' => 'Song Hye-kyo', 'role' => 'Sister Junia', 'img' => 'uploads/cast_song_hye_kyo.jpg'),
                    array('name' => 'Jeon Yeo-been', 'role' => 'Sister Michaela', 'img' => 'uploads/cast_jeon_yeo_been.png'),
                    array('name' => 'Lee Jin-wook', 'role' => 'Father Paolo', 'img' => 'uploads/cast_lee_jin_wook.png'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 28,
                'slug' => 'hitman_2',
                'title' => 'Hitman 2',
                'tagline' => 'His sequel webtoon became a hit—and a terrorist blueprint.',
                'description' => 'Former black-ops assassin turned struggling webtoon creator Jun finally scores a viral Season 2 hit, only for a mysterious syndicate to reenact his fictional attacks in real life and frame him as the mastermind.',
                'release_date' => 'Jan 22, 2025',
                'developer' => 'Choi Won-sub',
                'publisher' => 'Bypoem Studio / Verygood Studio',
                'image_path' => 'uploads/kr_hitman_2.jpg',
                'rating' => 3.8,
                'review_count' => 4,
                'genres' => array('Comedy', 'Action'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Choi Won-sub'),
                    array('role' => 'Studio', 'person' => 'Verygood Studio'),
                    array('role' => 'Distributor', 'person' => 'Bypoem Studio'),
                    array('role' => 'Action Director', 'person' => 'Kim Tae-kang'),
                ),
                'cast' => array(
                    array('name' => 'Kwon Sang-woo', 'role' => 'Jun (Bong-jun)', 'img' => 'uploads/cast_kwon_sang_woo.jpg'),
                    array('name' => 'Jung Joon-ho', 'role' => 'Cheon Deok-kyu', 'img' => 'uploads/cast_jung_joon_ho.jpg'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 29,
                'slug' => 'omniscient_reader_the_prophecy',
                'title' => 'Omniscient Reader: The Prophecy',
                'tagline' => 'He alone read the final chapter—now he must rewrite the end.',
                'description' => 'On the day the web novel Kim Dok-ja faithfully read for ten years suddenly becomes apocalyptic reality across Seoul\'s subways, the sole reader must team up with stoic protagonist Yoo Joong-hyuk to survive escalating lethal scenarios.',
                'release_date' => 'Jul 23, 2025',
                'developer' => 'Kim Byung-woo',
                'publisher' => 'Lotte Entertainment / Realies Pictures',
                'image_path' => 'uploads/kr_omniscient_reader.jpg',
                'rating' => 4.4,
                'review_count' => 5,
                'genres' => array('Adventure', 'Action'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Kim Byung-woo'),
                    array('role' => 'Source Novel', 'person' => 'singNsong'),
                    array('role' => 'Production', 'person' => 'Realies Pictures'),
                    array('role' => 'Distributor', 'person' => 'Lotte Entertainment'),
                ),
                'cast' => array(
                    array('name' => 'Ahn Hyo-seop', 'role' => 'Kim Dok-ja', 'img' => 'uploads/cast_ahn_hyo_seop.jpg'),
                    array('name' => 'Lee Min-ho', 'role' => 'Yoo Joong-hyuk', 'img' => 'uploads/cast_lee_min_ho.png'),
                    array('name' => 'Chae Soo-bin', 'role' => 'Yoo Sang-ah', 'img' => 'uploads/cast_chae_soo_bin.png'),
                    array('name' => 'Nana', 'role' => 'Jung Hee-won', 'img' => 'uploads/cast_nana.png'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 30,
                'slug' => 'holy_night_demon_hunters',
                'title' => 'Holy Night: Demon Hunters',
                'tagline' => 'Evil fears steel, silver, and Ma Dong-seok\'s bare fists.',
                'description' => 'When a sinister occult sect plunges Seoul into demonic terror, bare-knuckle brawler Ba-woo, exorcist Sharon, and tech specialist Kim Gun run an underground fix-it agency hunting down possessed criminals in the shadows.',
                'release_date' => 'Apr 30, 2025',
                'developer' => 'Lim Dae-hee',
                'publisher' => 'Lotte Entertainment / Big Punch Pictures',
                'image_path' => 'uploads/kr_holy_night.jpg',
                'rating' => 3.8,
                'review_count' => 5,
                'genres' => array('Action', 'Horror'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lim Dae-hee'),
                    array('role' => 'Producer', 'person' => 'Ma Dong-seok'),
                    array('role' => 'Studio', 'person' => 'Big Punch Pictures & Nova Film'),
                    array('role' => 'Distributor', 'person' => 'Lotte Entertainment'),
                ),
                'cast' => array(
                    array('name' => 'Ma Dong-seok', 'role' => 'Kang Ba-woo', 'img' => 'uploads/cast_Ma_Dong_seok_commons.jpg'),
                    array('name' => 'Seohyun', 'role' => 'Sharon', 'img' => 'uploads/cast_seohyun.jpg'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 31,
                'slug' => 'wall_to_wall',
                'title' => 'Wall to Wall',
                'tagline' => 'His dream apartment came with sleepless whispers overhead.',
                'description' => 'Buried under mortgage debt after buying a coveted 84-square-meter apartment in Seoul, exhausted office worker Woo-sung becomes besieged by relentless inter-floor knocking and hostile neighbors pointing the finger right back at him.',
                'release_date' => 'Jul 18, 2025',
                'developer' => 'Kim Tae-joon',
                'publisher' => 'Netflix / Mizi Film',
                'image_path' => 'uploads/kr_wall_to_wall.jpg',
                'rating' => 3.8,
                'review_count' => 5,
                'genres' => array('Thriller', 'Mystery'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director & Writer', 'person' => 'Kim Tae-joon'),
                    array('role' => 'Studio', 'person' => 'Mizi Film'),
                    array('role' => 'Distributor', 'person' => 'Netflix'),
                    array('role' => 'Language', 'person' => 'Korean'),
                ),
                'cast' => array(
                    array('name' => 'Kang Ha-neul', 'role' => 'Noh Woo-sung', 'img' => 'uploads/cast_kang_ha_neul.jpg'),
                    array('name' => 'Yeom Hye-ran', 'role' => 'Eun-hwa', 'img' => 'uploads/cast_yeom_hye_ran.jpg'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 32,
                'slug' => 'the_great_flood',
                'title' => 'The Great Flood',
                'tagline' => 'As water claims every floor, humanity\'s last hope climbs higher.',
                'description' => 'On the final day before catastrophic climate deluge submerges the city, AI researcher An-na fights to protect her young son inside a flooding apartment tower while covert extraction agent Hee-jo races against rising water to reach her.',
                'release_date' => 'Dec 19, 2025',
                'developer' => 'Kim Byung-woo',
                'publisher' => 'Netflix / Fantasy Light Entertainment',
                'image_path' => 'uploads/kr_great_flood.jpg',
                'rating' => 3.8,
                'review_count' => 5,
                'genres' => array('Sci-Fi', 'Adventure'),
                'platforms' => array('15+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Kim Byung-woo'),
                    array('role' => 'Studio', 'person' => 'Fantasy Light Entertainment'),
                    array('role' => 'Distributor', 'person' => 'Netflix'),
                    array('role' => 'Cinematography', 'person' => 'Kim Tae-soo'),
                ),
                'cast' => array(
                    array('name' => 'Kim Da-mi', 'role' => 'Gu An-na', 'img' => 'uploads/cast_kim_da_mi.png'),
                    array('name' => 'Park Hae-soo', 'role' => 'Son Hee-jo', 'img' => 'uploads/cast_park_hae_soo.jpg'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 33,
                'slug' => 'lost_in_starlight',
                'title' => 'Lost in Starlight',
                'tagline' => 'Between Earth and Mars, distance measures love in light-minutes.',
                'description' => 'In retro-futuristic 2050 Seoul, aspiring Mars expedition scientist Nan-young and vintage audio restorer Jay spark a luminous romance just before her cosmic launch forces their love across 225 million kilometers of space.',
                'release_date' => 'May 30, 2025',
                'developer' => 'Han Ji-won',
                'publisher' => 'Netflix / Climax Studio',
                'image_path' => 'uploads/kr_lost_in_starlight.jpg',
                'rating' => 4.8,
                'review_count' => 5,
                'genres' => array('Animation', 'Romance'),
                'platforms' => array('12+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Han Ji-won'),
                    array('role' => 'Studio', 'person' => 'Climax Studio'),
                    array('role' => 'Distributor', 'person' => 'Netflix'),
                    array('role' => 'Music Director', 'person' => 'Dalpalan'),
                ),
                'cast' => array(
                    array('name' => 'Kim Tae-ri', 'role' => 'Nan-young (Voice)', 'img' => 'uploads/cast_kim_tae_ri.jpg'),
                    array('name' => 'Hong Kyung', 'role' => 'Jay (Voice)', 'img' => 'uploads/cast_hong_kyung.jpg'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 34,
                'slug' => 'mantis',
                'title' => 'Mantis',
                'tagline' => 'When the syndicate\'s rules collapse, every assassin wants the throne.',
                'description' => 'Set in the stylish underworld of Kill Boksoon, prodigy killer Han-ul—known as Mantis—returns from leave to find MK Ent.\'s chairman dead, sparking a razor-edged rivalry with estranged fellow trainee Jae-yi and legendary mentor Dok-go.',
                'release_date' => 'Sep 26, 2025',
                'developer' => 'Lee Tae-sung',
                'publisher' => 'Netflix / See At Film',
                'image_path' => 'uploads/kr_mantis.png',
                'rating' => 4.2,
                'review_count' => 5,
                'genres' => array('Action', 'Crime'),
                'platforms' => array('18+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Lee Tae-sung'),
                    array('role' => 'Writers', 'person' => 'Byun Sung-hyun & Lee Tae-sung'),
                    array('role' => 'Studio', 'person' => 'See At Film'),
                    array('role' => 'Distributor', 'person' => 'Netflix'),
                ),
                'cast' => array(
                    array('name' => 'Yim Si-wan', 'role' => 'Han-ul / Mantis', 'img' => 'uploads/cast_yim_si_wan.png'),
                    array('name' => 'Park Gyu-young', 'role' => 'Shin Jae-yi', 'img' => 'uploads/cast_park_gyu_young.jpg'),
                    array('name' => 'Jo Woo-jin', 'role' => 'Dok-go', 'img' => 'uploads/cast_jo_woo_jin.png'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 35,
                'slug' => 'secret_untold_melody',
                'title' => 'Secret: Untold Melody',
                'tagline' => 'One timeless piano piece bridges two hearts separated by time.',
                'description' => 'Returning to Korea as a haunted piano prodigy, Yu-jun follows an enchanting melody inside an old campus practice room and meets enigmatic student Jung-ah, unaware of the bittersweet temporal secret uniting their music.',
                'release_date' => 'Jan 28, 2025',
                'developer' => 'Seo Yoo-min',
                'publisher' => 'Plus M Entertainment / Hive Media Corp',
                'image_path' => 'uploads/kr_secret_untold_melody.png',
                'rating' => 4.3,
                'review_count' => 4,
                'genres' => array('Romance', 'Music'),
                'platforms' => array('12+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Seo Yoo-min'),
                    array('role' => 'Studio', 'person' => 'Hive Media Corp'),
                    array('role' => 'Distributor', 'person' => 'Plus M Entertainment'),
                    array('role' => 'Language', 'person' => 'Korean'),
                ),
                'cast' => array(
                    array('name' => 'Do Kyung-soo', 'role' => 'Kim Yu-jun', 'img' => 'uploads/cast_do_kyung_soo.png'),
                    array('name' => 'Won Jin-ah', 'role' => 'Yoo Jung-ah', 'img' => 'uploads/cast_won_jin_ah.png'),
                    array('name' => 'Shin Ye-eun', 'role' => 'Park In-hee', 'img' => 'uploads/cast_shin_ye_eun.png'),
                ),
                'featured' => false,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
            array(
                'game_id' => 36,
                'slug' => 'the_match',
                'title' => 'The Match',
                'tagline' => 'Master and disciple meet across the 19x19 Go board for supremacy.',
                'description' => 'Inspired by the legendary real-life rivalry in Korean baduk, world champion Cho Hun-hyun mentors gifted youth Lee Chang-ho inside his own home—only to face the agonizing pride and heartbreak of battling his pupil for the crown.',
                'release_date' => 'Mar 26, 2025',
                'developer' => 'Kim Hyung-joo',
                'publisher' => 'Bypoem Studio / Moonlight Film',
                'image_path' => 'uploads/kr_the_match.jpg',
                'rating' => 4.6,
                'review_count' => 5,
                'genres' => array('Drama', 'Biography'),
                'platforms' => array('12+'),
                'crew' => array(
                    array('role' => 'Director', 'person' => 'Kim Hyung-joo'),
                    array('role' => 'Screenplay', 'person' => 'Yoon Jong-bin & Kim Hyung-joo'),
                    array('role' => 'Studio', 'person' => 'Moonlight Film'),
                    array('role' => 'Distributor', 'person' => 'Bypoem Studio'),
                ),
                'cast' => array(
                    array('name' => 'Lee Byung-hun', 'role' => 'Cho Hun-hyun', 'img' => 'uploads/cast_lee_byung_hun.jpg'),
                    array('name' => 'Yoo Ah-in', 'role' => 'Lee Chang-ho', 'img' => 'uploads/cast_yoo_ah_in.jpg'),
                    array('name' => 'Jo Woo-jin', 'role' => 'Nam Gi-cheol', 'img' => 'uploads/cast_jo_woo_jin.png'),
                ),
                'featured' => true,
                'recently_added' => false,
                'most_reviewed' => false,
            ),
        );
    }

    private function getKorean20252026SeedReviews() {
        return array(
            "The King's Warden" => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Yoo Hae-jin and Park Ji-hoon anchor an unforgettable tragedy', 'content' => 'Jang Hang-jun balances rustic warmth with creeping political dread. Watching the exiled teen monarch gain brief solace under his warden makes the final act shatteringly moving.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-18 19:20:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'A historic box-office triumph that earns every single tear', 'content' => 'Lush mountain cinematography around Yeongwol and a restrained score elevate what could have been textbook historical melodrama into timeless Korean cinema.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-22 14:10:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Park Ji-hoon delivers a career-defining royal performance', 'content' => 'His quiet dignity opposite Yoo Hae-jin\'s gruff humanity carries every frame. Even knowing the Joseon history beforehand does not dull the emotional punch.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-01 20:05:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Masterclass in pacing and moral loyalty', 'content' => 'Jeon Mi-do and Yoo Ji-tae bring tremendous gravity in limited screen time. The winter lighting inside the exile cottage looks hand-painted.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-08 11:45:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Slow opening half blooms into heartbreaking grandeur', 'content' => 'Takes a little time establishing village customs, yet once court envoys arrive in Act Three you cannot look away.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-14 21:30:00'),
                array('user' => 'player', 'rating' => 5, 'title' => 'Best Korean period drama of 2026 by far', 'content' => 'Walked into the theater expecting quiet dialogue and walked out completely stunned by the emotional finale.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-25 16:40:00'),
                array('user' => 'nmjing_', 'rating' => 5, 'title' => 'Pending check: breathtaking final winter sequence', 'content' => 'The snowy river crossing scene is one of the finest moments in recent Korean cinema—just awaiting moderation to appear publicly.', 'status' => 'Pending', 'spoiler' => 1, 'created_at' => '2026-04-02 09:15:00'),
            ),
            'HUMINT' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Ryoo Seung-wan strikes espionage gold in icy Vladivostok', 'content' => 'Sharp tactical choreography meets crisp cold-war atmosphere. Zo In-sung\'s alleyway hand-to-hand brawl rivals The Berlin File at its peak.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-14 20:00:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Gritty spy craft without superhero gimmicks', 'content' => 'Park Jeong-min brings coiled menace while Shin Se-kyung anchors the story\'s moral core inside hostile territory.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-19 18:30:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Sound design in the harbor shootout shakes your seat', 'content' => 'Every gunshot echoes off frozen steel hulls with tactile weight. Tight 120-minute espionage thriller that never loses momentum.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-26 21:15:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Muscular action set pieces elevate a lean plot', 'content' => 'Familiar double-agent tropes are forgiven thanks to crisp staging, frosty Baltic/Vladivostok textures, and strong cast chemistry.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-04 15:20:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Tense border intrigue from start to finish', 'content' => 'Keeps shifting loyalties grounded in human stakes rather than convoluted twists.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-11 19:50:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Pure theatrical adrenaline', 'content' => 'Needed slightly more breathing room for Park Hae-joon\'s character, yet as a winter action blockbuster it thoroughly delivers.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-19 22:00:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Pending review: dockside extraction twist', 'content' => 'Worth noting how well the third-act betrayal mirrors Act One\'s interrogation room framing.', 'status' => 'Pending', 'spoiler' => 1, 'created_at' => '2026-04-03 10:12:00'),
            ),
            'Project Y' => array(
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Han So-hee and Jeon Jong-seo own Seoul after midnight', 'content' => 'Electric chemistry drives this sleek neo-noir crime thriller. Both leads command every neon-drenched club and rain-slick backstreet.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-24 22:10:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Pulpy, reckless, and impossibly stylish crime storytelling', 'content' => 'Lee Hwan channels raw street urgency alongside sleek cinematography and a propulsive hip-hop score by Gray.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-29 19:45:00'),
                array('user' => 'hyun_cinema', 'rating' => 4, 'title' => 'Ferocious buddy noir with bite', 'content' => 'When the gold bullion heist spins sideways, the tension escalates relentlessly without relying on cheap coincidence.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-05 20:30:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Wild nocturnal energy and sharp dialogue', 'content' => 'Some supporting thugs feel cartoonish, yet the fierce bond between Mi-seon and Do-kyung keeps you completely hooked.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-12 17:15:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Adrenaline-soaked Gangnam underworld tale', 'content' => 'Unapologetic, gritty, and anchored by two fearless star turns.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-21 21:05:00'),
            ),
            'Pavane' => array(
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'A tender hymn for anyone who ever felt invisible', 'content' => 'Lee Jong-pil handles Park Min-gyu\'s bittersweet novel with delicate warmth. Go Ah-sung, Byun Yo-han, and Moon Sang-min harmonize effortlessly.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-23 20:15:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Warm 1990s-tinged melancholy inside modern Seoul', 'content' => 'Byun Yo-han steals laughs before breaking your heart, and the basement parking-lot scenes glow with quiet intimacy.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-02-28 18:40:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Gentle romance that prefers honesty over glossy clichés', 'content' => 'Moon Sang-min shows remarkable vulnerability alongside seasoned co-stars Go Ah-sung and Byun Yo-han.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-06 14:55:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Bittersweet comfort watch worth savoring slowly', 'content' => 'Its Ravel-inspired score lingers long after the credits roll.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-03-12 22:20:00'),
            ),
            'Hope' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Na Hong-jin returns with staggering sci-fi paranoia', 'content' => 'Worth every year of the decade-long wait since The Wailing. Hong Kyung-pyo\'s coastal fog cinematography creates suffocating dread.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-07-18 21:00:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Slow-burn cosmic mystery collides with small-town hysteria', 'content' => 'Hwang Jung-min and Zo In-sung anchor the escalating chaos while HoYeon Jung shines as the steadfast local officer.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-07-22 19:30:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Unpredictable, ambitious, and viscerally unsettling', 'content' => 'Refuses spoon-fed sci-fi exposition—every rumor spreading through Hopo Port feels dangerously plausible.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-07-29 20:45:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Atmospheric masterpiece with a daringly cryptic finale', 'content' => 'A towering audio-visual achievement that demands a big screen and full surround sound.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-08-04 16:10:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Haunting first-contact thriller rooted in Korean village realism', 'content' => 'Leaves questions echoing in your head for days afterward.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-08-10 21:25:00'),
            ),
            'Colony' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Yeon Sang-ho rediscovers Train to Busan intensity', 'content' => 'Jun Ji-hyun returns to theatrical action in towering form. The quarantined lab set pieces crackle with relentless urgency.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-05-24 20:15:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Koo Kyo-hwan and Ji Chang-wook bring wild momentum', 'content' => 'Clever creature evolution keeps every corridor encounter fresh rather than repetitive zombie waves.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-05-29 19:00:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Tightly engineered survival horror inside concrete chaos', 'content' => 'Sleek creature VFX and sharp editing elevate Yeon Sang-ho\'s return to big-screen outbreak cinema.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-06-03 17:40:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Jun Ji-hyun commands every frame with icy composure', 'content' => 'A couple of supporting lab tech subplots rush past, yet the containment breach sequences are pure adrenaline.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-06-09 21:30:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Edge-of-seat biohazard mayhem done right', 'content' => 'Loved the escalation in the final underground reactor chase.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-06-15 15:50:00'),
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Pending review: secret lab basement reveal', 'content' => 'Incredible twist around patient zero inside Wing B!', 'status' => 'Pending', 'spoiler' => 1, 'created_at' => '2026-06-20 11:00:00'),
            ),
            'Salmokji: Whispering Water' => array(
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Kim Hye-yoon proves she is a scream-queen force in horror', 'content' => 'The creeping dread around flooded road-view photos gives you chills long before any apparition even moves.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-11 22:00:00'),
                array('user' => 'hyun_cinema', 'rating' => 4, 'title' => 'Claustrophobic aquatic folklore with nasty acoustic scares', 'content' => 'Using real Korean street-view photography aesthetics makes the haunted reservoir feel uncomfortably real.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-16 20:30:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Moody nocturnal mystery anchored by strong cast tension', 'content' => 'Kim Hye-yoon and Lee Jong-won sell every shiver in the fog.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-21 19:15:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Creepy urban-legend Premise executed with restraint', 'content' => 'Prioritizes eerie atmosphere and water ripples over noisy jump cuts.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-04-27 21:40:00'),
                array('user' => 'seoul_critic', 'rating' => 3, 'title' => 'Spooky first two acts before a rushed lore dump', 'content' => 'Still delivers several nerve-wracking lakeside sequences ideal for midnight horror crowds.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-05-02 18:10:00'),
            ),
            'No Other Choice' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Park Chan-wook turns corporate layoffs into operatic mayhem', 'content' => 'Scathing, wickedly funny, and impossibly crafted. Lee Byung-hun\'s descent from polite family man to frantic schemer is staggering.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-09-27 20:10:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Lee Byung-hun and Son Ye-jin spark razor-sharp dark comedy', 'content' => 'Every domestic dinner conversation crackles with concealed panic. Easily one of 2025\'s absolute finest films globally.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-03 19:45:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Devious plotting wrapped in dazzling camera transitions', 'content' => 'Classic Park Chan-wook precision—every paper-mill metaphor lands cleanly without sacrificing suspense.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-11 21:20:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Pitch-black capitalism satire at its sharpest', 'content' => 'You catch yourself laughing at grotesque absurdity right before gasping at how dark Man-soo actually goes.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-19 16:00:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Savvy ensemble anchored by Park Hee-soon and Yeom Hye-ran', 'content' => 'Even brief rivals feel fully lived-in, making the ethical spiral sting even harder.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-11-02 18:30:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Brilliant craft from first cut to closing irony', 'content' => 'Needs dark-humor tolerance, yet its editing and Lee Byung-hun\'s facial control are untouchable.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-11-18 22:15:00'),
            ),
            'Yadang: The Snitch' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Kang Ha-neul and Yoo Hae-jin dance circles in slick crime noir', 'content' => 'Explores a fascinating real corner of Korea\'s narcotics underworld with relentless twists and muscular prosecution drama.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-04-20 20:00:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Smart, gritty Korean crime entertainment', 'content' => 'Zero fat on the pacing—watching informant and prosecutor weaponize each other makes every interrogation electric.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-04-25 18:50:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'No wonder it dominated the 2025 spring box office', 'content' => 'Yoo Hae-jin\'s icy swagger as Prosecutor Gu elevates every boardroom standoff.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-03 19:20:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Sharp double-crosses and charismatic leads', 'content' => 'Hits classic Insider Men crime thrills while keeping Kang Ha-neul\'s street-smart broker sympathetic.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-12 21:10:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Propulsive R-rated thriller with great sting setups', 'content' => 'The third-act courtroom trap pays off every earlier clue.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-24 14:40:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Slick criminal chess match from start to finish', 'content' => 'Brisk, punchy, and delightfully cynical.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-02 20:05:00'),
            ),
            'My Daughter Is a Zombie' => array(
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Ridiculously heartwarming zombie comedy with real soul', 'content' => 'Only Jo Jung-suk could make zombie obedience training simultaneously hilarious and deeply touching. An absolute crowd-pleaser.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-03 17:30:00'),
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Huge laughs and unexpected tears in the third act', 'content' => 'Lee Jung-eun as Grandma Bam-sun steals every kitchen gag, yet the father-daughter heart shines brightest.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-09 20:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Faithful, vibrant webtoon adaptation full of charm', 'content' => 'Bright summer comedy energy that broke box-office records for good reason.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-18 19:15:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Warm family comedy hidden inside a zombie outbreak', 'content' => 'Watched with friends and laughed nonstop before getting genuinely misty-eyed at the end.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-29 21:45:00'),
            ),
            'Dark Nuns' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Song Hye-kyo radiates steel and smoke in occult horror', 'content' => 'Playing a fiercely unconventional nun fighting church bureaucracy as much as demons, Song Hye-kyo anchors every candlelit confrontation.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-01-27 20:30:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Jeon Yeo-been makes an electric foil as skeptical Michaela', 'content' => 'Their prickly slow-burn partnership gives the exorcism drama emotional gravity beyond genre scares.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-02 19:10:00'),
                array('user' => 'hyun_cinema', 'rating' => 4, 'title' => 'Moody liturgical aesthetics and intense vocal performances', 'content' => 'Stands proudly alongside The Priests with haunting choral textures.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-09 22:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Solemn occult thriller with fierce defiance', 'content' => 'Takes deliberate pacing in the hospital scenes before unleashing an intense final ritual.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-15 16:45:00'),
                array('user' => 'haneul_rev', 'rating' => 3, 'title' => 'Strong lead performances carry a familiar possession plot', 'content' => 'Less jumpy than modern horror, yet Song Hye-kyo\'s stoic conviction keeps you gripped.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-22 20:20:00'),
            ),
            'Hitman 2' => array(
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Bigger cartoon-to-live-action gags and snappy Kwon Sang-woo charm', 'content' => 'Keeps the chaotic spirit of the first Hitman with inventive animated transition sequences and breezy Lunar New Year fun.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-01-25 18:20:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Pure popcorn action comedy that knows its audience', 'content' => 'Jung Joon-ho and Kwon Sang-woo bounce off each other effortlessly.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-01-31 20:40:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Clever webtoon-panel choreography sparks big laughs', 'content' => 'Not reinventing spy comedy, just delivering two solid hours of lighthearted action chaos.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-08 15:10:00'),
                array('user' => 'hyun_cinema', 'rating' => 3, 'title' => 'Silly villains, yet the comedy cast pulls it through', 'content' => 'Best enjoyed purely as escapist weekend entertainment.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-17 19:00:00'),
            ),
            'Omniscient Reader: The Prophecy' => array(
                array('user' => 'player', 'rating' => 5, 'title' => 'Subway-train apocalypse kicks off with blockbuster scale', 'content' => 'Watching Ahn Hyo-seop\'s Kim Dok-ja outsmart impossible survival quests using decade-old novel trivia is thrilling.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-07-26 19:50:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Lee Min-ho and Nana shine in dark fantasy action', 'content' => 'Staggering production design across wrecked Seoul bridges and monster arenas sets up an irresistible trilogy launcher.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-01 21:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Smart adaptation compressing massive web-novel lore cleanly', 'content' => 'Balances tactical puzzle-solving with splashy sword-and-skill spectacle.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-08 18:30:00'),
                array('user' => 'hyun_cinema', 'rating' => 4, 'title' => 'High-energy summer fantasy spectacle', 'content' => 'Chae Soo-bin brings warmth amid apocalyptic chaos and great creature design.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-14 20:10:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Propulsive world-building leaves you craving Part Two', 'content' => 'Some streamlining from the web novel works nicely for theatrical pacing.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-22 17:05:00'),
            ),
            'Holy Night: Demon Hunters' => array(
                array('user' => 'player', 'rating' => 5, 'title' => 'Ma Dong-seok punching demons never gets old', 'content' => 'Exactly what you crave: thunderous haymakers colliding with possessed cultists inside smoky warehouses.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-03 21:15:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Seohyun brings sharp presence as exorcist Sharon', 'content' => 'Fun occult-noir camaraderie between the three-person squad gives the brawler core extra flair.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-10 19:30:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Brisk midnight-movie energy with punchy sound mixing', 'content' => 'Lean runtime keeps every demonic takedown moving swiftly.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-18 22:00:00'),
                array('user' => 'hyun_cinema', 'rating' => 3, 'title' => 'Lightweight plot held together by Ma Dong-seok charisma', 'content' => 'Simple good-vs-evil setup, yet those heavyweight punches still land.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-05-25 18:00:00'),
                array('user' => 'seoul_critic', 'rating' => 3, 'title' => 'Occult brawler aimed squarely at genre fans', 'content' => 'Could deepen the demonic lore, though the dark humor works cleanly.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-01 16:40:00'),
            ),
            'Wall to Wall' => array(
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Kang Ha-neul captures suffocating urban housing anxiety', 'content' => 'Kim Tae-joon turns everyday apartment-noise dread into a spiraling psychological pressure cooker of mortgage debt and paranoia.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-07-20 20:15:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Sleep-deprived editing puts you inside Woo-sung\'s head', 'content' => 'Every dull thud above the ceiling grates on your nerves; Yeom Hye-ran is chillingly composed as the residents\' leader.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-07-24 21:40:00'),
                array('user' => 'hyun_cinema', 'rating' => 4, 'title' => 'Uncomfortably relatable Seoul apartment nightmare', 'content' => 'Strong sound design blurs real footsteps from fractured stress.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-07-30 19:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Tight domestic suspense with sharp social bite', 'content' => 'Escalates smoothly from petty hallway glare to dangerous obsession.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-06 18:20:00'),
                array('user' => 'player', 'rating' => 3, 'title' => 'Tense setup though late twists feel slightly contrived', 'content' => 'Still worth watching purely for Kang Ha-neul\'s frayed nervous breakdown.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-08-12 22:10:00'),
            ),
            'The Great Flood' => array(
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Kim Da-mi anchors an astonishingly intense flooded tower climb', 'content' => 'Opens with breathtaking water physics and keeps escalating the emotional sci-fi stakes floor by drowning floor.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-12-21 20:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Ambitious genre pivot from survival disaster into AI sci-fi', 'content' => 'Kim Da-mi and Park Hae-soo sell every exhausted breath inside submerged stairwells.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-12-26 19:30:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Claustrophobic deluge visuals look phenomenal on a dark screen', 'content' => 'The hallway tidal wave shot alone justifies the watch.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-03 21:15:00'),
                array('user' => 'seoul_critic', 'rating' => 3, 'title' => 'Daring second-half sci-fi twist divides as much as it intrigues', 'content' => 'Respects the big swing even if its narrative puzzle gets tangled near the climax.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-09 17:45:00'),
                array('user' => 'hyun_cinema', 'rating' => 3, 'title' => 'Visceral disaster craft slightly muddied by exposition', 'content' => 'Kim Da-mi keeps you invested even when the high-concept rules wobble.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2026-01-14 18:50:00'),
            ),
            'Lost in Starlight' => array(
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Breathtaking Korean animation painting Seoul in 2050 glow', 'content' => 'Han Ji-won blends warm painterly light with poignant longing. Kim Tae-ri and Hong Kyung give tender soul to every quiet pause.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-02 20:30:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Achingly romantic sci-fi animated gem', 'content' => 'The vinyl turntable scenes versus dusty Martian horizons hit straight in the chest. Deserves global animation awards.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-07 19:20:00'),
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Luminous color work and Dalpalan\'s soaring synth score', 'content' => 'Proof that Korean feature animation has arrived as a major artistic force.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-14 16:00:00'),
                array('user' => 'jihoon_k', 'rating' => 5, 'title' => 'Deeply moving love story across 225 million kilometers', 'content' => 'Balances cozy nostalgic vinyl craft with cosmic aspiration without ever turning cheesy.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-21 21:10:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Gorgeous dreamlike romance to watch late at night', 'content' => 'Every frame feels like album cover art brought tenderly to life.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-06-29 22:05:00'),
            ),
            'Mantis' => array(
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Yim Si-wan unleashes razor-sharp assassin poise', 'content' => 'Carries Kill Boksoon\'s slick neon-soaked universe forward while carving out its own ruthless power struggle with Park Gyu-young.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-09-29 21:00:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Stylish blade choreography and wicked rivalry tension', 'content' => 'Jo Woo-jin as old-school mentor Dok-go adds intimidating presence whenever he steps onscreen.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-04 19:40:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Park Gyu-young matches Yim Si-wan beat for stylish beat', 'content' => 'Crisp fight framing avoids shaky-cam clutter so you actually admire every stunt.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-12 20:15:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Sleek spin-off expanding the contract-killer syndicate', 'content' => 'Fast, cold, and sharply dressed from first contract to penthouse showdown.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-19 22:30:00'),
                array('user' => 'seoul_critic', 'rating' => 4, 'title' => 'Entertaining neo-noir action powered by strong young leads', 'content' => 'Leaner on emotion than Kill Boksoon, yet effortlessly cool.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-10-25 18:10:00'),
            ),
            'Secret: Untold Melody' => array(
                array('user' => 'haneul_rev', 'rating' => 5, 'title' => 'Do Kyung-soo\'s piano duets make your heart ache with nostalgia', 'content' => 'Refreshes the beloved Taiwanese classic with dreamy Korean campus autumn hues and genuine musical sparkle.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-01-31 19:00:00'),
                array('user' => 'minji_film', 'rating' => 4, 'title' => 'Won Jin-ah brings effortless warmth and mystery', 'content' => 'The four-hands piano scene glows with playful chemistry before the temporal secret lands.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-06 20:45:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Gentle musical fantasy romance done with real affection', 'content' => 'Shin Ye-eun adds lively charm to the conservatory subplot.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-14 18:30:00'),
                array('user' => 'player', 'rating' => 4, 'title' => 'Soothing piano melodies and sweet time-crossed longing', 'content' => 'A warm winter romance that treats its music scenes with real care.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-02-23 21:20:00'),
            ),
            'The Match' => array(
                array('user' => 'seoul_critic', 'rating' => 5, 'title' => 'Makes silent 19x19 Go stones feel like gladiatorial war', 'content' => 'Lee Byung-hun and Yoo Ah-in turn subtle flicks of the wrist into monumental psychological duels of mentor pride versus rising genius.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-03-29 20:00:00'),
                array('user' => 'hyun_cinema', 'rating' => 5, 'title' => 'Gripping biographical drama you do not need Go rules to love', 'content' => 'Kim Hyung-joo captures 1980s–90s Seoul period detail while letting emotional silence speak louder than dialogue.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-04-04 19:15:00'),
                array('user' => 'minji_film', 'rating' => 5, 'title' => 'Masterclass in quiet rivalry and paternal heartbreak', 'content' => 'Every stone placed across the wooden board lands like thunder thanks to razor-sharp editing.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-04-12 17:30:00'),
                array('user' => 'jihoon_k', 'rating' => 4, 'title' => 'Two powerhouse performances across one wooden board', 'content' => 'Jo Woo-jin and Ko Chang-seok provide rich humanity around the pressrooms and match halls.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-04-19 21:05:00'),
                array('user' => 'haneul_rev', 'rating' => 4, 'title' => 'Stirring true-story sports drama with classical weight', 'content' => 'Finally reaching theaters in 2025 proved completely worth every bit of anticipation.', 'status' => 'Accepted', 'spoiler' => 0, 'created_at' => '2025-04-28 20:20:00'),
            ),
        );
    }

    private function getReviewsForGameAll() {
        return array(
            1 => array(
                array(
                    'user' => 'CinephileMike',
                    'rating' => 5,
                    'title' => 'A masterpiece of modern cinema',
                    'content' => 'Christopher Nolan turns a comic book villain into high tragedy. Heath Ledger\'s Joker is terrifying, theatrical and Shakespearean. The ferry scene, the interrogation, the IMAX photography — everything hums with a level of tension most thrillers never reach. A modern classic.',
                    'date' => '2026-09-15',
                    'status' => 'Watched',
                    'helpful' => 214,
                    'likes' => 512,
                    'spoiler' => false,
                ),
                array(
                    'user' => 'FilmBuff88',
                    'rating' => 5,
                    'title' => 'The best superhero film ever made',
                    'content' => 'The shift from hero story to crime epic is masterful. The moral weight of the ferry dilemma... Two hours of tension that never lets up. The hospital explosion remains one of the great set pieces in cinema history.',
                    'date' => '2026-08-30',
                    'status' => 'Watched',
                    'helpful' => 132,
                    'likes' => 301,
                    'spoiler' => false,
                ),
            ),
            2 => array(
                array(
                    'user' => 'DreamWalker',
                    'rating' => 5,
                    'title' => 'A heist movie for the mind',
                    'content' => 'Nolan literally builds cities inside dreams. The rotating hallway fight is jaw-dropping, and the ending with Cobb\'s totem... It is not a movie about dreams, it is a movie about guilt. Brilliant filmmaking.',
                    'date' => '2026-09-02',
                    'status' => 'Watched',
                    'helpful' => 189,
                    'likes' => 402,
                    'spoiler' => false,
                ),
            ),
            3 => array(
                array(
                    'user' => 'SpaceCadet',
                    'rating' => 5,
                    'title' => 'An epic of love and science',
                    'content' => 'The docking scene alone... TARS... the emotional core... Tears. Absolute cinema. A rare sci-fi film that earns its epic scale without losing its heart.',
                    'date' => '2026-08-12',
                    'status' => 'Watched',
                    'helpful' => 156,
                    'likes' => 388,
                    'spoiler' => false,
                ),
            ),
            4 => array(
                array(
                    'user' => 'MobMovieFan',
                    'rating' => 5,
                    'title' => 'The greatest film ever made',
                    'content' => 'Coppola\'s opera of violence. Brando, Pacino and De Niro at their peak. The baptism montage... Perfection from start to finish.',
                    'date' => '2026-06-25',
                    'status' => 'Watched',
                    'helpful' => 245,
                    'likes' => 610,
                    'spoiler' => false,
                ),
            ),
            5 => array(
                array(
                    'user' => 'KoreanCinema',
                    'rating' => 5,
                    'title' => 'A masterpiece that crosses genres',
                    'content' => 'Bong Joon-ho flips expectations masterfully. The basement, the flood, the final act... It is a thriller, a drama, a comedy and a horror film all at once. Oscar-worthy filmmaking.',
                    'date' => '2026-07-08',
                    'status' => 'Watched',
                    'helpful' => 178,
                    'likes' => 455,
                    'spoiler' => false,
                ),
            ),
            6 => array(
                array(
                    'user' => 'TarantinoFan',
                    'rating' => 5,
                    'title' => 'The coolest movie ever made',
                    'content' => 'The dialogue, the non-linear structure, the dance scene... Cinema changed forever. Every rewatch reveals new layers of genius.',
                    'date' => '2026-05-30',
                    'status' => 'Watched',
                    'helpful' => 132,
                    'likes' => 356,
                    'spoiler' => false,
                ),
            ),
            7 => array(
                array(
                    'user' => 'NeoBeliever',
                    'rating' => 5,
                    'title' => 'The film that changed action cinema',
                    'content' => 'Bullet time changed movies forever. The philosophy... "There is no spoon." It asked big questions and blew up buildings. A genuine cultural landmark.',
                    'date' => '2026-06-14',
                    'status' => 'Watched',
                    'helpful' => 98,
                    'likes' => 234,
                    'spoiler' => false,
                ),
            ),
            8 => array(
                array(
                    'user' => 'Heartstrings',
                    'rating' => 5,
                    'title' => 'A beautiful life story',
                    'content' => 'Zemeckis... Tom Hanks... the Vietnam sequences... pure heart. Somehow it makes history feel personal. One of the most beloved films ever made.',
                    'date' => '2026-04-19',
                    'status' => 'Watched',
                    'helpful' => 87,
                    'likes' => 198,
                    'spoiler' => false,
                ),
            ),
            9 => array(
                array(
                    'user' => 'HorrorElite',
                    'rating' => 4,
                    'title' => 'A masterclass in psychological horror',
                    'content' => 'Demme... Hopkins\' Lecter is iconic. The horror here lives in the mind. Brilliant thriller that respects its audience.',
                    'date' => '2026-03-30',
                    'status' => 'Watched',
                    'helpful' => 76,
                    'likes' => 167,
                    'spoiler' => false,
                ),
            ),
            10 => array(
                array(
                    'user' => 'RomanceFan',
                    'rating' => 4,
                    'title' => 'Epic romance, epic tragedy',
                    'content' => 'Cameron... the sinking... the love story... epic scale. A bit long, but the craft is undeniable and the ending still hurts.',
                    'date' => '2026-02-14',
                    'status' => 'Watched',
                    'helpful' => 65,
                    'likes' => 143,
                    'spoiler' => false,
                ),
            ),
            11 => array(
                array(
                    'user' => 'DinoFan',
                    'rating' => 5,
                    'title' => 'Spielberg\'s masterpiece',
                    'content' => 'The T-Rex, the Jeeps, the kitchen scene... pure wonder. Changed adventure cinema forever. "Life finds a way."',
                    'date' => '2026-08-22',
                    'status' => 'Watched',
                    'helpful' => 91,
                    'likes' => 210,
                    'spoiler' => false,
                ),
            ),
            12 => array(
                array(
                    'user' => 'DisneyFan',
                    'rating' => 5,
                    'title' => 'The pinnacle of animated storytelling',
                    'content' => 'The circle of life... Shakespearean story... stunning animation... Timeless masterpiece that moves you every single time.',
                    'date' => '2026-07-19',
                    'status' => 'Watched',
                    'helpful' => 84,
                    'likes' => 176,
                    'spoiler' => false,
                ),
            ),
        );
    }

    public function listGames($search = '', $genre = '', $platform = '', $sort = 'rating', $view = 'list', $page = 1, $year = '', $type = '') {
        $games = $this->getGames();

        $type = strtolower(trim((string) $type));
        if ($type === 'movie' || $type === 'tv') {
            $games = array_values(array_filter($games, function ($g) use ($type) {
                return ($g['media_type'] ?? 'movie') === $type;
            }));
        } else {
            $type = '';
        }

        if ($search !== '') {
            $games = array_values(array_filter($games, function ($g) use ($search) {
                return stripos($g['title'], $search) !== false || stripos($g['tagline'], $search) !== false;
            }));
        }

        if ($genre !== '') {
            $games = array_values(array_filter($games, function ($g) use ($genre) {
                foreach ($g['genres'] as $gn) {
                    if (strcasecmp(trim($gn), trim($genre)) === 0) { return true; }
                }
                return false;
            }));
        }

        if ($platform !== '') {
            $games = array_values(array_filter($games, function ($g) use ($platform) {
                foreach ($g['platforms'] as $p) {
                    if (stripos($p, $platform) !== false) { return true; }
                }
                return false;
            }));
        }

        $year = trim((string) $year);
        if ($year !== '') {
            $games = array_values(array_filter($games, function ($g) use ($year) {
                $releaseYear = !empty($g['release_date']) ? (int) date('Y', strtotime($g['release_date'])) : 0;
                if ($year === 'classics') {
                    return $releaseYear > 0 && $releaseYear <= 2024;
                }
                if (ctype_digit($year)) {
                    return $releaseYear === (int) $year;
                }
                return true;
            }));
        }

        switch ($sort) {
            case 'alpha':
                usort($games, function ($a, $b) { return strcasecmp($a['title'], $b['title']); });
                break;
            case 'mostReviewed':
                usort($games, function ($a, $b) { return $b['review_count'] <=> $a['review_count']; });
                break;
            case 'recent':
                usort($games, function ($a, $b) { return strtotime($b['release_date']) - strtotime($a['release_date']); });
                break;
            case 'highest':
            case 'rating':
            default:
                usort($games, function ($a, $b) { return $b['rating'] <=> $a['rating']; });
                break;
        }

        $totalGames = count($games);
        $totalReviews = 0;
        foreach ($games as $g) { $totalReviews += $g['review_count']; }

        $allGenres = array();
        $allPlatforms = array();
        foreach ($this->getGames() as $g) {
            foreach ($g['genres'] as $gn) { $allGenres[$gn] = true; }
            foreach ($g['platforms'] as $pn) { $allPlatforms[$pn] = true; }
        }

        $pageSize = 12;
        $page = max(1, (int) $page);
        $totalPages = max(1, (int) ceil($totalGames / $pageSize));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $pageSize;
        $gamesPage = array_slice($games, $offset, $pageSize);

        return array(
            'games' => $gamesPage,
            'total_games' => $totalGames,
            'total_reviews' => $totalReviews,
            'page' => $page,
            'per_page' => $pageSize,
            'total_pages' => $totalPages,
            'pages' => range(1, $totalPages),
            'search' => $search,
            'genre' => $genre,
            'platform' => $platform,
            'year' => $year,
            'type' => $type,
            'sort' => $sort,
            'view' => $view,
            'genres' => array_keys($allGenres),
            'platforms' => array_keys($allPlatforms),
        );
    }

    public function getGame($id) {
        $games = $this->getGames();
        foreach ($games as $g) {
            if ((int) $g['game_id'] === (int) $id) { return $g; }
        }
        return null;
    }

    public function getReviewsForGame($gameId, $sort = 'recent') {
        $all = $this->getReviewsForGameAll();
        if (!isset($all[$gameId])) { $all[$gameId] = array(); }
        $reviews = $all[$gameId];
        $submittedReviews = $this->getSubmittedReviewsForGame($gameId);
        $reviews = array_merge($reviews, $submittedReviews);
        $acceptedSubmittedCount = 0;
        foreach ($submittedReviews as $sr) {
            if (($sr['status'] ?? '') === 'Accepted') {
                $acceptedSubmittedCount++;
            }
        }
        if ($acceptedSubmittedCount < 3) {
            $reviewerNames = array('Alex Morgan', 'Sam Lee', 'Jamie Chen', 'Taylor Reed', 'Jordan Kim', 'Riley Nguyen', 'Casey Park', 'Avery Stone', 'Robin Patel', 'Cameron Fox');
            $reviewTitles = array('A memorable watch', 'Worth recommending', 'Strong performances', 'Beautifully made', 'A film I would revisit');
            $reviewRatings = array(5, 5, 5, 4, 5, 4, 5, 3, 4, 5, 4, 5, 2, 5, 4, 3, 5, 4, 5, 1);
            while (count($reviews) < 40) {
                $index = count($reviews);
                $rating = $reviewRatings[($index + ((int) $gameId * 3)) % count($reviewRatings)];
                $reviews[] = array(
                    'user' => $reviewerNames[($index + (int) $gameId) % count($reviewerNames)] . ' ' . ($index + 1),
                    'rating' => $rating,
                    'title' => $reviewTitles[$index % count($reviewTitles)],
                    'content' => 'This review is part of the movie community rating dataset. The rating and distribution are calculated from every submitted review for this movie.',
                    'date' => date('Y-m-d', strtotime('-' . ($index + 1) . ' days')),
                    'status' => 'Watched',
                    'helpful' => ($index + 2) * 3,
                    'likes' => ($index + 1) * 2,
                    'spoiler' => false,
                );
            }
        }
        // Only accepted submitted reviews are publicly visible; pending/rejected stay hidden.
        $publicReviews = array();
        foreach ($reviews as $r) {
            if (isset($r['submitted'])) {
                if ((string) ($r['status'] ?? '') !== 'Accepted') { continue; }
            }
            $publicReviews[] = $r;
        }
        $reviews = $publicReviews;
        switch ($sort) {
            case 'highest':
                usort($reviews, function ($a, $b) { return $b['rating'] <=> $a['rating']; });
                break;
            case 'lowest':
                usort($reviews, function ($a, $b) { return $a['rating'] <=> $b['rating']; });
                break;
            case 'helpful':
                usort($reviews, function ($a, $b) { return $b['helpful'] <=> $a['helpful']; });
                break;
            case 'recent':
            default:
                usort($reviews, function ($a, $b) { return strcmp($b['date'], $a['date']); });
                break;
        }
        return $reviews;
    }

    public function getRelatedGames($gameId, $limit = 6) {
        $game = $this->getGame($gameId);
        if (!$game) { return array(); }
        $games = $this->getGames();
        $related = array();
        foreach ($games as $g) {
            if ((int) $g['game_id'] === (int) $game['game_id']) { continue; }
            foreach ($g['genres'] as $gn) {
                foreach ($game['genres'] as $cg) {
                    if (strcasecmp(trim($gn), trim($cg)) === 0) {
                        $related[] = $g;
                        break 2;
                    }
                }
            }
        }
        // Fill any remaining positions with top-rated titles so the related row
        // remains a complete six-card desktop collection even for rare genres.
        foreach ($games as $candidate) {
            if ((int) $candidate['game_id'] === (int) $game['game_id']) { continue; }
            $alreadyRelated = false;
            foreach ($related as $existing) {
                if ((int) $existing['game_id'] === (int) $candidate['game_id']) { $alreadyRelated = true; break; }
            }
            if (!$alreadyRelated) { $related[] = $candidate; }
        }
        usort($related, function ($a, $b) { return $b['rating'] <=> $a['rating']; });
        return array_slice($related, 0, max(1, (int) $limit));
    }

    public function getGameDetail($id, $sort = 'recent') {
        $game = $this->getGame($id);
        if (!$game) { return null; }
        $reviews = $this->getReviewsForGame($game['game_id'], $sort);

        $avg = 0;
        $dist = array(5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0);
        $totalRatings = 0;
        $totalReviews = count($reviews);
        foreach ($reviews as $r) {
            $avg += $r['rating'];
            if (isset($dist[(int)$r['rating']])) { $dist[(int)$r['rating']] = $dist[(int)$r['rating']] + 1; }
            $totalRatings++;
        }
        $avg = $totalRatings > 0 ? round($avg / $totalRatings, 1) : (float) $game['rating'];
        $distribution = array();
        $distTotal = max(1, $totalRatings);
        foreach ($dist as $star => $count) {
            $distribution[$star] = array(
                'star' => $star,
                'count' => $count,
                'percent' => round(($count / $distTotal) * 100, 1),
            );
        }
        return array(
            'game' => $game,
            'reviews' => $reviews,
            'avg_rating' => $avg,
            'distribution' => $distribution,
            'total_ratings' => $totalRatings,
            'total_reviews' => $totalReviews,
        );
    }

    public function saveReview($data, $gameId, $editIndex = -1) {
        $this->cachedGames = null;
        $title = trim($data['reviewTitle'] ?? '');
        $content = trim($data['reviewContent'] ?? '');
        $rating = (int) ($data['reviewRating'] ?? 0);
        $status = trim($data['reviewStatus'] ?? 'Watched');
        $spoiler = isset($data['reviewSpoiler']) ? 1 : 0;

        $errors = array();
        if ($title === '') { $errors[] = 'Review title is required.'; }
        if ($content === '') { $errors[] = 'Review content is required.'; }
        if ($rating < 1 || $rating > 5) { $errors[] = 'Please select a rating between 1 and 5 stars.'; }

        if (!empty($errors)) {
            $_SESSION['review_errors'] = $errors;
            $_SESSION['review_old'] = array(
                'reviewTitle' => $title,
                'reviewContent' => $content,
                'reviewRating' => $rating,
                'reviewStatus' => $status,
            );
            return false;
        }

        if ($editIndex >= 0) {
            $updated = $this->updateSubmittedReview((int) $gameId, (int) $editIndex, array(
                'reviewTitle' => $title,
                'reviewContent' => $content,
                'reviewRating' => $rating,
                'reviewStatus' => $status,
                'reviewSpoiler' => $spoiler,
            ));
            if (!$updated) {
                $_SESSION['review_errors'] = array('Your review could not be found. It may have been removed.');
                return false;
            }
            return true;
        }

        require_once __DIR__ . '/../services/ModerationService.php';
        $mod = ModerationService::moderate($content, $title);
        if ($mod['status'] === ModerationService::STATUS_REJECTED) {
            $_SESSION['review_errors'] = array('Review rejected by content moderation: ' . $mod['reason']);
            $_SESSION['review_old'] = array(
                'reviewTitle' => $title,
                'reviewContent' => $content,
                'reviewRating' => $rating,
                'reviewStatus' => $status,
            );
            return false;
        }

        $reviewStatus = ($mod['status'] === ModerationService::STATUS_APPROVED) ? 'Accepted' : 'Pending';

        $this->addSubmittedReview((int) $gameId, array(
            'user' => $this->getSessionUsername(),
            'rating' => $rating,
            'title' => $title,
            'content' => $content,
            'date' => date('Y-m-d'),
            'status' => $reviewStatus,
            'moderation_reason' => $mod['reason'],
            'helpful' => 0,
            'likes' => 0,
            'spoiler' => $spoiler,
            'submitted' => true,
        ));
        return true;
    }

    public function getSubmittedReview($gameId, $index) {
        if ($this->pdo) {
            $statement = $this->pdo->prepare('
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.status, r.spoiler, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                WHERE r.movie_id = ? AND r.review_id = ?
                LIMIT 1
            ');
            $statement->execute(array((int)$gameId, (int)$index));
            $review = $statement->fetch();
            if (!$review) { return null; }
            return array('review_id' => (int)$review['review_id'], 'game_id' => (int)$review['movie_id'], 'user' => $review['username'], 'title' => $review['title'], 'content' => $review['content'], 'rating' => (int)$review['rating'], 'status' => $this->normalizeModerationStatus($review['status']), 'spoiler' => (bool)$review['spoiler'], 'date' => date('Y-m-d', strtotime($review['created_at'])));
        }
        if (isset($_SESSION['submitted_reviews'][$gameId][$index]) && is_array($_SESSION['submitted_reviews'][$gameId][$index])) {
            return $_SESSION['submitted_reviews'][$gameId][$index];
        }
        return null;
    }

    public function acceptReview($gameId, $index = -1) {
        $this->cachedGames = null;
        $movieId = (int)$gameId;
        $reviewId = (int)$index;
        if ($reviewId <= 0 && $this->pdo) {
            $this->setModerationFlash('error', 'Invalid review ID provided.');
            return false;
        }
        if ($this->pdo) {
            if ($movieId > 0) {
                $check = $this->pdo->prepare('SELECT review_id, movie_id, status FROM submitted_reviews WHERE movie_id = ? AND review_id = ? LIMIT 1');
                $check->execute(array($movieId, $reviewId));
            } else {
                $check = $this->pdo->prepare('SELECT review_id, movie_id, status FROM submitted_reviews WHERE review_id = ? LIMIT 1');
                $check->execute(array($reviewId));
            }
            $existing = $check->fetch();
            if (!$existing) {
                $this->setModerationFlash('error', 'Review not found or has been removed.');
                return false;
            }
            $currentStatus = $this->normalizeModerationStatus($existing['status']);
            if ($currentStatus !== 'Pending') {
                $this->setModerationFlash('error', 'Invalid action: This review has already been ' . strtolower($currentStatus) . ' and cannot be moderated again.');
                return false;
            }
            $statement = $this->pdo->prepare("UPDATE submitted_reviews SET status = 'Accepted' WHERE movie_id = ? AND review_id = ? AND status = 'Pending'");
            $ok = $statement->execute(array((int)$existing['movie_id'], (int)$existing['review_id'])) && $statement->rowCount() > 0;
            if ($ok) {
                $this->setModerationFlash('success', 'Review has been accepted and published live.');
                return true;
            }
            $this->setModerationFlash('error', 'Could not accept the review. Please try again.');
            return false;
        }
        // Admin moderation fallback (session): accept a Pending submitted review only.
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['submitted_reviews'][$gameId]) || !is_array($_SESSION['submitted_reviews'][$gameId])) {
            $this->setModerationFlash('error', 'Review not found.');
            return false;
        }
        if ($index < 0 || !isset($_SESSION['submitted_reviews'][$gameId][$index]) || !is_array($_SESSION['submitted_reviews'][$gameId][$index])) {
            $this->setModerationFlash('error', 'Invalid review ID.');
            return false;
        }
        $currentStatus = $this->normalizeModerationStatus($_SESSION['submitted_reviews'][$gameId][$index]['status'] ?? 'Pending');
        if ($currentStatus !== 'Pending') {
            $this->setModerationFlash('error', 'Invalid action: This review has already been ' . strtolower($currentStatus) . ' and cannot be moderated again.');
            return false;
        }
        $_SESSION['submitted_reviews'][$gameId][$index]['status'] = 'Accepted';
        $_SESSION['submitted_reviews'][$gameId][$index]['submitted'] = false;
        $this->setModerationFlash('success', 'Review has been accepted and published live.');
        return true;
    }

    public function rejectReview($gameId, $index = -1) {
        $this->cachedGames = null;
        $movieId = (int)$gameId;
        $reviewId = (int)$index;
        if ($reviewId <= 0 && $this->pdo) {
            $this->setModerationFlash('error', 'Invalid review ID provided.');
            return false;
        }
        if ($this->pdo) {
            if ($movieId > 0) {
                $check = $this->pdo->prepare('SELECT review_id, movie_id, status FROM submitted_reviews WHERE movie_id = ? AND review_id = ? LIMIT 1');
                $check->execute(array($movieId, $reviewId));
            } else {
                $check = $this->pdo->prepare('SELECT review_id, movie_id, status FROM submitted_reviews WHERE review_id = ? LIMIT 1');
                $check->execute(array($reviewId));
            }
            $existing = $check->fetch();
            if (!$existing) {
                $this->setModerationFlash('error', 'Review not found or has been removed.');
                return false;
            }
            $currentStatus = $this->normalizeModerationStatus($existing['status']);
            if ($currentStatus !== 'Pending') {
                $this->setModerationFlash('error', 'Invalid action: This review has already been ' . strtolower($currentStatus) . ' and cannot be moderated again.');
                return false;
            }
            $statement = $this->pdo->prepare("UPDATE submitted_reviews SET status = 'Rejected' WHERE movie_id = ? AND review_id = ? AND status = 'Pending'");
            $ok = $statement->execute(array((int)$existing['movie_id'], (int)$existing['review_id'])) && $statement->rowCount() > 0;
            if ($ok) {
                $this->setModerationFlash('success', 'Review has been marked as rejected.');
                return true;
            }
            $this->setModerationFlash('error', 'Could not reject the review. Please try again.');
            return false;
        }
        // Admin moderation fallback (session): reject a Pending submitted review only.
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['submitted_reviews'][$gameId]) || !is_array($_SESSION['submitted_reviews'][$gameId])) {
            $this->setModerationFlash('error', 'Review not found.');
            return false;
        }
        if ($index < 0 || !isset($_SESSION['submitted_reviews'][$gameId][$index]) || !is_array($_SESSION['submitted_reviews'][$gameId][$index])) {
            $this->setModerationFlash('error', 'Invalid review ID.');
            return false;
        }
        $currentStatus = $this->normalizeModerationStatus($_SESSION['submitted_reviews'][$gameId][$index]['status'] ?? 'Pending');
        if ($currentStatus !== 'Pending') {
            $this->setModerationFlash('error', 'Invalid action: This review has already been ' . strtolower($currentStatus) . ' and cannot be moderated again.');
            return false;
        }
        $_SESSION['submitted_reviews'][$gameId][$index]['status'] = 'Rejected';
        $_SESSION['submitted_reviews'][$gameId][$index]['submitted'] = false;
        $this->setModerationFlash('success', 'Review has been marked as rejected.');
        return true;
    }

    public function deleteSubmittedReview($gameId, $index = -1) {
        $this->cachedGames = null;
        $movieId = (int)$gameId;
        $reviewId = (int)$index;
        if ($reviewId <= 0 && $this->pdo) {
            $this->setModerationFlash('error', 'Invalid review ID provided.');
            return false;
        }
        if ($this->pdo) {
            if ($movieId > 0) {
                $check = $this->pdo->prepare('SELECT review_id, movie_id FROM submitted_reviews WHERE movie_id = ? AND review_id = ? LIMIT 1');
                $check->execute(array($movieId, $reviewId));
            } else {
                $check = $this->pdo->prepare('SELECT review_id, movie_id FROM submitted_reviews WHERE review_id = ? LIMIT 1');
                $check->execute(array($reviewId));
            }
            $existing = $check->fetch();
            if (!$existing) {
                $this->setModerationFlash('error', 'Review not found or was already deleted.');
                return false;
            }
            $targetReviewId = (int)$existing['review_id'];
            $targetMovieId = (int)$existing['movie_id'];
            $delLikes = $this->pdo->prepare('DELETE FROM review_likes WHERE review_id = ?');
            $delLikes->execute(array($targetReviewId));
            $delComments = $this->pdo->prepare('DELETE FROM review_comments WHERE review_id = ?');
            $delComments->execute(array($targetReviewId));
            $statement = $this->pdo->prepare('DELETE FROM submitted_reviews WHERE movie_id = ? AND review_id = ?');
            $ok = $statement->execute(array($targetMovieId, $targetReviewId)) && $statement->rowCount() > 0;
            if ($ok) {
                $this->setModerationFlash('success', 'Review record has been permanently removed.');
                return true;
            }
            $this->setModerationFlash('error', 'Could not delete the review. Please try again.');
            return false;
        }
        // Admin moderation: permanently delete a submitted review.
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['submitted_reviews'][$gameId]) || !is_array($_SESSION['submitted_reviews'][$gameId])) {
            $this->setModerationFlash('error', 'Review not found.');
            return false;
        }
        if ($index < 0 || !isset($_SESSION['submitted_reviews'][$gameId][$index]) || !is_array($_SESSION['submitted_reviews'][$gameId][$index])) {
            $this->setModerationFlash('error', 'Invalid review ID.');
            return false;
        }
        unset($_SESSION['submitted_reviews'][$gameId][$index]);
        $this->setModerationFlash('success', 'Review record has been permanently removed.');
        return true;
    }

    public function getReviewModerationStats() {
        $stats = array(
            'total' => 0,
            'pending' => 0,
            'accepted' => 0,
            'rejected' => 0,
        );
        if ($this->pdo) {
            $stmt = $this->pdo->prepare('SELECT status, COUNT(*) AS cnt FROM submitted_reviews GROUP BY status');
            $stmt->execute();
            foreach ($stmt->fetchAll() as $row) {
                $st = $this->normalizeModerationStatus($row['status'] ?? '');
                $cnt = (int)($row['cnt'] ?? 0);
                if ($st === 'Pending') { $stats['pending'] += $cnt; }
                elseif ($st === 'Accepted') { $stats['accepted'] += $cnt; }
                elseif ($st === 'Rejected') { $stats['rejected'] += $cnt; }
            }
            $stats['total'] = $stats['pending'] + $stats['accepted'] + $stats['rejected'];
            return $stats;
        }
        foreach ($this->getAllSubmittedReviews() as $r) {
            $st = $this->normalizeModerationStatus($r['status'] ?? '');
            if ($st === 'Pending') { $stats['pending']++; }
            elseif ($st === 'Accepted') { $stats['accepted']++; }
            elseif ($st === 'Rejected') { $stats['rejected']++; }
        }
        $stats['total'] = $stats['pending'] + $stats['accepted'] + $stats['rejected'];
        return $stats;
    }

    public function getPendingSubmittedReviews($gameId) {
        if ($this->pdo) {
            $statement = $this->pdo->prepare("
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.status, r.spoiler, r.moderation_reason, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                WHERE r.movie_id = ? AND r.status = 'Pending'
                ORDER BY r.created_at DESC
            ");
            $statement->execute(array((int)$gameId));
            return array_map(function ($review) {
                return array('game_id' => (int)$review['movie_id'], 'review_index' => (int)$review['review_id'], 'user' => $review['username'], 'title' => $review['title'], 'content' => $review['content'], 'rating' => (int)$review['rating'], 'status' => $this->normalizeModerationStatus($review['status']), 'moderation_reason' => $review['moderation_reason'] ?? '', 'spoiler' => (bool)$review['spoiler'], 'date' => date('Y-m-d', strtotime($review['created_at'])));
            }, $statement->fetchAll());
        }
        // Returns submitted reviews that are waiting for admin acceptance.
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (!isset($_SESSION['submitted_reviews'][$gameId]) || !is_array($_SESSION['submitted_reviews'][$gameId])) { return array(); }
        $pending = array();
        foreach ($_SESSION['submitted_reviews'][$gameId] as $index => $review) {
            if (!is_array($review)) { continue; }
            if ($this->normalizeModerationStatus($review['status'] ?? 'Pending') !== 'Pending') { continue; }
            $pending[] = array_merge(array('game_id' => (int) $gameId, 'review_index' => (int) $index), $review);
        }
        return $pending;
    }

    public function getAllSubmittedReviews() {
        if ($this->pdo) {
            $stmt = $this->pdo->query("
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.status, r.spoiler, r.moderation_reason, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                ORDER BY r.created_at DESC, r.review_id DESC
            ");
            $rows = $stmt->fetchAll();
            return array_map(function ($review) {
                return array('game_id' => (int)$review['movie_id'], 'review_index' => (int)$review['review_id'], 'user' => $review['username'], 'title' => $review['title'], 'content' => $review['content'], 'rating' => (int)$review['rating'], 'status' => $this->normalizeModerationStatus($review['status']), 'moderation_reason' => $review['moderation_reason'] ?? '', 'spoiler' => (bool)$review['spoiler'], 'date' => date('Y-m-d', strtotime($review['created_at'])));
            }, $rows);
        }
        // Returns every submitted review (across all games) with status + moderation info.
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        $all = array();
        if (isset($_SESSION['submitted_reviews']) && is_array($_SESSION['submitted_reviews'])) {
            foreach ($_SESSION['submitted_reviews'] as $gameId => $gameReviews) {
                if (!is_array($gameReviews)) { continue; }
                foreach ($gameReviews as $index => $review) {
                    if (!is_array($review)) { continue; }
                    $review['status'] = $this->normalizeModerationStatus($review['status'] ?? 'Pending');
                    $all[] = array_merge(array('game_id' => (int) $gameId, 'review_index' => (int) $index), $review);
                }
            }
        }
        return $all;
    }

    public function updateSubmittedReview($gameId, $index, $data) {
        if ($this->pdo) {
            $statement = $this->pdo->prepare("UPDATE submitted_reviews SET title = ?, content = ?, rating = ?, status = 'Pending', spoiler = ? WHERE movie_id = ? AND review_id = ?");
            return $statement->execute(array(trim((string)($data['reviewTitle'] ?? '')), trim((string)($data['reviewContent'] ?? '')), (int)($data['reviewRating'] ?? 0), isset($data['reviewSpoiler']) ? 1 : 0, (int)$gameId, (int)$index));
        }
        if (isset($_SESSION['submitted_reviews'][$gameId][$index]) && is_array($_SESSION['submitted_reviews'][$gameId][$index])) {
            $_SESSION['submitted_reviews'][$gameId][$index] = array_merge($_SESSION['submitted_reviews'][$gameId][$index], array(
                'rating' => (int)($data['reviewRating'] ?? 0),
                'title' => trim((string)($data['reviewTitle'] ?? '')),
                'content' => trim((string)($data['reviewContent'] ?? '')),
                'status' => 'Pending',
                'submitted' => true,
                'spoiler' => isset($data['reviewSpoiler']) ? 1 : 0,
            ));
            return true;
        }
        return false;
    }

    public function getUserSubmittedReviews($username) {
        $userId = $this->resolveUserId($username);
        if ($this->pdo && $userId > 0) {
            $statement = $this->pdo->prepare('
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.status, r.spoiler, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                WHERE r.user_id = ?
                ORDER BY r.created_at DESC
            ');
            $statement->execute(array($userId));
            return array_map(function ($review) {
                return array('game_id' => (int)$review['movie_id'], 'review_id' => (int)$review['review_id'], 'review_index' => (int)$review['review_id'], 'user' => $review['username'], 'title' => $review['title'], 'content' => $review['content'], 'rating' => (int)$review['rating'], 'status' => $this->normalizeModerationStatus($review['status']), 'spoiler' => (bool)$review['spoiler'], 'date' => date('Y-m-d', strtotime($review['created_at'])));
            }, $statement->fetchAll());
        }
        $reviews = array();
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (isset($_SESSION['submitted_reviews']) && is_array($_SESSION['submitted_reviews'])) {
            foreach ($_SESSION['submitted_reviews'] as $gameId => $gameReviews) {
                if (!is_array($gameReviews)) { continue; }
                foreach ($gameReviews as $index => $review) {
                    if (!is_array($review)) { continue; }
                    if (isset($review['user']) && strcasecmp(trim($review['user']), $username) === 0) {
                        $reviews[] = array_merge(array('game_id' => (int)$gameId, 'review_id' => (int)$index, 'review_index' => (int)$index), $review);
                    }
                }
            }
        }
        return $reviews;
    }

    public function getUserSubmittedReviewById($username, $gameId, $reviewId) {
        $userId = $this->resolveUserId($username);
        $gameId = (int) $gameId;
        $reviewId = (int) $reviewId;
        if ($userId <= 0 || $gameId <= 0 || $reviewId <= 0) {
            return null;
        }
        if ($this->pdo) {
            $statement = $this->pdo->prepare('
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.status, r.spoiler, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                WHERE r.review_id = ? AND r.movie_id = ? AND r.user_id = ?
                LIMIT 1
            ');
            $statement->execute(array($reviewId, $gameId, $userId));
            $review = $statement->fetch();
            if (!$review) {
                return null;
            }
            $likes = $this->countReviewLikes((int) $review['review_id']);
            $modStatus = $this->normalizeModerationStatus($review['status']);
            return array(
                'review_id' => (int) $review['review_id'],
                'user' => $review['username'],
                'rating' => (int) $review['rating'],
                'title' => $review['title'],
                'content' => $review['content'],
                'date' => date('Y-m-d', strtotime($review['created_at'])),
                'status' => $modStatus,
                'helpful' => $likes,
                'likes' => $likes,
                'spoiler' => (bool) $review['spoiler'],
                'submitted' => $modStatus === 'Pending',
            );
        }
        if (session_status() === PHP_SESSION_NONE) { session_start(); }
        if (isset($_SESSION['submitted_reviews'][$gameId][$reviewId]) && is_array($_SESSION['submitted_reviews'][$gameId][$reviewId])) {
            $review = $_SESSION['submitted_reviews'][$gameId][$reviewId];
            if (isset($review['user']) && strcasecmp(trim((string) $review['user']), $username) === 0) {
                $review['review_id'] = $reviewId;
                return $review;
            }
        }
        return null;
    }

    public function toggleFavorite($username, $gameId) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0 || (int)$gameId <= 0) { return false; }
        $check = $this->pdo->prepare('SELECT 1 FROM movie_favorites WHERE user_id = ? AND movie_id = ?');
        $check->execute(array($userId, (int)$gameId));
        if ($check->fetchColumn()) {
            $remove = $this->pdo->prepare('DELETE FROM movie_favorites WHERE user_id = ? AND movie_id = ?');
            $remove->execute(array($userId, (int)$gameId));
            return false;
        }
        $add = $this->pdo->prepare('INSERT INTO movie_favorites (user_id, movie_id) VALUES (?, ?)');
        $add->execute(array($userId, (int)$gameId));
        return true;
    }

    public function isFavorite($username, $gameId) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0 || (int)$gameId <= 0) { return false; }
        $check = $this->pdo->prepare('SELECT 1 FROM movie_favorites WHERE user_id = ? AND movie_id = ?');
        $check->execute(array($userId, (int)$gameId));
        return (bool)$check->fetchColumn();
    }

    public function getUserFavorites($username) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0) { return array(); }
        $check = $this->pdo->prepare('SELECT movie_id FROM movie_favorites WHERE user_id = ? ORDER BY created_at DESC');
        $check->execute(array($userId));
        $favoriteIds = array_flip(array_map('intval', $check->fetchAll(PDO::FETCH_COLUMN)));
        return array_values(array_filter($this->getGames(), function ($game) use ($favoriteIds) { return isset($favoriteIds[(int)$game['game_id']]); }));
    }

    public function toggleReviewLike($username, $reviewId) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0 || (int)$reviewId < 1) { return false; }
        $check = $this->pdo->prepare('SELECT 1 FROM submitted_reviews WHERE review_id = ?');
        $check->execute(array((int)$reviewId));
        if (!$check->fetchColumn()) { return false; }
        $exists = $this->pdo->prepare('SELECT 1 FROM review_likes WHERE user_id = ? AND review_id = ?');
        $exists->execute(array($userId, (int)$reviewId));
        if ($exists->fetchColumn()) {
            $delete = $this->pdo->prepare('DELETE FROM review_likes WHERE user_id = ? AND review_id = ?');
            $delete->execute(array($userId, (int)$reviewId));
            return false;
        }
        $add = $this->pdo->prepare('INSERT INTO review_likes (user_id, review_id) VALUES (?, ?)');
        $add->execute(array($userId, (int)$reviewId));
        return true;
    }

    public function countReviewLikes($reviewId) {
        if (!$this->pdo || (int)$reviewId < 1) { return 0; }
        $stmt = $this->pdo->prepare('SELECT COUNT(*) FROM review_likes WHERE review_id = ?');
        $stmt->execute(array((int)$reviewId));
        return (int)$stmt->fetchColumn();
    }

    public function hasLikedReview($username, $reviewId) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0 || (int)$reviewId < 1) { return false; }
        $stmt = $this->pdo->prepare('SELECT 1 FROM review_likes WHERE user_id = ? AND review_id = ?');
        $stmt->execute(array($userId, (int)$reviewId));
        return (bool)$stmt->fetchColumn();
    }

    public function addReviewComment($username, $reviewId, $content) {
        require_once __DIR__ . '/../services/ModerationService.php';
        $userId = $this->resolveUserId($username);
        $content = trim($content);
        if (!$this->pdo || $userId <= 0 || (int)$reviewId < 1 || $content === '') { return false; }

        $mod = ModerationService::moderate($content);

        if ($mod['status'] === ModerationService::STATUS_REJECTED) {
            $this->setModerationFlash('error', 'Comment rejected by community moderation: ' . $mod['reason']);
            return false;
        }

        $status = $mod['status']; // 'Approved' or 'Pending'
        $stmt = $this->pdo->prepare('INSERT INTO review_comments (review_id, user_id, content, status, moderation_reason) VALUES (?, ?, ?, ?, ?)');
        $ok = $stmt->execute(array((int)$reviewId, $userId, substr($content, 0, 1000), $status, $mod['reason']));

        if ($ok) {
            if ($status === ModerationService::STATUS_PENDING) {
                $this->setModerationFlash('info', 'Your comment has been submitted and is pending moderation before being publicly visible.');
            } else {
                $this->setModerationFlash('success', 'Your comment has been published successfully.');
            }
        }
        return $ok;
    }

    public function getReviewComments($reviewId, $currentUsername = null, $isAdmin = false) {
        if (!$this->pdo || (int)$reviewId <= 0) { return array(); }
        $currentUserId = $currentUsername ? $this->resolveUserId($currentUsername) : 0;
        if ($isAdmin) {
            $stmt = $this->pdo->prepare('
                SELECT c.comment_id, c.review_id, c.user_id, c.content, c.status, c.moderation_reason, c.created_at, u.username
                FROM review_comments c
                JOIN users u ON c.user_id = u.user_id
                WHERE c.review_id = ?
                ORDER BY c.created_at ASC
            ');
            $stmt->execute(array((int)$reviewId));
        } else {
            $stmt = $this->pdo->prepare('
                SELECT c.comment_id, c.review_id, c.user_id, c.content, c.status, c.moderation_reason, c.created_at, u.username
                FROM review_comments c
                JOIN users u ON c.user_id = u.user_id
                WHERE c.review_id = ? AND (c.status = "Approved" OR (c.status = "Pending" AND c.user_id = ?))
                ORDER BY c.created_at ASC
            ');
            $stmt->execute(array((int)$reviewId, $currentUserId));
        }
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getPendingComments() {
        if (!$this->pdo) { return array(); }
        $stmt = $this->pdo->query('
            SELECT c.comment_id, c.review_id, c.user_id, c.content, c.status, c.moderation_reason, c.created_at,
                   u.username, r.title AS review_title, r.movie_id, m.title AS movie_title
            FROM review_comments c
            JOIN users u ON c.user_id = u.user_id
            JOIN submitted_reviews r ON c.review_id = r.review_id
            JOIN movies m ON r.movie_id = m.movie_id
            WHERE c.status = "Pending"
            ORDER BY c.created_at DESC
        ');
        return $stmt ? $stmt->fetchAll(PDO::FETCH_ASSOC) : array();
    }

    public function approveReviewComment($commentId) {
        if (!$this->pdo || (int)$commentId <= 0) { return false; }
        $stmt = $this->pdo->prepare('UPDATE review_comments SET status = "Approved" WHERE comment_id = ?');
        $ok = $stmt->execute(array((int)$commentId));
        if ($ok) {
            $this->setModerationFlash('success', 'Comment has been approved and published live.');
        }
        return $ok;
    }

    public function rejectReviewComment($commentId) {
        if (!$this->pdo || (int)$commentId <= 0) { return false; }
        $stmt = $this->pdo->prepare('UPDATE review_comments SET status = "Rejected" WHERE comment_id = ?');
        $ok = $stmt->execute(array((int)$commentId));
        if ($ok) {
            $this->setModerationFlash('success', 'Comment has been marked as rejected.');
        }
        return $ok;
    }

    public function deleteReviewComment($commentId) {
        if (!$this->pdo || (int)$commentId <= 0) { return false; }
        $stmt = $this->pdo->prepare('DELETE FROM review_comments WHERE comment_id = ?');
        $ok = $stmt->execute(array((int)$commentId));
        if ($ok) {
            $this->setModerationFlash('success', 'Comment has been permanently deleted.');
        }
        return $ok;
    }

    public function toggleWatchlist($username, $gameId) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0 || (int)$gameId <= 0) { return false; }
        $check = $this->pdo->prepare('SELECT 1 FROM movie_watchlist WHERE user_id = ? AND movie_id = ?');
        $check->execute(array($userId, (int)$gameId));
        if ($check->fetchColumn()) {
            $this->pdo->prepare('DELETE FROM movie_watchlist WHERE user_id = ? AND movie_id = ?')->execute(array($userId, (int)$gameId));
            return false;
        }
        $this->pdo->prepare('INSERT INTO movie_watchlist (user_id, movie_id) VALUES (?, ?)')->execute(array($userId, (int)$gameId));
        return true;
    }

    public function getUserWatchlist($username) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0) { return array(); }
        $stmt = $this->pdo->prepare('SELECT movie_id FROM movie_watchlist WHERE user_id = ? ORDER BY created_at DESC');
        $stmt->execute(array($userId));
        $ids = array_flip(array_map('intval', $stmt->fetchAll(PDO::FETCH_COLUMN)));
        return array_values(array_filter($this->getGames(), function ($game) use ($ids) { return isset($ids[(int)$game['game_id']]); }));
    }

    public function isInWatchlist($username, $gameId) {
        $userId = $this->resolveUserId($username);
        if (!$this->pdo || $userId <= 0 || (int)$gameId <= 0) { return false; }
        $stmt = $this->pdo->prepare('SELECT 1 FROM movie_watchlist WHERE user_id = ? AND movie_id = ?');
        $stmt->execute(array($userId, (int)$gameId));
        return (bool)$stmt->fetchColumn();
    }

    public function getAllGenres() {
        if (!$this->pdo) { return array(); }
        return $this->pdo->query("SELECT genre_id, genre_name FROM genres ORDER BY genre_name ASC")->fetchAll();
    }

    public function getProfileDashboard($username) {
        $empty = array('biography' => '', 'favorite_genres' => '', 'favorite_genres_list' => array(), 'joined_at' => '', 'reviews' => array(), 'favorites' => array(), 'watchlist' => array(), 'liked_reviews' => array(), 'comments' => array(), 'stats' => array('reviews' => 0, 'comments' => 0, 'likes_given' => 0, 'average_rating' => 0));
        if (!$this->pdo || $username === '') { return $empty; }

        $userId = $this->resolveUserId($username);
        if ($userId <= 0) { return $empty; }

        $userStmt = $this->pdo->prepare('SELECT user_id, username, email, created_at AS joined_at FROM users WHERE user_id = ? LIMIT 1');
        $userStmt->execute(array($userId));
        $userData = $userStmt->fetch() ?: array();

        $profileStmt = $this->pdo->prepare('SELECT biography, updated_at FROM user_profiles WHERE user_id = ? LIMIT 1');
        $profileStmt->execute(array($userId));
        $profileData = $profileStmt->fetch() ?: array('biography' => '');

        // 3NF: Fetch favorite genres from user_favorite_genres junction table
        $genreStmt = $this->pdo->prepare('
            SELECT g.genre_id, g.genre_name
            FROM user_favorite_genres ufg
            JOIN genres g ON g.genre_id = ufg.genre_id
            WHERE ufg.user_id = ?
            ORDER BY g.genre_name ASC
        ');
        $genreStmt->execute(array($userId));
        $favGenresRows = $genreStmt->fetchAll();
        $favGenreNames = array_column($favGenresRows, 'genre_name');
        $favGenreIds = array_column($favGenresRows, 'genre_id');

        $reviews = $this->getUserSubmittedReviews($username);

        $commentStmt = $this->pdo->prepare('
            SELECT c.*, r.movie_id, r.title AS review_title
            FROM review_comments c
            JOIN submitted_reviews r ON r.review_id = c.review_id
            WHERE c.user_id = ?
            ORDER BY c.created_at DESC
        ');
        $commentStmt->execute(array($userId));
        $comments = $commentStmt->fetchAll();

        $likedStmt = $this->pdo->prepare('
            SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.created_at
            FROM review_likes l
            JOIN submitted_reviews r ON r.review_id = l.review_id
            JOIN users u ON u.user_id = r.user_id
            WHERE l.user_id = ?
            ORDER BY l.created_at DESC
        ');
        $likedStmt->execute(array($userId));
        $likedReviews = $likedStmt->fetchAll();

        $likesGiven = $this->pdo->prepare('SELECT COUNT(*) FROM review_likes WHERE user_id = ?');
        $likesGiven->execute(array($userId));

        $avg = 0;
        if ($reviews) {
            $avg = round(array_sum(array_column($reviews, 'rating')) / count($reviews), 1);
        }

        return array_merge($empty, $userData, $profileData, array(
            'favorite_genres' => implode(', ', $favGenreNames),
            'favorite_genres_list' => $favGenreNames,
            'favorite_genre_ids' => $favGenreIds,
            'reviews' => $reviews,
            'favorites' => $this->getUserFavorites($username),
            'watchlist' => $this->getUserWatchlist($username),
            'liked_reviews' => $likedReviews,
            'comments' => $comments,
            'stats' => array(
                'reviews' => count($reviews),
                'comments' => count($comments),
                'likes_given' => (int)$likesGiven->fetchColumn(),
                'average_rating' => $avg,
            ),
        ));
    }

    public function updateProfile($username, $biography, $genres) {
        if (!$this->pdo || $username === '') { return false; }
        $userId = $this->resolveUserId($username);
        if ($userId <= 0) { return false; }

        $stmt = $this->pdo->prepare('INSERT INTO user_profiles (user_id, biography) VALUES (?, ?) ON DUPLICATE KEY UPDATE biography = VALUES(biography)');
        $stmt->execute(array($userId, substr(trim($biography), 0, 500)));

        // 3NF: Manage user favorite genres exclusively through user_favorite_genres table
        $this->pdo->prepare('DELETE FROM user_favorite_genres WHERE user_id = ?')->execute(array($userId));
        $genreIds = array();
        if (is_array($genres)) {
            $genreIds = array_filter(array_map('intval', $genres));
        } else {
            $genreTokens = array_filter(array_map('trim', explode(',', (string)$genres)));
            $findGenre = $this->pdo->prepare('SELECT genre_id FROM genres WHERE genre_name = ? OR genre_id = ? LIMIT 1');
            foreach ($genreTokens as $token) {
                $findGenre->execute(array($token, is_numeric($token) ? (int)$token : 0));
                $gid = $findGenre->fetchColumn();
                if ($gid) { $genreIds[] = (int)$gid; }
            }
        }
        $genreIds = array_unique($genreIds);
        if (!empty($genreIds)) {
            $insGenre = $this->pdo->prepare('INSERT IGNORE INTO user_favorite_genres (user_id, genre_id) VALUES (?, ?)');
            foreach ($genreIds as $gid) {
                $insGenre->execute(array($userId, (int)$gid));
            }
        }
        return true;
    }

    public function getFeaturedGames($limit = 6) {
        $games = $this->getGames();
        usort($games, function ($a, $b) { return $b['rating'] <=> $a['rating']; });
        return array_slice($games, 0, max(1, (int) $limit));
    }

    public function getLatestAcceptedReviews($limit = 3) {
        $limit = max(1, min(20, (int) $limit));
        $gamesById = array();
        foreach ($this->getGames() as $g) {
            $gamesById[(int) $g['game_id']] = $g;
        }
        $latest = array();
        if ($this->pdo) {
            $stmt = $this->pdo->query("
                SELECT r.review_id, r.movie_id, r.user_id, u.username, r.title, r.content, r.rating, r.spoiler, r.created_at
                FROM submitted_reviews r
                JOIN users u ON u.user_id = r.user_id
                WHERE r.status = 'Accepted'
                ORDER BY r.created_at DESC, r.review_id DESC
                LIMIT " . $limit
            );
            if ($stmt) {
                foreach ($stmt->fetchAll() as $row) {
                    $mid = (int) $row['movie_id'];
                    $movie = isset($gamesById[$mid]) ? $gamesById[$mid] : null;
                    $latest[] = array(
                        'review_id' => (int) $row['review_id'],
                        'movie_id' => $mid,
                        'movie_title' => $movie ? $movie['title'] : ('Movie #' . $mid),
                        'movie_image' => $movie ? $movie['image_path'] : 'uploads/default_poster.jpg',
                        'username' => $row['username'],
                        'title' => $row['title'],
                        'content' => $row['content'],
                        'rating' => (int) $row['rating'],
                        'spoiler' => !empty($row['spoiler']),
                        'date' => date('M j, Y', strtotime($row['created_at'])),
                    );
                }
            }
        }
        return $latest;
    }

    public function getTrailerId($title) {
        $map = array(
            'train to busan' => '4qm59Rcq1Fw',
            'demon slayer: infinity castle' => 'seX6WMONCkU',
            'demon slayer' => 'seX6WMONCkU',
            "the king's warden" => 'PraL-te3Nfg',
            'parasite' => 'isOGD_7hNIY',
            'omniscient reader: the prophecy' => 'zBHfqWBVcbY',
            'no other choice' => 'Py4yGj8CisE',
            'lost in starlight' => 'VvMbyw_vIcA',
            'inception' => 'YoHD9XEInc0',
            'interstellar' => 'zSWdZVtXT7E',
            'the dark knight' => 'EXeTwQWrcwY',
            'squid game' => 'd4JcmasHfhc',
            'all of us are dead' => 'ZapeYdSieYA',
            'the last of us' => 'uLtkt8BonwM',
            'the matrix' => 'vKQi3bBA1y8',
            'the godfather' => 'UaVTIH8mujA',
            'pulp fiction' => 's7EdQ4FqbhY',
        );
        $key = strtolower(trim((string) $title));
        return isset($map[$key]) ? $map[$key] : '';
    }

    public function getTrailerStartTime($title) {
        $map = array(
            'train to busan' => 40,
            'demon slayer: infinity castle' => 71,
            'demon slayer' => 71,
            'parasite' => 48,
            'omniscient reader: the prophecy' => 32,
            'no other choice' => 28,
            'lost in starlight' => 26,
            'inception' => 58,
            'interstellar' => 72,
            "the king's warden" => 35,
            'the dark knight' => 45,
            'the matrix' => 30,
            'squid game' => 30,
            'all of us are dead' => 30,
            'the last of us' => 40,
            'the godfather' => 20,
            'pulp fiction' => 25,
        );
        $key = strtolower(trim((string) $title));
        return isset($map[$key]) ? (int) $map[$key] : 0;
    }

    public function getTrailerSpeed($title) {
        $key = strtolower(trim((string) $title));
        if (strpos($key, 'demon slayer') !== false) {
            return 2;
        }
        return 1;
    }

    public function getHomeHeroMovies($limit = 8) {
        $limit = max(1, (int) $limit);
        $preferredOrder = array(
            'Demon Slayer: Infinity Castle',
            'Train to Busan',
            'Parasite',
            'Omniscient Reader: The Prophecy',
            'No Other Choice',
            'Lost in Starlight',
            'Inception',
            'Interstellar',
            "The King's Warden",
            'The Dark Knight',
            'Squid Game',
            'All of Us Are Dead',
            'The Last of Us',
            'The Matrix',
            'The Godfather',
            'Pulp Fiction',
        );
        $games = $this->getGames();
        $byKey = array();
        foreach ($games as $game) {
            $byKey[strtolower(trim((string) ($game['title'] ?? '')))] = $game;
        }
        $selected = array();
        $usedIds = array();
        foreach ($preferredOrder as $title) {
            $k = strtolower($title);
            if (!isset($byKey[$k])) {
                continue;
            }
            $item = $byKey[$k];
            $item['trailer_id'] = $this->getTrailerId($item['title']);
            $item['trailer_start'] = $this->getTrailerStartTime($item['title']);
            $item['trailer_speed'] = $this->getTrailerSpeed($item['title']);
            $selected[] = $item;
            $usedIds[(int) $item['game_id']] = true;
            if (count($selected) >= $limit) {
                return $selected;
            }
        }
        foreach ($games as $game) {
            $gid = (int) ($game['game_id'] ?? 0);
            if ($gid <= 0 || isset($usedIds[$gid])) {
                continue;
            }
            $game['trailer_id'] = $this->getTrailerId($game['title'] ?? '');
            $game['trailer_start'] = $this->getTrailerStartTime($game['title'] ?? '');
            $game['trailer_speed'] = $this->getTrailerSpeed($game['title'] ?? '');
            $selected[] = $game;
            $usedIds[$gid] = true;
            if (count($selected) >= $limit) {
                break;
            }
        }
        return $selected;
    }

    public function discover() {
        $games = $this->getGames();
        $ranked = $games;
        usort($ranked, function ($a, $b) {
            $cmp = ($b['rating'] <=> $a['rating']);
            if ($cmp !== 0) { return $cmp; }
            return ($b['review_count'] <=> $a['review_count']);
        });

        $top10Movies = array_slice(array_values(array_filter($ranked, function ($g) {
            return ($g['media_type'] ?? 'movie') === 'movie';
        })), 0, 10);

        $top10Tv = array_slice(array_values(array_filter($ranked, function ($g) {
            return ($g['media_type'] ?? 'movie') === 'tv';
        })), 0, 10);

        $popular = $top10Movies;

        usort($games, function ($a, $b) { return strtotime($b['release_date']) - strtotime($a['release_date']); });
        $recentlyAdded = array_slice($games, 0, 6);
        usort($games, function ($a, $b) { return $b['review_count'] <=> $a['review_count']; });
        $mostReviewed = array_slice($games, 0, 6);

        $genreCounts = array();
        $genreSampleImages = array();
        foreach ($this->getGames() as $g) {
            foreach ($g['genres'] as $gn) {
                $gn = trim($gn);
                if ($gn === '') continue;
                $genreCounts[$gn] = ($genreCounts[$gn] ?? 0) + 1;
                if (empty($genreSampleImages[$gn]) && !empty($g['image_path'])) {
                    $genreSampleImages[$gn] = $g['image_path'];
                }
            }
        }
        ksort($genreCounts);

        return array(
            'popular' => $popular,
            'top10_movies' => $top10Movies,
            'top10_tv' => $top10Tv,
            'recently_added' => $recentlyAdded,
            'most_reviewed' => $mostReviewed,
            'genres' => array_keys($genreCounts),
            'genre_counts' => $genreCounts,
            'genre_samples' => $genreSampleImages,
            'all_games' => $games,
        );
    }

    public function getActorProfiles() {
        return array(
            'aoi yuki' => array(
                'native_name' => '悠木碧',
                'gender' => 'Female',
                'birthday' => 'March 27, 1992',
                'nationality' => 'Japan',
                'image' => 'uploads/cast_aoi_yuki.png',
                'bio' => 'Acclaimed Japanese voice actress and singer affiliated with Aoni Production. Celebrated for voicing iconic characters with extraordinary emotional range across anime and gaming.',
            ),
            'kaji yuki' => array(
                'native_name' => '梶裕貴',
                'gender' => 'Male',
                'birthday' => 'September 3, 1985',
                'nationality' => 'Japan',
                'image' => 'uploads/cast_kaji_yuki.png',
                'bio' => 'Prominent Japanese voice actor and narrator affiliated with VIMS. Best known as Eren Yeager in Attack on Titan, winning consecutive Best Lead Actor honors at the Seiyu Awards.',
            ),
            'kenjiro tsuda' => array(
                'native_name' => '津田健次郎',
                'gender' => 'Male',
                'birthday' => 'June 11, 1971',
                'nationality' => 'Japan',
                'image' => 'uploads/cast_kenjiro_tsuda.png',
                'bio' => 'Veteran Japanese voice actor, stage actor, and film director renowned for his deep, magnetic baritone voice across high-profile anime, video games, and live-action dramas.',
            ),
            'gong yoo' => array(
                'native_name' => '공유 (Gong Ji-cheol)',
                'gender' => 'Male',
                'birthday' => 'July 10, 1979',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_Gong_Yoo_commons.jpg',
                'bio' => 'One of South Korea\'s most internationally celebrated leading actors, known for commanding performances in Train to Busan, Goblin, and Squid Game.',
            ),
            'ma dong-seok' => array(
                'native_name' => '마동석 (Don Lee)',
                'gender' => 'Male',
                'birthday' => 'March 1, 1971',
                'nationality' => 'South Korea / United States',
                'image' => 'uploads/cast_Ma_Dong_seok_commons.jpg',
                'bio' => 'Beloved Korean-American action powerhouse and producer, universally recognized for his breakout role in Train to Busan and The Roundup franchise.',
            ),
            'lee byung-hun' => array(
                'native_name' => '이병헌 (Lee Byung-hun)',
                'gender' => 'Male',
                'birthday' => 'July 12, 1970',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_lee_byung_hun.jpg',
                'bio' => 'Critically acclaimed international superstar whose filmography includes Squid Game, Inside Men, I Saw the Devil, Mr. Sunshine, and Hollywood titles.',
            ),
            'choi woo-shik' => array(
                'native_name' => '최우식 (Choi Woo-shik)',
                'gender' => 'Male',
                'birthday' => 'March 26, 1990',
                'nationality' => 'South Korea / Canada',
                'image' => 'uploads/cast_Choi_Woo_shik_commons.png',
                'bio' => 'Versatile Korean-Canadian actor who gained worldwide acclaim as Kim Ki-woo in Bong Joon-ho\'s Academy Award-winning Parasite and Train to Busan.',
            ),
            'zo in-sung' => array(
                'native_name' => '조인성 (Zo In-sung)',
                'gender' => 'Male',
                'birthday' => 'July 28, 1981',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_zo_in_sung.jpg',
                'bio' => 'Top South Korean leading actor renowned for compelling charismatic performances in Moving, Smugglers, The King, and It\'s Okay That\'s Love.',
            ),
            'son ye-jin' => array(
                'native_name' => '손예진 (Son Ye-jin)',
                'gender' => 'Female',
                'birthday' => 'January 11, 1982',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_son_ye_jin.png',
                'bio' => 'Beloved "Nation\'s First Love" and Hallyu icon who gained massive international praise for Crash Landing on You, The Classic, and Something in the Rain.',
            ),
            'song hye-kyo' => array(
                'native_name' => '송혜교 (Song Hye-kyo)',
                'gender' => 'Female',
                'birthday' => 'November 22, 1981',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_song_hye_kyo.jpg',
                'bio' => 'Internationally acclaimed South Korean superstar, winner of the Baeksang Arts Award for Best Actress for her tour-de-force in The Glory.',
            ),
            'han so-hee' => array(
                'native_name' => '한소희 (Han So-hee)',
                'gender' => 'Female',
                'birthday' => 'November 18, 1994',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_han_so_hee.jpg',
                'bio' => 'Rising global star known for intense, magnetic roles in Project Y, My Name, Gyeongseong Creature, and The World of the Married.',
            ),
            'kim tae-ri' => array(
                'native_name' => '김태리 (Kim Tae-ri)',
                'gender' => 'Female',
                'birthday' => 'April 24, 1990',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_kim_tae_ri.jpg',
                'bio' => 'One of the most acclaimed actresses of her generation, starring in The Handmaiden, Twenty-Five Twenty-One, Mr. Sunshine, and Lost in Starlight.',
            ),
            'hoyeon jung' => array(
                'native_name' => '정호연 (Jung Ho-yeon)',
                'gender' => 'Female',
                'birthday' => 'June 23, 1994',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_hoyeon_jung.jpg',
                'bio' => 'Screen Actors Guild Award winner and top international fashion icon who shot to worldwide superstardom in Squid Game.',
            ),
            'park ji-hoon' => array(
                'native_name' => '박지훈 (Park Ji-hoon)',
                'gender' => 'Male',
                'birthday' => 'May 29, 1999',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_park_ji_hoon.jpg',
                'bio' => 'Powerhouse young actor whose raw emotional performance in Weak Hero Class 1 and The King\'s Warden earned critical acclaim and multiple awards.',
            ),
            'park hae-soo' => array(
                'native_name' => '박해수 (Park Hae-soo)',
                'gender' => 'Male',
                'birthday' => 'November 21, 1981',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_park_hae_soo.jpg',
                'bio' => 'Emmy-nominated actor celebrated for riveting performances in Squid Game, Prison Playbook, Narco-Saints, and The Great Flood.',
            ),
            'lee min-ho' => array(
                'native_name' => '이민호 (Lee Min-ho)',
                'gender' => 'Male',
                'birthday' => 'June 22, 1987',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_lee_min_ho.png',
                'bio' => 'Global Hallyu megastar whose international reach spans Boys Over Flowers, The Heirs, Pachinko, and Omniscient Reader: The Prophecy.',
            ),
            'yoo hae-jin' => array(
                'native_name' => '유해진 (Yoo Hae-jin)',
                'gender' => 'Male',
                'birthday' => 'January 4, 1970',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_yoo_hae_jin.png',
                'bio' => 'Beloved veteran character actor and box office magnet known for Exhuma, Confidential Assignment, The King and the Clown, and Yadang: The Snitch.',
            ),
            'yeom hye-ran' => array(
                'native_name' => '염혜란 (Yeom Hye-ran)',
                'gender' => 'Female',
                'birthday' => 'October 30, 1976',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_yeom_hye_ran.jpg',
                'bio' => 'Revered character actress and Baeksang winner recognized for breathtaking dramatic intensity in The Glory, Mask Girl, and The Uncanny Counter.',
            ),
            'jeon jong-seo' => array(
                'native_name' => '전종서 (Jeon Jong-seo)',
                'gender' => 'Female',
                'birthday' => 'July 5, 1994',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_jeon_jong_seo.png',
                'bio' => 'Fierce Baeksang Best Actress winner who captured global attention in Lee Chang-dong\'s Burning, The Call, and Ballerina.',
            ),
            'kim hye-yoon' => array(
                'native_name' => '김혜윤 (Kim Hye-yoon)',
                'gender' => 'Female',
                'birthday' => 'November 10, 1996',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_kim_hye_yoon.jpg',
                'bio' => 'Acclaimed actress who captured hearts worldwide in Lovely Runner, SKY Castle, Extraordinary You, and The Girl on a Bulldozer.',
            ),
            'ahn hyo-seop' => array(
                'native_name' => '안효섭 (Ahn Hyo-seop)',
                'gender' => 'Male',
                'birthday' => 'April 17, 1995',
                'nationality' => 'South Korea / Canada',
                'image' => 'uploads/cast_ahn_hyo_seop.jpg',
                'bio' => 'Popular international star known for Business Proposal, Dr. Romantic 2 & 3, and headlining Omniscient Reader: The Prophecy as Kim Dok-ja.',
            ),
            'chae soo-bin' => array(
                'native_name' => '채수빈 (Chae Soo-bin)',
                'gender' => 'Female',
                'birthday' => 'July 10, 1994',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_chae_soo_bin.png',
                'bio' => 'Versatile leading actress known for I\'m Not a Robot, Rookie Cops, and Yoo Sang-ah in Omniscient Reader: The Prophecy.',
            ),
            'nana' => array(
                'native_name' => '임진아 (Im Jin-ah)',
                'gender' => 'Female',
                'birthday' => 'September 14, 1991',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_nana.png',
                'bio' => 'Critically lauded actress recognized for transformative roles in Mask Girl, The Good Wife, Glitch, and Omniscient Reader: The Prophecy.',
            ),
            'shin se-kyung' => array(
                'native_name' => '신세경 (Shin Se-kyung)',
                'gender' => 'Female',
                'birthday' => 'July 29, 1990',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_shin_se_kyung.png',
                'bio' => 'Accomplished South Korean actress known for Captivating the King, Rookie Historian Goo Hae-ryung, and Secret: Untold Melody.',
            ),
            'shin ye-eun' => array(
                'native_name' => '신예은 (Shin Ye-eun)',
                'gender' => 'Female',
                'birthday' => 'January 18, 1998',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_shin_ye_eun.png',
                'bio' => 'Breakout talent recognized with the Blue Dragon Series Award for her unforgettable villainous role in The Glory and Revenge of Others.',
            ),
            'moon sang-min' => array(
                'native_name' => '문상민 (Moon Sang-min)',
                'gender' => 'Male',
                'birthday' => 'April 14, 2000',
                'nationality' => 'South Korea',
                'image' => 'uploads/cast_moon_sang_min.png',
                'bio' => 'Baeksang Arts Award Best New Actor winner praised for Under the Queen\'s Umbrella, Wedding Impossible, and Pavane.',
            ),
            'christian bale' => array(
                'native_name' => 'Christian Charles Philip Bale',
                'gender' => 'Male',
                'birthday' => 'January 30, 1974',
                'nationality' => 'United Kingdom',
                'image' => '',
                'bio' => 'Academy Award-winning master of transformative screen presence, renowned for Christopher Nolan\'s The Dark Knight Trilogy, American Psycho, and The Prestige.',
            ),
            'leonardo dicaprio' => array(
                'native_name' => 'Leonardo Wilhelm DiCaprio',
                'gender' => 'Male',
                'birthday' => 'November 11, 1974',
                'nationality' => 'United States',
                'image' => '',
                'bio' => 'Academy Award winner and global icon whose films include Inception, Titanic, The Revenant, The Wolf of Wall Street, and Once Upon a Time in Hollywood.',
            ),
        );
    }

    public function getActorsList($search = '', $sort = 'movies_count') {
        $games = $this->getGames();
        $profiles = $this->getActorProfiles();
        $actorMap = array();

        foreach ($games as $game) {
            if (empty($game['cast']) || !is_array($game['cast'])) continue;
            foreach ($game['cast'] as $cast) {
                $name = trim($cast['name'] ?? '');
                if ($name === '') continue;
                $key = strtolower($name);

                if (!isset($actorMap[$key])) {
                    $profile = $profiles[$key] ?? array();
                    $img = !empty($cast['img']) ? $cast['img'] : ($profile['image'] ?? '');
                    
                    if (empty($img)) {
                        $sanitizedName = str_replace(' ', '_', strtolower($name));
                        $testPaths = array(
                            "uploads/cast_{$sanitizedName}.png",
                            "uploads/cast_{$sanitizedName}.jpg",
                            "uploads/cast_{$sanitizedName}_commons.jpg",
                            "uploads/cast_{$sanitizedName}_commons.png",
                        );
                        foreach ($testPaths as $tp) {
                            if (file_exists($tp)) { $img = $tp; break; }
                        }
                    }

                    $actorMap[$key] = array(
                        'name' => $name,
                        'slug' => urlencode($name),
                        'image' => $img,
                        'profile' => $profile,
                        'native_name' => $profile['native_name'] ?? '',
                        'gender' => $profile['gender'] ?? '',
                        'birthday' => $profile['birthday'] ?? '',
                        'nationality' => $profile['nationality'] ?? '',
                        'bio' => $profile['bio'] ?? '',
                        'movies' => array(),
                        'movies_count' => 0,
                    );
                } else if (empty($actorMap[$key]['image']) && !empty($cast['img'])) {
                    $actorMap[$key]['image'] = $cast['img'];
                }

                $movieEntry = array(
                    'game_id' => $game['game_id'],
                    'title' => $game['title'],
                    'slug' => $game['slug'] ?? '',
                    'image_path' => $game['image_path'] ?? '',
                    'rating' => $game['rating'] ?? 0,
                    'review_count' => $game['review_count'] ?? 0,
                    'release_date' => $game['release_date'] ?? '',
                    'media_type' => $game['media_type'] ?? 'movie',
                    'platforms' => $game['platforms'] ?? array(),
                    'role' => $cast['role'] ?? '',
                );

                $alreadyAdded = false;
                foreach ($actorMap[$key]['movies'] as $m) {
                    if ($m['game_id'] == $game['game_id']) { $alreadyAdded = true; break; }
                }
                if (!$alreadyAdded) {
                    $actorMap[$key]['movies'][] = $movieEntry;
                    $actorMap[$key]['movies_count']++;
                }
            }
        }

        // Only keep actors who currently have at least 1 valid movie in the database catalog
        $actors = array_filter(array_values($actorMap), function($a) {
            return !empty($a['movies_count']) && $a['movies_count'] > 0;
        });
        $actors = array_values($actors);

        if ($search !== '') {
            $searchLower = strtolower($search);
            $actors = array_filter($actors, function($a) use ($searchLower) {
                return (strpos(strtolower($a['name']), $searchLower) !== false)
                    || (!empty($a['native_name']) && mb_stripos($a['native_name'], $searchLower) !== false)
                    || (!empty($a['nationality']) && strpos(strtolower($a['nationality']), $searchLower) !== false);
            });
            $actors = array_values($actors);
        }

        usort($actors, function($a, $b) use ($sort) {
            if ($sort === 'name') {
                return strcasecmp($a['name'], $b['name']);
            }

            $hasImgA = (!empty($a['image']) && file_exists($a['image'])) ? 1 : 0;
            $hasImgB = (!empty($b['image']) && file_exists($b['image'])) ? 1 : 0;
            if ($hasImgA !== $hasImgB) {
                return $hasImgB - $hasImgA;
            }

            if ($b['movies_count'] !== $a['movies_count']) {
                return $b['movies_count'] - $a['movies_count'];
            }
            return strcasecmp($a['name'], $b['name']);
        });

        return array(
            'actors' => $actors,
            'total' => count($actors),
        );
    }

    public function getActorDetail($name) {
        $name = trim($name);
        if ($name === '') return null;
        $nameLower = strtolower($name);

        $actorsData = $this->getActorsList();
        $found = null;
        foreach ($actorsData['actors'] as $actor) {
            if (strtolower($actor['name']) === $nameLower) {
                $found = $actor;
                break;
            }
        }

        if (!$found) {
            foreach ($actorsData['actors'] as $actor) {
                if (strpos(strtolower($actor['name']), $nameLower) !== false || (!empty($actor['native_name']) && mb_stripos($actor['native_name'], $nameLower) !== false)) {
                    $found = $actor;
                    break;
                }
            }
        }

        if (!$found) return null;

        $totalRating = 0;
        $totalReviews = 0;
        foreach ($found['movies'] as $m) {
            $totalRating += (float)$m['rating'];
            $totalReviews += (int)$m['review_count'];
        }
        $avgRating = count($found['movies']) > 0 ? round($totalRating / count($found['movies']), 1) : 0;
        $found['avg_rating'] = $avgRating;
        $found['total_reviews'] = $totalReviews;

        return $found;
    }
}
?>
