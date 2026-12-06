<?php

/**
 * SEO and GEO content for class and subject question-paper pages.
 *
 * The generic fallback keeps this module usable when a new book is added
 * to the database without requiring a template change.
 */

function qpSeoNormalizeBook(string $bookName): string
{
    $key = strtolower(trim($bookName));
    $key = preg_replace('/[^a-z0-9]+/', ' ', $key);
    $key = trim(preg_replace('/\s+/', ' ', $key));

    $aliases = [
        'maths' => 'mathematics',
        'math' => 'mathematics',
        'computer' => 'computer science',
        'computer studies' => 'computer science',
        'pak studies' => 'pakistan studies',
        'pak study' => 'pakistan studies',
        'islamic studies' => 'islamiat',
        'islamiyat' => 'islamiat',
    ];

    return $aliases[$key] ?? $key;
}

function qpSeoClassOrdinal($classId) {
    $classId = (int)$classId;
    if ($classId % 100 >= 11 && $classId % 100 <= 13) {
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

function qpSeoClassProfile($classId) {
    $classId = (int)$classId;
    $profiles = [
        9 => [
            'stage' => 'Matric Part 1',
            'teaching_context' => 'the first year of matric study, where students are building new subject vocabulary, formal methods and reliable written-work habits',
            'paper_balance' => 'Give suitable space to definitions and basic applications, but include enough reasoning to show whether foundational ideas are understood.',
            'student_need' => 'Students at this stage benefit from clear wording, familiar textbook contexts and a gradual movement from direct recall to application.',
            'review_priority' => 'new terminology, core rules, symbols, basic diagrams and the steps used in standard examples',
        ],
        10 => [
            'stage' => 'Matric Part 2',
            'teaching_context' => 'the final matric year, where chapter mastery must be combined with cumulative revision and preparation for formal assessments',
            'paper_balance' => 'Combine chapter-specific questions with earlier skills that students must retain, while keeping the paper realistic for the announced syllabus and time.',
            'student_need' => 'Students need practice that reveals small factual errors as well as weaknesses in explanation, calculation and presentation.',
            'review_priority' => 'textbook exceptions, diagrams, formulas, comparisons and links between the current chapter and earlier matric concepts',
        ],
        11 => [
            'stage' => 'Intermediate Part 1',
            'teaching_context' => 'the transition from matric to intermediate study, where concepts become more detailed and answers require more precise subject language',
            'paper_balance' => 'Test essential recall alongside interpretation, multi-step reasoning and the ability to use new intermediate terminology correctly.',
            'student_need' => 'Students often know a general idea but need practice expressing it with the depth, method and vocabulary expected at college level.',
            'review_priority' => 'technical definitions, derivations or process stages, worked examples and distinctions between closely related concepts',
        ],
        12 => [
            'stage' => 'Intermediate Part 2',
            'teaching_context' => 'the concluding intermediate year, where advanced topics, board revision and preparation for further study often overlap',
            'paper_balance' => 'Include questions that connect earlier intermediate knowledge with final-year applications without allowing one difficult chapter to dominate the assessment.',
            'student_need' => 'Students benefit from timed practice, careful method checking and questions that reveal whether knowledge can be transferred to an unfamiliar example.',
            'review_priority' => 'advanced applications, linked concepts, formulas or evidence, common exceptions and complete long-answer organization',
        ],
    ];

    if (isset($profiles[$classId])) {
        return $profiles[$classId];
    }

    return [
        'stage' => "Class {$classId}",
        'teaching_context' => 'the current stage of the selected course and the chapters that have actually been taught',
        'paper_balance' => 'Use a fair mix of recall, understanding and application that matches the available learning time.',
        'student_need' => 'Students need questions that are clearly worded and directly connected with the intended learning material.',
        'review_priority' => 'key terms, examples, applications and mistakes identified during earlier class work',
    ];
}

function qpSeoClassSubjectFocus(int $classId, string $bookKey, string $subject): string
{
    $focus = [
        9 => [
            'mathematics' => 'For Class 9 Mathematics, a useful paper establishes whether learners can move from number and algebra rules into formal equations, geometry and introductory reasoning without losing essential working.',
            'physics' => 'For Class 9 Physics, the paper should establish a foundation in measurement, motion, forces and other introductory physical ideas while checking units, symbols and interpretation.',
            'chemistry' => 'For Class 9 Chemistry, the assessment should connect basic chemical language with atomic ideas, bonding, equations and observable properties rather than testing isolated facts only.',
            'biology' => 'For Class 9 Biology, the paper should check accurate terminology and the relationship between biological structures, functions and ordered life processes.',
            'computer science' => 'For Class 9 Computer Science, the assessment should distinguish basic system concepts and introduce logical problem solving through definitions, diagrams and short practical situations.',
        ],
        10 => [
            'mathematics' => 'For Class 10 Mathematics, the paper should combine fluent use of formulas with algebraic, geometric and trigonometric reasoning, including enough working to diagnose method errors.',
            'physics' => 'For Class 10 Physics, the assessment should connect laws and formulas with diagrams, circuits, waves or other physical situations and require consistent use of units.',
            'chemistry' => 'For Class 10 Chemistry, the paper should test how students connect reactions, chemical families, laboratory observations and applications with the underlying concepts.',
            'biology' => 'For Class 10 Biology, the assessment should check whether students can sequence life processes, compare systems and explain how structures support their biological functions.',
            'computer science' => 'For Class 10 Computer Science, the paper should combine technical definitions with algorithmic thinking, data handling and careful interpretation of code or system behavior.',
        ],
        11 => [
            'mathematics' => 'For Class 11 Mathematics, the paper should reflect the increased depth of intermediate algebra, functions, trigonometry and analytical methods while rewarding complete reasoning.',
            'physics' => 'For Class 11 Physics, the assessment should require precise definitions, vector or numerical reasoning, graph interpretation and clear links between physical laws and observations.',
            'chemistry' => 'For Class 11 Chemistry, the paper should connect atomic and molecular explanations with calculations, trends, bonding and the conditions that control chemical behavior.',
            'biology' => 'For Class 11 Biology, the assessment should use correct scientific vocabulary and test processes, classification, cellular organization and evidence-based comparisons.',
            'computer science' => 'For Class 11 Computer Science, the paper should test computing theory together with algorithms, data representation, logic and the ability to trace an ordered process.',
        ],
        12 => [
            'mathematics' => 'For Class 12 Mathematics, the paper should test whether students can select and combine advanced methods, justify steps and check that a final result satisfies the original problem.',
            'physics' => 'For Class 12 Physics, the assessment should combine advanced laws, numerical relationships, diagrams and applications while checking links with earlier intermediate concepts.',
            'chemistry' => 'For Class 12 Chemistry, the paper should balance detailed chemical knowledge with equations, structures, reaction reasoning, calculations and practical applications.',
            'biology' => 'For Class 12 Biology, the assessment should connect complex biological systems, regulation, inheritance or ecology with accurate terminology and organized explanation.',
            'computer science' => 'For Class 12 Computer Science, the paper should assess advanced system knowledge, program logic, databases or networks through both conceptual and applied questions.',
        ],
    ];

    return $focus[$classId][$bookKey]
        ?? "For Class {$classId} {$subject}, the paper should reflect the depth of the selected chapters and require students to use subject knowledge rather than depend on memorized answer patterns.";
}

function qpSeoSubjectProfiles(): array
{
    return [
        'mathematics' => [
            'label' => 'Mathematics',
            'focus' => 'algebra, geometry, trigonometry, formulas and step-based problem solving',
            'assessment' => 'concept checks, calculations and extended problems',
            'benefit' => 'balance routine practice with questions that test method, accuracy and reasoning',
            'concepts' => 'algebraic manipulation, equations, geometry, trigonometry, graphs, formulas and numerical reasoning',
            'skills' => 'selecting the correct method, showing complete working, applying formulas accurately and checking the final result',
            'mistakes' => 'sign errors, skipped working, incorrect formula substitution, weak diagram interpretation and answers written without units',
            'revision' => 'formula recall, worked examples, mixed exercises, timed calculations and careful review of each solution step',
        ],
        'physics' => [
            'label' => 'Physics',
            'focus' => 'physical laws, numerical problems, definitions, diagrams and scientific reasoning',
            'assessment' => 'conceptual MCQs, short explanations, numericals and detailed questions',
            'benefit' => 'combine theory and calculations from the selected chapters in one printable paper',
            'concepts' => 'measurements, motion, forces, energy, waves, electricity, physical laws, diagrams and numerical relationships',
            'skills' => 'connecting laws with situations, choosing equations, handling units, interpreting diagrams and explaining physical effects',
            'mistakes' => 'unit conversion errors, memorized definitions without understanding, incorrect equation choice and incomplete numerical working',
            'revision' => 'definitions, laws, formula practice, solved numericals, diagrams, unit conversions and comparisons between related concepts',
        ],
        'chemistry' => [
            'label' => 'Chemistry',
            'focus' => 'chemical concepts, equations, reactions, calculations and laboratory understanding',
            'assessment' => 'conceptual MCQs, equations, short responses and structured long questions',
            'benefit' => 'cover factual recall, chemical reasoning and equation-based practice',
            'concepts' => 'atomic structure, bonding, chemical reactions, equations, periodic trends, calculations, laboratory ideas and applications',
            'skills' => 'balancing equations, using chemical symbols, comparing substances, explaining trends and applying concepts to reactions',
            'mistakes' => 'unbalanced equations, incorrect symbols, confused valencies, missing reaction conditions and unsupported chemical explanations',
            'revision' => 'definitions, equations, periodic relationships, reaction conditions, numerical practice and links between structure and properties',
        ],
        'biology' => [
            'label' => 'Biology',
            'focus' => 'biological processes, terminology, diagrams, systems and applied concepts',
            'assessment' => 'terminology MCQs, short concepts, diagram-related prompts and descriptive questions',
            'benefit' => 'build a balanced test across definitions, processes and explanatory answers',
            'concepts' => 'cells, tissues, life processes, biological systems, classification, genetics, ecology, health and labelled diagrams',
            'skills' => 'using correct terminology, sequencing processes, comparing structures, interpreting diagrams and linking structure with function',
            'mistakes' => 'vague terminology, incomplete process steps, poorly labelled diagrams, mixed biological functions and overly general answers',
            'revision' => 'key terms, process sequences, labelled diagrams, comparisons, functions, examples and cause-and-effect relationships',
        ],
        'computer science' => [
            'label' => 'Computer Science',
            'focus' => 'computing concepts, problem solving, programming logic, data and digital systems',
            'assessment' => 'technical MCQs, definitions, logic questions and structured explanations',
            'benefit' => 'mix theory and practical computing concepts from the chosen chapters',
            'concepts' => 'computer systems, hardware, software, data, networks, algorithms, programming logic, databases and digital responsibility',
            'skills' => 'tracing logic, distinguishing technical terms, designing steps, interpreting code and explaining how computing systems operate',
            'mistakes' => 'confusing related terms, ignoring syntax, incomplete algorithms, weak output tracing and answers without technical examples',
            'revision' => 'definitions, diagrams, algorithm steps, code tracing, comparisons, practical examples and links between hardware and software',
        ],
        'english' => [
            'label' => 'English',
            'focus' => 'reading, grammar, vocabulary, writing and textbook comprehension',
            'assessment' => 'language MCQs, short responses, comprehension and extended writing',
            'benefit' => 'prepare a varied language paper from the available textbook chapters',
            'concepts' => 'prose, poetry, comprehension, grammar, vocabulary, sentence construction, translation and extended writing',
            'skills' => 'reading closely, identifying meaning, using accurate grammar, organizing ideas and supporting answers from the text',
            'mistakes' => 'copying without explanation, weak sentence structure, tense inconsistency, limited vocabulary and unplanned extended answers',
            'revision' => 'textbook themes, vocabulary, grammar rules, comprehension practice, paragraph structure and timed writing',
        ],
        'urdu' => [
            'label' => 'Urdu',
            'focus' => 'prose, poetry, grammar, vocabulary and written expression',
            'assessment' => 'textbook MCQs, short answers, explanation and descriptive writing',
            'benefit' => 'combine language knowledge and textbook understanding in one paper',
            'concepts' => 'prose, poetry, central ideas, explanation, grammar, vocabulary, comprehension and written expression',
            'skills' => 'interpreting passages, explaining verses, using appropriate vocabulary, applying grammar and organizing written responses',
            'mistakes' => 'incomplete explanation, weak textual reference, spelling errors, grammar mistakes and answers that miss the central idea',
            'revision' => 'lesson summaries, poetic explanation, vocabulary, grammar rules, important references and structured writing practice',
        ],
        'islamiat' => [
            'label' => 'Islamiat',
            'focus' => 'Quranic teachings, Hadith, beliefs, worship, ethics and Islamic history',
            'assessment' => 'knowledge MCQs, short explanations and detailed responses',
            'benefit' => 'assess key teachings and their understanding across selected chapters',
            'concepts' => 'Quranic guidance, Hadith, articles of faith, worship, Seerah, Islamic history, ethics and social responsibilities',
            'skills' => 'recalling authentic teachings, explaining their meaning, connecting principles with conduct and organizing evidence-based answers',
            'mistakes' => 'unsupported statements, mixed historical events, incomplete references, vague explanation and failure to connect teaching with practice',
            'revision' => 'key teachings, translations, references, important events, ethical applications and clear comparisons between related topics',
        ],
        'pakistan studies' => [
            'label' => 'Pakistan Studies',
            'focus' => 'history, geography, national development, citizenship and constitutional themes',
            'assessment' => 'fact-based MCQs, short concepts and analytical long questions',
            'benefit' => 'cover historical knowledge and broader national concepts in a structured paper',
            'concepts' => 'the Pakistan Movement, constitutional development, geography, resources, population, culture, citizenship and national institutions',
            'skills' => 'placing events in sequence, explaining causes and effects, reading maps, comparing developments and supporting historical arguments',
            'mistakes' => 'incorrect dates, confused personalities, weak chronology, unsupported opinions and incomplete geographical explanation',
            'revision' => 'timelines, key personalities, constitutional milestones, maps, resources, definitions and cause-and-effect relationships',
        ],
        'general science' => [
            'label' => 'General Science',
            'focus' => 'scientific concepts, everyday applications, observations and basic calculations',
            'assessment' => 'concept MCQs, short responses and explanatory questions',
            'benefit' => 'create broad science practice from the chapters selected by the teacher',
            'concepts' => 'matter, energy, living systems, environment, technology, observations, measurements and everyday scientific applications',
            'skills' => 'classifying information, interpreting evidence, applying concepts, using scientific vocabulary and explaining everyday phenomena',
            'mistakes' => 'memorized answers without application, confused terms, missing units, weak observation and unsupported conclusions',
            'revision' => 'definitions, examples, diagrams, simple calculations, experiments, applications and comparisons between scientific ideas',
        ],
    ];
}

function getQuestionPaperSeoContent(int $classId, string $bookName): array
{
    $bookKey = qpSeoNormalizeBook($bookName);
    $profiles = qpSeoSubjectProfiles();
    $displayBook = trim($bookName);
    $profile = $profiles[$bookKey] ?? [
        'label' => $displayBook,
        'focus' => 'the key concepts, terminology and learning outcomes in the selected textbook chapters',
        'assessment' => 'MCQs, short questions and detailed questions',
        'benefit' => 'create a focused assessment from the chapters and question types you choose',
        'concepts' => 'the main concepts, terminology, examples, applications and learning outcomes presented in the textbook',
        'skills' => 'recalling accurate information, explaining ideas clearly, applying knowledge and organizing complete written answers',
        'mistakes' => 'incomplete responses, confused terminology, weak examples and answers that do not address the exact question',
        'revision' => 'chapter summaries, key terms, examples, practice questions and review of mistakes from earlier assessments',
    ];

    $subject = $profile['label'];
    $ordinal = qpSeoClassOrdinal($classId);
    $level = in_array($classId, [9, 10], true) ? 'Matric' : (in_array($classId, [11, 12], true) ? 'Intermediate' : 'course');
    $classProfile = qpSeoClassProfile($classId);
    $classSubjectFocus = qpSeoClassSubjectFocus($classId, $bookKey, $subject);
    $paperTypes = 'MCQs, short questions and long questions';

    $faqs = [
        [
            'question' => "How do I generate a {$ordinal} Class {$subject} question paper?",
            'answer' => "Select the required {$subject} chapters, review the automatically distributed question counts, and choose Next. You can also switch to manual selection before generating the paper.",
        ],
        [
            'question' => "Does this {$subject} paper generator follow Punjab Board requirements?",
            'answer' => "The generator is designed for {$ordinal} Class {$level} preparation and organizes {$paperTypes} in a Punjab Board and BISE-friendly format. Teachers should still confirm the final paper against their current board scheme.",
        ],
        [
            'question' => "Can I make a chapter-wise {$subject} test?",
            'answer' => "Yes. You can select one chapter, several chapters or all chapters currently available in the question bank and distribute each question type across that selection.",
        ],
        [
            'question' => "What should a Class {$classId} {$subject} paper emphasize?",
            'answer' => "{$classProfile['paper_balance']} Teachers should adapt the final selection to the topics taught and the time available.",
        ],
        [
            'question' => 'Can the generated question paper be printed?',
            'answer' => 'Yes. After reviewing the selected questions, the completed paper can be prepared for printing or exported using the download options available in the generator.',
        ],
    ];

    $keywords = [
        "{$ordinal} class {$subject} question paper generator",
        "class {$classId} {$subject} paper generator Pakistan",
        "online {$subject} paper generator",
        "Punjab Board {$subject} question paper",
        "BISE {$subject} paper generator",
        "chapter wise {$subject} test",
        "{$subject} MCQs short long questions generator",
        "printable {$subject} question paper",
        "{$level} question paper generator Pakistan",
    ];

    return [
        'subject' => $subject,
        'ordinal' => $ordinal,
        'level' => $level,
        'title' => "{$ordinal} Class {$subject} Question Paper Generator | Punjab Board",
        'description' => "Generate a chapter-wise {$ordinal} Class {$subject} question paper for Punjab Board preparation. Create printable MCQs, short and long questions online.",
        'keywords' => implode(', ', $keywords),
        'heading' => "{$ordinal} Class {$subject} Question Paper Generator",
        'intro' => "Create a chapter-wise {$subject} practice paper for Class {$classId}. Select the required chapters and generate a structured assessment with {$paperTypes} for classroom tests, homework, revision or exam practice.",
        'profile' => $profile,
        'class_profile' => $classProfile,
        'class_subject_focus' => $classSubjectFocus,
        'long_form_sections' => qpSeoLongFormSections($classId, $subject, $ordinal, $level, $profile, $classProfile, $classSubjectFocus),
        'faqs' => array_slice($faqs, 0, 3),
    ];
}

function qpSeoLongFormSections(
    int $classId,
    string $subject,
    string $ordinal,
    string $level,
    array $profile,
    array $classProfile,
    string $classSubjectFocus
): array
{
    return [
        [
            'heading' => "Review your {$subject} paper",
            'paragraphs' => [
                "Check the selected chapters, question counts and marks before printing. Use your current textbook and official board instructions to confirm coverage.",
                "For {$subject}, pay particular attention to {$profile['mistakes']}. Adjust questions to the topics taught and the time available.",
            ],
        ],
    ];
}

function renderQuestionPaperSeoContent(array $content): void
{
    $e = static fn (string $value): string => htmlspecialchars($value, ENT_QUOTES, 'UTF-8');
    $subject = $e($content['subject']);
    $ordinal = $e($content['ordinal']);
    $profile = $content['profile'];
    ?>
    <section class="book-features-seo" aria-labelledby="question-paper-seo-title">
        <h2 id="question-paper-seo-title" class="features-title"><?= $e($content['heading']) ?></h2>
        <p class="features-intro"><?= $e($content['intro']) ?></p>

        <div class="features-grid">
            <article class="feature-card">
                <div class="feature-text">
                    <strong>Subject-focused assessment</strong>
                    <p>Build <?= $subject ?> practice around the chapters and questions available above.</p>
                </div>
            </article>
            <article class="feature-card">
                <div class="feature-text">
                    <strong>Chapter-wise paper creation</strong>
                    <p>Choose individual chapters or combine multiple chapters to <?= $e($profile['benefit']) ?>.</p>
                </div>
            </article>
            <article class="feature-card">
                <div class="feature-text">
                    <strong>Flexible question formats</strong>
                    <p>Build a paper using <?= $e($profile['assessment']) ?> according to the available question bank.</p>
                </div>
            </article>
            <article class="feature-card">
                <div class="feature-text">
                    <strong>Pakistan and Punjab Board use</strong>
                    <p>Prepare printable <?= $ordinal ?> Class <?= $subject ?> tests for schools, academies, teachers and students across Punjab BISE boards.</p>
                </div>
            </article>
        </div>

        <div class="seo-answer-section">
            <h3>How this <?= $subject ?> paper generator works</h3>
            <p>Select the chapters, confirm the number of MCQs, short questions and long questions, then continue to review the chosen questions. Automatic selection provides a quick starting point, while manual controls let teachers adjust the chapter distribution before creating the final paper.</p>
        </div>

        <div class="seo-long-form">
            <?php foreach ($content['long_form_sections'] as $section): ?>
                <article class="seo-content-section">
                    <h3><?= $e($section['heading']) ?></h3>
                    <?php foreach ($section['paragraphs'] as $paragraph): ?>
                        <p><?= $e($paragraph) ?></p>
                    <?php endforeach; ?>
                </article>
            <?php endforeach; ?>
        </div>

        <div class="seo-faq-section">
            <h3><?= $ordinal ?> Class <?= $subject ?> Paper Generator FAQs</h3>
            <div class="faq-grid">
                <?php foreach ($content['faqs'] as $faq): ?>
                    <article class="faq-item">
                        <h4><?= $e($faq['question']) ?></h4>
                        <p><?= $e($faq['answer']) ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        </div>
    </section>

    <?php
}
