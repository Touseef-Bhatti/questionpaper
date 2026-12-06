<?php
session_start();
include 'db_connect.php';
require_once __DIR__ . '/includes/seo.php';
require_once 'middleware/SubscriptionCheck.php';

// Ensure class_id is provided and is valid integer
if (!isset($_GET['class_id']) || empty($_GET['class_id']) || !is_numeric($_GET['class_id'])) {
    header('Location: select_class.php');
    exit;
}

$classId = intval($_GET['class_id']);

function getClassOrdinal($classId) {
    $classId = (int)$classId;
    $lastTwoDigits = $classId % 100;

    if ($lastTwoDigits >= 11 && $lastTwoDigits <= 13) {
        return $classId . 'th';
    }

    $suffix = 'th';
    switch ($classId % 10) {
        case 1:
            $suffix = 'st';
            break;
        case 2:
            $suffix = 'nd';
            break;
        case 3:
            $suffix = 'rd';
            break;
    }

    return $classId . $suffix;
}

$classOrdinal = getClassOrdinal($classId);

// Select all books for this class using prepared statement (OPTIMIZED)
$bookQuery = "SELECT book_id, book_name FROM book WHERE class_id = ? ORDER BY book_id ASC";
$stmt = $conn->prepare($bookQuery);

if (!$stmt) {
    die("<h2 style='color:red;'>Database error: " . htmlspecialchars($conn->error) . "</h2>");
}

$stmt->bind_param('i', $classId);
$stmt->execute();
$result = $stmt->get_result();

if (!$result) {
    die("<h2 style='color:red;'>Query error: " . htmlspecialchars($conn->error) . "</h2>");
}

$booksData = [];
while ($row = $result->fetch_assoc()) {
    $booksData[] = $row;
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once __DIR__ . '/includes/favicons.php'; ?>
    <!-- Google tag (gtag.js) -->
    <?php include_once __DIR__ . '/includes/google_analytics.php'; ?>
<?php // AdSense review: third-party ads disabled. include_once __DIR__ . '/includes/monetag_ads.php'; ?>
    <link rel="stylesheet" href="css/main.css">
    <link rel="stylesheet" href="css/select_book.css">
    <link rel="stylesheet" href="css/buttons.css">
    <meta charset="UTF-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1" />
    <?php alh_render_seo_head([
        'title' => $classOrdinal . ' Class Question Paper Generator | Punjab Board',
        'description' => 'Generate Class ' . $classId . ' question papers online for Pakistan according to Punjab Board patterns. Choose a subject for printable MCQs, short and long questions.',
        'canonical' => alh_seo_absolute_url('/class-' . $classId . '-online-question-paper-generator'),
        'page_type' => 'CollectionPage',
        'include_keywords' => false,
    ]); ?>

    <!-- Schema.org Markup for SEO -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "SoftwareApplication",
      "name": "<?= htmlspecialchars($classId) ?>th Class Online Paper Generator",
      "operatingSystem": "Web",
      "applicationCategory": "EducationalApplication",
      "description": "Professional online question paper generator for <?= htmlspecialchars($classId) ?>th class subjects including Physics, Chemistry, Biology, and Math for Punjab Boards."
    }
    </script>
  
