<?php
session_start();
include '../db_connect.php';
require_once dirname(__DIR__) . '/includes/public_not_found.php';

$class_id = intval($_GET['class_id'] ?? 0);
$class_slug = $_GET['class_slug'] ?? '';

// If class_id is missing but class_slug is provided (from SEO URL), fetch class_id
if (!$class_id && !empty($class_slug)) {
    // Try to extract ID if it's class-ID
    if (preg_match('/class-([0-9]+)/i', $class_slug, $matches)) {
        $class_id = intval($matches[1]);
    } else {
        // Search by class name (removing spaces for match)
        $stmt = $conn->prepare("SELECT class_id FROM class WHERE REPLACE(class_name, ' ', '') LIKE ?");
        $searchTerm = "%$class_slug%";
        $stmt->bind_param("s", $searchTerm);
        $stmt->execute();
        $res = $stmt->get_result()->fetch_assoc();
        $class_id = $res['class_id'] ?? 0;
        $stmt->close();
    }
}

if (!$class_id) {
    alh_public_not_found('The requested class test series could not be found.');
}


$stmt = $conn->prepare("SELECT class_name FROM class WHERE class_id = ?");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$res = $stmt->get_result()->fetch_assoc();
if (!$res) {
    alh_public_not_found('The requested class test series could not be found.');
}
$className = $res['class_name'] ?? 'Class';
$stmt->close();

$stmt = $conn->prepare("SELECT book_id, book_name FROM book WHERE class_id = ? ORDER BY book_id ASC");
$stmt->bind_param("i", $class_id);
$stmt->execute();
$result = $stmt->get_result();
$booksData = [];
while ($row = $result->fetch_assoc()) {
    $booksData[] = $row;
}
$stmt->close();

$displayClassName = $className;
$pageTitle = $displayClassName . " Test Series | Ahmad Learning Hub";
$metaDescription = "Prepare for " . $displayClassName . " board exams with our available subject and chapter tests.";
$metaKeywords = $displayClassName . ' board exam preparation, online test papers, past papers, Pakistan board exams';
$assetBase = '../';
$extraHead = '<link rel="stylesheet" href="' . $assetBase . 'css/exam_prep.css">';
include '../header.php';
?>

<div class="main-content container">
    <div class="prep-hero shadow-lg">
        <h1>📖 <?= htmlspecialchars($className) ?> Subject-Wise Practice Tests</h1>
        <p>Choose a subject to browse its available chapters and practice tests.</p>
    </div>

    <div class="selection-section mb-5">
        <h2 class="text-center section-title mb-5">Step 2: Select a Subject</h2>
        <div class="selection-grid">
            <?php foreach ($booksData as $row) { 
                $icon = 'fa-book';
                $bName = strtolower($row['book_name']);
                if (strpos($bName, 'physics') !== false) $icon = 'fa-atom';
                elseif (strpos($bName, 'chemistry') !== false) $icon = 'fa-flask';
                elseif (strpos($bName, 'biology') !== false) $icon = 'fa-dna';
                elseif (strpos($bName, 'math') !== false) $icon = 'fa-calculator';
                elseif (strpos($bName, 'computer') !== false) $icon = 'fa-laptop-code';
                elseif (strpos($bName, 'english') !== false) $icon = 'fa-language';
            ?>
                <div class="prep-card" onclick="selectBook('<?= htmlspecialchars(urlencode(str_replace(' ', '-', $row['book_name']))); ?>')">
                    <i class="fas <?= $icon ?>"></i>
                    <h3><?= htmlspecialchars($row['book_name']); ?></h3>
                    <p>Start <strong>test paper</strong></p>
                </div>
            <?php } ?>
        </div>

        <!-- SEO Blog Section -->
        <article class="seo-blog-section" style="margin-top:40px;padding:24px">
    <h2>Choose a subject for your next test</h2>
    <p>The subject list above leads to available chapters and prepared tests. Pick the book you use in class so your revision follows the right course.</p>
    <h3>Review after each attempt</h3>
    <p>Work without notes, then check the result and revisit the textbook sections behind your mistakes. Keep a short list of topics to practise next.</p>
    <p>These resources support revision. Check the current syllabus and assessment instructions from your school or board before using a test as a full exam paper.</p>
    <p>You can also <a href="/study-material-for-board-exam-preparations">browse study material</a> or <a href="/class-9-and-10-online-mcqs-prepation-test">practise chapter-wise MCQs</a>.</p>
</article>

        <div class="text-center mt-5">
            <a href="<?= $assetBase ?>class-9-10-11-12-test-series-for-board-exams" class="btn btn-outline-secondary" style="border-radius: 12px; padding: 10px 25px;">
                <i class="fas fa-arrow-left"></i> Back to Classes
            </a>
        </div>
    </div>
</div>

<script>
    function selectBook(bookName) {
        // Updated to SEO-friendly URL pattern: class-X-SubjectName-chapterWise-test-series
        window.location.href = '<?= $assetBase ?>class-<?= $class_id ?>-' + bookName + '-chapterwise-test-series-with-solutions';
    }
</script>

<?php include '../footer.php'; ?>
