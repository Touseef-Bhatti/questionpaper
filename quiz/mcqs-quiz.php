<?php
session_start();
include '../db_connect.php';

// Function to create a slug from a string
function createSlug($string) {
    // Convert to lowercase
    $slug = strtolower($string);
    // Replace spaces and other separators with hyphens
    $slug = preg_replace('/[\s_]+/', '-', $slug);
    // Remove special characters
    $slug = preg_replace('/[^a-z0-9-]/', '', $slug);
    // Remove leading and trailing hyphens
    return trim($slug, '-');
}

// Function to get class_id from slug (like "9th", "10th", "11th", "12th" or just "10")
function getClassIdFromSlug($slug, $conn) {
    $slug = preg_replace('/[^0-9]/', '', $slug);
    $class_id = intval($slug);
    if (in_array($class_id, [9, 10, 11, 12])) {
        return $class_id;
    }
    return 0;
}

// Function to get book_id from slug and class_id
function getBookIdFromSlug($book_slug, $class_id, $conn) {
    // First, try exact match with slugs stored in database
    $allBooksStmt = $conn->prepare("SELECT book_id, book_name FROM book WHERE class_id = ?");
    $allBooksStmt->bind_param('i', $class_id);
    $allBooksStmt->execute();
    $allBooksResult = $allBooksStmt->get_result();
    
    while ($book = $allBooksResult->fetch_assoc()) {
        $bookNameSlug = createSlug($book['book_name']);
        if ($bookNameSlug === $book_slug || strpos($bookNameSlug, $book_slug) !== false || strpos($book_slug, $bookNameSlug) !== false) {
            $allBooksStmt->close();
            return $book['book_id'];
        }
    }
    
    $allBooksStmt->close();
    return 0;
}

// Get parameters
$class_id = 0;
$book_id = 0;
$mcq_count = 10;

// Check POST first
if (isset($_POST['class_id']) && isset($_POST['book_id'])) {
    $class_id = intval($_POST['class_id']);
    $book_id = intval($_POST['book_id']);
    $mcq_count = intval($_POST['mcq_count'] ?? 10);
} 
// Check GET for class_id and book_id
elseif (isset($_GET['class_id']) && isset($_GET['book_id'])) {
    $class_id = intval($_GET['class_id']);
    $book_id = intval($_GET['book_id']);
    $mcq_count = intval($_GET['mcq_count'] ?? 10);
}
// Check for slug-based URL (like /9th/physics-MCQs-quiz)
elseif (isset($_GET['class_slug']) && isset($_GET['book_slug'])) {
    $class_id = getClassIdFromSlug($_GET['class_slug'], $conn);
    $book_id = getBookIdFromSlug($_GET['book_slug'], $class_id, $conn);
    $mcq_count = intval($_GET['mcq_count'] ?? 10);
}

// Validate
if (!$class_id || !$book_id) {
    header('Location: quiz_setup.php');
    exit;
}

// Fetch class and book details for SEO
$classStmt = $conn->prepare("SELECT class_name FROM class WHERE class_id = ?");
$classStmt->bind_param('i', $class_id);
$classStmt->execute();
$classResult = $classStmt->get_result();
$classData = $classResult->fetch_assoc();
$classStmt->close();

$bookStmt = $conn->prepare("SELECT book_name FROM book WHERE book_id = ? AND class_id = ?");
$bookStmt->bind_param('ii', $book_id, $class_id);
$bookStmt->execute();
$bookResult = $bookStmt->get_result();
$bookData = $bookResult->fetch_assoc();
$bookStmt->close();

if (!$classData || !$bookData) {
    header('Location: quiz_setup.php');
    exit;
}

$class_name = $classData['class_name'];
$book_name = $bookData['book_name'];

// Create SEO slug
$book_slug = createSlug($book_name);
// Use the current public quiz route; the former -mcqs-2026 URL returned 404.
$seoUrl = "class-{$class_id}-{$book_slug}-mcqs-test-2026";
$canonicalUrl = "https://ahmadlearninghub.com.pk/{$seoUrl}";

