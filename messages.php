<?php
require_once 'config.php';
requireLogin();

$user_id = getCurrentUserId();
$exchange_id = $_GET['exchange_id'] ?? null;

if (!$exchange_id) die("Exchange ID required.");

// Verify access
$stmt = $pdo->prepare("SELECT * FROM exchanges WHERE id = ? AND (sender_id = ? OR receiver_id = ?)");
$stmt->execute([$exchange_id, $user_id, $user_id]);
$exchange = $stmt->fetch();
if (!$exchange) die("Unauthorized or not found.");

$other_user_id = ($exchange['sender_id'] == $user_id) ? $exchange['receiver_id'] : $exchange['sender_id'];
$stmt = $pdo->prepare("SELECT name, profile_image FROM users WHERE id = ?");
$stmt->execute([$other_user_id]);
$other_user = $stmt->fetch();
$other_user_name = $other_user ? $other_user['name'] : 'User';
$other_user_image = $other_user ? $other_user['profile_image'] : null;

// Handle POST actions with CSRF validation
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    validateCsrfToken(); // Enforce CSRF protection across all message/session actions

    // Handle messages
    if (isset($_POST['send_message'])) {
        $msg = trim($_POST['message']);
        if ($msg) {
            $stmt = $pdo->prepare("INSERT INTO messages (exchange_id, sender_id, message) VALUES (?, ?, ?)");
            $stmt->execute([$exchange_id, $user_id, $msg]);
            header("Location: messages.php?exchange_id=$exchange_id");
            exit;
        }
    }

    // Handle Session Proposals / Actions
    if (isset($_POST['propose_session'])) {
        $date = $_POST['date'] ?? '';
        $time = $_POST['time'] ?? '';
        if ($date && $time) {
            $utcData = convertLocalToUtc($date, $time);
            $stmt = $pdo->prepare("INSERT INTO sessions (exchange_id, proposed_by, proposed_date, proposed_time, canonical_start_utc, creator_timezone) VALUES (?, ?, ?, ?, ?, ?)");
            $stmt->execute([$exchange_id, $user_id, $utcData['utc_date'], $utcData['utc_time'], $utcData['canonical_utc'], $utcData['creator_tz']]);
            addNotification($pdo, $other_user_id, getCurrentUserName() . " proposed a session.", "messages.php?exchange_id=$exchange_id");
            header("Location: messages.php?exchange_id=$exchange_id");
            exit;
        }
    }
    
    if (isset($_POST['accept_session'])) {
        $session_id = $_POST['session_id'];
        // Ensure that a user cannot accept their own proposal
        $stmt = $pdo->prepare("UPDATE sessions SET status = 'Confirmed' WHERE id = ? AND exchange_id = ? AND proposed_by != ?");
        $stmt->execute([$session_id, $exchange_id, $user_id]);
        addNotification($pdo, $other_user_id, "Session confirmed!", "messages.php?exchange_id=$exchange_id");
        header("Location: messages.php?exchange_id=$exchange_id");
        exit;
    }
    
    if (isset($_POST['add_link'])) {
        $session_id = $_POST['session_id'];
        $link = trim($_POST['meeting_link']);
        $stmt = $pdo->prepare("UPDATE sessions SET meeting_link = ? WHERE id = ? AND exchange_id = ?");
        $stmt->execute([$link, $session_id, $exchange_id]);
        header("Location: messages.php?exchange_id=$exchange_id");
        exit;
    }
    
    if (isset($_POST['complete_session'])) {
        $session_id = $_POST['session_id'];
        $stmt = $pdo->prepare("UPDATE sessions SET status = 'Completed' WHERE id = ? AND exchange_id = ?");
        $stmt->execute([$session_id, $exchange_id]);
        header("Location: messages.php?exchange_id=$exchange_id");
        exit;
    }
}

// Fetch Messages
$stmt = $pdo->prepare("SELECT * FROM messages WHERE exchange_id = ? ORDER BY created_at ASC");
$stmt->execute([$exchange_id]);
$messages = $stmt->fetchAll();

// Fetch Sessions
$stmt = $pdo->prepare("SELECT * FROM sessions WHERE exchange_id = ? ORDER BY created_at DESC");
$stmt->execute([$exchange_id]);
$sessions = $stmt->fetchAll();

