<?php
include '../db_connect.php';
require_once __DIR__ . '/../services/GoogleDriveService.php';
require_once __DIR__ . '/../includes/seo.php';
require_once __DIR__ . '/../includes/public_not_found.php';

$driveStatusColumnCheck = $conn->query("SHOW COLUMNS FROM class_notes LIKE 'drive_status'");
if (!$driveStatusColumnCheck || $driveStatusColumnCheck->num_rows === 0) {
    $conn->query("ALTER TABLE class_notes ADD COLUMN drive_status ENUM('available','missing') NOT NULL DEFAULT 'available' AFTER approved_by");
}
$driveDeletedAtColumnCheck = $conn->query("SHOW COLUMNS FROM class_notes LIKE 'drive_deleted_at'");
if (!$driveDeletedAtColumnCheck || $driveDeletedAtColumnCheck->num_rows === 0) {
    $conn->query("ALTER TABLE class_notes ADD COLUMN drive_deleted_at DATETIME DEFAULT NULL AFTER drive_status");
}

if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

function vnSlugify($text) {
    $text = strtolower(trim((string)$text));
    $text = preg_replace('/[^a-z0-9]+/i', '-', $text);
    $text = trim($text, '-');
    return $text !== '' ? $text : 'notes';
}

function vnNoteUrl($assetBase, $note) {
    $subjectSlug = vnSlugify($note['subject'] ?? 'general');
    $titleSlug = vnSlugify($note['title'] ?? 'study-notes');
    return ($assetBase ?? '') . 'class-' . rawurlencode((string)$note['class']) . '-' . $subjectSlug . '-' . $titleSlug;
}

function vnDownloadNoteUrl($assetBase, $note) {
    $parts = ['class-' . (string)($note['class'] ?? '9'), vnSlugify($note['subject'] ?? 'general')];
    if (trim((string)($note['chapter'] ?? '')) !== '') $parts[] = vnSlugify($note['chapter']);
    $parts[] = vnSlugify($note['title'] ?? 'study-notes');
    return ($assetBase ?? '') . 'download-notes/' . implode('-', $parts);
}