</head>
<body>
    <?php include 'header.php'; ?>

    <!-- SIDE SKYSCRAPER ADS (Auto-responsive) -->

    
    <div class="main-container">

    <header class="book-page-intro">
        <h1>Class <?= htmlspecialchars($classId) ?> Online Question Paper Generator for Punjab Board</h1>
        <p>
            Select a subject to create chapter-wise question papers, MCQs tests and board-pattern exams for
            <?= htmlspecialchars($classOrdinal) ?> Class students across all Punjab BISE boards in Pakistan.
        </p>
    </header>

  
    <div class="classes-container" id="book-box-container">
        <div class="book-selection-header">
            <h2>Choose a Subject for <?= htmlspecialchars($classOrdinal) ?> Class</h2>
            <p>Select your desired book to start generating <strong>Online Question Papers</strong> and <strong>MCQs Tests</strong> according to the <strong>Punjab Board Exam Pattern</strong>. We provide comprehensive coverage for all major subjects including Science and Arts groups.</p>
        </div>

        <div class="classes-grid" id="books-grid">
        <?php if (!empty($booksData)): ?>
            <?php foreach ($booksData as $row): ?>
                <?php
                    // Example: Make some  "coming soon" book

                    $isComingSoon = in_array($row['book_id'], []);

                ?>
                <div 
                    class="class-box <?= $isComingSoon ? 'coming-soon' : '' ?>" 
                    data-book-id="<?= htmlspecialchars($row['book_id']) ?>" 
                    data-book-name="<?= htmlspecialchars($row['book_name']) ?>"
                    onclick="<?= $isComingSoon ? 'showComingSoon()' : 'navigateToChapters(this)' ?>"
                >
                    <?= htmlspecialchars($row['book_name']) ?>
                </div>
            <?php endforeach; ?>
        <?php else: ?>
            <h3 style="color:red;">No books found for this class.</h3>
        <?php endif; ?>
    </div>
    <div class="book-features-seo">
        <h2 class="features-title">Professional <?= htmlspecialchars($classOrdinal) ?> Class Online Question Paper Generator</h2>
        <p class="features-intro">
            Select your subject to generate <strong>chapter-wise question papers</strong> and <strong>online MCQs tests</strong> for <?= htmlspecialchars($classId) ?>th class. Our platform supports all subjects including Physics, Chemistry, Biology, and Mathematics according to <strong>Punjab Board (BISE)</strong> standards.
        </p>
        
        <div class="features-grid">
            <div class="feature-card">
                <div class="feature-text">
                    <strong>Board Pattern Exams</strong>
                    <p>Generate full-length <strong>Punjab Board Question Papers</strong> for any <?= htmlspecialchars($classId) ?>th class subject instantly.</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-text">
                    <strong>Chapter-Wise Selection</strong>
                    <p>Create <strong>Custom Online Tests</strong> by selecting specific chapters for focused classroom assessments.</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-text">
                    <strong>Fast MCQs Generator</strong>
                    <p>Build <strong>MCQs papers for <?= htmlspecialchars($classId) ?> class</strong> with automatic answer key generation in seconds.</p>
                </div>
            </div>
            <div class="feature-card">
                <div class="feature-text">
                    <strong>Editable Downloads</strong>
                    <p>Download your generated <strong>exam papers</strong> in editable Word (DOCX) or professional PDF formats.</p>
                </div>
            </div>
        </div>

        <!-- SEO Content Section for Punjab Boards -->
        <div class="bise-boards-section">
            <h3>Supported Punjab Education Boards</h3>
            <p>
                Our <?= htmlspecialchars($classId) ?>th class paper generator is fully compatible with the syllabus and paper patterns of all BISE boards in Punjab, including:
            </p>
            <div class="boards-list">
                <span>BISE Lahore</span><span>BISE Multan</span><span>BISE Faisalabad</span><span>BISE Gujranwala</span><span>BISE Rawalpindi</span><span>BISE Sahiwal</span><span>BISE Sargodha</span><span>BISE Bahawalpur</span><span>BISE DG Khan</span>
            </div>
        </div>
    </div>
    </div>

<?php if ($classId === 9): ?>
<article class="class-nine-seo-article" aria-labelledby="class-nine-guide-title">
    <h2 id="class-nine-guide-title">Choose a Class 9 subject to build your paper</h2>
    <p>Select a subject above to see its available chapters. You can prepare a short class test or combine chapters for a longer revision paper.</p>
    <h3>What can I include?</h3>
    <p>Choose MCQs, short questions and long questions where they are available. Check the chapter coverage and question counts before moving to the paper preview.</p>
    <h3>Does this replace a board paper?</h3>
    <p>No. These are practice papers. Your textbook, school instructions and official board notices should guide the final selection, marks and time allowed.</p>
    <p>For revision between tests, try <a href="/class-9-all-subjects-mcqs-with-explanations">Class 9 subject-wise MCQs</a> or browse <a href="/class-notes">class notes</a>.</p>
</article>
<?php endif; ?>

    <a href="/class-9th-and-10th-online-question-paper-generator" class="go-back-btn page-back-link">Go Back</a>


<?php if ($classId !== 9): ?>
<p class="seo-subject-info">
    Fast Question paper generator for <?= htmlspecialchars($classId) ?> class for  Punjab Board  and School Exams.Fast MCQs Paper generator for <?= htmlspecialchars($classId) ?> class Exams. Create custom
    question papers, MCQs tests, and chapter-wise for <?= htmlspecialchars($classId) ?> exam papers in seconds.
</p>
<?php endif; ?>
<?php include 'footer.php'; ?>

    <script>
        const classId = '<?= urlencode($classId) ?>';
        
        function getOrdinalSuffix(i) {
            var j = i % 10, k = i % 100;
            if (j == 1 && k != 11) return i + "st";
            if (j == 2 && k != 12) return i + "nd";
            if (j == 3 && k != 13) return i + "rd";
            return i + "th";
        }

        function navigateToChapters(el) {
            const bookName = el.getAttribute('data-book-name');
            if (!bookName) {
                alert('Please select a valid book.');
                return;
            }
            
            // Generate SEO-friendly slug with subject aliases normalized
            const slugBase = bookName.toLowerCase().trim().replace(/[^a-z0-9]+/g, '-').replace(/-+/g, '-').replace(/^-|-$/g, '');
            const bookSlug = (slugBase === 'mathematics' || slugBase === 'maths') ? 'math'
                : (slugBase === 'computer-science' || slugBase === 'computer-science-engineering' || slugBase === 'computer science') ? 'computer'
                : (slugBase === 'computer' ? 'computer' : slugBase);
            const classOrdinal = getOrdinalSuffix(parseInt(classId));
            
            // Construct the SEO-optimized URL
            window.location.href = `${classOrdinal}-class-${bookSlug}-question-paper-generator`;
        }
        
        function showComingSoon() {
            alert('coming soon!');
        }
    </script>

    
    
</body>
</html>
