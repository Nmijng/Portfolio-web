<?php
$totalCount = count($messages);
$unreadCount = 0;
$repliedCount = 0;
foreach ($messages as $m) {
    if (empty($m['is_read'])) { $unreadCount++; }
    if (!empty($m['reply_message'])) { $repliedCount++; }
}
?>
<section class="container admin-messages-section">
    <div class="section-head manage-messages-head">
        <div>
            <h1 class="section-title"><i class="fa-solid fa-inbox" style="margin-right: 8px; color: var(--accent);"></i> Contact Messages</h1>
            <p class="manage-subtitle">Customer enquiries, questions, and feedback submitted through the public contact form.</p>
        </div>
        <div class="manage-movies-top-actions">
            <?php if ($unreadCount > 0): ?>
                <form method="post" action="index.php?action=messages" style="display:inline;">
                    <input type="hidden" name="mark_all_read" value="1">
                    <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                    <button type="submit" class="btn btn-emerald btn-sm"><i class="fa-solid fa-check-double" style="margin-right: 4px;"></i> Mark All Read</button>
                </form>
            <?php endif; ?>
            <a href="index.php?action=list" class="btn btn-dark btn-sm"><i class="fa-solid fa-film" style="margin-right: 6px;"></i> Manage Movies</a>
            <a href="index.php?action=manageReviews" class="btn btn-ghost btn-sm"><i class="fa-solid fa-comments" style="margin-right: 6px;"></i> Manage Reviews</a>
            <a href="index.php?action=movies" class="btn btn-ghost btn-sm"><i class="fa-solid fa-eye" style="margin-right: 6px;"></i> Public Catalogue</a>
        </div>
    </div>

    <?php if (!empty($flash)): ?>
        <div class="alert <?php echo $flash['type'] === 'success' ? 'success' : 'error'; ?>" role="status" style="margin-bottom: 20px;">
            <?php echo htmlspecialchars($flash['text']); ?>
        </div>
    <?php endif; ?>

    <!-- Summary Counters -->
    <div class="messages-stats-row">
        <div class="stat-pill">
            <span class="stat-pill-label">Total Messages</span>
            <span class="stat-pill-val"><?php echo $totalCount; ?></span>
        </div>
        <div class="stat-pill stat-unread">
            <span class="stat-pill-label">Unread</span>
            <span class="stat-pill-val"><?php echo $unreadCount; ?></span>
        </div>
        <div class="stat-pill stat-replied">
            <span class="stat-pill-label">Replied</span>
            <span class="stat-pill-val"><?php echo $repliedCount; ?></span>
        </div>
    </div>

    <?php if (empty($messages)): ?>
        <div class="messages-empty-box">
            <i class="fa-regular fa-envelope-open" aria-hidden="true"></i>
            <h2>No contact messages yet</h2>
            <p>Customer submissions from the Contact Us form will appear here in real time.</p>
        </div>
    <?php else: ?>
        <div class="messages-table-wrap">
            <table class="messages-table">
                <thead>
                    <tr>
                        <th style="width: 100px;">Status</th>
                        <th style="width: 220px;">Sender</th>
                        <th>Message Content &amp; Reply History</th>
                        <th style="width: 140px;">Received</th>
                        <th style="width: 160px; text-align: right;">Actions</th>
                    </tr>
                </thead>
                <tbody>
                    <?php foreach ($messages as $msg): 
                        $isRead = !empty($msg['is_read']);
                        $hasReply = !empty($msg['reply_message']);
                    ?>
                        <tr class="<?php echo !$isRead ? 'row-unread' : ''; ?>">
                            <!-- Status Badge -->
                            <td class="msg-status-col">
                                <?php if ($hasReply): ?>
                                    <span class="msg-badge badge-replied"><i class="fa-solid fa-reply"></i> Replied</span>
                                <?php elseif ($isRead): ?>
                                    <span class="msg-badge badge-read"><i class="fa-solid fa-check"></i> Read</span>
                                <?php else: ?>
                                    <span class="msg-badge badge-unread"><i class="fa-solid fa-circle"></i> New</span>
                                <?php endif; ?>
                            </td>

                            <!-- Sender Details -->
                            <td class="msg-sender-col">
                                <strong><?php echo htmlspecialchars($msg['name']); ?></strong>
                                <a href="mailto:<?php echo htmlspecialchars($msg['email']); ?>" class="sender-email" title="Click to compose email in external client">
                                    <i class="fa-regular fa-envelope" style="margin-right: 3px;"></i><?php echo htmlspecialchars($msg['email']); ?>
                                </a>
                            </td>

                            <!-- Body & Reply History -->
                            <td class="msg-body-col">
                                <div class="msg-original-text">
                                    <?php echo nl2br(htmlspecialchars($msg['message'])); ?>
                                </div>

                                <!-- Saved Admin Reply (if exists) -->
                                <?php if ($hasReply): ?>
                                    <div class="admin-reply-box">
                                        <div class="admin-reply-header">
                                            <span><i class="fa-solid fa-reply-all" style="color: #38bdf8; margin-right: 5px;"></i><strong>Admin Response History:</strong></span>
                                            <?php if (!empty($msg['replied_at'])): ?>
                                                <span class="admin-reply-date"><?php echo htmlspecialchars(date('M j, Y H:i', strtotime($msg['replied_at']))); ?></span>
                                            <?php endif; ?>
                                        </div>
                                        <div class="admin-reply-text">
                                            <?php echo nl2br(htmlspecialchars($msg['reply_message'])); ?>
                                        </div>
                                    </div>
                                <?php endif; ?>

                                <!-- Collapsible Reply Form -->
                                <div id="reply-container-<?php echo (int)$msg['message_id']; ?>" class="inline-reply-container" style="display: none;">
                                    <form method="post" action="index.php?action=messages" class="inline-reply-form">
                                        <input type="hidden" name="reply_message_id" value="<?php echo (int)$msg['message_id']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <label for="reply_content_<?php echo (int)$msg['message_id']; ?>" class="reply-field-label">
                                            <?php echo $hasReply ? 'Update response for ' . htmlspecialchars($msg['name']) . ':' : 'Reply directly to ' . htmlspecialchars($msg['name']) . ' (' . htmlspecialchars($msg['email']) . '):'; ?>
                                        </label>
                                        <textarea id="reply_content_<?php echo (int)$msg['message_id']; ?>" name="reply_content" rows="3" required class="reply-textarea" placeholder="Type your response message here..."><?php echo htmlspecialchars($msg['reply_message'] ?? ''); ?></textarea>
                                        <div class="reply-form-actions">
                                            <button type="submit" class="btn btn-primary btn-sm">
                                                <i class="fa-solid fa-paper-plane" style="margin-right: 4px;"></i> <?php echo $hasReply ? 'Update Response' : 'Save &amp; Send Reply'; ?>
                                            </button>
                                            <button type="button" class="btn btn-ghost btn-sm" onclick="toggleReplyForm(<?php echo (int)$msg['message_id']; ?>)">Cancel</button>
                                        </div>
                                    </form>
                                </div>
                            </td>

                            <!-- Date Received -->
                            <td class="msg-date-col">
                                <?php echo !empty($msg['created_at']) ? htmlspecialchars(date('M j, Y H:i', strtotime($msg['created_at']))) : '—'; ?>
                            </td>

                            <!-- Action Buttons -->
                            <td class="msg-action-col">
                                <div class="action-buttons-group">
                                    <!-- Toggle Reply Form -->
                                    <button type="button" class="btn btn-ghost btn-sm" onclick="toggleReplyForm(<?php echo (int)$msg['message_id']; ?>)" title="<?php echo $hasReply ? 'Edit reply' : 'Reply on web'; ?>">
                                        <i class="fa-solid fa-reply"></i>
                                    </button>

                                    <!-- Toggle Read / Unread Status -->
                                    <form method="post" action="index.php?action=messages" style="display:inline;">
                                        <input type="hidden" name="toggle_read_id" value="<?php echo (int)$msg['message_id']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <button type="submit" class="btn btn-ghost btn-sm" title="<?php echo $isRead ? 'Mark as Unread' : 'Mark as Read'; ?>">
                                            <i class="fa-regular <?php echo $isRead ? 'fa-envelope' : 'fa-envelope-open'; ?>"></i>
                                        </button>
                                    </form>

                                    <!-- Delete Message -->
                                    <form method="post" action="index.php?action=messages" style="display:inline;" onsubmit="return confirm('Permanently delete this inquiry from <?php echo htmlspecialchars($msg['name']); ?>?');">
                                        <input type="hidden" name="delete_message_id" value="<?php echo (int)$msg['message_id']; ?>">
                                        <input type="hidden" name="csrf_token" value="<?php echo htmlspecialchars($csrfToken); ?>">
                                        <button type="submit" class="btn btn-ghost btn-sm msg-delete-btn" title="Delete message">
                                            <i class="fa-solid fa-trash-can"></i>
                                        </button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        </div>
    <?php endif; ?>