function vnEnsureEngagementTables($conn) {
    $viewsColumnCheck = $conn->query("SHOW COLUMNS FROM class_notes LIKE 'views'");
    if (!$viewsColumnCheck || $viewsColumnCheck->num_rows === 0) {
        $conn->query("ALTER TABLE class_notes ADD COLUMN views INT UNSIGNED NOT NULL DEFAULT 0 AFTER rejection_reason");
    }

    $conn->query("CREATE TABLE IF NOT EXISTS class_note_likes (
        id INT AUTO_INCREMENT PRIMARY KEY,
        note_id INT NOT NULL,
        user_id INT NOT NULL,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        UNIQUE KEY unique_note_like (note_id, user_id),
        INDEX idx_note_likes_note (note_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");

    $conn->query("CREATE TABLE IF NOT EXISTS class_note_comments (
        id INT AUTO_INCREMENT PRIMARY KEY,
        note_id INT NOT NULL,
        user_id INT NOT NULL,
        parent_id INT DEFAULT NULL,
        comment_text TEXT NOT NULL,
        is_deleted TINYINT(1) NOT NULL DEFAULT 0,
        created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
        updated_at DATETIME DEFAULT NULL,
        INDEX idx_note_comments_note (note_id, created_at),
        INDEX idx_note_comments_parent (parent_id)
    ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4;");
}

function vnSendReplyEmail($conn, $parentCommentId, $replyText, $replyUserName, $note, $noteAbsoluteUrl) {
    $stmt = $conn->prepare("SELECT u.email, COALESCE(NULLIF(u.name, ''), 'Student') AS name
                            FROM class_note_comments c
                            JOIN users u ON u.id = c.user_id
                            WHERE c.id = ? LIMIT 1");
    $stmt->bind_param('i', $parentCommentId);
    $stmt->execute();
    $recipient = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$recipient || empty($recipient['email']) || !filter_var($recipient['email'], FILTER_VALIDATE_EMAIL)) {
        return false;
    }

    require_once __DIR__ . '/../email/phpmailer_mailer.php';
    try {
        $mail = new PHPMailer\PHPMailer\PHPMailer(true);
        configureMailerSmtp($mail);
        $mail->setFrom(getMailerFromAddress(), getMailerFromName());
        $mail->addAddress($recipient['email'], $recipient['name']);
        $mail->isHTML(true);
        $mail->Subject = 'Someone replied to your comment - Ahmad Learning Hub';
        $safeName = htmlspecialchars($recipient['name'], ENT_QUOTES, 'UTF-8');
        $safeReplyUser = htmlspecialchars($replyUserName, ENT_QUOTES, 'UTF-8');
        $safeTitle = htmlspecialchars($note['title'], ENT_QUOTES, 'UTF-8');
        $safeReply = nl2br(htmlspecialchars($replyText, ENT_QUOTES, 'UTF-8'));
        $safeUrl = htmlspecialchars($noteAbsoluteUrl, ENT_QUOTES, 'UTF-8');
        $mail->Body = '<!doctype html><html><body style="margin:0;background:#f6f8fb;font-family:Arial,sans-serif;color:#172033;">
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="padding:28px 12px;background:#f6f8fb;"><tr><td align="center">
            <table role="presentation" width="620" cellpadding="0" cellspacing="0" style="max-width:620px;background:#ffffff;border-radius:14px;overflow:hidden;border:1px solid #e5e7eb;">
            <tr><td style="background:#1e3a8a;color:#ffffff;padding:24px 28px;"><h1 style="font-size:22px;margin:0;">New reply to your comment</h1></td></tr>
            <tr><td style="padding:26px 28px;">
            <p style="font-size:16px;line-height:1.6;margin:0 0 14px;">Hi ' . $safeName . ',</p>
            <p style="font-size:15px;line-height:1.7;margin:0 0 18px;"><strong>' . $safeReplyUser . '</strong> replied to your comment on <strong>' . $safeTitle . '</strong>.</p>
            <div style="border-left:4px solid #2563eb;background:#eff6ff;padding:14px 16px;border-radius:8px;margin:18px 0;color:#1e3a8a;line-height:1.6;">' . $safeReply . '</div>
            <p style="margin:24px 0;"><a href="' . $safeUrl . '#comments" style="background:#2563eb;color:#ffffff;text-decoration:none;padding:12px 18px;border-radius:8px;font-weight:bold;display:inline-block;">View reply</a></p>
            <p style="font-size:12px;color:#64748b;line-height:1.6;margin:0;">This is an automated notification from Ahmad Learning Hub.</p>
            </td></tr></table></td></tr></table></body></html>';
        $mail->AltBody = "{$replyUserName} replied to your comment on {$note['title']}: {$replyText}\n\nOpen: {$noteAbsoluteUrl}#comments";
        return $mail->send();
    } catch (Throwable $e) {
        error_log('Note reply email error: ' . $e->getMessage());
        return false;
    }
}

vnEnsureEngagementTables($conn);

$noteId = isset($_GET['id']) ? intval($_GET['id']) : 0;
$note = null;

if ($noteId <= 0 && isset($_GET['slug_class'], $_GET['slug_tail'])) {
    $legacyNote = null;
    $slugClass = (string) $_GET['slug_class'];
    $slugTail = (string) $_GET['slug_tail'];
    $slugStmt = $conn->prepare("SELECT * FROM class_notes WHERE class = ? AND status = 'approved' ORDER BY id ASC");
    if ($slugStmt) {
        $slugStmt->bind_param('s', $slugClass);
        $slugStmt->execute();
        $slugResult = $slugStmt->get_result();
        while ($candidate = $slugResult->fetch_assoc()) {
            $candidateTail = vnSlugify($candidate['subject'] ?? 'general') . '-' . vnSlugify($candidate['title'] ?? 'study-notes');
            if ($candidateTail === $slugTail) {
                $note = $candidate;
                break;
            }
            if ($candidateTail . '-' . (int) $candidate['id'] === $slugTail) {
                $legacyNote = $candidate;
            }
        }
        $slugStmt->close();
    }
    $note = $note ?? $legacyNote;
    if ($note) {
        $noteId = (int) $note['id'];
    }
}

if ($noteId <= 0) {
    alh_public_not_found('This study note could not be found.');
}

// Fetch approved note
if (!$note) {
    $stmt = $conn->prepare("SELECT * FROM class_notes WHERE id = ? AND status = 'approved'");
    $stmt->bind_param('i', $noteId);
    $stmt->execute();
    $result = $stmt->get_result();
    $note = $result->fetch_assoc();
    $stmt->close();
}

if (!$note) {
    alh_public_not_found('This study note could not be found.');
}

$publicNotePath = '/' . ltrim(vnNoteUrl('', $note), '/');
$requestedNotePath = '/' . ltrim((string) (parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH) ?: '/'), '/');
$requestedNotePath = rtrim($requestedNotePath, '/') ?: '/';
if ($requestedNotePath !== rtrim($publicNotePath, '/')) {
    header('Location: ' . $publicNotePath, true, 301);
    exit;
}

// Public users should see a stable verified label for administrator material.
// Approval changes only status/approval metadata; user attribution remains the
// original uploader stored in uploader_name.
$isVerifiedNote = strtolower(trim((string) ($note['uploader_type'] ?? ''))) === 'admin';
$publicUploaderName = $isVerifiedNote
    ? 'Verified Notes'
    : trim((string) ($note['uploader_name'] ?? ''));

// Google Drive is the source of truth. Mark stale metadata so an administrator
// can either replace the file or delete the record from the admin page.
if (($note['drive_status'] ?? 'available') === 'missing' || !empty($note['drive_file_id'])) {
    try {
        $fileAvailable = ($note['drive_status'] ?? 'available') !== 'missing';
        if ($fileAvailable) {
            $drive = new GoogleDriveService();
            $fileAvailable = $drive->isFileAvailable((string) $note['drive_file_id']);
        }
        if (!$fileAvailable) {
            $markMissing = $conn->prepare("UPDATE class_notes SET drive_status = 'missing', drive_deleted_at = COALESCE(drive_deleted_at, NOW()) WHERE id = ?");
            if ($markMissing) {
                $markMissing->bind_param('i', $noteId);
                $markMissing->execute();
                $markMissing->close();
            }

            alh_public_not_found('This study note is no longer available. Please browse the other class notes.');
        }
    } catch (Throwable $e) {
        // Do not delete valid metadata because of a transient Drive/API outage.
        error_log('Public note Drive availability check failed: ' . $e->getMessage());
    }
}

// Count a real page open once. POST actions redirect back to the page and are not counted here.
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'GET') {
    $viewStmt = $conn->prepare("UPDATE class_notes SET views = views + 1 WHERE id = ?");
    $viewStmt->bind_param('i', $noteId);
    $viewStmt->execute();
    $viewStmt->close();
    $note['views'] = (int)($note['views'] ?? 0) + 1;
}

$isLoggedIn = isset($_SESSION['user_id']);
$currentUserId = $isLoggedIn ? (int)$_SESSION['user_id'] : 0;
if (empty($_SESSION['note_csrf_token'])) {
    $_SESSION['note_csrf_token'] = bin2hex(random_bytes(32));
}
$noteCsrfToken = $_SESSION['note_csrf_token'];

$protocol = isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on' ? "https" : "http";
$siteUrl = alh_seo_site_url();
$canonicalPath = vnNoteUrl($assetBase ?? '', $note);
$canonicalUrl = $siteUrl . '/' . ltrim($canonicalPath, '/');
$currentUrl = $siteUrl . $_SERVER['REQUEST_URI'];
$loginUrl = ($assetBase ?? '') . 'auth/login.php?redirect=' . urlencode($_SERVER['REQUEST_URI']);
$engagementMessage = '';
$engagementError = '';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $postedToken = $_POST['note_csrf_token'] ?? '';
    $action = $_POST['note_action'] ?? '';

    if (!$isLoggedIn) {
        header('Location: ' . $loginUrl);
        exit;
    }

    if (!hash_equals($noteCsrfToken, $postedToken)) {
        $engagementError = 'Security token expired. Please reload the page and try again.';
    } elseif ($action === 'toggle_like') {
        $likeStmt = $conn->prepare("SELECT id FROM class_note_likes WHERE note_id = ? AND user_id = ? LIMIT 1");
        $likeStmt->bind_param('ii', $noteId, $currentUserId);
        $likeStmt->execute();
        $existingLike = $likeStmt->get_result()->fetch_assoc();
        $likeStmt->close();

        if ($existingLike) {
            $delStmt = $conn->prepare("DELETE FROM class_note_likes WHERE id = ?");
            $delStmt->bind_param('i', $existingLike['id']);
            $delStmt->execute();
            $delStmt->close();
        } else {
            $insStmt = $conn->prepare("INSERT IGNORE INTO class_note_likes (note_id, user_id) VALUES (?, ?)");
            $insStmt->bind_param('ii', $noteId, $currentUserId);
            $insStmt->execute();
            $insStmt->close();
        }
        header('Location: ' . $canonicalPath . '#engagement');
        exit;
    } elseif ($action === 'comment' || $action === 'reply') {
        $commentText = trim($_POST['comment_text'] ?? '');
        $parentId = $action === 'reply' ? max(0, intval($_POST['parent_id'] ?? 0)) : 0;

        if ($commentText === '' || strlen($commentText) > 2000) {
            $engagementError = 'Please write a comment between 1 and 2000 characters.';
        } else {
            if ($parentId > 0) {
                $parentStmt = $conn->prepare("SELECT id FROM class_note_comments WHERE id = ? AND note_id = ? AND parent_id IS NULL AND is_deleted = 0 LIMIT 1");
                $parentStmt->bind_param('ii', $parentId, $noteId);
                $parentStmt->execute();
                $validParent = $parentStmt->get_result()->fetch_assoc();
                $parentStmt->close();
                if (!$validParent) {
                    $parentId = 0;
                }
            }

            if ($parentId > 0) {
                $commentStmt = $conn->prepare("INSERT INTO class_note_comments (note_id, user_id, parent_id, comment_text) VALUES (?, ?, ?, ?)");
                $commentStmt->bind_param('iiis', $noteId, $currentUserId, $parentId, $commentText);
            } else {
                $nullParent = null;
                $commentStmt = $conn->prepare("INSERT INTO class_note_comments (note_id, user_id, parent_id, comment_text) VALUES (?, ?, ?, ?)");
                $commentStmt->bind_param('iiis', $noteId, $currentUserId, $nullParent, $commentText);
            }
            $commentStmt->execute();
            $commentStmt->close();

            if ($parentId > 0) {
                $replyUserName = $_SESSION['name'] ?? $_SESSION['username'] ?? 'A student';
                vnSendReplyEmail($conn, $parentId, $commentText, $replyUserName, $note, $canonicalUrl);
            }

            header('Location: ' . $canonicalPath . '#comments');
            exit;
        }
    }
}

