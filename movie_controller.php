<?php
class MovieController {
    private $pdo;

    public function __construct($pdo) {
        $this->pdo = $pdo;
    }

    private function csrfToken() {
        if (empty($_SESSION['csrf_token'])) {
            $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
        }
        return $_SESSION['csrf_token'];
    }

    private function setFlash($type, $text) {
        $_SESSION['movie_flash'] = array('type' => $type, 'text' => $text);
    }

    /* Validate 1-5 star form input and convert to the legacy 0-10 movies.rating DB scale. */
    private function validateAndScaleStarRating($rawRating, &$errors) {
        if ($rawRating === '' || !is_numeric($rawRating) || (float) $rawRating < 1 || (float) $rawRating > 5) {
            $errors[] = 'Rating must be a number between 1 and 5.';
            return null;
        }
        return round((float) $rawRating * 2, 1);
    }

    public function listMovies($search = null, $genre = null, $page = null) {
        require_once 'controllers/game_controller.php';
        (new GameController($this->pdo))->synchronizeCatalog();

        $search = $search !== null ? trim((string) $search) : trim((string) ($_GET['q'] ?? ''));
        $genre = $genre !== null ? trim((string) $genre) : trim((string) ($_GET['genre'] ?? ''));
        $page = $page !== null ? max(1, (int) $page) : max(1, (int) ($_GET['page'] ?? 1));

        $genreStmt = $this->pdo->query("SELECT genre_name FROM genres ORDER BY genre_name ASC");
        $availableGenres = $genreStmt ? $genreStmt->fetchAll(PDO::FETCH_COLUMN) : array();

        $where = array();
        $params = array();
        if ($search !== '') {
            $where[] = '(m.title LIKE ? OR m.description LIKE ?)';
            $like = '%' . $search . '%';
            $params[] = $like;
            $params[] = $like;
        }
        if ($genre !== '') {
            $where[] = 'EXISTS (SELECT 1 FROM movie_genres mg2 JOIN genres g2 ON mg2.genre_id = g2.genre_id WHERE mg2.movie_id = m.movie_id AND g2.genre_name = ?)';
            $params[] = $genre;
        }
        $whereSql = $where ? (' WHERE ' . implode(' AND ', $where)) : '';

        $countStmt = $this->pdo->prepare("SELECT COUNT(DISTINCT m.movie_id) FROM movies m" . $whereSql);
        $countStmt->execute($params);
        $totalMovies = (int) $countStmt->fetchColumn();

        $perPage = 12;
        $totalPages = max(1, (int) ceil($totalMovies / $perPage));
        $page = min($page, $totalPages);
        $offset = ($page - 1) * $perPage;

        $stmt = $this->pdo->prepare("
            SELECT m.*, GROUP_CONCAT(DISTINCT g.genre_name ORDER BY g.genre_name ASC SEPARATOR ', ') AS genre_name
            FROM movies m
            LEFT JOIN movie_genres mg ON m.movie_id = mg.movie_id
            LEFT JOIN genres g ON mg.genre_id = g.genre_id" .
            $whereSql . "
            GROUP BY m.movie_id
            ORDER BY m.created_at DESC, m.movie_id DESC
            LIMIT " . (int) $perPage . " OFFSET " . (int) $offset
        );
        $stmt->execute($params);
        $movies = $stmt->fetchAll();

        $searchQuery = $search;
        $selectedGenre = $genre;
        $currentPage = $page;
        $csrfToken = $this->csrfToken();
        $flash = $_SESSION['movie_flash'] ?? null;
        unset($_SESSION['movie_flash']);

        include 'templates/header.php';
        include 'templates/movie_list.php';
        include 'templates/footer.php';
    }