</section>

<script>
function toggleReplyForm(id) {
    const el = document.getElementById('reply-container-' + id);
    if (!el) return;
    if (el.style.display === 'none' || el.style.display === '') {
        el.style.display = 'block';
        const txt = document.getElementById('reply_content_' + id);
        if (txt) { txt.focus(); }
    } else {
        el.style.display = 'none';
    }
}
</script>

<style>
.admin-messages-section { padding: 36px 24px 64px; }
.manage-messages-head { align-items: flex-end; margin-bottom: 20px; padding-bottom: 18px; border-bottom: 1px solid #1e2d3d; flex-wrap: wrap; gap: 12px; }
.manage-subtitle { margin: 4px 0 0; color: #8ea0b2; font-size: 13px; }
.manage-movies-top-actions { display: flex; gap: 8px; flex-wrap: wrap; align-items: center; }

/* Stats Row */
.messages-stats-row { display: flex; gap: 12px; margin-bottom: 18px; flex-wrap: wrap; }
.stat-pill { background: #0d1d2d; border: 1px solid #1e2d3d; border-radius: 8px; padding: 8px 16px; display: flex; align-items: center; gap: 10px; font-size: 13px; color: #cbd5e1; }
.stat-pill-val { font-weight: 700; color: #f8fafc; font-size: 15px; }
.stat-unread .stat-pill-val { color: #f43f5e; }
.stat-replied .stat-pill-val { color: #10b981; }

.messages-empty-box { padding: 56px 24px; text-align: center; background: #0d1d2d; border: 1px solid #1e2d3d; border-radius: 10px; color: #94a3b8; }
.messages-empty-box i { font-size: 32px; color: #64748b; margin-bottom: 12px; }
.messages-empty-box h2 { margin: 0 0 6px; font-size: 18px; color: #f1f5f9; }
.messages-empty-box p { margin: 0; font-size: 13px; }

/* Messages Table */
.messages-table-wrap { background: #0d1d2d; border: 1px solid #1e2d3d; border-radius: 10px; overflow-x: auto; box-shadow: 0 8px 24px rgba(0,0,0,0.3); }
.messages-table { width: 100%; border-collapse: collapse; text-align: left; }
.messages-table th { padding: 13px 16px; font-size: 11px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.06em; color: #94a3b8; background: #0a1724; border-bottom: 1px solid #1e2d3d; }
.messages-table td { padding: 16px 16px; border-bottom: 1px solid #16283b; vertical-align: top; font-size: 13px; color: #cbd5e1; }
.messages-table tr:last-child td { border-bottom: none; }
.messages-table tr.row-unread { background: rgba(225, 29, 72, 0.04); }

/* Badges */
.msg-badge { display: inline-flex; align-items: center; gap: 5px; font-size: 10.5px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.05em; padding: 3px 8px; border-radius: 999px; }
.badge-unread { background: rgba(244, 63, 94, 0.16); color: #fb7185; border: 1px solid rgba(244, 63, 94, 0.35); }
.badge-read { background: rgba(100, 116, 139, 0.16); color: #94a3b8; border: 1px solid rgba(100, 116, 139, 0.3); }
.badge-replied { background: rgba(16, 185, 129, 0.16); color: #34d399; border: 1px solid rgba(16, 185, 129, 0.35); }

/* Sender info */
.msg-sender-col strong { display: block; color: #f8fafc; font-size: 14px; margin-bottom: 3px; }
.sender-email { color: var(--accent, #e83e78); text-decoration: none; font-size: 12px; display: inline-flex; align-items: center; }
.sender-email:hover { text-decoration: underline; }

/* Body and reply box */
.msg-original-text { line-height: 1.55; color: #e2e8f0; font-size: 13.5px; margin-bottom: 8px; }
.admin-reply-box { margin-top: 10px; background: #09131e; border-left: 3px solid #38bdf8; border-radius: 0 6px 6px 0; padding: 10px 14px; font-size: 12.5px; }
.admin-reply-header { display: flex; justify-content: space-between; align-items: center; margin-bottom: 4px; color: #93c5fd; }
.admin-reply-date { font-size: 11px; color: #64748b; }
.admin-reply-text { color: #cbd5e1; line-height: 1.5; }

/* Inline Reply Form */
.inline-reply-container { margin-top: 12px; background: #0a1622; border: 1px solid #1e3a5f; border-radius: 8px; padding: 12px 14px; }
.reply-field-label { display: block; font-size: 12px; font-weight: 600; color: #94a3b8; margin-bottom: 6px; }
.reply-textarea { width: 100%; box-sizing: border-box; background: #070e17; border: 1px solid #1e2d3d; border-radius: 6px; padding: 8px 12px; color: #f8fafc; font: inherit; font-size: 13px; resize: vertical; outline: none; transition: border-color 0.2s; }
.reply-textarea:focus { border-color: var(--primary, #3b82f6); box-shadow: 0 0 0 2px rgba(59, 130, 246, 0.2); }
.reply-form-actions { display: flex; gap: 8px; margin-top: 8px; align-items: center; }

.msg-date-col { white-space: nowrap; color: #8ea0b2; font-size: 12px; }
.msg-action-col { text-align: right; white-space: nowrap; }
.action-buttons-group { display: inline-flex; gap: 4px; align-items: center; }
.msg-delete-btn:hover { border-color: rgba(248, 113, 113, 0.5); color: #fca5a5; }

.btn-emerald { background: #059669; color: #ffffff; border: 1px solid #10b981; }
.btn-emerald:hover { background: #047857; color: #ffffff; }
</style>
