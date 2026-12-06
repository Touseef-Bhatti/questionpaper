<?php
session_start();
// quiz_setup.php - Public quiz setup page
include '../db_connect.php';
require_once dirname(__DIR__) . '/includes/seo.php';

// Query parameters only preselect the class/book in the interactive form;
// they do not create a separate search page. Keep the clean route canonical.
if (isset($_GET['class_id']) || isset($_GET['book_id'])) {
    header('X-Robots-Tag: noindex, follow');
}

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
?>
<!DOCTYPE html>
<html lang="en-PK">
<head>
    <?php include_once dirname(__DIR__) . '/includes/favicons.php'; ?>
    <!-- Google tag (gtag.js) -->
    <?php include_once dirname(__DIR__) . '/includes/google_analytics.php'; ?>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <?php alh_render_seo_head([
        'title' => 'Class 9–12 Online MCQs Tests | Board Exam Preparation',
        'description' => 'Practise chapter-wise MCQs online for Class 9, 10, 11 and 12 in Pakistan. Choose a subject, check answers and prepare for Punjab Board exams.',
        'canonical' => alh_seo_absolute_url('/class-9-and-10-online-mcqs-prepation-test'),
        'page_type' => 'CollectionPage',
        'include_keywords' => false,
    ]); ?>
    <!-- Enhanced SEO Meta Tags -->
    
    <!-- Open Graph / Facebook -->

    <!-- JSON-LD Structured Data for SEO Rich Snippets -->
    <script type="application/ld+json">
    {
      "@context": "https://schema.org",
      "@type": "EducationalApplication",
      "name": "Ahmad Learning Hub — Online MCQs Test",
      "description": "Chapter-wise MCQs practice for classes 9, 10, 11 and 12 using subjects and questions available in Ahmad Learning Hub.",
      "applicationCategory": "Education",
      "operatingSystem": "Web",
      "offers": {
        "@type": "Offer",
        "price": "0",
        "priceCurrency": "USD"
      },
      "educationalAlignment": [
        {
          "@type": "AlignmentObject",
          "educationalFramework": "School and intermediate exam preparation",
          "targetName": "Classes 9, 10, 11 and 12",
          "alignmentType": "teaches"
        }
      ],
      "audience": {
        "@type": "EducationalAudience",
        "educationalRole": "student"
      }
    }
    </script>

    <!-- Twitter -->

    <!-- FAQ Structured Data for Rich Snippets -->

    <link rel="stylesheet" href="../css/main.css">
    <link rel="stylesheet" href="../css/quiz_setup.css">
</head>
<body>
<?php include_once '../header.php'; ?>

<!-- SIDE SKYSCRAPER ADS -->

