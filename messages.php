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

$companyName = isset($_SESSION['company_name']) ? $_SESSION['company_name'] : 'Company';
$companyId = isset($_SESSION['company_id']) ? (int)$_SESSION['company_id'] : 0;

if ($companyId <= 0) {
    header('Location: company_login.php?redirect=messages.php');
    exit();
}

$messages = [];
$applicantList = [];
$selectedUserId = isset($_GET['user_id']) ? (int)$_GET['user_id'] : 0;
$selectedConversationId = isset($_GET['conversation_id']) ? (int)$_GET['conversation_id'] : 0;
$selectedConversation = null;
$chatMessages = [];
$chatMessageError = '';

$companyNameSafe = $conn->real_escape_string($companyName);

$jobsResult = $conn->query("SELECT id, job_title, deadline FROM jobs WHERE compay_name = '$companyNameSafe'");
$jobs = $jobsResult ? $jobsResult->fetch_all(MYSQLI_ASSOC) : [];

$today = date('Y-m-d');
foreach ($jobs as $job) {
    $deadline = $job['deadline'];
    if (!empty($deadline) && $deadline < date('Y-m-d', strtotime('+7 days'))) {
        $messages[] = [
            'type' => 'interview',
            'title' => 'Interview Schedule Update',
            'body' => 'The interview window for "' . $job['job_title'] . '" is scheduled to begin one week after the closing date of ' . $deadline . '.',
            'date' => 'Updated automatically'
        ];
    }
}

$appCountResult = $conn->query("SELECT COUNT(*) AS total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe'");
$appCount = $appCountResult ? (int)$appCountResult->fetch_assoc()['total'] : 0;
if ($appCount > 0) {
    $messages[] = [
        'type' => 'application',
        'title' => 'New Application',
        'body' => 'You have ' . $appCount . ' application(s) for your active jobs.',
        'date' => 'Updated automatically'
    ];
}

$shortlistResult = $conn->query("SELECT COUNT(*) AS total FROM applications a JOIN jobs j ON a.job_id = j.id WHERE j.compay_name = '$companyNameSafe' AND a.status = 'Selected'");
$shortlistCount = $shortlistResult ? (int)$shortlistResult->fetch_assoc()['total'] : 0;
if ($shortlistCount > 0) {
    $messages[] = [
        'type' => 'shortlist',
        'title' => 'Shortlist Updated',
        'body' => $shortlistCount . ' applicant(s) are currently shortlisted for your roles.',
        'date' => 'Updated automatically'
    ];
}