// SEO setup - include high-value search patterns for Pakistan & India boards
$pageTitle = "{$class_name} {$book_name} MCQs 2026 — Chapter Wise Online Test with Answers | Ahmad Learning Hub";
$pageDesc = "Free {$class_name} {$book_name} chapter wise MCQs online test with answers for 2026 board exams. Punjab Board, Federal Board (FBISE), Sindh Board & CBSE. Instant grading, solved MCQs, important guess MCQs & funny mode quiz.";
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include_once dirname(__DIR__) . '/includes/favicons.php'; ?>
    <?php include_once dirname(__DIR__) . '/includes/google_analytics.php'; ?>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= htmlspecialchars($pageTitle) ?></title>
    <meta name="description" content="<?= htmlspecialchars($pageDesc) ?>">
    <meta name="keywords" content="<?= strtolower($class_name) ?> <?= strtolower($book_name) ?> mcqs, <?= strtolower($class_name) ?> <?= strtolower($book_name) ?> mcqs chapter wise, <?= strtolower($class_name) ?> <?= strtolower($book_name) ?> online test, <?= strtolower($class_name) ?> <?= strtolower($book_name) ?> important mcqs, <?= strtolower($class_name) ?> <?= strtolower($book_name) ?> guess mcqs, <?= strtolower($class_name) ?> <?= strtolower($book_name) ?> solved mcqs, <?= strtolower($class_name) ?> <?= strtolower($book_name) ?> mcqs with answers, chapter wise mcqs <?= strtolower($book_name) ?>, online mcqs test, board exam mcqs 2026, matric mcqs, fsc mcqs, cbse mcqs, funny mode quiz, Punjab Board, FBISE, Sindh Board, CBSE, Ahmad Learning Hub">
    <meta name="robots" content="index, follow">
    <link rel="canonical" href="<?= htmlspecialchars($canonicalUrl) ?>">
    
    <!-- Open Graph / Facebook -->
    <meta property="og:type" content="website">
    <meta property="og:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="og:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="og:description" content="<?= htmlspecialchars($pageDesc) ?>">
    <meta property="og:image" content="https://ahmadlearninghub.com.pk/assets/images/quiz-og.jpg">
    
    <!-- Twitter -->
    <meta property="twitter:card" content="summary_large_image">
    <meta property="twitter:url" content="<?= htmlspecialchars($canonicalUrl) ?>">
    <meta property="twitter:title" content="<?= htmlspecialchars($pageTitle) ?>">
    <meta property="twitter:description" content="<?= htmlspecialchars($pageDesc) ?>">
    <meta property="twitter:image" content="https://ahmadlearninghub.com.pk/assets/images/quiz-og.jpg">
    
    <!-- JSON-LD Structured Data for SEO -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "Quiz",
      "name": "<?= htmlspecialchars($class_name) ?> <?= htmlspecialchars($book_name) ?> MCQ Quiz",
      "description": "<?= htmlspecialchars($pageDesc) ?>",
      "educationalLevel": "Secondary and Higher Secondary Education",
      "about": {
        "@type": "Course",
        "name": "<?= htmlspecialchars($class_name) ?> <?= htmlspecialchars($book_name) ?>",
        "provider": {
          "@type": "EducationalOrganization",
          "name": "Ahmad Learning Hub",
          "url": "https://ahmadlearninghub.com.pk"
        }
      },
      "audience": {"@type": "EducationalAudience", "educationalRole": "student"},
      "provider": {
        "@type": "EducationalOrganization",
        "name": "Ahmad Learning Hub",
        "url": "https://ahmadlearninghub.com.pk"
      }
    }
    </script>

    <!-- FAQ Structured Data for Rich Snippets -->

    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/quiz_setup.css">
</head>
<body>
<?php include '../header.php'; ?>

<div class="main-content">
    <div class="quiz-setup-container">
        <header class="setup-header">
          <h1><?= htmlspecialchars($class_name) ?> <?= htmlspecialchars($book_name) ?> MCQs 2026</h1>
          <p class="desc">Chapter-wise <?= htmlspecialchars($book_name) ?> MCQs for <?= htmlspecialchars($class_name) ?> — practice online with instant grading, topic filters, and timed tests for board exam success in 2026.</p>
          <p class="lead" style="margin-top:12px;">Top searches: "<?= htmlspecialchars($class_name) ?> <?= htmlspecialchars($book_name) ?> MCQs 2026", "online mcqs Pakistan 2026", "chapter wise mcqs <?= htmlspecialchars($book_name) ?>"</p>
        </header>

        <form id="quizForm" method="POST" action="<?= htmlspecialchars($assetBase . 'class-' . $class_id . '-' . $book_slug . '-mcqs-test-2026', ENT_QUOTES, 'UTF-8') ?>">
            <input type="hidden" name="class_id" value="<?= $class_id ?>">
            <input type="hidden" name="book_id" value="<?= $book_id ?>">
            
            <div class="section-wrapper">
                <label for="mcq_count">
                    Number of MCQs
                </label>
                <div style="margin-bottom: 8px;">
                    <input type="number" id="mcq_count" name="mcq_count" min="1" max="100" value="<?= $mcq_count ?>" required>
                </div>
                <div class="hint" style="margin-bottom: 0;">Recommended: 20–50 for a full practice session.</div>
            </div>
            
            <div class="section-wrapper">
                <label for="chapters">
                    Chapters (optional, multi-select)
                </label>
                <div class="chapter-selector" id="chapterSelector">
                    <div class="selector-hint">Loading chapters...</div>
                </div>
                <div class="chapter-actions">
                    <button type="button" class="chapter-action-btn select-all" id="selectAllBtn">Select All</button>
                    <button type="button" class="chapter-action-btn deselect-all" id="deselectAllBtn">Deselect All</button>
                </div>
                <input type="hidden" name="chapter_ids" id="chapter_ids">
                <div class="hint" style="margin-bottom: 0;">If you don't select any chapters, we'll include all chapters from the book.</div>
            </div>

            <div class="actions">
                <button type="button" class="btn secondary" id="backBtn" onclick="window.location.href='quiz_setup.php'">Back</button>
                <button type="submit" class="btn primary">Start Quiz</button>
            </div>
        </form>
    </div>
    
    <!-- SEO Article Section - Comprehensive Blog Style -->
    <article class="quiz-seo-content">
    <h2>Practise this subject one chapter at a time</h2>
    <p>Use the available quiz to test your understanding. Check answers and explanations where provided, then return to the textbook sections behind your mistakes.</p>
    <h2>Make each attempt useful</h2>
    <p>Work through a manageable set without notes. Keep track of topics that need revision and try them again after studying. Optional Funny Mode changes the presentation; it does not change the subject material.</p>
    <p>These are practice questions. Verify disputed answers with your teacher or textbook, and check the current syllabus before treating a quiz as exam preparation.</p>
