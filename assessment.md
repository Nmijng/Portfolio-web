# 🎬 Đánh Giá Coursework COMP1841 — MovieReview CRUD System

## Tổng Quan Đề Bài

| Phần | Trọng số | Mô tả |
|------|----------|-------|
| Part 1 | 10% | 5 weekly tasks (weeks 4, 5, 6, 8, 9) |
| Part 2 | 70% | CRUD system — website driven by PHP/MySQL |
| Part 3 | 20% | Report (max 2000 words) |

Chủ đề bạn chọn: **Book/film/game reviews** → Triển khai thành **MovieReview** (đánh giá phim).

---

## Part 2: CRUD System (70%) — Đánh Giá Chi Tiết

### ✅ Functional Requirements — Checklist

| # | Yêu cầu | Trạng thái | Ghi chú |
|---|---------|------------|---------|
| 1 | **Hiển thị danh sách entries từ DB** | ✅ Hoàn thành | `movie_list.php`, `game_list.php` — hiển thị movies từ MySQL, có search, filter theo genre, pagination |
| 2 | **Add entry** | ✅ Hoàn thành | `movie_add.php` + `MovieController::addMovie()` — form add movie với title, genre, description, rating, image upload |
| 3 | **Edit entry** | ✅ Hoàn thành | `movie_edit.php` + `MovieController::editMovie()` — form edit với pre-fill dữ liệu cũ |
| 4 | **Delete entry** | ✅ Hoàn thành | `MovieController::deleteMovie()` — xóa movie, có CSRF protection |
| 5 | **JOIN across tables** (e.g. genre ↔ movie) | ✅ Hoàn thành | `SELECT m.*, g.genre_name FROM movies m LEFT JOIN genres g ON g.genre_id = m.genre_id` — JOIN movies với genres |
| 6 | **Hiển thị image/screenshot cho mỗi entry** | ✅ Hoàn thành | Upload hình ảnh khi add/edit, hiển thị poster trên cards và detail pages. Uploads lưu trong `uploads/` |
| 7 | **Contact form** (gửi email cho admin) | ✅ Hoàn thành | `contact.php` + `MovieController::contact()` — lưu vào DB + `mail()`. Server-side và HTML5 validation |

### 📊 Technical Requirements

| Yêu cầu | Trạng thái | Chi tiết |
|---------|------------|---------|
| **PHP PDO** (không MySQLi) | ✅ | `db.php` dùng PDO với prepared statements xuyên suốt |
| **Controller/Template structure** | ✅ | `controllers/` (MovieController, GameController, AuthController) + `templates/` (19 files) |
| **Nhiều hơn 1 table + quan hệ** | ✅ | 10 tables: `movies`, `genres`, `users`, `contact_messages`, `submitted_reviews`, `movie_favorites`, `movie_watchlist`, `review_likes`, `review_comments`, `user_profiles`, `app_settings` |
| **ERD** | ❓ | Cần có trong report — không thấy file ERD riêng |
| **Form validation (front-end + back-end)** | ✅ | HTML5 `required`, `type="email"`; PHP server-side validation trong controllers |
| **Accessibility** | ✅ Tốt | `aria-label`, `aria-current`, `aria-expanded`, `role="search"`, `role="status"`, `role="alert"`, `lang="en"`, semantic HTML |
| **Named/generic functions** | ✅ | Tổ chức OOP tốt: 3 controller classes với nhiều methods |

### 🌟 Additional Features (Vượt yêu cầu đề bài)

| Feature | Đánh giá |
|---------|---------|
| **User Authentication** (Login/Register/Logout) | Excellent — bcrypt password hashing, session management |
| **Admin Panel** (Manage Reviews, Admin Messages) | Excellent — review moderation (Accept/Reject/Delete), admin contact messages |
| **User Reviews System** | Excellent — submit reviews, rating, spoiler flag, like, comment, pagination |
| **Favorites & Watchlist** | Excellent — toggle favorite/watchlist per user |
| **User Profiles** | Good — biography, favorite genres |
| **Discover Page** | Good — curated content exploration |
| **Search with autocomplete** | Good — datalist suggestions |
| **CSRF Protection** | Excellent — `csrf_token` cho delete operations |
| **Responsive Design** | Excellent — CSS variables, mobile-friendly |
| **Dark Theme UI** | Excellent — professional cinema-style dark theme |
| **Smooth Page Transitions** | Good — JS page transition effects |
| **Trailer Modal (YouTube embed)** | Nice touch — lazy-load YouTube player |
| **Genre Dropdown Navigation** | Good — accessible dropdown menu |
| **Multiple Content Types** | Good — Movies + TV Shows phân loại |
| **Seed Data System** | Good — `synchronizeCatalog()` tự động seed Korean cinema + TV shows |