<div class="main-content">
    <div class="quiz-setup-container">
        <!-- TOP AD BANNER MOVED HERE FROM HEADER -->

        <header class="setup-header">
            <h1>Online MCQs Test for 9th, 10th, 11th & 12th Class — Board Exam Preparation 2026</h1>
            <p class="desc">Select a class to view the books currently available in Ahmad Learning Hub, then start a chapter-wise MCQs practice session. Coverage varies by class, subject and database content.</p>
        </header>

        <!-- Step Indicator -->
        <div class="step-indicator">
            <div class="step-dot active" id="stepDot1">1</div>
            <div class="step-line" id="stepLine1"></div>
            <div class="step-dot" id="stepDot2">2</div>
        </div>
        <div class="step-label-row">
            <span class="step-label active" id="stepLabel1">Choose Class</span>
            <span class="step-label" id="stepLabel2">Choose Book</span>
        </div>

        <form id="quizForm" method="POST" action="mcqs-quiz.php">
            <input type="hidden" id="class_id" name="class_id" value="">
            <input type="hidden" id="book_id" name="book_id" value="">
            <input type="hidden" id="book_name_hidden" name="book_name" value="">

            <!-- SELECTION TOP AD -->

            <!-- Step 1: Class Selection Cards -->
            <div class="section-title">
                <span class="icon" aria-hidden="true"></span> Select Your Class
            </div>
            <div class="class-cards" id="classCards">
                <?php
                $icons = [
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5A2.5 2.5 0 0 1 5.5 4H20v16H5.5A2.5 2.5 0 0 1 3 17.5v-11z"/></svg>',
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M12 2l7 4-7 4-7-4 7-4z"/><path d="M5 10v7a2 2 0 0 0 2 2h10"/></svg>',
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M21 16V8a2 2 0 0 0-2-2h-4l-2-2H9L7 6H5a2 2 0 0 0-2 2v8"/><path d="M7 13h10"/></svg>',
                    '<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="3"/><path d="M19.4 15a7 7 0 0 0 0-6"/><path d="M4.6 9a7 7 0 0 0 0 6"/></svg>'
                ];
                $subs = ['Matric Part 1', 'Matric Part 2', 'FSc Part 1', 'FSc Part 2'];
                $cls = $conn->query("SELECT class_id, class_name FROM class WHERE class_id IN (9, 10, 11, 12) ORDER BY class_id ASC");
                $i = 0;
                if ($cls && $cls->num_rows > 0) {
                    while ($row = $cls->fetch_assoc()) {
                        $cid = (int)$row['class_id'];
                        $cname = htmlspecialchars($row['class_name']);
                        $icon = $icons[$i % 4];
                        $sub = $subs[$i % 4];
                        echo '<div class="class-card" tabindex="0" data-class-id="' . $cid . '" data-class-name="' . $cname . '">';
                        echo '  <div class="class-card-icon">' . $icon . '</div>';
                        echo '  <div class="class-card-info">';
                        echo '    <div class="class-card-name">' . $cname . '</div>';
                        echo '    <div class="class-card-sub">' . $sub . '</div>';
                        echo '  </div>';
                        echo '  <div class="class-card-check"></div>';
                        echo '</div>';
                        $i++;
                    }
                } else {
                    $fallback = [
                        ['9', '9th Class', 'Matric Part 1', '📘'],
                        ['10', '10th Class', 'Matric Part 2', '📗'],
                        ['11', '11th Class', 'FSc Part 1', '📙'],
                        ['12', '12th Class', 'FSc Part 2', '📕'],
                    ];
                    foreach ($fallback as $fb) {
                        $fi = $i % 4;
                        $iconHtml = $icons[$fi];
                        echo '<div class="class-card" tabindex="0" data-class-id="' . $fb[0] . '" data-class-name="' . $fb[1] . '">';
                        echo '  <div class="class-card-icon">' . $iconHtml . '</div>';
                        echo '  <div class="class-card-info">';
                        echo '    <div class="class-card-name">' . $fb[1] . '</div>';
                        echo '    <div class="class-card-sub">' . $fb[2] . '</div>';
                        echo '  </div>';
                        echo '  <div class="class-card-check"></div>';
                        echo '</div>';
                    }
                }
                ?>
            </div>

            <a href="topic-wise-mcqs-test" class="topic-link after-class">
                Or try Topic-Wise MCQs <span class="arrow">&rarr;</span>
            </a>

            <div class="setup-divider"></div>

            <!-- Step 2: Book Selection Cards -->
            <div class="book-section" id="bookSection">
                <div class="section-title">
                    <span class="icon" aria-hidden="true"></span> Select Your Book
                </div>
                <div class="book-cards-wrapper">
                    <div class="book-cards" id="bookCards">
                        <div class="book-empty-state">
                            <span class="empty-icon" aria-hidden="true"></span>
                            Pick a class above to see available books
                        </div>
                    </div>
                </div>
            </div>

            <div class="actions">
                <button type="button" class="btn secondary" id="resetBtn">Reset</button>
                <button type="submit" class="btn primary" id="startBtn" disabled>
                    Start Quiz <span>&rarr;</span>
                </button>
            </div>

            <!-- MIDDLE AD BANNER -->
        </form>
    </div>



    <!-- SEO Article Section - Comprehensive Blog Style -->
<article class="seo-article-section blog-layout">
    <div class="blog-container">
        <h2>Chapter-wise MCQs practice for Class 9, 10, 11 and 12</h2>
        <p>Choose your class and subject, then select the chapters you want to practise. Set up a session using the questions available for that selection.</p>
        <h3>How to get more from each test</h3>
        <ul>
            <li>Try a short set without looking at your notes.</li>
            <li>Review the answers and any explanations shown after the test.</li>
            <li>Look up missed concepts in your textbook before trying again.</li>
        </ul>
        <p>Practice scores help you spot topics to revise; they do not predict a board exam result. Confirm disputed answers with your teacher or textbook.</p>
        <p>Need written practice too? <a href="/class-9th-and-10th-online-question-paper-generator">Create a matric paper</a> or use the <a href="/class-11-and-12-online-question-paper-generator">Intermediate paper generator</a>.</p>
    </div>
</article>

    <!-- BOTTOM AD BANNER -->
    <br>
</div>

<?php include __DIR__ . '/../includes/ai_loader.php'; ?>

<?php include '../footer.php'; ?>