$applicantListResult = $conn->query("
    SELECT u.id AS user_id,
           u.full_name,
           MAX(c.created_at) AS last_activity,
           (
               SELECT COUNT(*)
               FROM conversation_messages cm
               JOIN conversations c2 ON c2.id = cm.conversation_id
               WHERE c2.applicant_id = u.id
                 AND c2.company_name = '$companyNameSafe'
                 AND cm.sender_type = 'applicant'
                 AND cm.is_read = 0
           ) AS unread_count,
           (
               SELECT a2.job_id
               FROM applications a2
               JOIN jobs j2 ON j2.id = a2.job_id
               WHERE a2.user_id = u.id
                 AND j2.compay_name = '$companyNameSafe'
               ORDER BY a2.applied_at DESC
               LIMIT 1
           ) AS job_id
    FROM applications a
    JOIN users u ON u.id = a.user_id
    JOIN jobs j ON j.id = a.job_id
    LEFT JOIN conversations c ON c.applicant_id = u.id AND c.company_name = '$companyNameSafe'
    WHERE j.compay_name = '$companyNameSafe'
    GROUP BY u.id, u.full_name
    ORDER BY last_activity DESC, u.full_name ASC
");
$applicantList = $applicantListResult ? $applicantListResult->fetch_all(MYSQLI_ASSOC) : [];

if ($selectedUserId > 0) {
    $selectedUserResult = $conn->query("SELECT id, full_name FROM users WHERE id = $selectedUserId LIMIT 1");
    $selectedUser = $selectedUserResult ? $selectedUserResult->fetch_assoc() : null;

    if ($selectedUser) {
        $conversationIdsResult = $conn->query("SELECT id, job_id, created_at FROM conversations WHERE applicant_id = $selectedUserId AND company_name = '$companyNameSafe' ORDER BY created_at DESC");
        $conversationIds = $conversationIdsResult ? $conversationIdsResult->fetch_all(MYSQLI_ASSOC) : [];

        if (empty($conversationIds)) {
            $applicationJobResult = $conn->query("SELECT a.job_id FROM applications a JOIN jobs j ON j.id = a.job_id WHERE a.user_id = $selectedUserId AND j.compay_name = '$companyNameSafe' ORDER BY a.applied_at DESC LIMIT 1");
            $applicationJob = $applicationJobResult ? $applicationJobResult->fetch_assoc() : null;
            $fallbackJobId = $applicationJob ? (int)$applicationJob['job_id'] : 0;

            if ($fallbackJobId > 0) {
                $conn->query("INSERT INTO conversations (applicant_id, company_name, job_id, created_at) VALUES ($selectedUserId, '$companyNameSafe', $fallbackJobId, NOW())");
                $conversationIds = [[
                    'id' => (int)$conn->insert_id,
                    'job_id' => $fallbackJobId,
                    'created_at' => date('Y-m-d H:i:s')
                ]];
            }
        }

        if (!empty($conversationIds)) {
            $conversationIdList = implode(',', array_map('intval', array_column($conversationIds, 'id')));
            $selectedConversationId = (int)$conversationIds[0]['id'];
            $selectedConversation = [
                'id' => (int)$conversationIds[0]['id'],
                'applicant_id' => $selectedUserId,
                'company_name' => $companyName,
                'job_id' => (int)$conversationIds[0]['job_id'],
                'created_at' => $conversationIds[0]['created_at'],
                'full_name' => $selectedUser['full_name']
            ];

            $conn->query("UPDATE conversation_messages SET is_read = 1 WHERE conversation_id IN ($conversationIdList) AND sender_type = 'applicant'");
            $chatMessagesResult = $conn->query("SELECT cm.id, cm.sender_type, cm.sender_id, cm.message, cm.created_at, cm.is_read FROM conversation_messages cm WHERE cm.conversation_id IN ($conversationIdList) ORDER BY cm.created_at ASC");
            $chatMessages = $chatMessagesResult ? $chatMessagesResult->fetch_all(MYSQLI_ASSOC) : [];
        }
    }
}

if ($selectedConversationId > 0 && empty($selectedConversation)) {
    $selectedConversationResult = $conn->query("SELECT c.id, c.applicant_id, c.company_name, c.job_id, c.created_at, u.full_name FROM conversations c JOIN users u ON u.id = c.applicant_id WHERE c.id = $selectedConversationId AND c.company_name = '$companyNameSafe'");
    $selectedConversation = $selectedConversationResult ? $selectedConversationResult->fetch_assoc() : null;

    if ($selectedConversation) {
        $conn->query("UPDATE conversation_messages SET is_read = 1 WHERE conversation_id = $selectedConversationId AND sender_type = 'applicant'");
        $chatMessagesResult = $conn->query("SELECT cm.id, cm.sender_type, cm.sender_id, cm.message, cm.created_at, cm.is_read FROM conversation_messages cm WHERE cm.conversation_id = $selectedConversationId ORDER BY cm.created_at ASC");
        $chatMessages = $chatMessagesResult ? $chatMessagesResult->fetch_all(MYSQLI_ASSOC) : [];
    }
}

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['message']) && isset($_POST['selected_user_id']) && $companyId > 0) {
    $selectedUserPostId = (int)$_POST['selected_user_id'];
    $message = trim($_POST['message']);

    if ($message === '') {
        $chatMessageError = 'Please enter a message before sending.';
    } else {
        $threadResult = $conn->query("SELECT id FROM conversations WHERE applicant_id = $selectedUserPostId AND company_name = '$companyNameSafe' ORDER BY created_at DESC LIMIT 1");
        $threadRow = $threadResult ? $threadResult->fetch_assoc() : null;

        if (!$threadRow) {
            $applicationJobResult = $conn->query("SELECT a.job_id FROM applications a JOIN jobs j ON j.id = a.job_id WHERE a.user_id = $selectedUserPostId AND j.compay_name = '$companyNameSafe' ORDER BY a.applied_at DESC LIMIT 1");
            $applicationJob = $applicationJobResult ? $applicationJobResult->fetch_assoc() : null;
            $jobId = $applicationJob ? (int)$applicationJob['job_id'] : 0;

            if ($jobId > 0) {
                $conn->query("INSERT INTO conversations (applicant_id, company_name, job_id, created_at) VALUES ($selectedUserPostId, '$companyNameSafe', $jobId, NOW())");
                $threadRow = ['id' => $conn->insert_id];
            }
        }

        if ($threadRow && (int)$threadRow['id'] > 0) {
            $conversationId = (int)$threadRow['id'];
            $messageSafe = $conn->real_escape_string($message);
            $conn->query("INSERT INTO conversation_messages (conversation_id, sender_type, sender_id, message, created_at, is_read) VALUES ($conversationId, 'company', $companyId, '$messageSafe', NOW(), 0)");
            header('Location: messages.php?user_id=' . $selectedUserPostId);
            exit;
        }

        $chatMessageError = 'Unable to create a private conversation for this applicant.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Messages Dashboard</title>
<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.2/css/all.min.css">
<style>
    *{margin:0;padding:0;box-sizing:border-box;font-family:Arial,sans-serif}
    body{display:flex;background:#f4f7fb;color:#0f172a}
    .sidebar{width:250px;height:100vh;background:linear-gradient(180deg,#0f2b5b,#0b1f3f);color:#fff;padding:24px;position:fixed}
    .logo{display:flex;flex-direction:column;align-items:center;text-align:center;margin-bottom:30px}
    .brand-icon{width:54px;height:54px;border-radius:16px;background:#fff;color:#2563eb;display:flex;align-items:center;justify-content:center;font-size:28px;font-weight:700;margin-bottom:10px}
    .logo h2{font-size:24px;margin-bottom:4px}
    .logo p{font-size:13px;color:#cbd5e1}
    .menu{display:flex;flex-direction:column;gap:8px;margin-top:20px}
    .menu a{display:flex;align-items:center;gap:12px;color:#e2e8f0;text-decoration:none;padding:12px 14px;border-radius:12px;transition:0.3s}
    .menu a:hover,.menu a.active{background:rgba(255,255,255,0.15)}
    .main{margin-left:250px;width:calc(100% - 250px);padding:24px}
    .top{margin-bottom:24px;padding:20px 24px;background:white;border-radius:20px;box-shadow:0 12px 30px rgba(15,23,42,.06)}
    .top h1{font-size:28px;margin-bottom:6px}
    .top p{color:#64748b}
    .message-box{background:white;padding:20px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.06)}
    .message{display:flex;gap:16px;align-items:flex-start;background:#f8fafc;padding:16px;border-radius:14px;margin-bottom:14px;border:1px solid #e2e8f0}
    .icon{width:50px;height:50px;border-radius:50%;display:flex;align-items:center;justify-content:center;color:#fff;font-size:20px;flex-shrink:0}
    .blue{background:#2563eb}.green{background:#16a34a}.purple{background:#7c3aed}.orange{background:#f59e0b}
    .message h3{margin-bottom:6px}
    .message p{color:#475569;line-height:1.5}
    .date{margin-top:8px;font-size:13px;color:#94a3b8}
    .chat-layout{display:grid;grid-template-columns:1fr 1.2fr;gap:20px;margin-top:20px}
    .list-panel,.chat-panel{background:white;padding:20px;border-radius:18px;box-shadow:0 10px 25px rgba(15,23,42,.06)}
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
    @media(max-width:900px){.sidebar{width:220px}.main{margin-left:220px;width:calc(100% - 220px)}}
</style>
</head>
<body>
<div class="sidebar">
    <div class="logo">
        <div class="brand-icon">J</div>
        <h2>JobNest</h2>
        <p>Company Portal</p>
    </div>
    <div class="menu">
        <a href="companys.php"><i class="fa-solid fa-house"></i> Overview</a>
        <a href="postjob.php"><i class="fa-solid fa-paper-plane"></i> Post Job</a>
        <a href="messages.php" class="active"><i class="fa-solid fa-message"></i> Messages</a>
        <a href="analtis.php"><i class="fa-solid fa-chart-line"></i> Analytics</a>
        <a href="logout.php"><i class="fa-solid fa-right-from-bracket"></i> Logout</a>
    </div>
</div>
<div class="main">
    <div class="top">
        <h1>Messages & Notifications</h1>
        <p>Stay updated with interview progress and applicant activity for <?php echo htmlspecialchars($companyName); ?>.</p>
    </div>
    <div class="message-box">
        <?php foreach($messages as $item){ ?>
        <div class="message">
            <div class="icon <?php echo $item['type'] === 'interview' ? 'blue' : ($item['type'] === 'application' ? 'green' : ($item['type'] === 'shortlist' ? 'purple' : 'orange')); ?>">
                <i class="fa-solid <?php echo $item['type'] === 'interview' ? 'fa-calendar-check' : ($item['type'] === 'application' ? 'fa-building' : ($item['type'] === 'shortlist' ? 'fa-circle-check' : 'fa-envelope')); ?>"></i>
            </div>
            <div>
                <h3><?php echo htmlspecialchars($item['title']); ?></h3>
                <p><?php echo htmlspecialchars($item['body']); ?></p>
                <div class="date"><?php echo htmlspecialchars($item['date']); ?></div>
            </div>
        </div>
        <?php } ?>
    </div>

    <div class="chat-layout">
        <div class="list-panel">
            <h3>Applicant Conversations</h3>
            <?php if(empty($applicantList)){ ?>
                <p>No conversations yet.</p>
            <?php } else { foreach($applicantList as $applicant){ ?>
                <div class="conversation-item">
                    <a href="messages.php?user_id=<?php echo (int)$applicant['user_id']; ?>"><?php echo htmlspecialchars($applicant['full_name']); ?></a>
                    <div class="conversation-meta">
                        <div class="conversation-time">Job #<?php echo (int)$applicant['job_id']; ?> • <?php echo htmlspecialchars(formatMessageTimestamp($applicant['last_activity'])); ?></div>
                        <?php if ((int)$applicant['unread_count'] > 0) { ?>
                            <span class="unread-badge"><?php echo (int)$applicant['unread_count']; ?> unread</span>
                        <?php } ?>
                    </div>
                </div>
            <?php } } ?>
        </div>
        <div class="chat-panel">
            <?php if($selectedConversation){ ?>
                <h3>Chat with <?php echo htmlspecialchars($selectedConversation['full_name']); ?></h3>
                <?php if (!empty($chatMessages)) { foreach($chatMessages as $chatRow) { $bubbleClass = $chatRow['sender_type'] === 'company' ? 'company' : 'applicant'; $senderLabel = $chatRow['sender_type'] === 'company' ? 'You' : htmlspecialchars($selectedConversation['full_name']); ?>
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
                    <input type="hidden" name="selected_user_id" value="<?php echo (int)$selectedConversation['applicant_id']; ?>">
                    <textarea name="message" placeholder="Reply to applicant"></textarea>
                    <button type="submit">Send</button>
                </form>
            <?php } else { ?>
                <p>Select a conversation to view messages.</p>
            <?php } ?>
        </div>
    </div>
</div>
<script>
    setInterval(function () {
        if (window.location.search.indexOf('user_id=') !== -1) {
            window.location.reload();
        }
    }, 15000);
</script>
</body>
</html>