// Fetch related notes from the same class, book/subject, and chapter.
$relatedNotes = [];
$noteChapter = trim((string) ($note['chapter'] ?? ''));
if ($noteChapter !== '') {
    $relStmt = $conn->prepare("SELECT n.id, n.title, n.description, n.subject, n.class, n.chapter, n.mime_type, n.views,
                                      COALESCE(l.like_count, 0) AS like_count,
                                      COALESCE(c.comment_count, 0) AS comment_count
                               FROM class_notes n
                               LEFT JOIN (SELECT note_id, COUNT(*) AS like_count FROM class_note_likes GROUP BY note_id) l ON l.note_id = n.id
                               LEFT JOIN (SELECT note_id, COUNT(*) AS comment_count FROM class_note_comments WHERE is_deleted = 0 GROUP BY note_id) c ON c.note_id = n.id
                               WHERE n.status = 'approved' AND n.drive_status = 'available' AND n.class = ? AND n.subject = ? AND n.chapter = ? AND n.id != ?
                               ORDER BY n.created_at DESC LIMIT 8");
    $relStmt->bind_param('sssi', $note['class'], $note['subject'], $noteChapter, $noteId);
} else {
    $relStmt = $conn->prepare("SELECT n.id, n.title, n.description, n.subject, n.class, n.chapter, n.mime_type, n.views,
                                      COALESCE(l.like_count, 0) AS like_count,
                                      COALESCE(c.comment_count, 0) AS comment_count
                               FROM class_notes n
                               LEFT JOIN (SELECT note_id, COUNT(*) AS like_count FROM class_note_likes GROUP BY note_id) l ON l.note_id = n.id
                               LEFT JOIN (SELECT note_id, COUNT(*) AS comment_count FROM class_note_comments WHERE is_deleted = 0 GROUP BY note_id) c ON c.note_id = n.id
                               WHERE n.status = 'approved' AND n.drive_status = 'available' AND n.class = ? AND n.subject = ? AND (n.chapter IS NULL OR n.chapter = '') AND n.id != ?
                               ORDER BY n.created_at DESC LIMIT 8");
    $relStmt->bind_param('ssi', $note['class'], $note['subject'], $noteId);
}
$relStmt->execute();
$relResult = $relStmt->get_result();
while ($row = $relResult->fetch_assoc()) {
    $relatedNotes[] = $row;
}
$relStmt->close();

// Class labels
$classLabels = [
    '9'  => 'Class 9 (Matric Part 1)',
    '10' => 'Class 10 (Matric Part 2)',
    '11' => 'Class 11 (Intermediate Part 1)',
    '12' => 'Class 12 (Intermediate Part 2)'
];
$classLabel = $classLabels[$note['class']] ?? "Class {$note['class']}";
$classShort = "Class {$note['class']}";

// File type helpers
function vnGetFileTypeLabel($mime) {
    if (str_contains($mime, 'pdf')) return 'PDF Document';
    if (str_contains($mime, 'presentation') || str_contains($mime, 'powerpoint')) return 'PowerPoint Presentation';
    if (str_contains($mime, 'word') || str_contains($mime, 'document')) return 'Word Document';
    if (str_contains($mime, 'image/png')) return 'PNG Image';
    if (str_contains($mime, 'image/jpeg')) return 'JPEG Image';
    if (str_contains($mime, 'image/webp')) return 'WebP Image';
    if (str_contains($mime, 'image')) return 'Image File';
    return 'Document';
}

function vnGetFileTypeBadge($mime) {
    if (str_contains($mime, 'pdf')) return 'PDF';
    if (str_contains($mime, 'presentation') || str_contains($mime, 'powerpoint')) return 'PPT';
    if (str_contains($mime, 'word') || str_contains($mime, 'document')) return 'DOCX';
    if (str_contains($mime, 'image/png')) return 'PNG';
    if (str_contains($mime, 'image/jpeg')) return 'JPG';
    if (str_contains($mime, 'image/webp')) return 'WEBP';
    if (str_contains($mime, 'image')) return 'IMG';
    return 'FILE';
}

function vnFormatSize($bytes) {
    if ($bytes >= 1073741824) return number_format($bytes / 1073741824, 2) . ' GB';
    if ($bytes >= 1048576) return number_format($bytes / 1048576, 2) . ' MB';
    if ($bytes >= 1024) return number_format($bytes / 1024, 2) . ' KB';
    return $bytes . ' bytes';
}

$fileTypeLabel = vnGetFileTypeLabel($note['mime_type']);
$fileTypeBadge = vnGetFileTypeBadge($note['mime_type']);
$fileSize = vnFormatSize($note['file_size']);
$uploadDate = date('F j, Y', strtotime($note['created_at']));
$subjectText = trim((string) ($note['subject'] ?? '')) ?: 'General';
$chapterText = trim((string) ($note['chapter'] ?? ''));
$noteTitleText = trim((string) ($note['title'] ?? 'Study notes'));
$subjectName = $subjectText !== '' ? htmlspecialchars($subjectText, ENT_QUOTES, 'UTF-8') : 'General';
$chapterName = $chapterText !== '' ? htmlspecialchars($chapterText, ENT_QUOTES, 'UTF-8') : '';
$noteTitle = htmlspecialchars($noteTitleText, ENT_QUOTES, 'UTF-8');
$noteDescriptionText = trim((string) ($note['description'] ?? ''));
$noteDesc = $noteDescriptionText !== ''
    ? $noteDescriptionText
    : "Free {$classShort} {$subjectText} study notes for board exam preparation.";

// SEO
$pageTitle = "{$noteTitleText} - {$classShort} {$subjectText} Notes | Ahmad Learning Hub";
$fallbackPageDescription = "View and study {$noteTitleText} for {$classLabel}. Free {$subjectText}" . ($chapterText ? " {$chapterText}" : "") . " {$fileTypeLabel} notes for Punjab board exam preparation. Download free study materials.";
$pageDescription = $noteDescriptionText !== '' ? $noteDescriptionText : $fallbackPageDescription;
$metaKeywords = "{$classShort} notes, {$subjectText} notes, {$classLabel} study material, " . ($chapterText ? "{$chapterText} notes, " : '') . "board exam preparation, Punjab board notes, free study material, {$classShort} {$subjectText} {$fileTypeBadge}, matric notes, intermediate notes, online notes Pakistan";

$documentLd = [
    '@context' => 'https://schema.org',
    '@type' => ['DigitalDocument', 'LearningResource'],
    'name' => $noteTitleText,
    'headline' => $noteTitleText,
    'description' => $noteDesc,
    'url' => $canonicalUrl,
    'encodingFormat' => (string) $note['mime_type'],
    'datePublished' => date('Y-m-d', strtotime($note['created_at'])),
    'inLanguage' => 'en',
    'isAccessibleForFree' => true,
    'learningResourceType' => 'Study notes',
    'educationalLevel' => $classLabel,
    'keywords' => $metaKeywords,
    'audience' => [
        '@type' => 'EducationalAudience',
        'educationalRole' => 'student',
        'audienceType' => 'students preparing for board examinations',
    ],
    'provider' => [
        '@type' => 'Organization',
        'name' => 'Ahmad Learning Hub',
        'url' => $siteUrl,
    ],
    'about' => [
        '@type' => 'Course',
        'name' => trim($classShort . ' ' . $subjectText),
    ],
    'mainEntityOfPage' => [
        '@type' => 'WebPage',
        '@id' => $canonicalUrl,
    ],
];
$breadcrumbLd = [
    '@context' => 'https://schema.org',
    '@type' => 'BreadcrumbList',
    'itemListElement' => [
        ['@type' => 'ListItem', 'position' => 1, 'name' => 'Home', 'item' => $siteUrl],
        ['@type' => 'ListItem', 'position' => 2, 'name' => 'Class Notes', 'item' => $siteUrl . '/class-notes'],
        ['@type' => 'ListItem', 'position' => 3, 'name' => $classShort, 'item' => $siteUrl . '/class-' . rawurlencode((string) $note['class']) . '-notes'],
        ['@type' => 'ListItem', 'position' => 4, 'name' => $noteTitleText, 'item' => $canonicalUrl],
    ],
];

// Google Drive embed URL
$embedUrl = "https://drive.google.com/file/d/" . urlencode($note['drive_file_id']) . "/preview";

$likeCount = 0;
$commentCount = 0;
$userLiked = false;
$likeCountStmt = $conn->prepare("SELECT COUNT(*) AS total FROM class_note_likes WHERE note_id = ?");
$likeCountStmt->bind_param('i', $noteId);
$likeCountStmt->execute();
$likeCount = (int)($likeCountStmt->get_result()->fetch_assoc()['total'] ?? 0);
$likeCountStmt->close();

if ($isLoggedIn) {
    $userLikeStmt = $conn->prepare("SELECT id FROM class_note_likes WHERE note_id = ? AND user_id = ? LIMIT 1");
    $userLikeStmt->bind_param('ii', $noteId, $currentUserId);
    $userLikeStmt->execute();
    $userLiked = (bool)$userLikeStmt->get_result()->fetch_assoc();
    $userLikeStmt->close();
}

$comments = [];
$commentStmt = $conn->prepare("SELECT c.*, COALESCE(NULLIF(u.name, ''), NULLIF(u.email, ''), 'Student') AS user_name
                               FROM class_note_comments c
                               JOIN users u ON u.id = c.user_id
                               WHERE c.note_id = ? AND c.is_deleted = 0
                               ORDER BY COALESCE(c.parent_id, c.id) ASC, c.parent_id ASC, c.created_at ASC");
$commentStmt->bind_param('i', $noteId);
$commentStmt->execute();
$commentResult = $commentStmt->get_result();
while ($row = $commentResult->fetch_assoc()) {
    $commentCount++;
    if (empty($row['parent_id'])) {
        $row['replies'] = [];
        $comments[(int)$row['id']] = $row;
    } elseif (isset($comments[(int)$row['parent_id']])) {
        $comments[(int)$row['parent_id']]['replies'][] = $row;
    }
}
$commentStmt->close();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once dirname(__DIR__) . '/includes/google_analytics.php'; ?>
    <?php include_once dirname(__DIR__) . '/includes/favicons.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <title><?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="keywords" content="<?= htmlspecialchars($metaKeywords, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="author" content="Ahmad Learning Hub">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">

    <meta property="og:site_name" content="Ahmad Learning Hub">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">
    <meta property="og:type" content="article">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:card" content="summary">
    <meta name="twitter:title" content="<?= htmlspecialchars($pageTitle, ENT_QUOTES, 'UTF-8') ?>">
    <meta name="twitter:description" content="<?= htmlspecialchars($pageDescription, ENT_QUOTES, 'UTF-8') ?>">

    <link rel="stylesheet" href="<?= $assetBase ?>css/main.css">
    <link rel="stylesheet" href="<?= $assetBase ?>css/notes.css">
<!-- JSON-LD Structured Data -->
    <script type="application/ld+json">
    <?= json_encode($documentLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    </script>
    <script type="application/ld+json">
    <?= json_encode($breadcrumbLd, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>
    </script>

    <style>
        :root {
            --vn-primary: #6366f1;
            --vn-primary-dark: #4f46e5;
            --vn-primary-glow: rgba(99, 102, 241, 0.12);
            --vn-accent: #38bdf8;
            --vn-bg: #f1f3f6;
            --vn-bg-card: #ffffff;
            --vn-bg-card-solid: #ffffff;
            --vn-surface: #f9fafc;
            --vn-border: rgba(0, 0, 0, 0.08);
            --vn-text: #4a5568;
            --vn-text-muted: #6c757d;
            --vn-text-heading: #2c3e50;
            --vn-success: #27ae60;
            --vn-radius: 16px;
            --vn-radius-sm: 10px;
        }

        .vn-page {
            background: var(--vn-bg);
            min-height: 100vh;
            font-family: 'Inter', system-ui, -apple-system, sans-serif;
            color: var(--vn-text);
        }

        .vn-container {
            max-width: 1360px;
            margin: 0 auto;
            padding: 0 1.5rem;
        }

        /* Breadcrumbs */
        .vn-breadcrumbs {
            padding: 1.25rem 0;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            flex-wrap: wrap;
            font-size: 0.85rem;
            color: var(--vn-text-muted);
        }
        .vn-breadcrumbs a {
            color: var(--vn-text-muted);
            text-decoration: none;
            transition: color 0.2s;
        }
        .vn-breadcrumbs a:hover { color: var(--vn-primary); }
        .vn-breadcrumbs .vn-bc-sep {
            display: flex;
            align-items: center;
            opacity: 0.4;
        }
        .vn-breadcrumbs .vn-bc-current {
            color: var(--vn-text-heading);
            font-weight: 600;
        }

        /* Layout */
        .vn-layout {
            display: grid;
            grid-template-columns: 1fr 340px;
            gap: 2rem;
            padding-bottom: 3rem;
        }

        /* Iframe Viewer */
        .vn-viewer {
            background: var(--vn-bg-card-solid);
            border-radius: var(--vn-radius);
            border: 1px solid var(--vn-border);
            overflow: hidden;
            position: relative;
        }
        .vn-viewer-header {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem 1.5rem;
            background: #f9fafc;
            border-bottom: 1px solid var(--vn-border);
        }
        .vn-viewer-title {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 700;
            font-size: 1rem;
            color: var(--vn-text-heading);
        }
        .vn-viewer-title svg {
            width: 20px;
            height: 20px;
            color: var(--vn-primary);
            flex-shrink: 0;
        }
        .vn-note-intro {
            margin-bottom: 1.5rem;
            padding: 1.75rem 2rem;
            background: var(--vn-bg-card-solid);
            border: 1px solid var(--vn-border);
            border-radius: var(--vn-radius);
        }
        .vn-note-intro h1 {
            margin: 0 0 0.75rem;
            color: var(--vn-text-heading);
            font-size: clamp(1.65rem, 3vw, 2.35rem);
            line-height: 1.2;
            font-weight: 800;
        }
        .vn-note-description {
            margin: 0;
            color: var(--vn-text-muted);
            font-size: 1rem;
            line-height: 1.8;
            white-space: pre-line;
        }
        .vn-download-cta {
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 0.85rem;
            width: 100%;
            min-height: 76px;
            margin: -0.35rem 0 1.5rem;
            padding: 1rem 1.5rem;
            border: 0;
            border-radius: 16px;
            background: linear-gradient(115deg, #4338ca, #2563eb 58%, #0284c7);
            color: #fff;
            box-shadow: 0 12px 28px rgba(37, 99, 235, .2);
            text-decoration: none;
            font-size: clamp(1.05rem, 2.3vw, 1.3rem);
            font-weight: 800;
            transition: transform .18s ease, box-shadow .18s ease;
        }
        .vn-download-cta:hover { transform: translateY(-2px); box-shadow: 0 16px 32px rgba(37, 99, 235, .26); }
        .vn-download-cta:focus-visible { outline: 3px solid #0ea5e9; outline-offset: 3px; }
        .vn-download-cta svg { width: 26px; height: 26px; flex-shrink: 0; }
        .vn-file-badge {
            display: inline-flex;
            align-items: center;
            gap: 0.35rem;
            padding: 0.3rem 0.75rem;
            border-radius: 50px;
            font-size: 0.72rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: var(--vn-primary-glow);
            color: var(--vn-primary);
            border: 1px solid rgba(99, 102, 241, 0.2);
        }
        .vn-iframe-wrap {
            position: relative;
            width: 100%;
            padding-bottom: 75%;
            background: #000;
        }
        .vn-iframe-wrap iframe {
            position: absolute;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            border: none;
        }
        .vn-iframe-loading {
            position: absolute;
            inset: 0;
            display: flex;
            flex-direction: column;
            align-items: center;
            justify-content: center;
            background: #fff;
            z-index: 2;
            transition: opacity 0.5s;
        }
        .vn-iframe-loading.loaded { opacity: 0; pointer-events: none; }
        .vn-spinner {
            width: 40px;
            height: 40px;
            border: 3px solid #e2e8f0;
            border-top-color: var(--vn-primary);
            border-radius: 50%;
            animation: vnSpin 0.8s linear infinite;
            margin-bottom: 1rem;
        }
        @keyframes vnSpin { to { transform: rotate(360deg); } }
        .vn-iframe-loading span {
            font-size: 0.85rem;
            color: var(--vn-text-muted);
        }

        /* Sidebar */
        .vn-sidebar { display: flex; flex-direction: column; gap: 1.5rem; }

        .vn-info-card {
            background: var(--vn-bg-card-solid);
            border: 1px solid var(--vn-border);
            border-radius: var(--vn-radius);
            overflow: hidden;
        }
        .vn-info-card-header {
            padding: 1.25rem 1.5rem;
            background: linear-gradient(135deg, rgba(99,102,241,0.12) 0%, rgba(56,189,248,0.08) 100%);
            border-bottom: 1px solid var(--vn-border);
        }
        .vn-info-card-header h2 {
            font-size: 0.92rem;
            font-weight: 700;
            color: var(--vn-text-heading);
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin: 0;
        }
        .vn-info-card-header h2 svg {
            width: 18px;
            height: 18px;
            color: var(--vn-primary);
        }
        .vn-info-card-body { padding: 1.25rem 1.5rem; }

        .vn-meta-row {
            display: flex;
            align-items: flex-start;
            gap: 0.75rem;
            padding: 0.85rem 0;
            border-bottom: 1px solid var(--vn-border);
        }
        .vn-meta-row:last-child { border-bottom: none; }
        .vn-meta-icon {
            width: 36px;
            height: 36px;
            border-radius: var(--vn-radius-sm);
            display: flex;
            align-items: center;
            justify-content: center;
            flex-shrink: 0;
        }
        .vn-meta-icon svg { width: 18px; height: 18px; }
        .vn-meta-icon.class { background: #dbeafe; color: #2563eb; }
        .vn-meta-icon.subject { background: #dcfce7; color: #16a34a; }
        .vn-meta-icon.chapter { background: #fef3c7; color: #d97706; }
        .vn-meta-icon.type { background: #f3e8ff; color: #9333ea; }
        .vn-meta-icon.size { background: #fce7f3; color: #db2777; }
        .vn-meta-icon.date { background: #e0e7ff; color: #4f46e5; }
        .vn-meta-icon.user { background: #ccfbf1; color: #0d9488; }
        .vn-meta-label {
            font-size: 0.72rem;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            color: var(--vn-text-muted);
            margin-bottom: 0.15rem;
        }
        .vn-meta-value {
            font-size: 0.92rem;
            font-weight: 600;
            color: var(--vn-text-heading);
        }

        /* Tags */
        .vn-tags { display: flex; flex-wrap: wrap; gap: 0.4rem; padding: 1rem 1.5rem; }
        .vn-tag {
            padding: 0.3rem 0.7rem;
            border-radius: 6px;
            font-size: 0.72rem;
            font-weight: 600;
            background: rgba(99, 102, 241, 0.1);
            color: var(--vn-primary);
            border: 1px solid rgba(99, 102, 241, 0.15);
        }

        /* Related notes use square, scan-friendly cards like the class notes listing. */
        .vn-related-grid { display:grid; grid-template-columns:repeat(auto-fill,minmax(205px,1fr)); gap:1rem; }
        .vn-related-card {
            display:flex; flex-direction:column; min-width:0; aspect-ratio:1/1; box-sizing:border-box;
            padding:1.1rem; border:1px solid var(--vn-border); border-radius:14px;
            background:linear-gradient(160deg,#fff,#f8faff); color:var(--vn-text);
            text-decoration:none; transition:transform .18s ease,border-color .18s ease,box-shadow .18s ease;
        }
        .vn-related-card:hover { transform:translateY(-3px); border-color:rgba(99,102,241,.38); box-shadow:0 12px 24px rgba(30,41,59,.09); }
        .vn-related-card:focus-visible { outline:3px solid #6366f1; outline-offset:3px; }
        .vn-related-card-top { display:flex; align-items:center; justify-content:space-between; gap:.6rem; }
        .vn-related-icon { width:42px; height:42px; display:grid; place-items:center; flex-shrink:0; border-radius:12px; background:linear-gradient(135deg,var(--vn-primary),#8b5cf6); color:#fff; }
        .vn-related-icon svg { width:20px; height:20px; }
        .vn-related-badge { padding:.28rem .55rem; border-radius:999px; background:var(--vn-primary-glow); color:var(--vn-primary-dark); font-size:.66rem; font-weight:800; text-transform:uppercase; }
        .vn-related-title { margin:.95rem 0 .4rem; color:var(--vn-text-heading); font-size:.98rem; font-weight:800; line-height:1.35; display:-webkit-box; -webkit-line-clamp:3; -webkit-box-orient:vertical; overflow:hidden; }
        .vn-related-sub { color:var(--vn-text-muted); font-size:.75rem; line-height:1.45; display:-webkit-box; -webkit-line-clamp:2; -webkit-box-orient:vertical; overflow:hidden; }
        .vn-related-stats { display:flex; align-items:center; gap:.8rem; flex-wrap:wrap; margin-top:auto; padding-top:.75rem; border-top:1px solid var(--vn-border); color:var(--vn-text-muted); font-size:.72rem; }
        .vn-related-stats span { display:inline-flex; align-items:center; gap:.25rem; }
        .vn-related-stats svg { width:14px; height:14px; }
        .vn-related-stats .likes { color:#e11d48; }
        .vn-related-section {
            margin-top: 2rem;
            padding: 2rem;
            background: var(--vn-bg-card-solid);
            border: 1px solid var(--vn-border);
            border-radius: var(--vn-radius);
        }
        .vn-related-section h2 {
            margin: 0 0 0.55rem;
            color: var(--vn-text-heading);
            font-size: 1.35rem;
            font-weight: 800;
        }
        .vn-related-section > p {
            margin: 0 0 1rem;
            color: var(--vn-text-muted);
            line-height: 1.7;
        }
        /* SEO Content Section */
        .vn-seo-section {
            margin-top: 2rem;
            padding: 2.5rem;
            background: var(--vn-bg-card-solid);
            border: 1px solid var(--vn-border);
            border-radius: var(--vn-radius);
        }
        .vn-seo-section h2 {
            font-size: 1.4rem;
            font-weight: 800;
            color: var(--vn-text-heading);
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
        }
        .vn-seo-section h2 svg { width: 24px; height: 24px; color: var(--vn-primary); }
        .vn-seo-section h3 {
            font-size: 1.1rem;
            font-weight: 700;
            color: var(--vn-text-heading);
            margin: 1.5rem 0 0.75rem;
        }
        .vn-seo-section p {
            color: var(--vn-text-muted);
            line-height: 1.8;
            font-size: 0.95rem;
            margin-bottom: 0.75rem;
        }
        .vn-seo-section ul {
            list-style: none;
            padding: 0;
            margin: 0.75rem 0;
        }
        .vn-seo-section ul li {
            position: relative;
            padding: 0.4rem 0 0.4rem 1.5rem;
            color: var(--vn-text-muted);
            font-size: 0.92rem;
            line-height: 1.6;
        }
        .vn-seo-section ul li::before {
            content: '';
            position: absolute;
            left: 0;
            top: 0.75rem;
            width: 6px;
            height: 6px;
            border-radius: 50%;
            background: var(--vn-primary);
        }

        .vn-engagement {
            margin-top: 1.5rem;
            background: var(--vn-bg-card-solid);
            border: 1px solid var(--vn-border);
            border-radius: var(--vn-radius);
            padding: 1.35rem;
        }
        .vn-engagement-head {
            display: flex;
            justify-content: space-between;
            gap: 1rem;
            flex-wrap: wrap;
            align-items: center;
            margin-bottom: 1rem;
        }
        .vn-engagement-title {
            margin: 0;
            color: var(--vn-text-heading);
            font-size: 1.05rem;
            font-weight: 800;
        }
        .vn-engagement-actions {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        .vn-social-actions {
            display: flex;
            align-items: center;
            gap: 0.35rem;
            flex-wrap: wrap;
            padding: 0.7rem 0;
            border-top: 1px solid #eef2f7;
            border-bottom: 1px solid #eef2f7;
        }
        .vn-action-btn {
            border: 1px solid #dbe1ea;
            background: #fff;
            color: #344256;
            border-radius: 8px;
            padding: 0.58rem 0.85rem;
            font-weight: 700;
            font-size: 0.84rem;
            cursor: pointer;
            display: inline-flex;
            align-items: center;
            gap: 0.45rem;
            text-decoration: none;
        }
        .vn-action-btn svg {
            width: 18px;
            height: 18px;
            flex-shrink: 0;
        }
        .vn-social-btn {
            border: 0;
            background: transparent;
            color: #475569;
            padding: 0.55rem 0.7rem;
            border-radius: 8px;
        }
        .vn-social-btn:hover { background: #f1f5f9; color: #1d4ed8; }
        .vn-social-btn.liked { color: #e11d48; background: #fff1f2; }
        .vn-social-btn strong { font-size: 0.84rem; }
        .vn-comments-panel {
            display: none;
            padding-top: 1rem;
        }
        .vn-comments-panel.open { display: block; }
        .vn-action-btn.primary,
        .vn-action-btn.liked {
            background: #2563eb;
            border-color: #2563eb;
            color: #fff;
        }
        .vn-share-row {
            display: grid;
            grid-template-columns: 1fr auto;
            gap: 0.55rem;
            margin-bottom: 1rem;
        }
        .vn-share-row input {
            border: 1px solid #dbe1ea;
            border-radius: 8px;
            padding: 0.65rem 0.75rem;
            min-width: 0;
            color: #475569;
        }
        .vn-comment-form textarea {
            width: 100%;
            min-height: 90px;
            resize: vertical;
            border: 1px solid #dbe1ea;
            border-radius: 10px;
            padding: 0.8rem;
            font-family: inherit;
            color: #172033;
            box-sizing: border-box;
        }
        .vn-comment-list {
            margin-top: 1.25rem;
            display: flex;
            flex-direction: column;
            gap: 0.8rem;
        }
        .vn-comment {
            border: 1px solid #e6ebf2;
            border-radius: 10px;
            padding: 0.95rem;
            background: #fbfcfe;
        }
        .vn-comment.reply {
            margin-left: 1.25rem;
            background: #fff;
            border-left: 3px solid #2563eb;
        }
        .vn-comment-meta {
            display: flex;
            justify-content: space-between;
            gap: 0.75rem;
            flex-wrap: wrap;
            color: #64748b;
            font-size: 0.78rem;
            margin-bottom: 0.4rem;
        }
        .vn-comment-meta strong {
            color: #172033;
            font-size: 0.86rem;
        }
        .vn-comment-text {
            white-space: pre-wrap;
            line-height: 1.65;
            color: #334155;
            font-size: 0.92rem;
            margin: 0 0 0.65rem;
        }
        .vn-reply-form {
            display: none;
            margin-top: 0.65rem;
        }
        .vn-reply-form.open {
            display: block;
        }
        .vn-reply-form textarea {
            min-height: 70px;
        }
        .vn-login-note {
            background: #eff6ff;
            color: #1e3a8a;
            border: 1px solid #bfdbfe;
            border-radius: 10px;
            padding: 0.9rem 1rem;
            line-height: 1.55;
            margin: 1rem 0;
        }
        .vn-flash {
            padding: 0.8rem 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-weight: 700;
        }
        .vn-flash.error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            color: #991b1b;
        }

        /* Back link */
        .vn-back-link {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.75rem 1.5rem;
            background: #fff;
            border: 2px solid #e2e8f0;
            border-radius: var(--vn-radius-sm);
            color: var(--vn-text);
            text-decoration: none;
            font-weight: 600;
            font-size: 0.88rem;
            transition: all 0.25s;
            margin-top: 2rem;
            margin-bottom: 2rem;
        }
        .vn-back-link:hover {
            background: rgba(99, 102, 241, 0.1);
            border-color: var(--vn-primary);
            color: var(--vn-primary);
        }
        .vn-back-link svg { width: 16px; height: 16px; }

        /* Responsive */
        @media (max-width: 960px) {
            .vn-layout {
                grid-template-columns: 1fr;
            }
            .vn-sidebar { order: -1; }
            .vn-iframe-wrap { padding-bottom: 80%; }
        }
        @media (max-width: 640px) {
            .vn-container { padding: 0 1rem; }
            .vn-layout { gap: 1rem; }
            .vn-iframe-wrap { padding-bottom: 135%; min-height: 520px; }
            .vn-note-intro, .vn-related-section { padding: 1.25rem; }
            .vn-related-grid { grid-template-columns:repeat(2,minmax(0,1fr)); gap:.7rem; }
            .vn-related-card { padding:.8rem; }
            .vn-download-cta { min-height:66px; padding:.9rem 1rem; text-align:center; }
            .vn-seo-section { padding: 1.5rem; }
            .vn-viewer-header { padding: 0.85rem 1rem; align-items: flex-start; gap: 0.75rem; }
            .vn-viewer-title { font-size: 0.9rem; line-height: 1.35; }
            .vn-share-row { grid-template-columns: 1fr; }
            .vn-engagement { padding: 1rem; }
            .vn-engagement-actions { width: 100%; }
            .vn-action-btn { justify-content: center; flex: 1 1 auto; }
            .vn-comment.reply { margin-left: 0.55rem; }
            .vn-breadcrumbs { font-size: 0.78rem; }
        }

        /* Animation */
        .vn-fade-in {
            animation: vnFadeIn 0.5s ease-out both;
        }
        @keyframes vnFadeIn {
            from { opacity: 0; transform: translateY(12px); }
            to { opacity: 1; transform: translateY(0); }
        }
    </style>
</head>
<body class="vn-page">
    <?php include '../header.php'; ?>

    <div class="main-content">
        <div class="vn-container">
            <!-- Breadcrumbs -->
            <nav class="vn-breadcrumbs vn-fade-in" aria-label="Breadcrumb navigation">
                <a href="<?= $assetBase ?>">
                    <svg viewBox="0 0 20 20" fill="currentColor" width="16" height="16"><path d="M10.707 2.293a1 1 0 00-1.414 0l-7 7a1 1 0 001.414 1.414L4 10.414V17a1 1 0 001 1h2a1 1 0 001-1v-2a1 1 0 011-1h2a1 1 0 011 1v2a1 1 0 001 1h2a1 1 0 001-1v-6.586l.293.293a1 1 0 001.414-1.414l-7-7z"/></svg>
                    Home
                </a>
                <span class="vn-bc-sep"><svg viewBox="0 0 20 20" fill="currentColor" width="14" height="14"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg></span>
                <a href="<?= $assetBase ?>class-notes">Class Notes</a>
                <span class="vn-bc-sep"><svg viewBox="0 0 20 20" fill="currentColor" width="14" height="14"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg></span>
                <a href="<?= $assetBase ?>class-<?= rawurlencode((string) $note['class']) ?>-notes"><?= $classShort ?></a>
                <span class="vn-bc-sep"><svg viewBox="0 0 20 20" fill="currentColor" width="14" height="14"><path fill-rule="evenodd" d="M7.293 14.707a1 1 0 010-1.414L10.586 10 7.293 6.707a1 1 0 011.414-1.414l4 4a1 1 0 010 1.414l-4 4a1 1 0 01-1.414 0z" clip-rule="evenodd"/></svg></span>
                <span class="vn-bc-current"><?= $noteTitle ?></span>
            </nav>

            <!-- Main Layout -->
            <div class="vn-layout">
                <!-- Viewer Column -->
                <div class="vn-fade-in" style="animation-delay: 0.1s">
                    <section class="vn-note-intro" aria-labelledby="note-title">
                        <h1 id="note-title"><?= $noteTitle ?></h1>
                        <p class="vn-note-description"><?= nl2br(htmlspecialchars($noteDesc, ENT_QUOTES, 'UTF-8')) ?></p>
                    </section>
                    <a class="vn-download-cta" href="<?= htmlspecialchars(vnDownloadNoteUrl($assetBase, $note), ENT_QUOTES, 'UTF-8') ?>" aria-label="Download <?= $noteTitle ?> for <?= htmlspecialchars($classShort . ' ' . $subjectText, ENT_QUOTES, 'UTF-8') ?>">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4"/><path d="m7 10 5 5 5-5"/><path d="M12 15V3"/></svg>
                        <span>Download These Notes — Free</span>
                    </a>

                    <div class="vn-viewer">
                        <div class="vn-viewer-header">
                            <div class="vn-viewer-title">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/><line x1="16" y1="13" x2="8" y2="13"/><line x1="16" y1="17" x2="8" y2="17"/><polyline points="10 9 9 9 8 9"/></svg>
                                <?= $noteTitle ?>
                            </div>
                            <span class="vn-file-badge">
                                <svg viewBox="0 0 16 16" fill="currentColor" width="12" height="12"><path d="M4 0a2 2 0 00-2 2v12a2 2 0 002 2h8a2 2 0 002-2V4.5L9.5 0H4zm5.5 1.5v3h3"/></svg>
                                <?= $fileTypeBadge ?>
                            </span>
                        </div>
                        <div class="vn-iframe-wrap">
                            <div class="vn-iframe-loading" id="vnLoading">
                                <div class="vn-spinner"></div>
                                <span>Loading document preview...</span>
                            </div>
                            <iframe
                                src="<?= htmlspecialchars($embedUrl) ?>"
                                allowfullscreen
                                title="<?= $noteTitle ?> - <?= $classShort ?> <?= $subjectName ?> Study Material Preview"
                                onload="document.getElementById('vnLoading').classList.add('loaded')"
                            ></iframe>
                        </div>
                    </div>

                    <section class="vn-engagement" id="engagement">
                        <div class="vn-engagement-head">
                            <h2 class="vn-engagement-title">Engage with this study material</h2>
                            <a class="vn-action-btn" href="<?= htmlspecialchars($note['drive_url']) ?>" target="_blank" rel="noopener">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 3h7v7"/><path d="M10 14L21 3"/><path d="M21 14v5a2 2 0 01-2 2H5a2 2 0 01-2-2V5a2 2 0 012-2h5"/></svg>
                                Open File
                            </a>
                        </div>

                        <div class="vn-social-actions" aria-label="Note engagement actions">
                            <form method="POST" style="margin:0;">
                                <input type="hidden" name="note_action" value="toggle_like">
                                <input type="hidden" name="note_csrf_token" value="<?= htmlspecialchars($noteCsrfToken) ?>">
                                <button type="submit" class="vn-action-btn vn-social-btn <?= $userLiked ? 'liked' : '' ?>" aria-label="<?= $userLiked ? 'Unlike' : 'Like' ?> this note">
                                    <svg viewBox="0 0 24 24" fill="<?= $userLiked ? 'currentColor' : 'none' ?>" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 8.6c0 5.5-8.8 10.4-8.8 10.4S3.2 14.1 3.2 8.6A4.6 4.6 0 017.8 4c1.4 0 2.8.7 4.2 2 1.4-1.3 2.8-2 4.2-2a4.6 4.6 0 014.6 4.6z"/></svg>
                                    <span><?= $userLiked ? 'Liked' : 'Like' ?></span>
                                    <strong><?= $likeCount ?></strong>
                                </button>
                            </form>
                            <button type="button" class="vn-action-btn vn-social-btn" onclick="toggleComments(true)" aria-controls="commentsPanel" aria-expanded="false">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 01-9 8.5 9.8 9.8 0 01-4-.8L3 21l1.8-4.5A8.2 8.2 0 013 11.5 8.5 8.5 0 0112 3a8.5 8.5 0 019 8.5z"/></svg>
                                <span>Comments</span>
                                <strong><?= $commentCount ?></strong>
                            </button>
                            <button type="button" class="vn-action-btn vn-social-btn" onclick="shareNote()" aria-label="Share this note">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="18" cy="5" r="3"/><circle cx="6" cy="12" r="3"/><circle cx="18" cy="19" r="3"/><path d="M8.6 13.5l6.8 4M15.4 6.5l-6.8 4"/></svg>
                                <span>Share</span>
                            </button>
                        </div>

                        <div id="commentsPanel" class="vn-comments-panel<?= $engagementError ? ' open' : '' ?>">
                            <h2 class="vn-engagement-title" id="comments" style="margin-bottom:1rem;">Comments (<?= $commentCount ?>)</h2>
                            <?php if ($engagementError): ?>
                                <div class="vn-flash error"><?= htmlspecialchars($engagementError) ?></div>
                            <?php endif; ?>

                        <?php if ($isLoggedIn): ?>
                            <form method="POST" class="vn-comment-form">
                                <input type="hidden" name="note_action" value="comment">
                                <input type="hidden" name="note_csrf_token" value="<?= htmlspecialchars($noteCsrfToken) ?>">
                                <textarea name="comment_text" maxlength="2000" required placeholder="Ask a question or share a useful study tip..."></textarea>
                                <div style="display:flex;justify-content:flex-end;margin-top:0.6rem;">
                                    <button type="submit" class="vn-action-btn primary">Post Comment</button>
                                </div>
                            </form>
                        <?php else: ?>
                            <div class="vn-login-note">
                                <a href="<?= htmlspecialchars($loginUrl) ?>">Log in</a> to like this note, ask a question, or reply to another student.
                            </div>
                        <?php endif; ?>

                        <div class="vn-comment-list">
                            <?php if (empty($comments)): ?>
                                <p class="vn-comment-text" style="margin:0;color:#64748b;">No comments yet. Start the discussion for this study material.</p>
                            <?php endif; ?>
                            <?php foreach ($comments as $comment): ?>
                                <article class="vn-comment">
                                    <div class="vn-comment-meta">
                                        <strong><?= htmlspecialchars($comment['user_name']) ?></strong>
                                        <span><?= date('M d, Y h:i A', strtotime($comment['created_at'])) ?></span>
                                    </div>
                                    <p class="vn-comment-text"><?= htmlspecialchars($comment['comment_text']) ?></p>
                                    <?php if ($isLoggedIn): ?>
                                        <button type="button" class="vn-action-btn" onclick="toggleReplyForm(<?= (int)$comment['id'] ?>)">Reply</button>
                                        <form method="POST" class="vn-comment-form vn-reply-form" id="reply-form-<?= (int)$comment['id'] ?>">
                                            <input type="hidden" name="note_action" value="reply">
                                            <input type="hidden" name="parent_id" value="<?= (int)$comment['id'] ?>">
                                            <input type="hidden" name="note_csrf_token" value="<?= htmlspecialchars($noteCsrfToken) ?>">
                                            <textarea name="comment_text" maxlength="2000" required placeholder="Write a professional reply..."></textarea>
                                            <div style="display:flex;justify-content:flex-end;margin-top:0.6rem;">
                                                <button type="submit" class="vn-action-btn primary">Send Reply</button>
                                            </div>
                                        </form>
                                    <?php endif; ?>

                                    <?php foreach ($comment['replies'] as $reply): ?>
                                        <article class="vn-comment reply">
                                            <div class="vn-comment-meta">
                                                <strong><?= htmlspecialchars($reply['user_name']) ?></strong>
                                                <span><?= date('M d, Y h:i A', strtotime($reply['created_at'])) ?></span>
                                            </div>
                                            <p class="vn-comment-text"><?= htmlspecialchars($reply['comment_text']) ?></p>
                                        </article>
                                    <?php endforeach; ?>
                                </article>
                            <?php endforeach; ?>
                        </div>
                        </div>
                    </section>

                    <?php if (!empty($relatedNotes)): ?>
                    <section class="vn-related-section vn-fade-in" aria-labelledby="related-notes-title">
                        <h2 id="related-notes-title">More <?= $subjectName ?> Notes<?= $chapterName ? ' from ' . $chapterName : ' from This Chapter' ?></h2>
                        <p>Explore other <?= $classShort ?> <?= $subjectName ?> notes from the same chapter for additional revision and practice.</p>
                        <div class="vn-related-grid">
                            <?php foreach ($relatedNotes as $rel): ?>
                            <a href="<?= htmlspecialchars(vnNoteUrl($assetBase, $rel), ENT_QUOTES, 'UTF-8') ?>" class="vn-related-card">
                                <div class="vn-related-card-top">
                                    <span class="vn-related-icon" aria-hidden="true"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 0 0-2 2v16a2 2 0 0 0 2 2h12a2 2 0 0 0 2-2V8z"/><path d="M14 2v6h6"/><path d="M8 13h8M8 17h8"/></svg></span>
                                    <span class="vn-related-badge"><?= htmlspecialchars(vnGetFileTypeBadge($rel['mime_type']), ENT_QUOTES, 'UTF-8') ?></span>
                                </div>
                                <span class="vn-related-title"><?= htmlspecialchars($rel['title'], ENT_QUOTES, 'UTF-8') ?></span>
                                <span class="vn-related-sub"><?= htmlspecialchars($rel['subject'] ?? '', ENT_QUOTES, 'UTF-8') ?><?= !empty($rel['chapter']) ? ' · ' . htmlspecialchars($rel['chapter'], ENT_QUOTES, 'UTF-8') : '' ?></span>
                                <span class="vn-related-stats" aria-label="<?= number_format((int)$rel['views']) ?> views, <?= number_format((int)$rel['like_count']) ?> likes, <?= number_format((int)$rel['comment_count']) ?> comments">
                                    <span title="Views"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12z"/><circle cx="12" cy="12" r="3"/></svg><?= number_format((int)$rel['views']) ?></span>
                                    <span class="likes" title="Likes"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20.8 8.6c0 5.5-8.8 10.4-8.8 10.4S3.2 14.1 3.2 8.6A4.6 4.6 0 0 1 7.8 4c1.4 0 2.8.7 4.2 2 1.4-1.3 2.8-2 4.2-2a4.6 4.6 0 0 1 4.6 4.6z"/></svg><?= number_format((int)$rel['like_count']) ?></span>
                                    <span title="Comments"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 11.5a8.4 8.4 0 0 1-9 8.5 9.8 9.8 0 0 1-4-.8L3 21l1.8-4.5A8.2 8.2 0 0 1 3 11.5 8.5 8.5 0 0 1 12 3a8.5 8.5 0 0 1 9 8.5z"/></svg><?= number_format((int)$rel['comment_count']) ?></span>
                                </span>
                            </a>
                            <?php endforeach; ?>
                        </div>
                    </section>
                    <?php endif; ?>

                    <!-- SEO Content Section -->
                    <section class="vn-seo-section vn-fade-in" style="animation-delay: 0.3s">
                        <h2>
                            <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M2 3h6a4 4 0 014 4v14a3 3 0 00-3-3H2z"/><path d="M22 3h-6a4 4 0 00-4 4v14a3 3 0 013-3h7z"/></svg>
                            About <?= $noteTitle ?> for <?= $classShort ?> <?= $subjectName ?>
                        </h2>
                        <p>
                            <?= nl2br(htmlspecialchars($noteDesc, ENT_QUOTES, 'UTF-8')) ?>
                        </p>
                        <p>
                            This free <?= strtolower($fileTypeLabel) ?> is intended for <?= $classLabel ?> students studying <?= $subjectName ?><?= $chapterName ? ' and reviewing ' . $chapterName : '' ?>. Use the note to revise the topic named in the title, follow the material in the document, and open the related notes below when you need more practice from the same chapter.
                        </p>

                        <h3>Key Features of This Study Material</h3>
                        <ul>
                            <li>Topic-focused <?= $classShort ?> <?= $subjectName ?> material<?= $chapterName ? " for {$chapterName}" : "" ?></li>
                            <li>The exact note title and description are shown above for quick answer-engine context</li>
                            <li>Free to access in <?= $fileTypeLabel ?> format for reading and revision</li>
                            <li>Related notes from the same chapter are listed below when available</li>
                        </ul>

                        <h3>How to Use These <?= $subjectName ?> Notes Effectively</h3>
                        <p>
                            Start by reading through the material once to understand the overall concepts. Then, focus on important definitions, 
                            formulas, and key points. Practice writing short and long answers based on these notes. For MCQ preparation, 
                            you can also use our <a href="<?= $assetBase ?>class-<?= $note['class'] ?>-all-subjects-mcqs-with-explanations" style="color: var(--vn-primary);">free online MCQ practice tests</a> 
                            for <?= $classShort ?>.
                        </p>

                        <?php if (!empty($chapterName)): ?>
                        <h3>About <?= $chapterName ?></h3>
                        <p>
                            This chapter is an important part of the <?= $classShort ?> <?= $subjectName ?> curriculum. 
                            Understanding the concepts covered in <?= $chapterName ?> is essential for scoring well in both objective and subjective portions of the board examination.
                            These notes cover all the important topics, definitions, and solved exercises from this chapter.
                        </p>
                        <?php endif; ?>
                    </section>

                    <a href="<?= $assetBase ?>class-<?= rawurlencode((string) $note['class']) ?>-notes" class="vn-back-link">
                        <svg viewBox="0 0 20 20" fill="currentColor"><path fill-rule="evenodd" d="M9.707 16.707a1 1 0 01-1.414 0l-6-6a1 1 0 010-1.414l6-6a1 1 0 011.414 1.414L5.414 9H17a1 1 0 110 2H5.414l4.293 4.293a1 1 0 010 1.414z" clip-rule="evenodd"/></svg>
                        Back to <?= $classShort ?> Notes
                    </a>
                </div>

                <!-- Sidebar -->
                <aside class="vn-sidebar vn-fade-in" style="animation-delay: 0.2s">
                    <!-- Note Details -->
                    <div class="vn-info-card">
                        <div class="vn-info-card-header">
                            <h2>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"/><line x1="12" y1="16" x2="12" y2="12"/><line x1="12" y1="8" x2="12.01" y2="8"/></svg>
                                Document Details
                            </h2>
                        </div>
                        <div class="vn-info-card-body">
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon class">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M22 10v6M2 10l10-5 10 5-10 5z"/><path d="M6 12v5c3 3 12 3 12 0v-5"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">Class</div>
                                    <div class="vn-meta-value"><?= htmlspecialchars($classLabel) ?></div>
                                </div>
                            </div>
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon subject">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M4 19.5A2.5 2.5 0 016.5 17H20"/><path d="M6.5 2H20v20H6.5A2.5 2.5 0 014 19.5v-15A2.5 2.5 0 016.5 2z"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">Subject</div>
                                    <div class="vn-meta-value"><?= $subjectName ?></div>
                                </div>
                            </div>
                            <?php if (!empty($chapterName)): ?>
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon chapter">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M14 2H6a2 2 0 00-2 2v16a2 2 0 002 2h12a2 2 0 002-2V8z"/><polyline points="14 2 14 8 20 8"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">Chapter</div>
                                    <div class="vn-meta-value"><?= $chapterName ?></div>
                                </div>
                            </div>
                            <?php endif; ?>
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon type">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="2" width="20" height="20" rx="2.18" ry="2.18"/><line x1="7" y1="2" x2="7" y2="22"/><line x1="17" y1="2" x2="17" y2="22"/><line x1="2" y1="12" x2="22" y2="12"/><line x1="2" y1="7" x2="7" y2="7"/><line x1="2" y1="17" x2="7" y2="17"/><line x1="17" y1="7" x2="22" y2="7"/><line x1="17" y1="17" x2="22" y2="17"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">File Type</div>
                                    <div class="vn-meta-value"><?= $fileTypeLabel ?></div>
                                </div>
                            </div>
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon size">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15v4a2 2 0 01-2 2H5a2 2 0 01-2-2v-4"/><polyline points="17 8 12 3 7 8"/><line x1="12" y1="3" x2="12" y2="15"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">File Size</div>
                                    <div class="vn-meta-value"><?= $fileSize ?></div>
                                </div>
                            </div>
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon date">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"/><line x1="16" y1="2" x2="16" y2="6"/><line x1="8" y1="2" x2="8" y2="6"/><line x1="3" y1="10" x2="21" y2="10"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">Published</div>
                                    <div class="vn-meta-value"><?= $uploadDate ?></div>
                                </div>
                            </div>
                            <?php if ($publicUploaderName !== ''): ?>
                            <div class="vn-meta-row">
                                <div class="vn-meta-icon user">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M20 21v-2a4 4 0 00-4-4H8a4 4 0 00-4 4v2"/><circle cx="12" cy="7" r="4"/></svg>
                                </div>
                                <div>
                                    <div class="vn-meta-label">Uploaded By</div>
                                    <div class="vn-meta-value"><?= htmlspecialchars($publicUploaderName) ?></div>
                                </div>
                            </div>
                            <?php endif; ?>
                        </div>
                        <div class="vn-tags">
                            <span class="vn-tag"><?= $classShort ?></span>
                            <span class="vn-tag"><?= $subjectName ?></span>
                            <?php if ($chapterName): ?>
                                <span class="vn-tag"><?= $chapterName ?></span>
                            <?php endif; ?>
                            <span class="vn-tag"><?= $fileTypeBadge ?></span>
                            <span class="vn-tag">Free</span>
                            <span class="vn-tag">Board Exam</span>
                        </div>
                    </div>

                    <div class="vn-info-card">
                        <div class="vn-info-card-header">
                            <h2>
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21 15a2 2 0 01-2 2H7l-4 4V5a2 2 0 012-2h14a2 2 0 012 2z"/></svg>
                                Notes Description
                            </h2>
                        </div>
                        <div class="vn-info-card-body">
                            <p style="margin:0;color:#475569;line-height:1.75;font-size:.92rem;">
                                <?= nl2br(htmlspecialchars($noteDesc, ENT_QUOTES, 'UTF-8')) ?>
                            </p>
                        </div>
                    </div>

                </aside>
            </div>
        </div>
    </div>

    <?php include '../footer.php'; ?>
    <script>
    function toggleComments(shouldScroll) {
        const panel = document.getElementById('commentsPanel');
        const button = document.querySelector('[aria-controls="commentsPanel"]');
        if (!panel) return;
        const isOpen = panel.classList.toggle('open');
        if (button) button.setAttribute('aria-expanded', isOpen ? 'true' : 'false');
        if (isOpen && shouldScroll) panel.scrollIntoView({ behavior: 'smooth', block: 'start' });
    }

    function shareNote() {
        const url = <?= json_encode($canonicalUrl) ?>;
        if (navigator.share) {
            navigator.share({ title: <?= json_encode($note['title']) ?>, url: url }).catch(() => {});
            return;
        }
        if (navigator.clipboard && navigator.clipboard.writeText) {
            navigator.clipboard.writeText(url).then(() => alert('Note link copied.'));
            return;
        }
        window.prompt('Copy this note link:', url);
    }

    if (window.location.hash === '#comments') {
        toggleComments(false);
    }

    function toggleReplyForm(commentId) {
        const form = document.getElementById('reply-form-' + commentId);
        if (form) {
            form.classList.toggle('open');
            const textarea = form.querySelector('textarea');
            if (form.classList.contains('open') && textarea) {
                textarea.focus();
            }
        }
    }
    </script>
</body>
</html>
