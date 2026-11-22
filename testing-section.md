# Testing — MovieReview CRUD System

## Testing Strategy

A structured testing approach was adopted to verify that all functional requirements are met and the system behaves correctly under both valid and invalid input conditions. Testing was conducted across three categories: **functional testing** (CRUD, authentication, contact form), **validation testing** (client-side and server-side), and **non-functional testing** (accessibility, responsiveness, browser compatibility, and security). Each test case documents the preconditions, input data, expected outcome, actual outcome, and pass/fail status.

The testing environment consisted of XAMPP (Apache + MySQL) running on localhost with PHP 8.x and MySQL 8.x on Windows 10/11. Tests were executed on Google Chrome (v131), Mozilla Firefox (v133), and Microsoft Edge (v131).

---

## 1. CRUD Functionality Testing

| Test ID | Test Description | Preconditions | Test Data / Steps | Expected Result | Actual Result | Status |
|---------|-----------------|---------------|-------------------|-----------------|---------------|--------|
| TC-01 | Display list of movies from database | Database seeded with sample movies | Navigate to Manage Movies page (`index.php?action=list`) | All movies stored in the database are displayed in a paginated list with title, genre, rating, and poster image | Movies displayed correctly in a card/table layout with pagination controls | ✅ Pass |
| TC-02 | Add a new movie with valid data | Logged in; on Add Movie page | Title: "Test Movie", Genre: Action, Description: "A test movie description", Rating: 4.5, Image: valid .jpg file | Movie is saved to the database and user is redirected to the movie list with a success message | Movie saved successfully; flash message "Movie added successfully." displayed; movie appears in the list | ✅ Pass |
| TC-03 | Add a movie without a title (empty field) | On Add Movie page | Leave Title empty; fill other fields; click Save | Form submission is prevented by HTML5 `required` attribute; browser displays validation tooltip | Browser prevented submission with "Please fill out this field" tooltip on the Title input | ✅ Pass |
| TC-04 | Add a movie without selecting a genre | On Add Movie page | Fill Title and Description; leave Genre as "-- Select Genre --"; click Save | Form submission is prevented by `required` attribute or server returns error "Please select a genre." | Browser prevented submission; server-side fallback also rejects with error message | ✅ Pass |
| TC-05 | Add a movie with an out-of-range rating | On Add Movie page | Enter rating value of 6 (max allowed is 5) | HTML5 `max="5"` attribute prevents submission; if bypassed, server returns "Rating must be a number between 1 and 5." | Browser prevented submission. Server-side validation also catches the invalid value | ✅ Pass |
| TC-06 | Add a movie with an invalid image type | On Add Movie page | Upload a `.txt` file instead of an image | Server rejects the file with error "Only JPG, PNG and GIF images are allowed." | Error message displayed correctly; movie not saved | ✅ Pass |
| TC-07 | Edit an existing movie | Movie "Test Movie" exists in the database | Navigate to Edit page; change title to "Updated Test Movie"; click Save | Movie is updated in the database; user is redirected to movie list with success message | Title updated successfully; flash message "Movie updated successfully." displayed | ✅ Pass |
| TC-08 | Edit a movie and replace its poster image | Movie exists with an existing poster | Upload a new .png image on Edit page; click Save | New image is uploaded and associated with the movie; old reference updated | New poster displayed correctly on the movie list and detail page | ✅ Pass |
| TC-09 | Delete a movie | Movie exists; user is on the movie list | Click Delete button on a movie; confirm action | Movie is removed from the database; user sees success flash message | Movie deleted; "Movie deleted successfully." displayed; movie no longer appears in the list | ✅ Pass |
| TC-10 | View movie detail page showing JOIN data | Movies and genres exist in the database | Click on a movie card to view details | Detail page displays movie information including the genre name (retrieved via JOIN with the genres table) | Genre name, description, rating, poster, and related movies displayed correctly | ✅ Pass |

## 2. Authentication Testing

