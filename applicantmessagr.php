<?php
session_start();
require_once 'db.php';

function formatMessageTimestamp($dateTime) {
    if (empty($dateTime)) {
        return '';
    }

    $timestamp = strtotime($dateTime);
    if ($timestamp === false) {
        return htmlspecialchars($dateTime);
    }

    return date('M j, Y • g:i A', $timestamp);
}

if (!isset($_SESSION['user_id'])) {
    header('Location: Userlogin.php');
    exit();
}

$user_id = (int)$_SESSION['user_id'];

$userResult = $conn->query("SELECT full_name FROM users WHERE id = $user_id");
$userName = $userResult && $userResult->num_rows > 0 ? $userResult->fetch_assoc()['full_name'] : 'Applicant';

$notifications = [];
$companyList = [];
$selectedCompany = trim((string)($_GET['company'] ?? ''));
$selectedConversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
$selectedConversation = null;
$chatMessages = [];
$chatMessageError = '';

$applicationsResult = $conn->query("SELECT a.id, a.job_id, a.status, j.job_title, j.deadline, j.compay_name FROM applications a JOIN jobs j ON a.job_id = j.id WHERE a.user_id = $user_id ORDER BY a.applied_at DESC");
$applications = $applicationsResult ? $applicationsResult->fetch_all(MYSQLI_ASSOC) : [];

foreach ($applications as $application) {
    $notifications[] = [
        'type' => 'application',
        'title' => 'Application Received',
        'body' => 'Your application for "' . $application['job_title'] . '" has been received.',
        'date' => 'Updated recently'
    ];

    if (!empty($application['status'])) {
        $notifications[] = [
            'type' => 'status',
            'title' => 'Application Status',
            'body' => 'Current status for "' . $application['job_title'] . '": ' . $application['status'] . '.',
            'date' => 'Updated recently'
        ];
    }

    if (!empty($application['deadline'])) {
        $deadline = $application['deadline'];
        $today = date('Y-m-d');
        $oneWeekAfterClosing = date('Y-m-d', strtotime($deadline . ' +7 days'));

        if ($oneWeekAfterClosing === $today) {
            $notifications[] = [
                'type' => 'interview',
                'title' => 'Interview Update',
                'body' => 'One week has passed since the closing date for "' . $application['job_title'] . '". Interview updates are now available.',
                'date' => 'Auto reminder'
            ];
        } elseif ($oneWeekAfterClosing < $today) {
            $notifications[] = [
                'type' => 'interview',
                'title' => 'Interview Update',
                'body' => 'The interview schedule for "' . $application['job_title'] . '" is now being processed after the closing date passed.',
                'date' => 'Auto reminder'
            ];
        }
    }

    if ($application['status'] === 'Selected') {
        $notifications[] = [
            'type' => 'shortlist',
            'title' => 'Shortlist Update',
            'body' => 'You have been shortlisted for "' . $application['job_title'] . '".',
            'date' => 'Updated recently'
        ];
    }
}

