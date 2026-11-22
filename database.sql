-- =============================================================================
-- Database Schema for MovieReview Platform (Strict Third Normal Form - 3NF)
-- DBMS: MariaDB / MySQL (InnoDB Engine)
-- Character Set: utf8mb4 | Collation: utf8mb4_unicode_ci
-- =============================================================================

CREATE DATABASE IF NOT EXISTS movie_reviews_db CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
USE movie_reviews_db;

-- -----------------------------------------------------------------------------
-- 1. GENRES Table (Lookup Entity)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS genres (
    genre_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    genre_name VARCHAR(50) NOT NULL UNIQUE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 2. MOVIES Table (Core Catalog Entity)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movies (
    movie_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    title VARCHAR(255) NOT NULL,
    description TEXT,
    critic_rating DECIMAL(3,1) CHECK (critic_rating >= 0.0 AND critic_rating <= 10.0), -- Initial / Critic editorial rating (0.0 - 10.0 scale)
    trailer_url VARCHAR(255) DEFAULT NULL, -- External trailer URL / video ID for detail trailer modal
    image_path VARCHAR(255),
    media_type ENUM('movie','series') NOT NULL DEFAULT 'movie',
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 3. MOVIE_GENRES Table (M:N Associative Bridge between Movies and Genres)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movie_genres (
    movie_id INT UNSIGNED NOT NULL,
    genre_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (movie_id, genre_id),
    CONSTRAINT fk_mg_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_mg_genre FOREIGN KEY (genre_id) REFERENCES genres(genre_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 5. USERS Table (Authentication & RBAC Entity)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS users (
    user_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    username VARCHAR(50) NOT NULL UNIQUE,
    password_hash VARCHAR(255) NOT NULL,
    role ENUM('member','admin') NOT NULL DEFAULT 'member',
    email VARCHAR(255) NOT NULL UNIQUE,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 6. CONTACT_MESSAGES Table (Inbound Enquiries)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS contact_messages (
    message_id INT AUTO_INCREMENT PRIMARY KEY,
    name VARCHAR(120) NOT NULL,
    email VARCHAR(255) NOT NULL,
    message TEXT NOT NULL,
    is_read TINYINT(1) NOT NULL DEFAULT 0,
    reply_message TEXT DEFAULT NULL,
    replied_at TIMESTAMP NULL DEFAULT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 7. SUBMITTED_REVIEWS Table (Transactional Community Reviews)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS submitted_reviews (
    review_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    movie_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    title VARCHAR(120) NOT NULL,
    content TEXT NOT NULL,
    rating TINYINT UNSIGNED NOT NULL CHECK (rating >= 1 AND rating <= 5),
    status ENUM('pending','accepted','rejected') NOT NULL DEFAULT 'pending',
    moderation_reason VARCHAR(255) NULL,
    spoiler TINYINT(1) NOT NULL DEFAULT 0,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    UNIQUE KEY uq_user_movie_review (user_id, movie_id),
    INDEX idx_reviews_status (status),
    INDEX idx_reviews_user (user_id),
    CONSTRAINT fk_reviews_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_reviews_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 8. MOVIE_FAVORITES Table (M:N Bookmarks)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movie_favorites (
    user_id INT UNSIGNED NOT NULL,
    movie_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY(user_id, movie_id),
    CONSTRAINT fk_favs_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_favs_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 9. USER_PROFILES Table (1:1 Extension of USERS)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_profiles (
    user_id INT UNSIGNED PRIMARY KEY,
    biography VARCHAR(500) NOT NULL DEFAULT '',
    updated_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    CONSTRAINT fk_profiles_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 10. USER_FAVORITE_GENRES Table (1NF/3NF Normalized Bridge for User Genre Preferences)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS user_favorite_genres (
    user_id INT UNSIGNED NOT NULL,
    genre_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, genre_id),
    CONSTRAINT fk_ufg_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_ufg_genre FOREIGN KEY (genre_id) REFERENCES genres(genre_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 11. REVIEW_LIKES Table (M:N Helpful Upvotes)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS review_likes (
    user_id INT UNSIGNED NOT NULL,
    review_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, review_id),
    CONSTRAINT fk_likes_review FOREIGN KEY (review_id) REFERENCES submitted_reviews(review_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_likes_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 12. MOVIE_WATCHLIST Table (M:N Watchlist Queue)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS movie_watchlist (
    user_id INT UNSIGNED NOT NULL,
    movie_id INT UNSIGNED NOT NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    PRIMARY KEY (user_id, movie_id),
    CONSTRAINT fk_watch_movie FOREIGN KEY (movie_id) REFERENCES movies(movie_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_watch_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- -----------------------------------------------------------------------------
-- 13. REVIEW_COMMENTS Table (1:N Threaded Discussion Replies)
-- -----------------------------------------------------------------------------
CREATE TABLE IF NOT EXISTS review_comments (
    comment_id INT UNSIGNED AUTO_INCREMENT PRIMARY KEY,
    review_id INT UNSIGNED NOT NULL,
    user_id INT UNSIGNED NOT NULL,
    content TEXT NOT NULL,
    status ENUM('Approved','Pending','Rejected') NOT NULL DEFAULT 'Approved',
    moderation_reason VARCHAR(255) NULL,
    created_at TIMESTAMP NOT NULL DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_comments_status (status),
    INDEX idx_comments_user (user_id),
    CONSTRAINT fk_comments_review FOREIGN KEY (review_id) REFERENCES submitted_reviews(review_id) ON DELETE CASCADE ON UPDATE CASCADE,
    CONSTRAINT fk_comments_user FOREIGN KEY (user_id) REFERENCES users(user_id) ON DELETE CASCADE ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- =============================================================================
-- SAMPLE SEED DATA
-- =============================================================================

-- Seed Genres
INSERT IGNORE INTO genres (genre_name) VALUES
('Action'),
('Comedy'),
('Drama'),
('Sci-Fi'),
('Horror'),
('Crime'),
('Thriller'),
('Romance'),
('Adventure'),
('Animation');

-- Seed Users (Bcrypt hashed passwords)
INSERT IGNORE INTO users (user_id, username, password_hash, role, email) VALUES
(1, 'admin', '$2y$10$4HFyT2BZIKG6Lus5hREKvuCIsZ3.gbkHdO83CvU0.8QNBzzDnpTfK', 'admin', 'admin@moviereview.local'),
(2, 'player', '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK', 'member', 'player@moviereview.local'),
(4, 'adminn', '$2y$10$4HFyT2BZIKG6Lus5hREKvuCIsZ3.gbkHdO83CvU0.8QNBzzDnpTfK', 'admin', 'adminn@moviereview.local'),
(6, 'minji_film', '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK', 'member', 'minji@kcinema.local'),
(7, 'hyun_cinema', '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK', 'member', 'hyun@kcinema.local'),
(8, 'seoul_critic', '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK', 'member', 'seoul@kcinema.local'),
(9, 'jihoon_k', '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK', 'member', 'jihoon@kcinema.local'),
(10, 'haneul_rev', '$2y$10$D4fsITxrb2iKWc6fkMgfm.s4AZ4ZemNQRrCa8ptfzf09e2NDN5TwK', 'member', 'haneul@kcinema.local');

-- Seed Movies
INSERT IGNORE INTO movies (movie_id, title, description, rating, image_path, media_type) VALUES
(1, 'Inception', 'A thief who steals corporate secrets through the use of dream-sharing technology.', 8.8, 'inception.jpg', 'movie'),
(2, 'The Dark Knight', 'When the menace known as the Joker wreaks havoc on Gotham.', 9.0, 'dark_knight.jpg', 'movie'),
(3, 'Interstellar', 'A team of explorers travel through a wormhole in space in an attempt to ensure humanity survival.', 8.6, 'interstellar.jpg', 'movie'),
(4, 'The Godfather', 'The aging patriarch of an organized crime dynasty transfers control of his clandestine empire to his reluctant son.', 9.2, 'godfather.jpg', 'movie'),
(5, 'Parasite', 'Greed and class discrimination threaten the newly formed symbiotic relationship between the wealthy Park family and the destitute Kim clan.', 8.5, 'parasite.jpg', 'movie');

-- Seed Movie-Genre Relationships (movie_genres)
INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES
(1, 4), -- Inception -> Sci-Fi
(2, 1), -- The Dark Knight -> Action
(3, 4), -- Interstellar -> Sci-Fi
(4, 3), -- The Godfather -> Drama
(5, 3); -- Parasite -> Drama