---

## ⚠️ Các Vấn Đề Cần Lưu Ý

### Vấn đề nghiêm trọng

| # | Vấn đề | Mức độ | Giải pháp |
|---|--------|--------|-----------|
| 1 | **File thừa `database.sql\`` và `style.css\``** (có backtick cuối tên) | Nhỏ | Xóa các file rác này |
| 2 | **Folder `trailer train to busan - Tìm trên Google_files`** trong uploads | Trung bình | Đây là folder save webpage từ Google — nên xóa bỏ, không chuyên nghiệp |
| 3 | **Naming inconsistency**: Class `GameController` xử lý movies, method `listGames()` nhưng thực tế là movie list | Nhẹ | Có thể gây nhầm lẫn cho marker — nên giải thích trong report |

### Cần cải thiện cho điểm cao hơn

| # | Khuyến nghị | Ưu tiên |
|---|------------|---------|
| 1 | **Dọn folder uploads** — xóa các file không liên quan | Cao |
| 2 | **Thêm ERD vào report** — database có 10+ tables, ERD sẽ rất ấn tượng | Cao |
| 3 | **Kiểm tra responsive trên nhiều thiết bị** — chụp screenshot cho report | Trung bình |

---

## 📈 Ước Tính Điểm Part 2 (CRUD System — 70%)

Dựa trên rubric trong đề bài:

| Band | Mô tả | Phù hợp? |
|------|-------|----------|
| 0-39% (Fail) | No working CRUD, no PDO | ❌ |
| 40-49% (Passable) | Connects and lists, partial CRUD | ❌ |
| 50-59% (Good) | Full CRUD, table joins, images, contact form | ❌ (vượt rồi) |
| 60-69% (Very good) | Well-designed front end, responsive, validation, file handling | ❌ (vượt rồi) |
| **70-79% (Excellent)** | All functional + generic functions + additional features + no errors | **✅ Phù hợp nhất** |
| 80-100% (Exceptional) | Everything above + exceptional front-end + ready to deploy live | **Có thể nếu clean up** |

> [!TIP]
> **Ước tính: 70-85%** cho Part 2. Hệ thống rất hoàn thiện với nhiều tính năng bổ sung vượt yêu cầu. Front-end design chuyên nghiệp. Để đạt 80+, cần dọn dẹp folder uploads và đảm bảo không có lỗi code/functionality nào.

---

## Part 3: Report (20%) — Checklist

| Mục | Điểm tối đa | Bạn chuẩn bị chưa? |
|-----|-------------|---------------------|
| Introduction + wireframes + nav diagram + ERD | 6 marks | ❓ Chưa thấy report |
| System walkthrough with annotated screenshots | 7 marks | ❓ Chưa thấy report |
| Structured testing (test table, test cases) | 7 marks | ❓ Chưa thấy report |
| English, spelling, grammar, Harvard Referencing | Penalty if poor | ❓ Chưa thấy report |

> [!IMPORTANT]
> **Report chưa thấy trong thư mục.** Đây chiếm 20% tổng điểm — cần hoàn thành ngay!
> - Không dùng ngôi thứ nhất ("I", "me", "my")
> - Max 2000 words
> - Harvard referencing cho mọi external code/library
> - Font Awesome CDN cần được referenced

---

## 🏁 Tổng Kết

| Phần | Trạng thái | Ước tính điểm |
|------|-----------|---------------|
| Part 1: Weekly Tasks (10%) | ❓ Không đánh giá được từ code | — |
| **Part 2: CRUD System (70%)** | ✅ **Hoàn thành xuất sắc** | ~70-85% |
| **Part 3: Report (20%)** | ❌ **Chưa thấy** | 0% nếu chưa làm |

> [!CAUTION]
> **Việc cần làm ngay:**
> 1. ✍️ **Viết Report** — phần này chiếm 20%, không có = mất 20 điểm
> 2. 🧹 **Dọn dẹp thư mục uploads** — xóa folder Google search và file rác
> 3. 🗂️ **Vẽ ERD** cho database (dùng draw.io hoặc dbdiagram.io)
> 4. 📸 **Chụp annotated screenshots** cho walkthrough
> 5. 🧪 **Tạo bảng testing** (test case, expected result, actual result, pass/fail)

**Phần code/CRUD system của bạn rất tốt** — vượt xa yêu cầu cơ bản với authentication, review moderation, favorites, watchlist, responsive UI. Điểm yếu duy nhất hiện tại là **chưa có Report**.
