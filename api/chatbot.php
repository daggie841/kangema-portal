<?php
/**
 * api/chatbot.php
 * Public assistant endpoint for the school website.
 *
 * Answers common parent / student / visitor questions and, when the visitor
 * asks for a page, returns the matching links. The knowledge base is
 * deliberately rule-based (no external AI service, API keys or database
 * writes), so it is cheap, private and always available.
 *
 *   POST {"message": "how do I apply?"}  →  {"reply": "...", "links": [...], "suggestions": [...]}
 *   GET  ?message=how do I apply?        →  same (handy for testing)
 *
 * Read-only and idempotent, so no CSRF/auth is required.
 */
require_once __DIR__ . '/../config/bootstrap.php';

header('Content-Type: application/json; charset=utf-8');
header('Cache-Control: no-store');
header('X-Content-Type-Options: nosniff');

if (!in_array($_SERVER['REQUEST_METHOD'], ['GET', 'POST'], true)) {
    http_response_code(405);
    header('Allow: GET, POST');
    echo json_encode(['error' => 'method_not_allowed']);
    exit;
}

// ---- Read the message (JSON body or normal form/query value) --------------
$message = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $contentType = $_SERVER['CONTENT_TYPE'] ?? '';
    if (stripos($contentType, 'application/json') !== false) {
        $payload = json_decode((string) file_get_contents('php://input'), true);
        $message = is_array($payload) ? ($payload['message'] ?? '') : '';
    } else {
        $message = $_POST['message'] ?? '';
    }
} else {
    $message = $_GET['message'] ?? '';
}

$message = is_string($message) ? trim($message) : '';
if (function_exists('mb_substr')) {
    $message = mb_substr($message, 0, 500, 'UTF-8');
} else {
    $message = substr($message, 0, 500);
}

