<?php include 'templates/header.php'; ?>

<section class="section manage-reviews-section">
    <div class="container">
        <div class="manage-reviews-head">
            <div>
                <h1 class="page-hero-title">Manage Reviews</h1>
                <p class="manage-subtitle">Inspect, accept, reject, or remove community-submitted reviews.</p>
            </div>
            <div class="manage-head-actions">
                <a href="index.php?action=list" class="btn btn-dark btn-sm manage-nav-btn"><i class="fa-solid fa-film" style="margin-right: 6px;"></i> Manage Movies</a>
                <a href="index.php?action=games" class="btn btn-ghost btn-sm manage-nav-btn"><i class="fa-solid fa-arrow-left" style="margin-right: 6px;"></i> Back to Movies</a>
            </div>
        </div>

        <?php
            $statsPending = 0;
            $statsAccepted = 0;
            $statsRejected = 0;
            if (!empty($moderationStats) && is_array($moderationStats)) {
                $statsPending = (int) ($moderationStats['pending'] ?? 0);
                $statsAccepted = (int) ($moderationStats['accepted'] ?? 0);
                $statsRejected = (int) ($moderationStats['rejected'] ?? 0);
            } else {
                foreach ($allReviews as $r) {
                    $st = $gameController->normalizeModerationStatus($r['status'] ?? 'Pending');
                    if ($st === 'Pending') { $statsPending++; }
                    elseif ($st === 'Accepted') { $statsAccepted++; }
                    elseif ($st === 'Rejected') { $statsRejected++; }
                }
            }
            $statsTotal = $statsPending + $statsAccepted + $statsRejected;

            $rawStatusFilter = isset($_GET['status']) ? trim((string) $_GET['status']) : '';
            $statusFilter = in_array($rawStatusFilter, array('Pending', 'Accepted', 'Rejected'), true) ? $rawStatusFilter : '';
            $searchQuery = isset($_GET['q']) ? trim((string) $_GET['q']) : '';

            $filteredReviews = $allReviews;
            if ($statusFilter !== '') {
                $filteredReviews = array_values(array_filter($allReviews, function ($r) use ($statusFilter, $gameController) {
                    return $gameController->normalizeModerationStatus($r['status'] ?? 'Pending') === $statusFilter;
                }));
            }
            if ($searchQuery !== '') {
                $filteredReviews = array_values(array_filter($filteredReviews, function ($r) use ($searchQuery, $gameController) {
                    $username = strtolower((string) ($r['user'] ?? ''));
                    $title = strtolower((string) ($r['title'] ?? ''));
                    $content = strtolower((string) ($r['content'] ?? ''));
                    $game = $gameController->getGame((int) $r['game_id']);
                    $movieTitle = $game ? (string) $game['title'] : '';
                    $hay = strtolower($username . ' ' . $title . ' ' . $content . ' ' . $movieTitle);
                    return strpos($hay, strtolower($searchQuery)) !== false;
                }));
            }

            // Build tab URLs preserving current search keyword
            $buildTabUrl = function ($tabStatus) use ($searchQuery) {
                $params = array('action' => 'manageReviews');
                if ($tabStatus !== '') {
                    $params['status'] = $tabStatus;
                }
                if ($searchQuery !== '') {
                    $params['q'] = $searchQuery;
                }
                return 'index.php?' . http_build_query($params);
            };

            // Build Reset URL: clears search keyword while keeping current status filter
            $resetParams = array('action' => 'manageReviews');
            if ($statusFilter !== '') {
                $resetParams['status'] = $statusFilter;
            }
            $resetUrl = 'index.php?' . http_build_query($resetParams);

            // Context query string to keep current tab and search after moderation actions
            $contextQuery = '';
            if ($statusFilter !== '') {
                $contextQuery .= '&status=' . urlencode($statusFilter);
            }
            if ($searchQuery !== '') {
                $contextQuery .= '&q=' . urlencode($searchQuery);
            }
        ?>

        <?php if (!empty($moderationFlash) && is_array($moderationFlash)): ?>
            <div class="alert <?php echo ($moderationFlash['type'] ?? '') === 'error' ? 'error' : 'success'; ?>" role="status">
                <i class="fa-solid <?php echo ($moderationFlash['type'] ?? '') === 'error' ? 'fa-circle-exclamation' : 'fa-circle-check'; ?>"></i>
                <div>
                    <strong><?php echo ($moderationFlash['type'] ?? '') === 'error' ? 'Action Blocked:' : 'Success:'; ?></strong>
                    <?php echo htmlspecialchars((string) ($moderationFlash['text'] ?? '')); ?>
                </div>
            </div>
        <?php elseif (!empty($_GET['accepted'])): ?>
            <div class="alert success" role="status"><i class="fa-solid fa-circle-check"></i> <div><strong>Success:</strong> Review has been accepted and published live.</div></div>
        <?php elseif (!empty($_GET['rejected'])): ?>
            <div class="alert success" role="status"><i class="fa-solid fa-circle-check"></i> <div><strong>Updated:</strong> Review has been marked as rejected.</div></div>
        <?php elseif (!empty($_GET['deleted'])): ?>
            <div class="alert success" role="status"><i class="fa-solid fa-trash-can"></i> <div><strong>Deleted:</strong> Review record has been permanently removed.</div></div>
        <?php elseif (!empty($_GET['error'])): ?>
            <div class="alert error" role="alert"><i class="fa-solid fa-circle-exclamation"></i> <div><strong>Error:</strong> The requested review moderation action could not be completed.</div></div>
        <?php endif; ?>

        <div class="manage-stats-grid">
            <div class="manage-stat stat-total">
                <span class="manage-stat-label"><span class="manage-stat-dot"></span>Total Reviews</span>
                <span class="manage-stat-num"><?php echo (int) $statsTotal; ?></span>
            </div>
            <div class="manage-stat stat-pending">
                <span class="manage-stat-label"><span class="manage-stat-dot"></span>Pending</span>
                <span class="manage-stat-num"><?php echo (int) $statsPending; ?></span>
            </div>
            <div class="manage-stat stat-accepted">
                <span class="manage-stat-label"><span class="manage-stat-dot"></span>Accepted</span>
                <span class="manage-stat-num"><?php echo (int) $statsAccepted; ?></span>
            </div>
            <div class="manage-stat stat-rejected">
                <span class="manage-stat-label"><span class="manage-stat-dot"></span>Rejected</span>
                <span class="manage-stat-num"><?php echo (int) $statsRejected; ?></span>
            </div>
        </div>

        <div class="manage-controls-bar">
            <div class="manage-filters" role="tablist" aria-label="Review status filters">
                <a href="<?php echo htmlspecialchars($buildTabUrl('')); ?>" role="tab" aria-selected="<?php echo $statusFilter === '' ? 'true' : 'false'; ?>" class="manage-tab<?php echo $statusFilter === '' ? ' active' : ''; ?>">
                    <span>All Reviews</span>
                    <span class="manage-tab-count"><?php echo (int) $statsTotal; ?></span>
                </a>
                <a href="<?php echo htmlspecialchars($buildTabUrl('Pending')); ?>" role="tab" aria-selected="<?php echo $statusFilter === 'Pending' ? 'true' : 'false'; ?>" class="manage-tab<?php echo $statusFilter === 'Pending' ? ' active' : ''; ?>">
                    <span>Pending</span>
                    <span class="manage-tab-count"><?php echo (int) $statsPending; ?></span>
                </a>
                <a href="<?php echo htmlspecialchars($buildTabUrl('Accepted')); ?>" role="tab" aria-selected="<?php echo $statusFilter === 'Accepted' ? 'true' : 'false'; ?>" class="manage-tab<?php echo $statusFilter === 'Accepted' ? ' active' : ''; ?>">
                    <span>Accepted</span>
                    <span class="manage-tab-count"><?php echo (int) $statsAccepted; ?></span>
                </a>
                <a href="<?php echo htmlspecialchars($buildTabUrl('Rejected')); ?>" role="tab" aria-selected="<?php echo $statusFilter === 'Rejected' ? 'true' : 'false'; ?>" class="manage-tab<?php echo $statusFilter === 'Rejected' ? ' active' : ''; ?>">
                    <span>Rejected</span>
                    <span class="manage-tab-count"><?php echo (int) $statsRejected; ?></span>
                </a>
            </div>

            <form method="get" action="index.php" class="manage-search-form">
                <input type="hidden" name="action" value="manageReviews">
                <?php if ($statusFilter !== ''): ?>
                    <input type="hidden" name="status" value="<?php echo htmlspecialchars($statusFilter); ?>">
                <?php endif; ?>
                <div class="manage-search-input-wrap">
                    <i class="fa-solid fa-magnifying-glass manage-search-icon" aria-hidden="true"></i>
                    <input type="search" name="q" placeholder="Search by username, movie title, or review..." value="<?php echo htmlspecialchars($searchQuery); ?>">
                </div>
                <button type="submit" class="btn btn-primary">Search</button>
                <a href="<?php echo htmlspecialchars($resetUrl); ?>" class="btn btn-ghost btn-sm manage-reset-btn">Reset</a>
            </form>
        </div>

        <div class="manage-table-wrap">
            <table class="manage-table">
                <thead>
                    <tr>
                        <th>User</th>
                        <th>Movie Title</th>
                        <th>Star Rating</th>
                        <th>Review Title</th>
                        <th>Review Content</th>
                        <th>Submission Date</th>
                        <th>Status</th>
                        <th>Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($filteredReviews)): ?>
                        <tr>
                            <td colspan="8" class="manage-empty-cell">
                                <div class="manage-empty-box">
                                    <i class="fa-regular fa-folder-open"></i>
                                    <p>No reviews found<?php echo $statusFilter !== '' ? ' with status "' . htmlspecialchars($statusFilter) . '"' : ''; ?><?php echo $searchQuery !== '' ? ' matching "' . htmlspecialchars($searchQuery) . '"' : ''; ?>.</p>
                                </div>
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($filteredReviews as $r): ?>
                            <?php
                                $rStatus = $gameController->normalizeModerationStatus($r['status'] ?? 'Pending');
                                $isPending = ($rStatus === 'Pending');
                                $rGameId = (int) ($r['game_id'] ?? 0);
                                $rIndex = (int) ($r['review_index'] ?? -1);
                                $game = $gameController->getGame($rGameId);
                                $movieTitle = $game ? (string) $game['title'] : 'Unknown Movie';
                                $rUser = (string) ($r['user'] ?? '');
                                $rRating = (int) ($r['rating'] ?? 0);
                                $rTitle = (string) ($r['title'] ?? '');
                                $rContent = (string) ($r['content'] ?? '');
                                $rDate = (string) ($r['date'] ?? '');

                                $acceptHref = 'index.php?action=acceptReview&id=' . $rGameId . '&index=' . $rIndex . '&from=manage' . $contextQuery;
                                $rejectHref = 'index.php?action=rejectReview&id=' . $rGameId . '&index=' . $rIndex . '&from=manage' . $contextQuery;
                                $deleteHref = 'index.php?action=deleteSubmittedReview&id=' . $rGameId . '&index=' . $rIndex . '&from=manage' . $contextQuery;
                            ?>
                            <tr class="manage-review-row"
                                data-game-id="<?php echo $rGameId; ?>"
                                data-review-index="<?php echo $rIndex; ?>"
                                data-status="<?php echo htmlspecialchars($rStatus, ENT_QUOTES); ?>"
                                data-accept-url="<?php echo $isPending ? htmlspecialchars($acceptHref, ENT_QUOTES) : ''; ?>"
                                data-reject-url="<?php echo $isPending ? htmlspecialchars($rejectHref, ENT_QUOTES) : ''; ?>"
                                data-delete-url="<?php echo htmlspecialchars($deleteHref, ENT_QUOTES); ?>">
                                <td>
                                    <div class="manage-user-cell">
                                        <span class="manage-avatar"><?php echo strtoupper(substr(htmlspecialchars($rUser), 0, 1)); ?></span>
                                        <span><?php echo htmlspecialchars($rUser); ?></span>
                                    </div>
                                </td>
                                <td class="manage-movie-cell">
                                    <a href="index.php?action=detail&amp;id=<?php echo $rGameId; ?>" class="manage-movie-link"><?php echo htmlspecialchars($movieTitle); ?></a>
                                </td>
                                <td class="manage-rating-cell"><span class="manage-star">★</span> <?php echo $rRating; ?>/5</td>
                                <td class="manage-title-cell"><?php echo htmlspecialchars($rTitle); ?></td>
                                <td class="manage-content-cell"><?php echo nl2br(htmlspecialchars($rContent)); ?></td>
                                <td class="manage-date-cell"><?php echo htmlspecialchars($rDate); ?></td>
                                <td>
                                    <span class="manage-status manage-status-<?php echo strtolower($rStatus); ?>">
                                        <?php echo htmlspecialchars($rStatus); ?>
                                    </span>
                                    <?php if (!empty($r['moderation_reason'])): ?>
                                        <small style="display: block; font-size: 0.72rem; color: #c084fc; margin-top: 4px;" title="AI Analysis">
                                            <i class="fa-solid fa-robot"></i> <?php echo htmlspecialchars($r['moderation_reason']); ?>
                                        </small>
                                    <?php endif; ?>
                                </td>
                                <td class="manage-actions-cell">
                                    <button type="button" class="btn btn-ghost btn-sm manage-review-details-btn">View Details</button>
                                    <?php if ($isPending): ?>
                                        <a href="<?php echo htmlspecialchars($acceptHref); ?>" class="btn btn-primary btn-sm manage-mod-action" data-mod-action="accept">Accept</a>
                                        <a href="<?php echo htmlspecialchars($rejectHref); ?>" class="btn btn-dark btn-sm manage-mod-action" data-mod-action="reject">Reject</a>
                                    <?php endif; ?>
                                    <a href="<?php echo htmlspecialchars($deleteHref); ?>" class="btn btn-danger btn-sm manage-mod-action manage-delete-btn" data-mod-action="delete" onclick="return confirm('Are you sure you want to permanently delete this review?');">Delete</a>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>

        <!-- COMMENT MODERATION QUEUE -->
        <div id="comments" class="manage-comments-section" style="margin-top: 48px; padding-top: 28px; border-top: 1px solid rgba(255, 255, 255, 0.1);">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 18px; flex-wrap: wrap; gap: 12px;">
                <div>
                    <h2 style="font-size: 1.35rem; font-weight: 700; color: #f8fafc; margin: 0 0 4px;">
                        <i class="fa-solid fa-comments" style="color: #38bdf8; margin-right: 8px;"></i> Comments Moderation Queue
                    </h2>
                    <p style="color: #94a3b8; font-size: 0.88rem; margin: 0;">
                        Review discussions flagged as <strong style="color: #eab308;">Pending</strong> by the Hybrid AI moderation engine before publishing.
                    </p>
                </div>
                <div>
                    <span style="background: rgba(56, 189, 248, 0.15); color: #38bdf8; border: 1px solid rgba(56, 189, 248, 0.3); padding: 4px 14px; border-radius: 999px; font-size: 0.82rem; font-weight: 600;">
                        Pending Comments: <?php echo !empty($pendingComments) ? count($pendingComments) : 0; ?>
                    </span>
                </div>
            </div>

            <div class="manage-table-wrap">
                <table class="manage-table">
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Movie / Review</th>
                            <th>Comment Content</th>
                            <th>AI Moderation Note</th>
                            <th>Date</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php if (empty($pendingComments)): ?>
                            <tr>
                                <td colspan="6" class="manage-empty-cell">
                                    <div class="manage-empty-box" style="padding: 24px;">
                                        <i class="fa-regular fa-circle-check" style="color: #22c55e;"></i>
                                        <p>No comments awaiting moderation right now. All discussion comments are clean or already reviewed.</p>
                                    </div>
                                </td>
                            </tr>
                        <?php else: ?>
                            <?php foreach ($pendingComments as $pc): ?>
                                <tr>
                                    <td>
                                        <div class="manage-user-cell">
                                            <span class="manage-avatar"><?php echo strtoupper(substr(htmlspecialchars($pc['username']), 0, 1)); ?></span>
                                            <strong><?php echo htmlspecialchars($pc['username']); ?></strong>
                                        </div>
                                    </td>
                                    <td>
                                        <a href="index.php?action=detail&amp;id=<?php echo (int)$pc['movie_id']; ?>#reviews" style="color: #38bdf8; font-weight: 600; text-decoration: none;">
                                            <?php echo htmlspecialchars($pc['movie_title']); ?>
                                        </a>
                                        <small style="display: block; color: #94a3b8; font-size: 0.78rem;">Re: <?php echo htmlspecialchars($pc['review_title']); ?></small>
                                    </td>
                                    <td style="max-width: 320px; word-break: break-word;">
                                        <?php echo nl2br(htmlspecialchars($pc['content'])); ?>
                                    </td>
                                    <td>
                                        <span style="display: inline-flex; align-items: center; gap: 4px; font-size: 0.75rem; background: rgba(167, 139, 250, 0.15); color: #c084fc; border: 1px solid rgba(167, 139, 250, 0.3); padding: 3px 8px; border-radius: 4px;">
                                            <i class="fa-solid fa-robot"></i> <?php echo htmlspecialchars(!empty($pc['moderation_reason']) ? $pc['moderation_reason'] : 'Under review'); ?>
                                        </span>
                                    </td>
                                    <td style="font-size: 0.8rem; color: #64748b; white-space: nowrap;">
                                        <?php echo htmlspecialchars(substr($pc['created_at'], 0, 16)); ?>
                                    </td>
                                    <td class="manage-actions-cell" style="white-space: nowrap;">
                                        <a href="index.php?action=approveComment&amp;comment_id=<?php echo (int)$pc['comment_id']; ?>&amp;from=manage" class="btn btn-primary btn-sm">
                                            <i class="fas fa-check"></i> Approve
                                        </a>
                                        <a href="index.php?action=rejectComment&amp;comment_id=<?php echo (int)$pc['comment_id']; ?>&amp;from=manage" class="btn btn-dark btn-sm">
                                            <i class="fas fa-ban"></i> Reject
                                        </a>
                                        <a href="index.php?action=deleteReviewComment&amp;comment_id=<?php echo (int)$pc['comment_id']; ?>&amp;from=manage" class="btn btn-danger btn-sm" onclick="return confirm('Permanently delete this comment?');">
                                            <i class="fas fa-trash-can"></i> Delete
                                        </a>
                                    </td>
                                </tr>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <div class="manage-modal-backdrop" id="manageReviewModal" role="dialog" aria-modal="true" aria-labelledby="manageReviewModalTitle" hidden>
        <div class="manage-modal">
            <div class="manage-modal-head">
                <h3 id="manageReviewModalTitle">Review Details</h3>
                <button type="button" class="manage-modal-close" id="manageReviewModalClose" aria-label="Close">&times;</button>
            </div>
            <div class="manage-modal-body">
                <p><strong>User:</strong> <span id="mrUser"></span></p>
                <p><strong>Movie:</strong> <span id="mrMovie"></span></p>
                <p><strong>Star Rating:</strong> <span id="mrRating"></span></p>
                <p><strong>Review Title:</strong> <span id="mrTitle"></span></p>
                <p><strong>Review Content:</strong> <span id="mrContent"></span></p>
                <p><strong>Submission Date:</strong> <span id="mrDate"></span></p>
                <p><strong>Status:</strong> <span id="mrStatus"></span></p>
            </div>
            <div class="manage-modal-actions" id="mrActionsContainer">
                <a id="mrAccept" class="btn btn-primary btn-sm manage-mod-action" href="#" hidden>Accept</a>
                <a id="mrReject" class="btn btn-dark btn-sm manage-mod-action" href="#" hidden>Reject</a>
                <a id="mrDelete" class="btn btn-danger btn-sm manage-mod-action" href="#">Delete</a>
            </div>
        </div>
    </div>

    <script>
        (function () {
            var modal = document.getElementById('manageReviewModal');
            var modalAccept = document.getElementById('mrAccept');
            var modalReject = document.getElementById('mrReject');
            var modalDelete = document.getElementById('mrDelete');
            var isSubmitting = false;

            function statusClass(status) {
                var s = String(status || 'Pending').trim();
                if (s === 'Accepted') { return 'manage-status-accepted'; }
                if (s === 'Rejected') { return 'manage-status-rejected'; }
                return 'manage-status-pending';
            }

            function closeModal() {
                if (modal) {
                    modal.style.display = 'none';
                    modal.setAttribute('hidden', 'true');
                }
            }

            function openModal(row) {
                if (!row) { return; }
                var cells = row.querySelectorAll('td');
                var rowStatus = (row.getAttribute('data-status') || (cells[6] ? cells[6].innerText : 'Pending')).trim();
                var isPending = (rowStatus === 'Pending');
                var acceptUrl = row.getAttribute('data-accept-url') || '';
                var rejectUrl = row.getAttribute('data-reject-url') || '';
                var deleteUrl = row.getAttribute('data-delete-url') || '';

                var userEl = document.getElementById('mrUser');
                var movieEl = document.getElementById('mrMovie');
                var ratingEl = document.getElementById('mrRating');
                var titleEl = document.getElementById('mrTitle');
                var contentEl = document.getElementById('mrContent');
                var dateEl = document.getElementById('mrDate');
                var statusEl = document.getElementById('mrStatus');

                if (userEl) { userEl.textContent = cells[0] ? (cells[0].innerText || '').trim() : ''; }
                if (movieEl) { movieEl.textContent = cells[1] ? (cells[1].innerText || '').trim() : ''; }
                if (ratingEl) { ratingEl.textContent = cells[2] ? (cells[2].innerText || '').trim() : ''; }
                if (titleEl) { titleEl.textContent = cells[3] ? (cells[3].innerText || '').trim() : ''; }
                if (dateEl) { dateEl.textContent = cells[5] ? (cells[5].innerText || '').trim() : ''; }
                if (statusEl) {
                    statusEl.className = 'manage-status ' + statusClass(rowStatus);
                    statusEl.textContent = rowStatus;
                }
                if (contentEl) {
                    contentEl.textContent = cells[4] ? (cells[4].innerText || '') : '';
                    contentEl.innerHTML = contentEl.textContent.split('\n').join('<br>');
                }

                // Only show Accept and Reject in modal when the review status is Pending
                if (modalAccept) {
                    if (isPending && acceptUrl) {
                        modalAccept.href = acceptUrl;
                        modalAccept.style.display = 'inline-flex';
                        modalAccept.removeAttribute('hidden');
                    } else {
                        modalAccept.removeAttribute('href');
                        modalAccept.style.display = 'none';
                        modalAccept.setAttribute('hidden', 'true');
                    }
                }
                if (modalReject) {
                    if (isPending && rejectUrl) {
                        modalReject.href = rejectUrl;
                        modalReject.style.display = 'inline-flex';
                        modalReject.removeAttribute('hidden');
                    } else {
                        modalReject.removeAttribute('href');
                        modalReject.style.display = 'none';
                        modalReject.setAttribute('hidden', 'true');
                    }
                }
                if (modalDelete && deleteUrl) {
                    modalDelete.href = deleteUrl;
                }

                if (modal) {
                    modal.style.display = 'flex';
                    modal.removeAttribute('hidden');
                }
            }

            // Prevent duplicate submissions on moderation actions
            document.querySelectorAll('.manage-table .manage-mod-action').forEach(function (link) {
                link.addEventListener('click', function (e) {
                    if (e.defaultPrevented) { return; }
                    if (isSubmitting) {
                        e.preventDefault();
                        return;
                    }
                    isSubmitting = true;
                    link.classList.add('disabled');
                    link.style.pointerEvents = 'none';
                    link.style.opacity = '0.6';
                });
            });

            document.addEventListener('click', function (e) {
                var target = e.target;
                var detailsBtn = (target && target.closest) ? target.closest('.manage-review-details-btn') : null;
                if (detailsBtn) {
                    openModal(detailsBtn.closest('tr'));
                    return;
                }
                var closeBtn = document.getElementById('manageReviewModalClose');
                if (closeBtn && target === closeBtn) {
                    closeModal();
                    return;
                }
                if (modal && target === modal) {
                    closeModal();
                    return;
                }
                if (modalAccept && target === modalAccept) {
                    e.preventDefault();
                    if (isSubmitting || !modalAccept.getAttribute('href')) { return; }
                    isSubmitting = true;
                    closeModal();
                    window.location.href = modalAccept.href;
                    return;
                }
                if (modalReject && target === modalReject) {
                    e.preventDefault();
                    if (isSubmitting || !modalReject.getAttribute('href')) { return; }
                    isSubmitting = true;
                    closeModal();
                    window.location.href = modalReject.href;
                    return;
                }
                if (modalDelete && target === modalDelete) {
                    e.preventDefault();
                    if (isSubmitting || !modalDelete.getAttribute('href')) { return; }
                    if (!window.confirm('Are you sure you want to permanently delete this review?')) {
                        return;
                    }
                    isSubmitting = true;
                    closeModal();
                    window.location.href = modalDelete.href;
                    return;
                }
            });

            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { closeModal(); }
            });
        })();
    </script>