include 'includes/header.php';
?>

<div class="page-header space-between align-center mb-6">
    <div class="flex align-center gap-4">
        <div style="flex-shrink: 0;">
            <?= renderUserAvatar($other_user_image, $other_user_name, 50) ?>
        </div>
        <div>
            <h2 style="margin: 0;">Conversation with <?= htmlspecialchars($other_user_name) ?></h2>
            <span class="badge badge-success mt-2">Active Exchange</span>
        </div>
    </div>
</div>

<div class="chat-wrapper flex gap-6" style="align-items: flex-start;">
    <!-- Chat Area -->
    <div style="flex: 2; min-width: 0;">
        <div class="chat-container">
            <div class="chat-messages">
                <?php if(empty($messages)): ?>
                    <div class="empty-state" style="border: none; background: transparent; padding-top: var(--space-8);">
                        <p>Say hi and introduce yourself to <?= htmlspecialchars($other_user_name) ?>!</p>
                    </div>
                <?php else: ?>
                    <?php foreach($messages as $m): ?>
                        <?php $is_me = ($m['sender_id'] == $user_id); ?>
                        <div class="chat-bubble <?= $is_me ? 'me' : 'them' ?>">
                            <small><?= $is_me ? 'You' : htmlspecialchars($other_user_name) ?> &bull; <?= htmlspecialchars(formatUserTime($m['created_at'])) ?></small>
                            <?= nl2br(htmlspecialchars($m['message'])) ?>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <form method="POST" class="chat-input-area flex gap-4">
                <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                <input type="text" name="message" class="form-control" placeholder="Type a message..." required autocomplete="off" style="flex-grow: 1; border-radius: var(--radius-pill); padding-left: var(--space-4);">
                <button type="submit" name="send_message" class="btn" style="flex-shrink: 0; border-radius: var(--radius-pill); padding-left: var(--space-6); padding-right: var(--space-6);">
                    <svg xmlns="http://www.w3.org/2000/svg" width="18" height="18" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right: 4px;"><line x1="22" y1="2" x2="11" y2="13"></line><polygon points="22 2 15 22 11 13 2 9 22 2"></polygon></svg>
                    Send
                </button>
            </form>
        </div>
    </div>

    <!-- Scheduling Area -->
    <div style="flex: 1; min-width: 300px;">
        <div class="card" style="position: sticky; top: 90px;">
            <h3 class="mb-4 flex align-center gap-2">
                <svg xmlns="http://www.w3.org/2000/svg" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="color: var(--primary)"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                Sessions
            </h3>
            
            <?php if (empty($sessions)): ?>
                <div class="text-center p-4" style="background: var(--bg); border-radius: var(--radius-sm); border: 1px dashed var(--border-hover); padding: var(--space-4); margin-bottom: var(--space-4);">
                    <p class="text-sm text-muted mb-4">No sessions scheduled yet.</p>
                </div>
                <form method="POST">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <h4 class="text-sm mb-2">Propose a new session:</h4>
                    <p class="text-xs text-muted mb-3">Timezone: <strong><?= htmlspecialchars(getUserTimezone()) ?></strong></p>
                    <div class="form-group">
                        <label>Date</label>
                        <input type="date" name="date" class="form-control" required>
                    </div>
                    <div class="form-group">
                        <label>Time</label>
                        <input type="time" name="time" class="form-control" required>
                    </div>
                    <button type="submit" name="propose_session" class="btn w-full">Propose Session</button>
                </form>
            <?php else: ?>
                <div class="flex-col gap-4 mb-6">
                <?php foreach ($sessions as $session): ?>
                    <?php $sTime = formatSessionTimeForViewer($session); ?>
                    <div style="border: 1px solid var(--border); padding: var(--space-4); border-radius: var(--radius-sm); background: var(--surface);">
                        <div class="space-between mb-2">
                            <strong><?= htmlspecialchars($sTime['date_display']) ?></strong>
                            <span class="badge <?= $session['status'] == 'Confirmed' || $session['status'] == 'Completed' ? 'badge-success' : 'badge-warning' ?>"><?= htmlspecialchars($session['status']) ?></span>
                        </div>
                        <p class="text-sm mb-1">Time: <strong><?= htmlspecialchars($sTime['time_display']) ?></strong></p>
                        <?php if (!empty($sTime['dual_display'])): ?>
                            <p class="text-xs text-muted mb-3" style="font-style: italic;"><?= htmlspecialchars($sTime['dual_display']) ?></p>
                        <?php else: ?>
                            <div class="mb-3"></div>
                        <?php endif; ?>
                        
                        <?php if ($session['status'] == 'Proposed'): ?>
                            <?php if ($session['proposed_by'] != $user_id): ?>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="session_id" value="<?= $session['id'] ?>">
                                    <button type="submit" name="accept_session" class="btn btn-success w-full mb-2">Accept Proposal</button>
                                </form>
                                <p class="text-xs text-center text-muted">Suggest another time via chat if needed</p>
                            <?php else: ?>
                                <div class="text-center" style="background: var(--bg); padding: var(--space-2); border-radius: var(--radius-sm); border: 1px solid var(--border-hover);">
                                    <p class="text-xs text-muted mb-0">Waiting for <?= htmlspecialchars($other_user_name) ?> to accept</p>
                                </div>
                            <?php endif; ?>
                        <?php elseif ($session['status'] == 'Confirmed'): ?>
                            <?php if (!$session['meeting_link']): ?>
                                <form method="POST" class="mt-4 border-t pt-4" style="border-top: 1px solid var(--border-hover);">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <label class="text-xs mb-2 text-main">Add Meeting Link (Zoom/Meet)</label>
                                    <input type="hidden" name="session_id" value="<?= $session['id'] ?>">
                                    <input type="url" name="meeting_link" class="form-control mb-2" placeholder="https://..." required>
                                    <button type="submit" name="add_link" class="btn w-full">Save Link</button>
                                </form>
                            <?php else: ?>
                                <div class="mb-4 text-center">
                                    <?php 
                                    $safe_link = $session['meeting_link'];
                                    $link_scheme = parse_url($safe_link, PHP_URL_SCHEME);
                                    if (!in_array(strtolower($link_scheme ?? ''), ['http', 'https'])) {
                                        $safe_link = '#';
                                    }
                                    ?>
                                    <a href="<?= htmlspecialchars($safe_link) ?>" target="_blank" rel="noopener noreferrer" class="btn w-full mb-2" style="background: #2563EB;">
                                        <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" style="margin-right:4px;"><path d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z"/></svg>
                                        Join Meeting
                                    </a>
                                </div>
                                <form method="POST">
                                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                                    <input type="hidden" name="session_id" value="<?= $session['id'] ?>">
                                    <button type="submit" name="complete_session" class="btn btn-outline w-full text-sm" onclick="return confirm('Only mark as completed after the session has finished. Proceed?');">Mark Session Completed</button>
                                </form>
                            <?php endif; ?>
                        <?php elseif ($session['status'] == 'Completed'): ?>
                             <div class="text-center mb-4">
                                <span class="text-xs text-muted">Link was: <?= htmlspecialchars($session['meeting_link']) ?></span>
                             </div>
                             <a href="feedback.php?exchange_id=<?= $exchange_id ?>&reviewee_id=<?= $other_user_id ?>" class="btn btn-outline w-full">Leave Feedback</a>
                        <?php endif; ?>
                    </div>
                <?php endforeach; ?>
                </div>
                
                <form method="POST" style="border-top:1px dashed var(--border); padding-top:var(--space-6);">
                    <input type="hidden" name="csrf_token" value="<?= generateCsrfToken() ?>">
                    <h4 class="text-sm mb-1">Propose another session:</h4>
                    <p class="text-xs text-muted mb-3">Timezone: <strong><?= htmlspecialchars(getUserTimezone()) ?></strong></p>
                    <input type="date" name="date" class="form-control mb-2" required>
                    <input type="time" name="time" class="form-control mb-3" required>
                    <button type="submit" name="propose_session" class="btn btn-outline w-full">Propose Additional</button>
                </form>
            <?php endif; ?>
        </div>
    </div>
</div>

<?php include 'includes/footer.php'; ?>