<script>
// ─── DOM References ───
const classInput = document.getElementById('class_id');
const bookInput = document.getElementById('book_id');
const bookNameInput = document.getElementById('book_name_hidden');
const classCards = document.querySelectorAll('.class-card');
const bookCardsContainer = document.getElementById('bookCards');
const bookSection = document.getElementById('bookSection');
const startBtn = document.getElementById('startBtn');
const resetBtn = document.getElementById('resetBtn');

// Step indicators
const stepDot1 = document.getElementById('stepDot1');
const stepDot2 = document.getElementById('stepDot2');
const stepLine1 = document.getElementById('stepLine1');
const stepLabel1 = document.getElementById('stepLabel1');
const stepLabel2 = document.getElementById('stepLabel2');

// Choose an appropriate SVG icon and color based on book name
function chooseBookIcon(name) {
    const n = (name || '').toLowerCase();
    const icons = {
        science: { svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M19 21H5"/><path d="M8 21V11"/><path d="M16 21V11"/><path d="M12 3v8"/><path d="M8 7h8"/></svg>`, color: '#0ea5a4' },
        chemistry: { svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M6 3h12"/><path d="M8 6h8l-2 6a4 4 0 1 1-8 0L8 6z"/></svg>`, color: '#f97316' },
        math: { svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M8 5v14"/><path d="M16 5v14"/><path d="M3 12h18"/></svg>`, color: '#7c3aed' },
        computer: { svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><rect x="2" y="4" width="20" height="14" rx="2"/><path d="M8 20h8"/></svg>`, color: '#2563eb' },
        geography: { svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="8"/><path d="M2 12h4"/><path d="M18 12h4"/></svg>`, color: '#16a34a' },
        default: { svg: `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round"><path d="M3 6.5A2.5 2.5 0 0 1 5.5 4H20v16H5.5A2.5 2.5 0 0 1 3 17.5v-11z"/></svg>`, color: getComputedStyle(document.documentElement).getPropertyValue('--primary-color') || '#4f46e5' }
    };

    if (n.match(/physics|science|biology|chemistry/)) return icons.science;
    if (n.match(/chemistry|organic|inorganic/)) return icons.chemistry;
    if (n.match(/math|mathematics|calculus|algebra/)) return icons.math;
    if (n.match(/computer|computer science|cs|programming|c\+\+|python/)) return icons.computer;
    if (n.match(/geograph|geography|earth|world/)) return icons.geography;
    return icons.default;
}

let progressInterval;
function startLoaderProgress() {
    const progressBar = document.getElementById('loaderProgressBar');
    if (!progressBar) return;
    progressBar.style.width = '0%';
    clearInterval(progressInterval);
    let width = 0;
    progressInterval = setInterval(() => {
        if (width >= 90) {
            if (width < 95) width += 0.1;
        } else {
            const increment = Math.max(0.5, (90 - width) / 20);
            width += increment;
        }
        progressBar.style.width = width + '%';
    }, 100);
}

function toQuery(params) {
  return Object.entries(params).map(([k,v]) => `${encodeURIComponent(k)}=${encodeURIComponent(v)}`).join('&');
}

// ─── Step Updates ───
function updateSteps(step) {
    if (step >= 1) {
        stepDot1.classList.add('active');
        stepLabel1.classList.add('active');
    }
    if (step >= 2) {
        stepDot1.classList.remove('active');
        stepDot1.classList.add('completed');
        stepDot1.textContent = '';
        stepLabel1.classList.remove('active');
        stepLabel1.classList.add('completed');
        stepLine1.classList.add('active');
        stepDot2.classList.add('active');
        stepLabel2.classList.add('active');
        bookSection.classList.add('active');
    } else {
        stepDot1.classList.remove('completed');
        stepDot1.classList.add('active');
        stepDot1.textContent = '1';
        stepLabel1.classList.remove('completed');
        stepLabel1.classList.add('active');
        stepLine1.classList.remove('active');
        stepDot2.classList.remove('active');
        stepLabel2.classList.remove('active');
        bookSection.classList.remove('active');
    }
}

// ─── Class Card Click ───
classCards.forEach(card => {
    const activateClassCard = async () => {
        // Deselect all
        classCards.forEach(c => c.classList.remove('selected'));
        // Select this one
        card.classList.add('selected');
        const cid = card.getAttribute('data-class-id');
        classInput.value = cid;

        // Reset book selection
        bookInput.value = '';
        bookNameInput.value = '';
        startBtn.disabled = true;

        // Move to step 2
        updateSteps(2);

        // Load books
        await loadBooks(cid);
    };

    card.addEventListener('click', activateClassCard);
    card.addEventListener('keydown', async (ev) => {
        if (ev.key === 'Enter' || ev.key === ' ') {
            ev.preventDefault();
            await activateClassCard();
        }
    });
    
});

// ─── Load Books ───
async function loadBooks(classId) {
    // Show skeleton
    bookCardsContainer.innerHTML = `
        <div class="book-skeleton">
            <div class="book-skeleton-item"></div>
            <div class="book-skeleton-item"></div>
            <div class="book-skeleton-item"></div>
        </div>
    `;

    try {
        const res = await fetch('quiz_data.php?' + toQuery({ type: 'books', class_id: classId }));
        const data = await res.json();

        if (!data || data.length === 0) {
            bookCardsContainer.innerHTML = `
                <div class="book-empty-state">
                    <span class="empty-icon" aria-hidden="true"></span>
                    No books found for this class
                </div>
            `;
            return;
        }

        bookCardsContainer.innerHTML = data.map((b, idx) => `
            <div class="book-card" tabindex="0" data-book-id="${b.book_id}" data-book-name="${b.book_name}">
                <div class="book-card-emoji"></div>
                <div class="book-card-name">${b.book_name}</div>
                <div class="book-card-radio"></div>
            </div>
        `).join('');

        // Inject per-book icons and attach click handlers to book cards
        document.querySelectorAll('.book-card').forEach(bcard => {
            const bname = bcard.getAttribute('data-book-name') || '';
            const icon = chooseBookIcon(bname);
            const emojiEl = bcard.querySelector('.book-card-emoji');
            if (emojiEl) {
                emojiEl.innerHTML = icon.svg;
                emojiEl.style.color = icon.color;
            }
            const selectBookCard = () => {
                document.querySelectorAll('.book-card').forEach(bc => bc.classList.remove('selected'));
                bcard.classList.add('selected');
                bookInput.value = bcard.getAttribute('data-book-id');
                bookNameInput.value = bcard.getAttribute('data-book-name');
                startBtn.disabled = false;
            };

            bcard.addEventListener('click', selectBookCard);
            bcard.addEventListener('keydown', (ev) => {
                if (ev.key === 'Enter' || ev.key === ' ') {
                    ev.preventDefault();
                    selectBookCard();
                }
            });
        });

    } catch (error) {
        bookCardsContainer.innerHTML = `
            <div class="book-empty-state">
                <span class="empty-icon" aria-hidden="true"></span>
                Error loading books. Please try again.
            </div>
        `;
        console.error('Error loading books:', error);
    }
}

// ─── Pre-fill from URL ───
(async function() {
    const urlParams = new URLSearchParams(window.location.search);
    const urlClassId = urlParams.get('class_id');
    const urlBookId = urlParams.get('book_id');

    if (urlClassId) {
        const matchCard = document.querySelector(`.class-card[data-class-id="${urlClassId}"]`);
        if (matchCard) {
            matchCard.classList.add('selected');
            classInput.value = urlClassId;
            updateSteps(2);
            await loadBooks(urlClassId);

            if (urlBookId) {
                const matchBook = document.querySelector(`.book-card[data-book-id="${urlBookId}"]`);
                if (matchBook) {
                    matchBook.classList.add('selected');
                    bookInput.value = urlBookId;
                    bookNameInput.value = matchBook.getAttribute('data-book-name');
                    startBtn.disabled = false;
                }
            }
        }
    }
})();

// ─── Reset ───
resetBtn.addEventListener('click', () => {
    classCards.forEach(c => c.classList.remove('selected'));
    classInput.value = '';
    bookInput.value = '';
    bookNameInput.value = '';
    startBtn.disabled = true;
    updateSteps(1);
    bookCardsContainer.innerHTML = `
        <div class="book-empty-state">
            <span class="empty-icon" aria-hidden="true"></span>
            Pick a class above to see available books
        </div>
    `;
});

// ─── Form Submit ───
function createSlug(string) {
    let slug = string.toLowerCase();
    slug = slug.replace(/[\s_]+/g, '-');
    slug = slug.replace(/[^a-z0-9-]/g, '');
    return slug.replace(/^-+|-+$/g, '');
}

document.getElementById('quizForm').addEventListener('submit', function(e) {
    e.preventDefault();
    const selectedClass = classInput.value;
    const bookName = bookNameInput.value;
    if (!selectedClass || !bookName) return;
    const bookSlug = createSlug(bookName);
    const seoUrl = `/class-${selectedClass}-${bookSlug}-mcqs`;
    window.location.href = seoUrl;
});
</script>
</body>
</html>