</section>

<style>
.manage-reviews-section { padding: 36px 0 70px; }
.manage-reviews-head { display: flex; justify-content: space-between; align-items: flex-end; margin-bottom: 24px; padding-bottom: 18px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); gap: 16px; flex-wrap: wrap; }
.manage-reviews-head h1 { font-size: 30px; font-weight: 700; color: #f8fafc; margin: 0 0 4px; letter-spacing: -0.5px; }
.manage-head-actions { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.manage-nav-btn { background: #0e1e2e; border: 1px solid rgba(255, 255, 255, 0.12); color: #cbd5e1; }
.manage-nav-btn:hover { background: #152b41; border-color: rgba(255, 255, 255, 0.24); color: #fff; }
.manage-subtitle { color: #94a3b8; margin: 0; font-size: 14px; }

.manage-stats-grid { display: grid; grid-template-columns: repeat(4, 1fr); gap: 14px; margin-bottom: 24px; }
.manage-stat { background: #0d1d2d; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 10px; padding: 16px 18px; text-align: left; }
.manage-stat-label { display: inline-flex; align-items: center; gap: 7px; font-size: 12px; color: #94a3b8; font-weight: 600; margin-bottom: 6px; }
.manage-stat-dot { width: 7px; height: 7px; border-radius: 50%; background: #64748b; display: inline-block; }
.manage-stat.stat-pending .manage-stat-dot { background: #eab308; }
.manage-stat.stat-accepted .manage-stat-dot { background: #22c55e; }
.manage-stat.stat-rejected .manage-stat-dot { background: #ef4444; }
.manage-stat-num { display: block; font-size: 28px; font-weight: 700; color: #f8fafc; line-height: 1.15; font-variant-numeric: tabular-nums; }

.manage-controls-bar { display: flex; flex-direction: column; gap: 16px; margin-bottom: 20px; }
.manage-filters { display: flex; gap: 6px; flex-wrap: wrap; border-bottom: 1px solid rgba(255, 255, 255, 0.08); }
.manage-tab { display: inline-flex; align-items: center; gap: 8px; padding: 10px 14px; margin-bottom: -1px; border-bottom: 2px solid transparent; background: transparent; color: #94a3b8; font-size: 13px; font-weight: 600; text-decoration: none; transition: color 0.15s ease, border-color 0.15s ease; }
.manage-tab:hover { color: #f1f5f9; }
.manage-tab.active { color: #f8fafc; border-bottom-color: #e83e78; }
.manage-tab-count { display: inline-flex; align-items: center; justify-content: center; min-width: 22px; height: 20px; padding: 0 6px; border-radius: 5px; font-size: 11px; font-weight: 600; background: rgba(255, 255, 255, 0.07); color: #cbd5e1; font-variant-numeric: tabular-nums; }
.manage-tab.active .manage-tab-count { background: rgba(232, 62, 120, 0.18); color: #f9a8c4; }

.manage-search-form { display: flex; gap: 10px; align-items: center; flex-wrap: wrap; }
.manage-search-input-wrap { position: relative; flex: 1; min-width: 240px; display: flex; align-items: center; }
.manage-search-icon { position: absolute; left: 14px; color: #64748b; font-size: 13px; pointer-events: none; }
.manage-search-input-wrap input { width: 100%; background: #0a1724; color: #f1f5f9; border: 1px solid rgba(255, 255, 255, 0.1); padding: 10px 14px 10px 38px; border-radius: 8px; font-size: 13px; transition: border-color 0.15s ease; }
.manage-search-input-wrap input:focus { outline: none; border-color: rgba(255, 255, 255, 0.28); }
.manage-search-form .btn-primary { background: #d8366d; border-color: #d8366d; box-shadow: none; }
.manage-search-form .btn-primary:hover { background: #c02b5e; box-shadow: none; }

.manage-table-wrap { background: #0d1d2d; border: 1px solid rgba(255, 255, 255, 0.08); border-radius: 10px; overflow-x: auto; }
.manage-table { width: 100%; border-collapse: collapse; font-size: 13px; min-width: 980px; }
.manage-table th, .manage-table td { padding: 13px 16px; text-align: left; border-bottom: 1px solid rgba(255, 255, 255, 0.06); vertical-align: middle; }
.manage-table th { background: #0a1724; font-size: 11px; text-transform: uppercase; letter-spacing: 0.6px; color: #94a3b8; font-weight: 700; }
.manage-table tbody tr { transition: background 0.12s ease; }
.manage-table tbody tr:hover { background: rgba(255, 255, 255, 0.025); }
.manage-table tbody tr:last-child td { border-bottom: none; }

.manage-user-cell { display: flex; align-items: center; gap: 10px; font-weight: 600; color: #e2e8f0; }
.manage-user-cell .manage-avatar { width: 30px; height: 30px; border-radius: 50%; background: #162b40; border: 1px solid rgba(255, 255, 255, 0.1); color: #cbd5e1; display: inline-flex; align-items: center; justify-content: center; font-size: 12px; font-weight: 700; flex-shrink: 0; }
.manage-movie-link { color: #f1f5f9; font-weight: 600; text-decoration: none; transition: color 0.15s; }
.manage-movie-link:hover { color: #e83e78; }
.manage-rating-cell { font-weight: 600; color: #e2e8f0; white-space: nowrap; font-variant-numeric: tabular-nums; }
.manage-star { color: #e5b842; }
.manage-title-cell { font-weight: 600; color: #e2e8f0; max-width: 180px; }
.manage-content-cell { max-width: 280px; color: #94a3b8; line-height: 1.5; }
.manage-date-cell { color: #94a3b8; white-space: nowrap; font-variant-numeric: tabular-nums; }

.manage-status { display: inline-flex; align-items: center; padding: 3px 9px; border-radius: 5px; font-size: 11px; font-weight: 600; }
.manage-status-pending { background: rgba(234, 179, 8, 0.1); border: 1px solid rgba(234, 179, 8, 0.28); color: #eab308; }
.manage-status-accepted { background: rgba(34, 197, 94, 0.1); border: 1px solid rgba(34, 197, 94, 0.28); color: #4ade80; }
.manage-status-rejected { background: rgba(239, 68, 68, 0.1); border: 1px solid rgba(239, 68, 68, 0.28); color: #f87171; }

.manage-actions-cell { display: flex; gap: 6px; flex-wrap: wrap; align-items: center; }
.manage-actions-cell .btn-primary { background: #166534; border: 1px solid #22c55e; color: #f0fdf4; box-shadow: none; }
.manage-actions-cell .btn-primary:hover { background: #15803d; box-shadow: none; }
.manage-actions-cell .btn-dark { background: #182b3f; border: 1px solid rgba(255, 255, 255, 0.12); color: #cbd5e1; }
.manage-actions-cell .btn-dark:hover { background: #223b54; color: #fff; }
.btn-danger { background: transparent; color: #94a3b8; border: 1px solid rgba(255, 255, 255, 0.12); }
.btn-danger:hover { background: rgba(220, 38, 38, 0.16); border-color: rgba(220, 38, 38, 0.45); color: #fca5a5; }

.manage-empty-cell { text-align: center; color: #94a3b8; padding: 44px 20px !important; }
.manage-empty-box { display: flex; flex-direction: column; align-items: center; gap: 8px; }
.manage-empty-box i { font-size: 24px; color: #64748b; }
.manage-empty-box p { margin: 0; font-size: 14px; }

.manage-modal-backdrop { position: fixed; inset: 0; background: rgba(7, 15, 24, 0.78); backdrop-filter: blur(4px); display: none; align-items: center; justify-content: center; z-index: 1500; padding: 20px; }
.manage-modal-backdrop[hidden] { display: none; }
.manage-modal { background: #0d1d2d; border: 1px solid rgba(255, 255, 255, 0.1); border-radius: 12px; width: 100%; max-width: 620px; max-height: 85vh; overflow-y: auto; box-shadow: 0 20px 50px rgba(0, 0, 0, 0.65); }
.manage-modal-head { display: flex; justify-content: space-between; align-items: center; padding: 16px 20px; border-bottom: 1px solid rgba(255, 255, 255, 0.08); background: #0a1724; }
.manage-modal-head h3 { margin: 0; font-size: 18px; font-weight: 700; color: #f8fafc; }
.manage-modal-close { background: none; border: none; color: #94a3b8; font-size: 22px; cursor: pointer; line-height: 1; }
.manage-modal-close:hover { color: #f8fafc; }
.manage-modal-body { padding: 20px; display: flex; flex-direction: column; gap: 10px; }
.manage-modal-body p { margin: 0; font-size: 14px; color: #94a3b8; line-height: 1.6; }
.manage-modal-body strong { color: #f1f5f9; display: inline-block; min-width: 135px; }
.manage-modal-actions { display: flex; gap: 8px; padding: 0 20px 20px; flex-wrap: wrap; justify-content: flex-end; }
.manage-modal-actions .btn-primary { background: #166534; border: 1px solid #22c55e; box-shadow: none; }
.manage-modal-actions .btn-primary:hover { background: #15803d; box-shadow: none; }

@media (max-width: 768px) {
    .manage-stats-grid { grid-template-columns: repeat(2, 1fr); }
}
</style>

<?php include 'templates/footer.php'; ?>