    public function addMovie() {
        $errors = array();
        $old = array();
        $old['title'] = '';
        $old['genre_ids'] = array();
        $old['genre_id'] = '';
        $old['description'] = '';
        $old['rating'] = '';
        $old['image_path'] = '';
        $csrfToken = $this->csrfToken();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
                $errors[] = 'Invalid security token. Please try again.';
            }
            $title = trim($_POST['title'] ?? '');
            $genre_ids = isset($_POST['genre_ids']) && is_array($_POST['genre_ids'])
                ? array_filter(array_map('intval', $_POST['genre_ids']))
                : (isset($_POST['genre_id']) && (int)$_POST['genre_id'] > 0 ? array((int)$_POST['genre_id']) : array());
            $genre_id = !empty($genre_ids) ? reset($genre_ids) : 0;
            $description = trim($_POST['description'] ?? '');
            $rating = trim($_POST['rating'] ?? '');

            $old['title'] = $title;
            $old['genre_ids'] = $genre_ids;
            $old['genre_id'] = $genre_id;
            $old['description'] = $description;
            $old['rating'] = $rating;

            if ($title === '') { $errors[] = 'Movie title is required.'; }
            if (empty($genre_ids)) { $errors[] = 'Please select at least one genre.'; }
            if ($description === '') { $errors[] = 'Description is required.'; }
            $dbRating = $this->validateAndScaleStarRating($rating, $errors);

