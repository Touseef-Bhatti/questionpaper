<?php
session_start();
include 'db_connect.php';
require_once __DIR__ . '/includes/seo.php';
require_once 'middleware/SubscriptionCheck.php';

// Fetch all available classes with their IDs and names using prepared statement (OPTIMIZED)
$classQuery = "SELECT class_id, class_name FROM class ORDER BY class_id ASC";
$classResult = $conn->query($classQuery);

if (!$classResult) {
    die("<h2 style='color:red;'>Error fetching classes: " . htmlspecialchars($conn->error) . "</h2>");
}

$classesData = [];
while ($row = $classResult->fetch_assoc()) {
    $classesData[] = $row;
}

$isPremium = false;
if (isset($_SESSION['user_id'])) {
    $subscription = getSubscriptionInfo();
    $isPremium = $subscription ? $subscription['is_premium'] : false;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/includes/favicons.php'; ?>
    <!-- Google tag (gtag.js) -->
    <?php include_once __DIR__ . '/includes/google_analytics.php'; ?>
<?php // AdSense review: third-party ads disabled. include_once __DIR__ . '/includes/monetag_ads.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php alh_render_seo_head([
        'title' => 'Class 9 & 10 Question Paper Generator | Punjab Board',
        'description' => 'Create Class 9 and 10 Punjab Board question papers online with MCQs, short and long questions. Choose chapters and prepare printable matric papers in Pakistan.',
        'canonical' => alh_seo_absolute_url('/class-9th-and-10th-online-question-paper-generator'),
        'page_type' => 'CollectionPage',
        'include_keywords' => false,
    ]); ?>

    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/select_class.css">
</head>

<body>
    <?php include 'header.php'; ?>

    <!-- SIDE SKYSCRAPER ADS (Auto-responsive) -->

    <div class="main-content">

<div class="select-class-content">
    <h1>Generate 9th &amp; 10th Class Question Papers - Punjab Board</h1>
    
    <!-- TOP AD BANNER MOVED HERE FROM HEADER -->
    
    <div class="description-section">
        <div class="info-banner">
            <h2>Build a chapter-wise practice paper</h2>
            <p>Choose a subject and the chapters you have covered. Create a test with MCQs, short questions and long questions, then review it before printing.</p>
        </div>
        
        <!-- MIDDLE AD BANNER -->
    
    <div class="classes-container">

        <h2>Select Your Class to Continue</h2>
        <p>Select your class to see the available subjects and chapters.</p>
        <div class="classes-grid">
            <?php foreach ($classesData as $row) { ?>
                <div class="class-box" onclick="selectClass(<?= htmlspecialchars($row['class_id']); ?>)">
                    <?= htmlspecialchars($row['class_name']); ?>
                </div>
            <?php } ?>
            <div class="class-box other-class-box" onclick="selectClass('online-question-paper-generator')">
               University
            </div>
        </div>
    </div>
     <div class="features-highlight">
            <h3>Key Features for Students & Teachers</h3>
            <div class="features-list">
                <div class="feature-item">
                    <div>
                        <strong>Available chapters:</strong> Choose the subjects and chapters listed in the question bank.
                    </div>
                </div>
                <div class="feature-item">
                    <div>
                        <strong>Smart Question Selection:</strong> Select questions by chapter and review the paper before printing.
                    </div>
                </div>
                <div class="feature-item">
                    <div>
                        <strong>Fast Paper Generation:</strong> Prepare a chapter test or combine chapters for revision.
                    </div>
                </div>
                <div class="feature-item">
                    <div>
                        <strong>Class Test Question Papers:</strong> Generate <strong>online MCQs tests and papers</strong> for any assessment.
                    </div>
                </div>
                <div class="feature-item">
                    <div>
                        <strong>Mobile Friendly:</strong> Use the generator on a phone, tablet or computer.
                    </div>
                </div>
            </div>
        </div>
    </div>
    
    <a href="/" class="go-back-btn page-back-link">Go Back</a>
</div>
<article class="seo-content" aria-labelledby="paper-generator-guide">
    <h2 id="paper-generator-guide">Make a Class 9 or 10 practice paper</h2>
    <p>Choose your class above, then pick a subject and the chapters you have covered. Build a paper with MCQs, short questions and long questions from the available question bank.</p>
    <h3>Before you print</h3>
    <ul>
        <li>Use one chapter for a class test or combine chapters for revision.</li>
        <li>Check the selected questions, marks and time allowed.</li>
        <li>Compare the paper with your current textbook and your board's syllabus and assessment instructions.</li>
    </ul>
    <p>This is a practice-paper tool, not an official BISE paper or a prediction of exam questions. For Intermediate, use the <a href="/class-11-and-12-online-question-paper-generator">Class 11 and 12 paper generator</a>. Students can also <a href="/class-9-and-10-online-mcqs-prepation-test">practise chapter-wise MCQs</a>.</p>
</article>
</div> <!-- main-content -->

<?php include 'footer.php'; ?>

<script>
    const isPremium = <?= json_encode($isPremium) ?>;

    function selectClass(target) {
        let destinationUrl = '';
        if (typeof target === 'number') {
            destinationUrl = 'class-' + encodeURIComponent(target) + '-online-question-paper-generator';
        } else {
            destinationUrl = target;
        }

        window.location.href = destinationUrl;
    }
</script>

</body>
</html>
