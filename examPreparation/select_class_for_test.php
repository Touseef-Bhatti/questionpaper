<?php
session_start();
include '../db_connect.php';
require_once '../middleware/SubscriptionCheck.php';

$level = $_GET['level'] ?? '';

// SEO Titles based on level
$pageTitle = "Board Exam Preparation Portal Ahmad Learning Hub";
$metaDesc = "Exam practice for Class 9, 10, 11, and 12. Get solved past papers, important questions, and take online test papers for all subjects.";

if ($level === 'School') {
    $pageTitle = "Class 9 & 10 Matric Board Exam Preparation Online Test Papers";
    $metaDesc = "Prepare for Class 9 and 10 Matric board exams with Ahmad Learning Hub. Access solved past papers, important questions, and online test papers for all school subjects.";
} elseif ($level === 'College') {
    $pageTitle = "Class 11 & 12 Intermediate Board Exam Preparation Online Test Papers";
    $metaDesc = "Browse Class 11 and 12 subjects and available chapter tests for Intermediate revision. Choose practice material that matches your course.";
} else {
    $pageTitle = "Class 9-10-11-12 Board Exam Preparation & Online Test Papers";
    $metaDesc = "Find exam practice for Class 9, 10, 11, and 12. Download past papers, take online test papers, and prepare for board exams.";
}

// --- Caching Logic ---
require_once '../services/CacheManager.php';
$cacheManager = new CacheManager();
$cacheKey = "select_class_list";
$cachedData = $cacheManager->get($cacheKey);

if ($cachedData && is_array($cachedData)) {
    $classesData = $cachedData;
} else {
    $classQuery = "SELECT class_id, class_name FROM class ORDER BY class_id ASC";
    $classResult = $conn->query($classQuery);
    $classesData = [];

    while ($row = $classResult->fetch_assoc()) {
        $classesData[] = $row;
    }
    
    // Store in cache for 24 hours
    $cacheManager->setex($cacheKey, 86400, $classesData);
}

$isPremium = false;
if (isset($_SESSION['user_id'])) {
    $subscription = getSubscriptionInfo();
    $isPremium = $subscription ? $subscription['is_premium'] : false;
}

$assetBase = '../';
$metaDescription = $metaDesc;
$metaKeywords = 'board exam preparation, online test papers, Class 9, Class 10, Class 11, Class 12, Pakistan board exams';
$extraHead = '<link rel="stylesheet" href="' . $assetBase . 'css/exam_prep.css">';
include '../header.php';
?>

<div class="main-content container">
    <div class="prep-hero shadow-lg">
        <h1>Board Exam Practice and Test Series</h1>
        <p>Your journey to academic excellence starts here. Select your class to access curated practice tests, past papers, and AI-generated assessments.</p>
    </div>

    <div class="selection-section mb-5">
        <h2 class="text-center mb-5" style="font-family: 'Outfit', sans-serif; font-weight: 800; color: #0f172a;">Step 1: Choose Your Class</h2>
        <div class="selection-grid">
            <?php foreach ($classesData as $row) { 
                $icon = 'fa-user-graduate';
                if (strpos($row['class_name'], '9') !== false) $icon = 'fa-school';
                if (strpos($row['class_name'], '10') !== false) $icon = 'fa-school';
                if (strpos($row['class_name'], '11') !== false) $icon = 'fa-university';
                if (strpos($row['class_name'], '12') !== false) $icon = 'fa-university';
            ?>
                <div class="prep-card" onclick="selectClass(<?= $row['class_id']; ?>, '<?= htmlspecialchars(strtolower(str_replace(' ', '', $row['class_name']))); ?>')">
                    <i class="fas <?= $icon ?>"></i>
                    <h3><?= htmlspecialchars($row['class_name']); ?></h3>
                    <p>Access subject tests</p>
                </div>
            <?php } ?>
        </div>
    </div>

    <?php
    // Dynamic variables for SEO content customization
    $eduLevelTitle = ($level === 'School') ? 'Matric (Class 9 & 10)' : (($level === 'College') ? 'Intermediate (Class 11 & 12)' : 'Matric & Inter (Class 9-12)');
    $eduType = ($level === 'School') ? 'school' : 'college';
    $targetClasses = ($level === 'School') ? 'Class 9 and 10' : (($level === 'College') ? 'Class 11 and 12' : 'Class 9, 10, 11, and 12');
    ?>
    <!-- Premium Long-Form SEO Content Section -->
    <article class="seo-blog-section" style="margin-top:40px;padding:24px">
    <h2>Choose a class for exam practice</h2>
    <p>Choose your class above to browse subjects and the tests available for them. Start with a chapter you have studied, then use a wider selection for revision.</p>
    <h3>Review after each attempt</h3>
    <p>Work without notes, then check the result and revisit the textbook sections behind your mistakes. Keep a short list of topics to practise next.</p>
    <p>These resources support revision. Check the current syllabus and assessment instructions from your school or board before using a test as a full exam paper.</p>
    <p>You can also <a href="/study-material-for-board-exam-preparations">browse study material</a> or <a href="/class-9-and-10-online-mcqs-prepation-test">practise chapter-wise MCQs</a>.</p>
</article>
</div>


<?php include '../footer.php'; ?>

<script>
    function selectClass(classId, classSlug) {
        const destinationUrl = '<?= $assetBase ?>class-' + classId + '-all-subjects-test-series-with-solutions';

        window.location.href = destinationUrl;
    }
</script>

</body>
</html>