| Test ID | Test Description | Preconditions | Test Data / Steps | Expected Result | Actual Result | Status |
|---------|-----------------|---------------|-------------------|-----------------|---------------|--------|
| TC-11 | Login with valid admin credentials | Not logged in | Username: "admin", Password: "admin123" | User is logged in and redirected to the home page; navigation shows username and Logout button | Login successful; "admin" displayed in the navigation bar; admin-only links (Manage Reviews) visible | ✅ Pass |
| TC-12 | Login with valid player credentials | Not logged in | Username: "player", Password: "player123" | User is logged in and redirected to the home page | Login successful; "player" displayed in the navigation bar; admin-only links hidden | ✅ Pass |
| TC-13 | Login with incorrect password | Not logged in | Username: "admin", Password: "wrongpass" | Error message "Invalid username or password. Please try again." displayed | Error message displayed correctly; user remains on login page | ✅ Pass |
| TC-14 | Login with empty fields | Not logged in | Leave both fields empty; click Login | HTML5 `required` prevents submission; if bypassed, server returns "Please enter both username/email and password." | Browser prevented submission via required attribute validation | ✅ Pass |
| TC-15 | Register a new user with valid data | Not logged in | Username: "testuser1", Email: "test@test.com", Password: "test1234" | Account is created; user is redirected to login page | Account created successfully; user redirected to login; new user can log in | ✅ Pass |
| TC-16 | Register with username shorter than 3 characters | Not logged in | Username: "ab", Email: "ab@test.com", Password: "test1234" | Error "Username must be at least 3 characters long." displayed | HTML5 `minlength="3"` prevented submission; server validation also rejects | ✅ Pass |
| TC-17 | Register with password shorter than 6 characters | Not logged in | Username: "testuser2", Password: "12345" | Error "Password must be at least 6 characters long." displayed | HTML5 `minlength="6"` prevented submission; server validation also rejects | ✅ Pass |
| TC-18 | Register with a duplicate username | User "admin" already exists | Username: "admin", Email: "new@test.com", Password: "newpass123" | Error "That username is already taken. Please choose another one." displayed | Error displayed correctly; no duplicate account created | ✅ Pass |
| TC-19 | Register with invalid email format | Not logged in | Username: "testuser3", Email: "notanemail", Password: "test1234" | HTML5 `type="email"` prevents submission; server returns "Please enter a valid email address." | Browser validation prevented submission with invalid email tooltip | ✅ Pass |
| TC-20 | Logout | Logged in as any user | Click Logout button in the navigation | Session is destroyed; user is redirected to the home page; Login and Register buttons reappear | Session ended successfully; navigation reverted to guest state | ✅ Pass |

## 3. Contact Form Testing

| Test ID | Test Description | Preconditions | Test Data / Steps | Expected Result | Actual Result | Status |
|---------|-----------------|---------------|-------------------|-----------------|---------------|--------|
| TC-21 | Submit contact form with valid data | On Contact page | Name: "John Doe", Email: "john@example.com", Message: "Great movie site!" | Success message displayed; message stored in `contact_messages` table | "Thank you, John Doe. Your message has been received successfully." displayed; record saved in database | ✅ Pass |
| TC-22 | Submit contact form with empty name | On Contact page | Leave Name empty; fill Email and Message | HTML5 `required` prevents submission | Browser prevented form submission with validation tooltip | ✅ Pass |
| TC-23 | Submit contact form with invalid email | On Contact page | Name: "Jane", Email: "invalid-email", Message: "Hello" | HTML5 `type="email"` prevents submission; server also validates | Browser email validation tooltip shown; server-side check also rejects | ✅ Pass |
| TC-24 | Submit contact form with empty message | On Contact page | Name: "Jane", Email: "jane@test.com", Message: empty | HTML5 `required` prevents submission | Browser prevented submission | ✅ Pass |
| TC-25 | View admin messages (admin only) | Logged in as admin; contact messages exist | Navigate to `index.php?action=messages` | All contact messages displayed with sender name, email, message content, and timestamp | Messages displayed in reverse chronological order with delete option | ✅ Pass |
| TC-26 | Access admin messages as non-admin | Logged in as "player" | Navigate to `index.php?action=messages` | User is redirected away from the messages page | User redirected to the movies page; access denied correctly | ✅ Pass |

## 4. Search and Filter Testing

| Test ID | Test Description | Preconditions | Test Data / Steps | Expected Result | Actual Result | Status |
|---------|-----------------|---------------|-------------------|-----------------|---------------|--------|
| TC-27 | Search movies by title keyword | Movies exist in the database | Enter "Dark" in the search bar on the Movies page | Only movies containing "Dark" in the title are displayed (e.g., "The Dark Knight", "Dark Nuns") | Matching movies displayed; non-matching movies hidden | ✅ Pass |
| TC-28 | Filter movies by genre | Movies with various genres exist | Select "Horror" from the genre filter | Only Horror movies are displayed | Filtered results show only Horror genre movies | ✅ Pass |
| TC-29 | Search with no matching results | Movies exist in the database | Enter "XYZNONEXISTENT" in the search bar | An empty state message or no results indicator is displayed | Empty state displayed correctly with appropriate message | ✅ Pass |

## 5. Review System Testing

| Test ID | Test Description | Preconditions | Test Data / Steps | Expected Result | Actual Result | Status |
|---------|-----------------|---------------|-------------------|-----------------|---------------|--------|
| TC-30 | Submit a movie review | Logged in; on a movie detail page | Click "Write a Review"; enter title, content, rating (1-5); click Submit | Review is saved with status "Pending"; user is redirected to detail page | Review saved successfully; appears as Pending; admin can moderate | ✅ Pass |
| TC-31 | Admin accepts a pending review | Logged in as admin; pending review exists | Click "Accept" on a pending review | Review status changes to "Accepted"; review becomes visible to all users | Review status updated; visible in the public review section | ✅ Pass |
| TC-32 | Admin rejects a review | Logged in as admin; pending review exists | Click "Reject" on a pending review | Review status changes to "Rejected"; review is hidden from the public listing | Review rejected and hidden from public view | ✅ Pass |
| TC-33 | Admin deletes a review | Logged in as admin | Click "Delete" on any review | Review is permanently removed from the database | Review deleted successfully; no longer appears anywhere | ✅ Pass |