// ---- Small abuse guard: 30 messages per minute per session ----------------
$now = time();
$window = $now - 60;
$hits = isset($_SESSION['chatbot_hits']) && is_array($_SESSION['chatbot_hits']) ? $_SESSION['chatbot_hits'] : [];
$hits = array_values(array_filter($hits, static function ($ts) use ($window) {
    return is_int($ts) && $ts > $window;
}));
if (count($hits) >= 30) {
    http_response_code(429);
    echo json_encode([
        'reply' => 'You are sending messages a little too quickly. Please wait a minute and try again.',
        'links' => [],
        'suggestions' => ['Contact the school', 'Admissions', 'School fees'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}
$hits[] = $now;
$_SESSION['chatbot_hits'] = $hits;

// ---- Knowledge base ------------------------------------------------------
function cb_link(string $label, string $path): array {
    return ['label' => $label, 'url' => url($path)];
}

function cb_normalize(string $text): string {
    $text = strtolower($text);
    $text = preg_replace('/[^a-z0-9\s]+/u', ' ', $text) ?? '';
    return trim(preg_replace('/\s+/', ' ', $text) ?? '');
}

/** Whole-word match for single words, phrase match for multi-word keywords. */
function cb_matches(string $normalized, string $keyword): bool {
    $keyword = cb_normalize($keyword);
    if ($keyword === '') {
        return false;
    }
    if (strpos($keyword, ' ') !== false) {
        return strpos($normalized, $keyword) !== false;
    }
    return preg_match('/(?<![a-z0-9])' . preg_quote($keyword, '/') . '(?![a-z0-9])/', $normalized) === 1;
}

function cb_intents(): array {
    $school = setting('school_name', 'Kangema High School');

    return [
        [
            'id' => 'admissions',
            'keywords' => ['admission', 'admissions', 'admit', 'enrol', 'enroll', 'enrolment', 'enrollment', 'joining', 'join', 'apply', 'application', 'applications', 'intake', 'placement', 'form one', 'form 1', 'new student'],
            'reply' => "Admissions enquiries are handled by the school office. Applications normally open in January for the following academic year. On the Admissions page you can send an enquiry and follow its progress from receipt to response. If you would like to speak to someone, the Contact page has the office phone, email and location.",
            'links' => [
                cb_link('Admissions Enquiries', '/pages/admissions.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['School fees', 'Required documents', 'Contact the school'],
        ],
        [
            'id' => 'fees',
            'keywords' => ['fee', 'fees', 'school fees', 'pay', 'payment', 'payments', 'payable', 'cost', 'costs', 'charges', 'finance', 'financial', 'money', 'bursary', 'scholarship', 'invoice', 'receipt', 'fee structure', 'fees structure'],
            'reply' => "Fee structures are published per year and term, broken down by form level. The Finance page has the current fee information, payment guidance and development projects. If you need a receipt, a balance or a payment plan, please contact the school office directly.",
            'links' => [
                cb_link('Finance & Fees', '/pages/finance.php'),
                cb_link('Fee structure downloads', '/pages/documents.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['Download documents', 'Contact the school', 'Admissions'],
        ],
        [
            'id' => 'results',
            'keywords' => ['result', 'results', 'kcse', 'exam', 'exams', 'examination', 'examinations', 'grade', 'grades', 'performance', 'mean score', 'academics', 'academic', 'report card', 'report cards', 'marks', 'best students', 'top students'],
            'reply' => "Published KCSE results, mean scores and academic performance summaries are on the Academic Performance and KCSE Results pages. Individual student report cards are issued by the school and are never published online — please contact the school office for those.",
            'links' => [
                cb_link('Academic Performance', '/pages/academics.php'),
                cb_link('KCSE Results', '/pages/results.php'),
                cb_link('Best KCSE Students', '/pages/best_students.php'),
            ],
            'suggestions' => ['Assignments & past papers', 'Best students', 'Contact the school'],
        ],
        [
            'id' => 'documents',
            'keywords' => ['document', 'documents', 'download', 'downloads', 'pdf', 'certificate', 'certificates', 'transcript', 'transcripts', 'forms', 'form', 'policy', 'policies', 'fee structure', 'fees structure', 'admission letter', 'letter'],
            'reply' => "The Document Centre holds the school's downloadable documents — fee structures, forms, policies and other official files. If a document you need is not listed, please contact the school office and they will assist you.",
            'links' => [
                cb_link('Document Centre', '/pages/documents.php'),
                cb_link('Finance & Fees', '/pages/finance.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['School fees', 'Admissions', 'Contact the school'],
        ],
        [
            'id' => 'assignments',
            'keywords' => ['assignment', 'assignments', 'homework', 'past paper', 'past papers', 'revision', 'notes', 'exam papers', 'study material', 'study materials'],
            'reply' => "Teachers upload assignments, revision notes and past papers to the portal. On the Assignments page you can filter by year, term and subject, then download the files. If a subject is missing, ask the class teacher to upload it.",
            'links' => [
                cb_link('Assignments', '/pages/assignments.php'),
                cb_link('Academic Performance', '/pages/academics.php'),
            ],
            'suggestions' => ['KCSE results', 'News & events', 'Contact the school'],
        ],
        [
            'id' => 'news',
            'keywords' => ['news', 'announcement', 'announcements', 'latest', 'update', 'updates', 'blog', 'article', 'articles', 'story', 'stories', 'headline', 'headlines'],
            'reply' => "The latest school news, announcements and stories are on the News & Events page and the Blog. You can also use the site search to find something specific.",
            'links' => [
                cb_link('News & Announcements', '/pages/news.php'),
                cb_link('Blog', '/pages/blog.php'),
                cb_link('Search the site', '/pages/search.php'),
            ],
            'suggestions' => ['Upcoming events', 'Photo gallery', 'Contact the school'],
        ],
        [
            'id' => 'events',
            'keywords' => ['event', 'events', 'calendar', 'upcoming', 'term dates', 'opening day', 'closing day', 'sports day', 'prize giving', 'meeting', 'meetings', 'agm', 'function', 'functions'],
            'reply' => "Upcoming events, term dates and school functions are listed on the Events page. For a confirmed date or a parents' meeting, please contact the school office as plans can change.",
            'links' => [
                cb_link('Upcoming Events', '/pages/events.php'),
                cb_link('News & Announcements', '/pages/news.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['News & announcements', 'Contact the school', 'School calendar'],
        ],
        [
            'id' => 'gallery',
            'keywords' => ['gallery', 'photo', 'photos', 'picture', 'pictures', 'image', 'images', 'album', 'albums', 'photos of', 'school photos'],
            'reply' => "Our Photo Gallery shows life at {$school} — events, facilities and school activities. Take a look, and visit the News & Events page for the stories behind the photos.",
            'links' => [
                cb_link('Photo Gallery', '/pages/gallery.php'),
                cb_link('News & Events', '/pages/news.php'),
                cb_link('Facilities', '/pages/facilities.php'),
            ],
            'suggestions' => ['Facilities', 'Upcoming events', 'About the school'],
        ],
        [
            'id' => 'facilities',
            'keywords' => ['facility', 'facilities', 'laboratory', 'laboratories', 'lab', 'labs', 'library', 'dormitory', 'dormitories', 'dorms', 'classroom', 'classrooms', 'dining', 'sports', 'grounds', 'ict', 'computer lab', 'science lab'],
            'reply' => "The Facilities page describes our classrooms, laboratories, library, dormitories and sports grounds, with photos and details. For a campus visit, arrange it in advance through the school office.",
            'links' => [
                cb_link('Facilities', '/pages/facilities.php'),
                cb_link('Photo Gallery', '/pages/gallery.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['Photo gallery', 'About the school', 'Contact the school'],
        ],
        [
            'id' => 'about',
            'keywords' => ['about', 'history', 'background', 'founded', 'established', 'when was', 'vision', 'mission', 'motto', 'values', 'school profile', 'who are you'],
            'reply' => "{$school} is a public secondary school committed to excellence, discipline and service. The About page covers our profile, vision and values, while the School History page tells the story of how we got here.",
            'links' => [
                cb_link('About the School', '/pages/about.php'),
                cb_link('School History', '/pages/history.php'),
                cb_link('Leadership Directory', '/pages/leadership.php'),
            ],
            'suggestions' => ['Leadership', 'Facilities', 'Contact the school'],
        ],
        [
            'id' => 'leadership',
            'keywords' => ['leadership', 'principal', 'deputy', 'board', 'management', 'administration', 'administrator', 'staff', 'teachers', 'head teacher', 'headteacher', 'board of management', 'bom'],
            'reply' => "The Leadership Directory lists the principal, deputy principal, board and school management team. For an appointment with a specific office holder, please call or email the school office.",
            'links' => [
                cb_link('Leadership Directory', '/pages/leadership.php'),
                cb_link('Contact the School', '/pages/contact.php'),
                cb_link('About the School', '/pages/about.php'),
            ],
            'suggestions' => ['Contact the school', 'About the school', 'Teacher registration'],
        ],
        [
            'id' => 'alumni',
            'keywords' => ['alumni', 'alumnus', 'old boy', 'old boys', 'old girl', 'old girls', 'former student', 'former students', 'reunion', 'reunions', 'donate', 'donation', 'donations', 'giving', 'give back'],
            'reply' => "Alumni can register on the Alumni page, share their story and stay connected for reunions and giving back. If you would like to support a project or make a donation, the Finance page lists current development projects.",
            'links' => [
                cb_link('Alumni', '/pages/alumni.php'),
                cb_link('Development Projects', '/pages/finance.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['School history', 'Contact the school', 'News & events'],
        ],
        [
            'id' => 'contact',
            'keywords' => ['contact', 'contacts', 'phone', 'telephone', 'call', 'email', 'e mail', 'address', 'location', 'located', 'directions', 'map', 'office', 'office hours', 'reach', 'talk to', 'speak to', 'get in touch'],
            'reply' => "You can reach the school office by phone, email or the Contact page. Office hours are Monday to Friday, 8:00 AM to 5:00 PM, and Saturday, 9:00 AM to 1:00 PM. The Contact page also has directions and a map.",
            'links' => [
                cb_link('Contact & Location', '/pages/contact.php'),
                cb_link('How to get here', '/pages/contact.php#location'),
            ],
            'suggestions' => ['Admissions', 'School fees', 'Send feedback'],
        ],
        [
            'id' => 'feedback',
            'keywords' => ['feedback', 'complaint', 'complaints', 'compliment', 'compliments', 'suggestion', 'suggestions', 'review', 'reviews', 'comment', 'comments'],
            'reply' => "We welcome feedback, compliments and complaints. Use the Feedback & Complaints page to send a message and it will be routed to the right office. For a fault on the school grounds, the Report an Issue page is the quickest route.",
            'links' => [
                cb_link('Feedback & Complaints', '/pages/feedback.php'),
                cb_link('Report an Issue', '/pages/report_issue.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['Report an issue', 'Contact the school', 'Document centre'],
        ],
        [
            'id' => 'report_issue',
            'keywords' => ['report issue', 'report an issue', 'report a problem', 'issue', 'issues', 'fault', 'faults', 'broken', 'repair', 'maintenance', 'leak', 'damage', 'problem', 'problems', 'not working'],
            'reply' => "To report a maintenance or facilities problem, use the Report an Issue page. You can log the fault and follow its status as it is handled. For urgent safety matters, please call the school office straight away.",
            'links' => [
                cb_link('Report an Issue', '/pages/report_issue.php'),
                cb_link('Feedback & Complaints', '/pages/feedback.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['Feedback & complaints', 'Contact the school', 'Facilities'],
        ],
        [
            'id' => 'teacher_register',
            'keywords' => ['teacher registration', 'register as a teacher', 'teach', 'teaching', 'teaching job', 'teaching jobs', 'vacancy', 'vacancies', 'job', 'jobs', 'employment', 'careers', 'career', 'recruitment', 'apply for a job', 'work at'],
            'reply' => "Teachers can apply to join the school through the Teacher Registration page. Once approved, teachers receive portal access to upload assignments and manage their classes. Current vacancies are also shared through the school office.",
            'links' => [
                cb_link('Teacher Registration', '/pages/teacher_register.php'),
                cb_link('Contact the School', '/pages/contact.php'),
                cb_link('Leadership Directory', '/pages/leadership.php'),
            ],
            'suggestions' => ['Staff login', 'Contact the school', 'About the school'],
        ],
        [
            'id' => 'portal',
            'keywords' => ['login', 'log in', 'sign in', 'signin', 'portal', 'staff login', 'admin login', 'admin', 'dashboard', 'parent portal', 'student portal', 'staff portal', 'my account', 'account'],
            'reply' => "Staff and administrators sign in through the Staff / Admin Login. Parents and students do not have online accounts — results and report cards are issued by the school. If you cannot sign in, contact the school administrator.",
            'links' => [
                cb_link('Staff / Admin Login', '/admin/login.php'),
                cb_link('Contact the School', '/pages/contact.php'),
                cb_link('Teacher Registration', '/pages/teacher_register.php'),
            ],
            'suggestions' => ['Teacher registration', 'Contact the school', 'Results'],
        ],
        [
            'id' => 'search',
            'keywords' => ['search', 'site search', 'search page', 'search the site', 'look up', 'lookup'],
            'reply' => "You can search the whole site from the Search page — news, events, pages, documents and more. Type a name, subject or topic and the results will show everything that matches.",
            'links' => [
                cb_link('Search the Site', '/pages/search.php'),
                cb_link('News & Events', '/pages/news.php'),
                cb_link('Document Centre', '/pages/documents.php'),
            ],
            'suggestions' => ['News & events', 'Document centre', 'Contact the school'],
        ],
        [
            'id' => 'best_students',
            'keywords' => ['best student', 'best students', 'top student', 'top students', 'star student', 'star students', 'achievers', 'top achievers', 'best kcse'],
            'reply' => "Our Best KCSE Students page celebrates the top performers and their achievements. For a full picture of results over the years, visit the Academic Performance and KCSE Results pages.",
            'links' => [
                cb_link('Best KCSE Students', '/pages/best_students.php'),
                cb_link('KCSE Results', '/pages/results.php'),
                cb_link('Academic Performance', '/pages/academics.php'),
            ],
            'suggestions' => ['KCSE results', 'About the school', 'News & events'],
        ],
        [
            'id' => 'greeting',
            'keywords' => ['hello', 'hi', 'hey', 'habari', 'jambo', 'good morning', 'good afternoon', 'good evening', 'start', 'start over'],
            'reply' => "Hello! I'm the {$school} website assistant. I can help with admissions, fees, results, documents, events, contact details and other pages. What would you like to know?",
            'links' => [],
            'suggestions' => ['Admissions', 'School fees', 'KCSE results', 'Contact the school'],
        ],
        [
            'id' => 'thanks',
            'keywords' => ['thank', 'thanks', 'thank you', 'asante', 'appreciate', 'appreciated', 'helpful'],
            'reply' => "You're welcome! If you need anything else, just ask — I can point you to admissions, fees, results, documents, events, contact details and more.",
            'links' => [],
            'suggestions' => ['Admissions', 'School fees', 'Contact the school'],
        ],
        [
            'id' => 'bye',
            'keywords' => ['bye', 'goodbye', 'good bye', 'kwaheri', 'see you', 'later', 'that is all', 'thats all', 'that s all'],
            'reply' => "Goodbye, and thank you for visiting {$school}. If you need us later, the school office details are always on the Contact page.",
            'links' => [cb_link('Contact the School', '/pages/contact.php')],
            'suggestions' => [],
        ],
        [
            'id' => 'help',
            'keywords' => ['help', 'menu', 'options', 'what can you do', 'what can i ask', 'chatbot', 'assistant', 'support', 'guide', 'navigate', 'pages', 'page', 'website', 'site map', 'sitemap'],
            'reply' => "I can guide you around the site. Try asking for admissions, school fees, KCSE results, assignments, documents, news, events, facilities, the photo gallery, alumni, leadership, contact details, feedback or reporting an issue — and I'll give you the page link.",
            'links' => [
                cb_link('Home', '/index.php'),
                cb_link('About the School', '/pages/about.php'),
                cb_link('Contact the School', '/pages/contact.php'),
            ],
            'suggestions' => ['Admissions', 'School fees', 'KCSE results', 'Contact the school'],
        ],
    ];
}

$fallbackLinks = [
    cb_link('Home', '/index.php'),
    cb_link('Admissions', '/pages/admissions.php'),
    cb_link('Finance & Fees', '/pages/finance.php'),
    cb_link('KCSE Results', '/pages/results.php'),
    cb_link('Document Centre', '/pages/documents.php'),
    cb_link('Contact the School', '/pages/contact.php'),
];

$fallbackSuggestions = ['Admissions', 'School fees', 'KCSE results', 'Contact the school'];

$normalized = cb_normalize($message);

if ($normalized === '') {
    echo json_encode([
        'reply' => 'Hello! Ask me about admissions, fees, results, documents, events, contact details — or any page on the site — and I will point you to the right place.',
        'links' => [],
        'suggestions' => ['Admissions', 'School fees', 'KCSE results', 'Contact the school'],
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

$best = null;
$bestScore = 0;
foreach (cb_intents() as $intent) {
    $score = 0;
    foreach ($intent['keywords'] as $keyword) {
        if (cb_matches($normalized, $keyword)) {
            $score += strpos(trim($keyword), ' ') !== false ? 4 : 2;
        }
    }
    if ($score > $bestScore) {
        $bestScore = $score;
        $best = $intent;
    }
}

if ($best === null) {
    khs_log('api', 'chatbot fallback', ['message' => $message]);
    echo json_encode([
        'reply' => "I'm not sure about that one, but I can still help you find the right page. Try asking about admissions, school fees, KCSE results, assignments, documents, news, events, facilities, alumni, leadership, contact details or reporting an issue. You can also call or email the school office.",
        'links' => $fallbackLinks,
        'suggestions' => $fallbackSuggestions,
    ], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
    exit;
}

echo json_encode([
    'reply' => $best['reply'],
    'links' => $best['links'],
    'suggestions' => $best['suggestions'],
], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