$companyListResult = $conn->query("
    SELECT a.company_name,
           MAX(a.applied_at) AS last_activity,
           MAX(j.job_title) AS job_title,
           (
               SELECT COUNT(*)
               FROM conversation_messages cm
               JOIN conversations c2 ON c2.id = cm.conversation_id
               WHERE c2.applicant_id = $user_id
                 AND c2.company_name = a.company_name
                 AND cm.sender_type = 'company'
                 AND cm.is_read = 0
           ) AS unread_count
    FROM applications a
    LEFT JOIN jobs j ON j.id = a.job_id
    WHERE a.user_id = $user_id
      AND TRIM(COALESCE(a.company_name, '')) <> ''
    GROUP BY a.company_name
    ORDER BY last_activity DESC, a.company_name ASC
");
$companyList = $companyListResult ? $companyListResult->fetch_all(MYSQLI_ASSOC) : [];

if ($selectedConversationId > 0) {
    $selectedConversationResult = $conn->query("SELECT c.id, c.company_name, c.job_id, j.job_title FROM conversations c JOIN jobs j ON j.id = c.job_id WHERE c.id = $selectedConversationId AND c.applicant_id = $user_id");
    $selectedConversation = $selectedConversationResult ? $selectedConversationResult->fetch_assoc() : null;
    if ($selectedConversation) {
        $selectedCompany = $selectedConversation['company_name'];
    }
}

if ($selectedCompany !== '') {
    $selectedCompanySafe = $conn->real_escape_string($selectedCompany);
    $conversationIdsResult = $conn->query("SELECT id, job_id, created_at FROM conversations WHERE applicant_id = $user_id AND company_name = '$selectedCompanySafe' ORDER BY created_at DESC");
    $conversationIds = $conversationIdsResult ? $conversationIdsResult->fetch_all(MYSQLI_ASSOC) : [];

    if (!empty($conversationIds)) {
        $selectedConversationId = (int)$conversationIds[0]['id'];
        $selectedConversation = $conversationIds[0];
        $selectedConversation['company_name'] = $selectedCompany;
        $conn->query("UPDATE conversation_messages SET is_read = 1 WHERE conversation_id = $selectedConversationId AND sender_type = 'company'");
        $chatMessagesResult = $conn->query("SELECT cm.id, cm.sender_type, cm.sender_id, cm.message, cm.created_at, cm.is_read FROM conversation_messages cm JOIN conversations c ON c.id = cm.conversation_id WHERE c.applicant_id = $user_id AND c.company_name = '$selectedCompanySafe' ORDER BY cm.created_at ASC");
        $chatMessages = $chatMessagesResult ? $chatMessagesResult->fetch_all(MYSQLI_ASSOC) : [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && isset($_POST['company_name'])) {
    $companyNamePost = trim($_POST['company_name']);
    $companyNameSafe = $conn->real_escape_string($companyNamePost);
    $message = trim($_POST['message']);

    if ($message === '') {
        $chatMessageError = 'Please enter a message before sending.';
    } else {
        $threadResult = $conn->query("SELECT id FROM conversations WHERE applicant_id = $user_id AND company_name = '$companyNameSafe' ORDER BY created_at DESC LIMIT 1");
        $threadRow = $threadResult ? $threadResult->fetch_assoc() : null;

        if ($threadRow) {
            $conversationId = (int)$threadRow['id'];
            $messageSafe = $conn->real_escape_string($message);
            $conn->query("INSERT INTO conversation_messages (conversation_id, sender_type, sender_id, message, created_at, is_read) VALUES ($conversationId, 'applicant', $user_id, '$messageSafe', NOW(), 0)");
            header('Location: applicantmessagr.php?company=' . urlencode($companyNamePost));
            exit;
        }

        $chatMessageError = 'This company conversation could not be found.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Applicant Messages</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
    body{background:#f4f7fb;color:#0f172a}
    .page{max-width:1200px;margin:0 auto;padding:24px}
    .top{background:white;padding:20px 24px;border-radius:20px;box-shadow:0 10px 25px rgba(15,23,42,.06);margin-bottom:20px}
    .top h1{font-size:28px;margin-bottom:6px}
    .top p{color:#64748b}
    .layout{display:grid;grid-template-columns:1fr 1.3fr;gap:20px}
    .panel{background:white;padding:20px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.06)}
    .notice{padding:14px;border-radius:14px;border:1px solid #e2e8f0;background:#f8fafc;margin-bottom:12px}
    .notice h4{margin-bottom:6px}
    .notice p{color:#475569;line-height:1.5}
    .chip{display:inline-block;padding:4px 10px;border-radius:999px;font-size:12px;margin-top:8px;background:#e0f2fe;color:#0369a1}
    .conversation-item{padding:12px;border-radius:12px;border:1px solid #e2e8f0;margin-bottom:10px;background:#f8fafc}
    .conversation-item a{color:#0f172a;text-decoration:none;font-weight:600}
    .conversation-meta{display:flex;justify-content:space-between;align-items:center;gap:10px;margin-top:6px}
    .conversation-time{font-size:12px;color:#64748b}
    .unread-badge{background:#dcfce7;color:#166534;padding:3px 8px;border-radius:999px;font-size:12px;font-weight:700}
    .bubble{padding:10px 12px;border-radius:12px;margin-bottom:10px;max-width:75%}
    .bubble.company{background:#2563eb;color:white;margin-left:auto}
    .bubble.applicant{background:#f1f5f9;color:#0f172a}
    .bubble-header{display:flex;justify-content:space-between;gap:12px;font-size:12px;margin-bottom:6px;opacity:0.9}
    .bubble-time{font-size:11px;opacity:0.75}
    .error-message{margin-top:12px;padding:10px 12px;border-radius:10px;background:#fee2e2;color:#991b1b}
    form{display:flex;gap:10px;margin-top:16px}
    textarea{flex:1;padding:10px;border-radius:10px;border:1px solid #cbd5e1;min-height:80px}
    button{padding:10px 14px;border:none;background:#2563eb;color:white;border-radius:10px;cursor:pointer}
    .back-link{display:inline-block;margin-bottom:16px;text-decoration:none;color:#2563eb;font-weight:600}
    @media(max-width:900px){.layout{grid-template-columns:1fr}}
</style>
</head>
<body>
<div class="page">
    <a href="applicant.php" class="back-link"><i class="fa-solid fa-arrow-left"></i> Back to Dashboard</a>
    <div class="top">
        <h1>Messages & Updates</h1>
        <p>Hello <?php echo htmlspecialchars($userName); ?>, here you can view interview updates, application notices, and chat with the company.</p>
    </div>
    <div class="layout">
        <div class="panel">
            <h3>Notifications</h3>
            <?php if(empty($notifications)){ ?>
                <p>No notifications yet.</p>
            <?php } else { foreach($notifications as $item){ ?>
                <div class="notice">
                    <h4><?php echo htmlspecialchars($item['title']); ?></h4>
                    <p><?php echo htmlspecialchars($item['body']); ?></p>
                    <span class="chip"><?php echo htmlspecialchars($item['date']); ?></span>
                </div>
            <?php } } ?>
        </div>
        <div class="panel">
            <h3>Your Conversations</h3>
            <?php if(empty($companyList)){ ?>
                <p>No conversations yet.</p>
            <?php } else { foreach($companyList as $company){ ?>
                <div class="conversation-item">
                    <a href="applicantmessagr.php?company=<?php echo urlencode($company['company_name']); ?>"><?php echo htmlspecialchars($company['company_name']); ?></a>
                    <div class="conversation-meta">
                        <div class="conversation-time"><?php echo htmlspecialchars($company['job_title']); ?> • <?php echo htmlspecialchars(formatMessageTimestamp($company['last_activity'])); ?></div>
                        <?php if ((int)$company['unread_count'] > 0) { ?>
                            <span class="unread-badge"><?php echo (int)$company['unread_count']; ?> unread</span>
                        <?php } ?>
                    </div>
                </div>
            <?php } } ?>

            <?php if($selectedCompany !== '') { ?>
                <div style="margin-top:20px;">
                    <h4>Chat with <?php echo htmlspecialchars($selectedCompany); ?></h4>
                    <?php if (!empty($chatMessages)) { foreach ($chatMessages as $chatRow) { $bubbleClass = $chatRow['sender_type'] === 'company' ? 'company' : 'applicant'; $senderLabel = $chatRow['sender_type'] === 'company' ? htmlspecialchars($selectedCompany) : 'You'; ?>
                        <div class="bubble <?php echo $bubbleClass; ?>">
                            <div class="bubble-header">
                                <span><?php echo $senderLabel; ?></span>
                                <span class="bubble-time"><?php echo htmlspecialchars(formatMessageTimestamp($chatRow['created_at'])); ?></span>
                            </div>
                            <div><?php echo htmlspecialchars($chatRow['message']); ?></div>
                        </div>
                    <?php } } else { ?>
                        <p>No messages in this conversation yet.</p>
                    <?php } ?>
                    <?php if (!empty($chatMessageError)) { ?>
                        <div class="error-message"><?php echo htmlspecialchars($chatMessageError); ?></div>
                    <?php } ?>
                    <form method="POST">
                        <input type="hidden" name="company_name" value="<?php echo htmlspecialchars($selectedCompany); ?>">
                        <input type="hidden" name="conversation_id" value="<?php echo (int)$selectedConversationId; ?>">
                        <textarea name="message" placeholder="Send a message to the company"></textarea>
                        <button type="submit">Send</button>
                    </form>
                </div>
            <?php } ?>
        </div>
    </div>
</div>
<script>
    setInterval(function () {
        if (window.location.search.indexOf('company=') !== -1) {
            window.location.reload();
        }
    }, 15000);
</script>
</body>
</html>
