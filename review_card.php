<?php 
$persistentReviewId = (int)($r['review_id'] ?? 0); 
$likedByCurrentUser = $persistentReviewId && !empty($currentUsername) && $gameController->hasLikedReview($currentUsername, $persistentReviewId);
$reviewComments = ($persistentReviewId > 0 && isset($gameController) && method_exists($gameController, 'getReviewComments')) 
    ? $gameController->getReviewComments($persistentReviewId, $currentUsername ?? null, !empty($isAdminUser)) 
    : array();
?>
<article<?php if ($persistentReviewId > 0): ?> id="review-<?php echo $persistentReviewId; ?>"<?php endif; ?> class="review-card<?php echo !empty($r['is_target_highlight']) ? ' is-target-highlight' : ''; ?>" data-review-id="<?php echo $persistentReviewId; ?>" data-rating="<?php echo (int)$r['rating']; ?>">
    <header class="review-header">
        <div class="review-avatar" aria-hidden="true"><?php echo strtoupper(substr(htmlspecialchars($r['user']), 0, 1)); ?></div>
        <div class="review-author">
            <span class="review-user"><?php echo htmlspecialchars($r['user']); ?></span>
            <span class="review-date"><?php echo htmlspecialchars($r['date']); ?></span>
            <?php if (!empty($r['moderation_reason']) && !empty($isAdminUser)): ?>
                <span class="review-mod-note" style="font-size: 0.72rem; color: #a78bfa; display: block; margin-top: 2px;"><i class="fas fa-robot"></i> AI Note: <?php echo htmlspecialchars($r['moderation_reason']); ?></span>
            <?php endif; ?>
        </div>
        <div class="review-header-right">
            <span class="review-stars">
                <?php for ($i = 1; $i <= (int)$r['rating']; $i++): ?><span class="star star-full">&#9733;</span><?php endfor; ?>
                <?php for ($i = ((int)$r['rating']) + 1; $i <= 5; $i++): ?><span class="star star-empty">&#9733;</span><?php endfor; ?>
            </span>
            <span class="review-status"><?php echo htmlspecialchars($r['status']); ?></span>
            <?php if (!empty($r['is_own_preview'])): ?>
                <span class="review-own-note">Visible only to you</span>
            <?php endif; ?>
        </div>
    </header>
    <h3 class="review-title"><?php echo htmlspecialchars($r['title']); ?></h3>
    <?php $hasSpoiler = !empty($r['spoiler']); ?>
    <div class="review-content-wrap<?php echo $hasSpoiler ? ' is-spoiler-blurred' : ''; ?>">
        <?php if ($hasSpoiler): ?>
            <button type="button" class="review-spoiler-btn" data-reveal-spoiler>
                <i class="fas fa-eye" aria-hidden="true"></i> Spoiler Warning &middot; Reveal Review
            </button>
        <?php endif; ?>
        <p class="review-content-short"><?php echo htmlspecialchars($r['content']); ?></p>
        <p class="review-content-full" style="display:none;"><?php echo htmlspecialchars($r['content']); ?></p>
    </div>
    <div class="review-actions">
        <button type="button" class="btn btn-ghost btn-sm review-toggle">Read More</button>
        <?php if ($persistentReviewId): ?>
            <form method="post" action="index.php?action=toggleReviewLike" class="review-like-form"><input type="hidden" name="review_id" value="<?php echo $persistentReviewId; ?>"><input type="hidden" name="movie_id" value="<?php echo (int)$game['game_id']; ?>"><button type="submit" class="btn btn-ghost btn-sm review-like-persistent <?php echo $likedByCurrentUser ? 'is-liked' : ''; ?>"><i class="<?php echo $likedByCurrentUser ? 'fas' : 'far'; ?> fa-heart"></i> <?php echo $likedByCurrentUser ? 'Liked' : 'Like'; ?> (<?php echo (int)$r['likes']; ?>)</button></form>
            <?php if (!empty($currentUsername)): ?><form method="post" action="index.php?action=addReviewComment" class="review-comment-form"><input type="hidden" name="review_id" value="<?php echo $persistentReviewId; ?>"><input type="hidden" name="movie_id" value="<?php echo (int)$game['game_id']; ?>"><input name="content" maxlength="1000" required placeholder="Write a comment"><button class="btn btn-ghost btn-sm">Comment</button></form><?php endif; ?>

            <?php if (($r['status'] ?? '') === 'Pending' && !empty($isAdminUser)): ?>
                <form method="post" action="index.php?action=acceptReview" class="review-action-form">
                    <input type="hidden" name="review_id" value="<?php echo $persistentReviewId; ?>">
                    <input type="hidden" name="movie_id" value="<?php echo (int)$game['game_id']; ?>">
                    <button type="submit" class="btn btn-primary btn-sm">Accept</button>
                </form>
                <form method="post" action="index.php?action=rejectReview" class="review-action-form">
                    <input type="hidden" name="review_id" value="<?php echo $persistentReviewId; ?>">
                    <input type="hidden" name="movie_id" value="<?php echo (int)$game['game_id']; ?>">
                    <button type="submit" class="btn btn-dark btn-sm">Reject</button>
                </form>
            <?php endif; ?>
        <?php endif; ?>
        <button type="button" class="btn btn-ghost btn-sm" data-review-helpful>Helpful (<?php echo (int)$r['helpful']; ?>)</button>
        <button type="button" class="btn btn-ghost btn-sm" data-review-like>♥ Like (<?php echo (int)$r['likes']; ?>)</button>
        <button type="button" class="btn btn-ghost btn-sm" data-review-report>Report</button>
    </div>
    <?php if (!empty($reviewComments)): ?>
        <div class="review-comments-thread" style="margin-top: 14px; padding-top: 12px; border-top: 1px solid rgba(255, 255, 255, 0.08);">
            <div style="font-size: 0.82rem; font-weight: 600; color: #94a3b8; margin-bottom: 8px; text-transform: uppercase; letter-spacing: 0.5px;">
                <i class="far fa-comments" style="margin-right: 5px;"></i> Discussion (<?php echo count($reviewComments); ?>)
            </div>
            <div class="review-comments-list" style="display: flex; flex-direction: column; gap: 8px;">
                <?php foreach ($reviewComments as $rc): ?>
                    <div class="review-comment-item" style="display: flex; justify-content: space-between; align-items: flex-start; background: rgba(255, 255, 255, 0.03); border: 1px solid rgba(255, 255, 255, 0.05); padding: 8px 12px; border-radius: 6px;">
                        <div style="flex: 1; min-width: 0;">
                            <div style="display: flex; align-items: center; gap: 6px; margin-bottom: 2px;">
                                <strong style="font-size: 0.85rem; color: #38bdf8;"><?php echo htmlspecialchars($rc['username']); ?></strong>
                                <span style="font-size: 0.72rem; color: #64748b;"><?php echo htmlspecialchars(substr($rc['created_at'], 0, 16)); ?></span>
                                <?php if (($rc['status'] ?? '') === 'Pending'): ?>
                                    <span style="font-size: 0.68rem; background: rgba(234, 179, 8, 0.15); color: #eab308; border: 1px solid rgba(234, 179, 8, 0.3); padding: 1px 6px; border-radius: 4px; font-weight: 600;">Pending Moderation</span>
                                <?php endif; ?>
                            </div>
                            <p style="font-size: 0.86rem; color: #e2e8f0; margin: 0; line-height: 1.4; word-break: break-word;"><?php echo htmlspecialchars($rc['content']); ?></p>
                            <?php if (!empty($rc['moderation_reason']) && !empty($isAdminUser)): ?>
                                <small style="display: block; font-size: 0.72rem; color: #a78bfa; margin-top: 4px;"><i class="fas fa-robot"></i> AI Note: <?php echo htmlspecialchars($rc['moderation_reason']); ?></small>
                            <?php endif; ?>
                        </div>
                        <?php if (!empty($isAdminUser)): ?>
                            <div style="display: flex; gap: 4px; margin-left: 10px; flex-shrink: 0;">
                                <?php if (($rc['status'] ?? '') === 'Pending'): ?>
                                    <form method="post" action="index.php?action=approveComment" style="margin: 0;">
                                        <input type="hidden" name="comment_id" value="<?php echo (int)$rc['comment_id']; ?>">
                                        <input type="hidden" name="movie_id" value="<?php echo (int)$game['game_id']; ?>">
                                        <button type="submit" class="btn btn-primary btn-sm" style="padding: 2px 8px; font-size: 0.75rem;" title="Admin: Approve Comment">
                                            <i class="fas fa-check"></i> Approve
                                        </button>
                                    </form>
                                <?php endif; ?>
                                <form method="post" action="index.php?action=deleteReviewComment" style="margin: 0;" onsubmit="return confirm('Are you sure you want to delete this comment?');">
                                    <input type="hidden" name="comment_id" value="<?php echo (int)$rc['comment_id']; ?>">
                                    <input type="hidden" name="movie_id" value="<?php echo (int)$game['game_id']; ?>">
                                    <button type="submit" class="btn btn-ghost btn-sm" style="color: #f87171; padding: 2px 8px; font-size: 0.75rem;" title="Admin: Delete Comment">
                                        <i class="fas fa-trash-can"></i> Delete
                                    </button>
                                </form>
                            </div>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
            </div>
        </div>
    <?php endif; ?>
</article>