</article>
</div>

<?php include __DIR__ . '/../includes/ai_loader.php'; ?>
<?php include '../footer.php'; ?>

<script>
const classId = <?= $class_id ?>;
const bookId = <?= $book_id ?>;
const chapterSelector = document.getElementById('chapterSelector');
const chapterIdsInput = document.getElementById('chapter_ids');
const selectAllBtn = document.getElementById('selectAllBtn');
const deselectAllBtn = document.getElementById('deselectAllBtn');
let selectedChapterIds = [];
let allChapters = [];

function toQuery(params) {
  return Object.entries(params).map(([k,v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`).join('&');
}

async function loadChapters() {
  chapterSelector.innerHTML = '<div class="selector-hint">Loading chapters...</div>';
  
  try {
    const res = await fetch('quiz_data.php?' + toQuery({ type: 'chapters', class_id: classId, book_id: bookId }));
    allChapters = await res.json();
    
    if (allChapters.length === 0) {
      chapterSelector.innerHTML = '<div class="selector-hint">No chapters found for this book</div>';
      return;
    }
    
    // Create checkbox list for chapters
    const chapterHTML = allChapters.map(chapter => `
      <div class="chapter-item" data-id="${chapter.chapter_id}" onclick="toggleChapter(${chapter.chapter_id}, this)">
        <input type="checkbox" id="ch_${chapter.chapter_id}" value="${chapter.chapter_id}" onchange="handleChapterChange(${chapter.chapter_id})" onclick="event.stopPropagation()">
        <label for="ch_${chapter.chapter_id}" onclick="event.stopPropagation()">${chapter.chapter_name}</label>
      </div>
    `).join('');
    
    chapterSelector.innerHTML = chapterHTML;
  } catch (error) {
    chapterSelector.innerHTML = '<div class="selector-hint">Error loading chapters</div>';
    console.error('Error loading chapters:', error);
  }
}

function toggleChapter(chapterId, itemElement) {
  const checkbox = itemElement.querySelector('input[type="checkbox"]');
  checkbox.checked = !checkbox.checked;
  handleChapterChange(chapterId);
}

function handleChapterChange(chapterId) {
  const itemElement = document.querySelector(`.chapter-item[data-id="${chapterId}"]`);
  if (selectedChapterIds.includes(chapterId)) {
    selectedChapterIds = selectedChapterIds.filter(id => id !== chapterId);
    itemElement.classList.remove('selected');
  } else {
    selectedChapterIds.push(chapterId);
    itemElement.classList.add('selected');
  }
  updateChapterInput();
}

function updateChapterInput() {
  chapterIdsInput.value = selectedChapterIds.join(',');
}

// Select all chapters
selectAllBtn.addEventListener('click', function() {
  selectedChapterIds = [];
  allChapters.forEach(chapter => {
    selectedChapterIds.push(chapter.chapter_id);
    const itemElement = document.querySelector(`.chapter-item[data-id="${chapter.chapter_id}"]`);
    const checkbox = itemElement.querySelector('input[type="checkbox"]');
    checkbox.checked = true;
    itemElement.classList.add('selected');
  });
  updateChapterInput();
});

// Deselect all chapters
deselectAllBtn.addEventListener('click', function() {
  selectedChapterIds = [];
  allChapters.forEach(chapter => {
    const itemElement = document.querySelector(`.chapter-item[data-id="${chapter.chapter_id}"]`);
    const checkbox = itemElement.querySelector('input[type="checkbox"]');
    checkbox.checked = false;
    itemElement.classList.remove('selected');
  });
  updateChapterInput();
});

// Load chapters on page load
loadChapters();
</script>
</body>
</html>