            if (empty($errors) && isset($_FILES['image'])) {
                if (is_uploaded_file($_FILES['image']['tmp_name'])) {
                    $upload_dir = 'uploads/';
                    $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                    if (!in_array($file_extension, array('jpg', 'jpeg', 'png', 'gif'))) {
                        $errors[] = 'Only JPG, PNG and GIF images are allowed.';
                    } else {
                        $image_path = uniqid('movie_') . '.' . $file_extension;
                        if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_path)) {
                            $old['image_path'] = $image_path;
                        } else {
                            $errors[] = 'The image could not be uploaded.';
                        }
                    }
                }
            }

            if (empty($errors)) {
                $imageValue = !empty($old['image_path']) ? $old['image_path'] : null;
                $stmt = $this->pdo->prepare("INSERT INTO movies (title, description, rating, image_path, media_type) VALUES (?, ?, ?, ?, 'movie')");
                if ($stmt->execute([$title, $description, $dbRating, $imageValue])) {
                    $newMovieId = (int)$this->pdo->lastInsertId();
                    $mgStmt = $this->pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
                    foreach ($genre_ids as $gid) {
                        $mgStmt->execute([$newMovieId, $gid]);
                    }
                    $this->setFlash('success', 'Movie added successfully.');
                    header("Location: index.php?action=list");
                    exit;
                }
            }
        }

        // Fetch genres for the dropdown
        $stmt = $this->pdo->query("SELECT * FROM genres ORDER BY genre_name ASC");
        $genres = $stmt->fetchAll();

        include 'templates/header.php';
        include 'templates/movie_add.php';
        include 'templates/footer.php';
    }

    public function editMovie() {
        $id = $_GET['id'] ?? null;
        if (!$id) {
            header("Location: index.php?action=list");
            exit;
        }

        $errors = array();
        $old = array();
        $old['title'] = '';
        $old['genre_ids'] = array();
        $old['genre_id'] = '';
        $old['description'] = '';
        $old['rating'] = '';
        $old['image_path'] = '';
        $csrfToken = $this->csrfToken();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            if (!hash_equals($csrfToken, $_POST['csrf_token'] ?? '')) {
                $errors[] = 'Invalid security token. Please try again.';
            }
            $title = trim($_POST['title'] ?? '');
            $genre_ids = isset($_POST['genre_ids']) && is_array($_POST['genre_ids'])
                ? array_filter(array_map('intval', $_POST['genre_ids']))
                : (isset($_POST['genre_id']) && (int)$_POST['genre_id'] > 0 ? array((int)$_POST['genre_id']) : array());
            $genre_id = !empty($genre_ids) ? reset($genre_ids) : 0;
            $description = trim($_POST['description'] ?? '');
            $rating = trim($_POST['rating'] ?? '');
            $image_path = $_POST['existing_image'] ?? '';

            $old['title'] = $title;
            $old['genre_ids'] = $genre_ids;
            $old['genre_id'] = $genre_id;
            $old['description'] = $description;
            $old['rating'] = $rating;
            $old['image_path'] = $image_path;

            if ($title === '') { $errors[] = 'Movie title is required.'; }
            if (empty($genre_ids)) { $errors[] = 'Please select at least one genre.'; }
            if ($description === '') { $errors[] = 'Description is required.'; }
            $dbRating = $this->validateAndScaleStarRating($rating, $errors);

            if (empty($errors) && isset($_FILES['image']) && $_FILES['image']['error'] === UPLOAD_ERR_OK && is_uploaded_file($_FILES['image']['tmp_name'])) {
                $upload_dir = 'uploads/';
                $file_extension = strtolower(pathinfo($_FILES['image']['name'], PATHINFO_EXTENSION));
                if (!in_array($file_extension, array('jpg', 'jpeg', 'png', 'gif'))) {
                    $errors[] = 'Only JPG, PNG and GIF images are allowed.';
                } else {
                    $image_path = uniqid('movie_') . '.' . $file_extension;
                    if (move_uploaded_file($_FILES['image']['tmp_name'], $upload_dir . $image_path)) {
                        $old['image_path'] = $image_path;
                    } else {
                        $errors[] = 'The image could not be uploaded.';
                    }
                }
            }

            if (empty($errors)) {
                $stmt = $this->pdo->prepare("UPDATE movies SET title = ?, description = ?, rating = ?, image_path = ? WHERE movie_id = ?");
                if ($stmt->execute([$title, $description, $dbRating, $image_path, $id])) {
                    $this->pdo->prepare("DELETE FROM movie_genres WHERE movie_id = ?")->execute([$id]);
                    $mgStmt = $this->pdo->prepare("INSERT IGNORE INTO movie_genres (movie_id, genre_id) VALUES (?, ?)");
                    foreach ($genre_ids as $gid) {
                        $mgStmt->execute([$id, $gid]);
                    }
                    $this->setFlash('success', 'Movie updated successfully.');
                    header("Location: index.php?action=list");
                    exit;
                }
            }
        }

        $stmt = $this->pdo->prepare("SELECT * FROM movies WHERE movie_id = ?");
        $stmt->execute([$id]);
        $movie = $stmt->fetch();

        if (!$movie) {
            header("Location: index.php?action=list");
            exit;
        }

        $selectedGenreStmt = $this->pdo->prepare("SELECT genre_id FROM movie_genres WHERE movie_id = ?");
        $selectedGenreStmt->execute([$id]);
        $movie['genre_ids'] = $selectedGenreStmt->fetchAll(PDO::FETCH_COLUMN);
        $movie['genre_id'] = !empty($movie['genre_ids']) ? $movie['genre_ids'][0] : 0;

        $genres = $this->pdo->query("SELECT * FROM genres ORDER BY genre_name ASC")->fetchAll();

        include 'templates/header.php';
        include 'templates/movie_edit.php';
        include 'templates/footer.php';
    }

    public function deleteMovie() {
        if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
            header("Location: index.php?action=list");
            exit;
        }

        $id = filter_input(INPUT_POST, 'id', FILTER_VALIDATE_INT);
        $token = $_POST['csrf_token'] ?? '';
        if (!$id || !hash_equals($this->csrfToken(), $token)) {
            $this->setFlash('error', 'The delete request was invalid. Please try again.');
            header("Location: index.php?action=list");
            exit;
        }

        if ($id) {
            // Delete image file first
            $stmt = $this->pdo->prepare("SELECT image_path FROM movies WHERE movie_id = ?");
            $stmt->execute([$id]);
            $movie = $stmt->fetch();
            // Only remove files uploaded through this CRUD screen. Seed poster
            // assets are shared by the public catalogue and must remain intact.
            if ($movie && !empty($movie['image_path']) && str_starts_with($movie['image_path'], 'movie_')) {
                $file = 'uploads/' . $movie['image_path'];
                if (file_exists($file)) { @unlink($file); }
            }

            $stmt = $this->pdo->prepare("DELETE FROM movies WHERE movie_id = ?");
            $stmt->execute([$id]);
            $this->setFlash('success', 'Movie deleted successfully.');
        }
        header("Location: index.php?action=list");
        exit;
    }

    public function contact() {
        $message = "";
        $errors = array();
        $old_name = '';
        $old_email = '';
        $old_message = '';

        if (isset($_SESSION['contact_errors']) && is_array($_SESSION['contact_errors'])) {
            $errors = $_SESSION['contact_errors'];
            unset($_SESSION['contact_errors']);
        }

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $name = trim($_POST['name'] ?? '');
            $email = trim($_POST['email'] ?? '');
            $msg = trim($_POST['message'] ?? '');

            $old_name = $name;
            $old_email = $email;
            $old_message = $msg;

            if ($name === '') { $errors[] = 'Please enter your name.'; }
            if ($email === '' || !filter_var($email, FILTER_VALIDATE_EMAIL)) { $errors[] = 'Please enter a valid email address.'; }
            if ($msg === '') { $errors[] = 'Please enter a message.'; }

            if (empty($errors)) {
                $stored = false;
                $sent = false;
                try {
                    $this->pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
                        message_id INT AUTO_INCREMENT PRIMARY KEY,
                        name VARCHAR(120) NOT NULL,
                        email VARCHAR(255) NOT NULL,
                        message TEXT NOT NULL,
                        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
                    ) ENGINE=InnoDB");
                    $save = $this->pdo->prepare("INSERT INTO contact_messages (name, email, message) VALUES (?, ?, ?)");
                    $stored = $save->execute([$name, $email, $msg]);
                } catch (\PDOException $e) {
                    $stored = false;
                }

                // XAMPP sends mail when SMTP is configured. Database storage keeps
                // the form useful on localhost when SMTP is not configured.
                $adminEmail = 'admin@moviereview.local';
                $subject = 'MovieReview contact message from ' . $name;
                $mailBody = "Name: $name\nEmail: $email\n\n$msg";
                $headers = 'From: MovieReview <no-reply@localhost>' . "\r\nReply-To: " . $email;
                $sent = function_exists('mail') ? @mail($adminEmail, $subject, $mailBody, $headers) : false;

                if ($stored || $sent) {
                    $message = "Thank you, " . htmlspecialchars($name) . ". Your message has been received successfully.";
                } else {
                    $errors[] = 'The message could not be sent right now. Please try again later.';
                }
            }
        }

        include 'templates/header.php';
        include 'templates/contact.php';
        include 'templates/footer.php';
    }

    public function listMessages() {
        $this->pdo->exec("CREATE TABLE IF NOT EXISTS contact_messages (
            message_id INT AUTO_INCREMENT PRIMARY KEY,
            name VARCHAR(120) NOT NULL,
            email VARCHAR(255) NOT NULL,
            message TEXT NOT NULL,
            is_read TINYINT(1) NOT NULL DEFAULT 0,
            reply_message TEXT DEFAULT NULL,
            replied_at TIMESTAMP NULL DEFAULT NULL,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
        ) ENGINE=InnoDB");

        if (($_SERVER['REQUEST_METHOD'] ?? '') === 'POST') {
            $token = $_POST['csrf_token'] ?? '';
            if (!hash_equals($this->csrfToken(), $token)) {
                $_SESSION['messages_flash'] = array('type' => 'error', 'text' => 'Invalid security token.');
                header('Location: index.php?action=messages');
                exit;
            }

            // Handle Delete
            if (isset($_POST['delete_message_id'])) {
                $delId = filter_input(INPUT_POST, 'delete_message_id', FILTER_VALIDATE_INT);
                if ($delId) {
                    $delStmt = $this->pdo->prepare("DELETE FROM contact_messages WHERE message_id = ?");
                    $delStmt->execute(array($delId));
                    $_SESSION['messages_flash'] = array('type' => 'success', 'text' => 'Message removed successfully.');
                } else {
                    $_SESSION['messages_flash'] = array('type' => 'error', 'text' => 'Invalid delete request.');
                }
                header('Location: index.php?action=messages');
                exit;
            }

            // Handle Toggle Read / Unread
            if (isset($_POST['toggle_read_id'])) {
                $toggleId = filter_input(INPUT_POST, 'toggle_read_id', FILTER_VALIDATE_INT);
                if ($toggleId) {
                    $stmt = $this->pdo->prepare("UPDATE contact_messages SET is_read = IF(is_read = 1, 0, 1) WHERE message_id = ?");
                    $stmt->execute(array($toggleId));
                    $_SESSION['messages_flash'] = array('type' => 'success', 'text' => 'Message read status updated.');
                }
                header('Location: index.php?action=messages');
                exit;
            }

            // Handle Mark All as Read
            if (isset($_POST['mark_all_read'])) {
                $this->pdo->exec("UPDATE contact_messages SET is_read = 1 WHERE is_read = 0");
                $_SESSION['messages_flash'] = array('type' => 'success', 'text' => 'All messages have been marked as read.');
                header('Location: index.php?action=messages');
                exit;
            }

            // Handle Admin Reply
            if (isset($_POST['reply_message_id'])) {
                $replyId = filter_input(INPUT_POST, 'reply_message_id', FILTER_VALIDATE_INT);
                $replyText = trim((string)($_POST['reply_content'] ?? ''));
                if ($replyId && $replyText !== '') {
                    $stmt = $this->pdo->prepare("UPDATE contact_messages SET reply_message = ?, replied_at = NOW(), is_read = 1 WHERE message_id = ?");
                    $stmt->execute(array($replyText, $replyId));

                    // Attempt optional email notification to the user
                    $msgInfo = $this->pdo->prepare("SELECT name, email, message FROM contact_messages WHERE message_id = ? LIMIT 1");
                    $msgInfo->execute(array($replyId));
                    $recipient = $msgInfo->fetch();
                    if ($recipient && !empty($recipient['email'])) {
                        $to = $recipient['email'];
                        $subject = "Re: Your message to MovieReview";
                        $body = "Hi " . $recipient['name'] . ",\n\n" . $replyText . "\n\n---\nYour original message:\n" . $recipient['message'];
                        $headers = "From: noreply@moviereview.local\r\nReply-To: admin@moviereview.local\r\nX-Mailer: PHP/" . phpversion();
                        @mail($to, $subject, $body, $headers);
                    }

                    $_SESSION['messages_flash'] = array('type' => 'success', 'text' => 'Response recorded and saved to message history.');
                } else {
                    $_SESSION['messages_flash'] = array('type' => 'error', 'text' => 'Reply content cannot be empty.');
                }
                header('Location: index.php?action=messages');
                exit;
            }
        }

        $stmt = $this->pdo->query("SELECT message_id, name, email, message, is_read, reply_message, replied_at, created_at FROM contact_messages ORDER BY is_read ASC, created_at DESC, message_id DESC");
        $messages = $stmt ? $stmt->fetchAll() : array();
        $csrfToken = $this->csrfToken();
        $flash = $_SESSION['messages_flash'] ?? null;
        unset($_SESSION['messages_flash']);

        include 'templates/header.php';
        include 'templates/admin_messages.php';
        include 'templates/footer.php';
    }
}
?>