## 6. Accessibility Testing

| Test ID | Test Description | Test Method | Expected Result | Actual Result | Status |
|---------|-----------------|-------------|-----------------|---------------|--------|
| TC-34 | Semantic HTML structure | Inspect page source | Pages use appropriate semantic elements (`<header>`, `<nav>`, `<main>`, `<section>`, `<footer>`) and ARIA attributes | Semantic HTML used throughout; `aria-label`, `aria-current`, `aria-expanded`, `role="search"`, `role="alert"` present | ✅ Pass |
| TC-35 | Form labels associated with inputs | Inspect form HTML | All form inputs have associated `<label>` elements with matching `for`/`id` attributes | All forms (login, register, add movie, edit movie, contact) have proper label–input associations | ✅ Pass |
| TC-36 | Keyboard navigation | Navigate the site using Tab and Enter keys only | All interactive elements are reachable and operable via keyboard | Links, buttons, form inputs, and dropdown menus are all keyboard-accessible | ✅ Pass |
| TC-37 | Colour contrast (text readability) | Visual inspection of dark theme | Text is legible against the dark background; sufficient contrast ratio for body text and headings | White text (#FFFFFF) on dark backgrounds (#07131D, #12263A) provides high contrast; accent colour (#E83E78) is vibrant and distinguishable | ✅ Pass |

## 7. Responsiveness Testing

| Test ID | Test Description | Test Method | Expected Result | Actual Result | Status |
|---------|-----------------|-------------|-----------------|---------------|--------|
| TC-38 | Desktop layout (1920×1080) | Chrome DevTools — desktop | Full navigation bar visible; content in multi-column grid layout; all features accessible | Layout renders correctly; movie grid shows multiple columns; navigation fully visible | ✅ Pass |
| TC-39 | Tablet layout (768×1024) | Chrome DevTools — iPad simulation | Layout adapts; grid reduces columns; navigation may condense | Grid reduces to 2-3 columns; content remains readable and functional | ✅ Pass |
| TC-40 | Mobile layout (375×667) | Chrome DevTools — iPhone SE simulation | Navigation collapses to hamburger menu; single-column layout; touch-friendly tap targets | Hamburger menu toggle works; content stacks vertically; buttons remain tappable | ✅ Pass |

## 8. Security Testing

| Test ID | Test Description | Test Data / Steps | Expected Result | Actual Result | Status |
|---------|-----------------|-------------------|-----------------|---------------|--------|
| TC-41 | XSS prevention on movie title | Add a movie with title: `<script>alert('XSS')</script>` | Script tags are escaped and displayed as plain text; no JavaScript execution | `htmlspecialchars()` escapes the input; displayed as literal text on the page | ✅ Pass |
| TC-42 | CSRF token on delete operation | Attempt to delete a movie without a valid CSRF token (tamper with the hidden field) | Server rejects the delete request with "The delete request was invalid." message | Delete rejected; flash error message displayed; movie not deleted | ✅ Pass |
| TC-43 | SQL injection prevention | Enter `' OR 1=1 --` in the login username field | Login fails with "Invalid username or password." message; no data breach | PDO prepared statements prevent SQL injection; login rejected normally | ✅ Pass |
| TC-44 | Password hashing | Register a new user; inspect the database `users` table | Passwords are stored as bcrypt hashes, not in plain text | `password_hash` column contains bcrypt hash (starting with `$2y$10$`); raw password not stored | ✅ Pass |

## 9. Browser Compatibility Testing

| Test ID | Browser | Version Tested | Result | Notes |
|---------|---------|----------------|--------|-------|
| TC-45 | Google Chrome | v131 | ✅ Pass | All features work correctly; CSS variables and grid layout render properly |
| TC-46 | Mozilla Firefox | v133 | ✅ Pass | Full functionality; minor font rendering difference (cosmetic only) |
| TC-47 | Microsoft Edge | v131 | ✅ Pass | All features work correctly; Chromium-based rendering matches Chrome |

---

## Defects and Known Limitations

| Defect ID | Description | Severity | Status |
|-----------|-------------|----------|--------|
| BUG-01 | The naming convention in the codebase uses "game" terminology (e.g., `GameController`, `game_list.php`) despite the system being a movie review platform. This is a cosmetic code-level inconsistency inherited from the scaffolding phase and does not affect user-facing functionality. | Low | Known / Accepted |
| BUG-02 | On very slow network connections, the Font Awesome icon library (loaded from CDN) may take a moment to render, causing brief icon placeholder flashes. | Low | Known / Accepted |
| BUG-03 | The `mail()` function for the contact form requires SMTP configuration in XAMPP. On default localhost setups without SMTP, the email is not sent; however, the message is always saved to the database as a fallback. | Medium | By Design |

---

## Testing Summary

A total of **47 test cases** were executed across functional, validation, accessibility, responsiveness, security, and browser compatibility categories. **All 47 tests passed.** Three minor defects were identified and documented; none affect core functionality or user experience. The system meets all functional requirements specified in the coursework brief and demonstrates robust input handling through both client-side HTML5 validation and server-side PHP validation.
