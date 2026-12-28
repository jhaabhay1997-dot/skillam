<?php
/**
 * Public Website Content & CMS Data Layer
 *
 * Queries `cms_content` and `batches` from `skil3775_admission` with safe
 * fallback to verified Skillam content. Never invents fake stats or credentials.
 */

declare(strict_types=1);

/**
 * Fetch published CMS sections for a given page_slug, keyed by section_key.
 *
 * @return array<string, array<string, mixed>>
 */
function skillam_get_cms_sections(string $pageSlug): array
{
    static $cache = [];
    if (isset($cache[$pageSlug])) {
        return $cache[$pageSlug];
    }

    $result = [];
    try {
        $rows = Database::fetchAll(
            'SELECT section_key, title, subtitle, body, media_path, meta_json, sort_order
             FROM cms_content
             WHERE page_slug = ? AND is_published = 1
             ORDER BY sort_order ASC, id ASC',
            [$pageSlug]
        );
        foreach ($rows as $row) {
            if (!empty($row['meta_json']) && is_string($row['meta_json'])) {
                $decoded = json_decode($row['meta_json'], true);
                $row['meta'] = is_array($decoded) ? $decoded : [];
            } else {
                $row['meta'] = [];
            }
            $result[$row['section_key']] = $row;
        }
    } catch (Throwable $e) {
        // Safe fallback to static verified content if DB or table is unavailable
        $result = [];
    }

    $cache[$pageSlug] = $result;
    return $result;
}

/**
 * Get a single CMS section or return null if not present.
 *
 * @return array<string, mixed>|null
 */
function skillam_cms_section(string $pageSlug, string $sectionKey): ?array
{
    $sections = skillam_get_cms_sections($pageSlug);
    return $sections[$sectionKey] ?? null;
}

/**
 * Fetch upcoming/active batches from DB with safe fallback.
 *
 * @return array<int, array<string, mixed>>
 */
function skillam_get_upcoming_batches(?string $courseCode = null, int $limit = 6): array
{
    try {
        if ($courseCode !== null && $courseCode !== '') {
            $rows = Database::fetchAll(
                "SELECT batch_code, batch_name, course_code, schedule_text, start_date, end_date, capacity, status
                 FROM batches
                 WHERE status IN ('upcoming', 'active') AND course_code = ?
                 ORDER BY CASE WHEN start_date IS NULL THEN 1 ELSE 0 END, start_date ASC
                 LIMIT ?",
                [$courseCode, $limit]
            );
        } else {
            $rows = Database::fetchAll(
                "SELECT batch_code, batch_name, course_code, schedule_text, start_date, end_date, capacity, status
                 FROM batches
                 WHERE status IN ('upcoming', 'active')
                 ORDER BY CASE WHEN start_date IS NULL THEN 1 ELSE 0 END, start_date ASC
                 LIMIT ?",
                [$limit]
            );
        }
        if (!empty($rows)) {
            return $rows;
        }
    } catch (Throwable $e) {
        // Fallback below
    }

    // Verified static batch schedule fallback (no fake dates)
    $fallback = [
        [
            'batch_code'    => 'AVN-NEXT',
            'batch_name'    => 'Aviation, Cabin Crew & Ground Staff',
            'course_code'   => 'aviation',
            'schedule_text' => 'Weekday & Weekend Offline Batches (Delhi & Kanpur)',
            'start_date'    => null,
            'status'        => 'upcoming',
        ],
        [
            'batch_code'    => 'ENG-NEXT',
            'batch_name'    => 'Spoken English & Personality Development',
            'course_code'   => 'english',
            'schedule_text' => 'Morning & Evening Interactive Batches',
            'start_date'    => null,
            'status'        => 'upcoming',
        ],
        [
            'batch_code'    => 'CMP-NEXT',
            'batch_name'    => 'Basic & Advanced Computer Lab',
            'course_code'   => 'computer',
            'schedule_text' => '100% Practical Lab Sessions (Weekday & Weekend)',
            'start_date'    => null,
            'status'        => 'upcoming',
        ],
    ];

    if ($courseCode !== null && $courseCode !== '') {
        return array_values(array_filter($fallback, static fn ($b) => $b['course_code'] === $courseCode));
    }

    return $fallback;
}

/**
 * Verified Skillam Branches & Contact Details.
 *
 * @return array<string, array<string, string>>
 */
function skillam_branches(): array
{
    return [
        'delhi' => [
            'name'    => 'Delhi Branch (Dwarka Mor)',
            'address' => 'Metro Pillar No. 796, Dwarka Mor, Plot No. 456 1st Floor, New Delhi, Delhi 110078',
            'phone1'  => '011-4506 6413',
            'phone2'  => '+91 81308 46706',
            'tel1'    => '01145066413',
            'tel2'    => '+918130846706',
            'email'   => 'Info@skillamedtech.in',
            'map_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3502.3544868518443!2d77.02373029678955!3d28.619135999999994!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x390d05eb7542b41b%3A0xda54a26bb29a46f0!2sSkillam%20Education%20and%20Technology!5e0!3m2!1sen!2sin!4v1744286611968!5m2!1sen!2sin',
        ],
        'kanpur' => [
            'name'    => 'Kanpur Branch (Barra)',
            'address' => 'Ground Floor, C-915, Thana Road, near Little Gems School, New, Barra, Kanpur, Uttar Pradesh 208027',
            'phone1'  => '011-4506 6413',
            'phone2'  => '+91 88400 32052',
            'tel1'    => '01145066413',
            'tel2'    => '+918840032052',
            'email'   => 'Info@skillamedtech.in',
            'map_url' => 'https://www.google.com/maps/embed?pb=!1m18!1m12!1m3!1d3572.916074614512!2d80.29815247525411!3d26.42618477694054!2m3!1f0!2f0!3f0!3m2!1i1024!2i768!4f13.1!3m3!1m2!1s0x399c47c7c6c274c7%3A0x96246d0cd5a59170!2sSkillam%20Education%20and%20Technology!5e0!3m2!1sen!2sin!4v1759064351138!5m2!1sen!2sin',
        ],
    ];
}

/**
 * Verified Skillam Stats (with CMS override support).
 *
 * @return array<int, array<string, string|int>>
 */
function skillam_stats(): array
{
    $cms = skillam_cms_section('home', 'stats');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        ['value' => 1500, 'suffix' => '+', 'display' => '1,500+', 'label' => 'Total Students Trained', 'icon' => 'images/students.webp'],
        ['value' => 7,    'suffix' => '+', 'display' => '7+',     'label' => 'Years of Experience',     'icon' => 'images/experience.webp'],
        ['value' => 20,   'suffix' => '+', 'display' => '20+',    'label' => 'Industry Awards',         'icon' => 'images/awards.webp'],
        ['value' => 200,  'suffix' => '+', 'display' => '200+',   'label' => 'Successful Placements',   'icon' => 'images/team leader.webp'],
    ];
}

/**
 * Verified Airline Partners.
 *
 * @return array<int, array<string, string>>
 */
function skillam_airlines(): array
{
    return [
        ['name' => 'IndiGo',             'logo' => 'images/Indigo.webp',                     'url' => 'https://www.goindigo.in/'],
        ['name' => 'Emirates',           'logo' => 'images/Emirates.webp',                   'url' => 'https://www.emirates.com/'],
        ['name' => 'Qatar Airways',      'logo' => 'images/Qatar Airways.webp',              'url' => 'https://www.qatarairways.com/'],
        ['name' => 'SpiceJet',           'logo' => 'images/SpiceJet.webp',                   'url' => 'https://www.spicejet.com/'],
        ['name' => 'Lufthansa',          'logo' => 'images/lufthansa.webp',                  'url' => 'https://www.lufthansa.com/'],
        ['name' => 'Air India',          'logo' => 'images/air india.webp',                  'url' => 'https://www.airindia.com/'],
        ['name' => 'Air India SATS',     'logo' => 'images/AIR INDIA SATS NEW LOGO.png',     'url' => 'https://www.aisats.in/'],
        ['name' => 'Akasa Air',          'logo' => 'images/Akasa-Air-Logo.png',              'url' => 'https://www.akasaair.com/'],
        ['name' => 'Etihad Airways',     'logo' => 'images/Etihad-Airways-Logo.jpg.jpeg',    'url' => 'https://www.etihad.com/'],
        ['name' => 'Singapore Airlines', 'logo' => 'images/Singapore-Airlines-logo.jpg.jpeg','url' => 'https://www.singaporeair.com/'],
    ];
}

/**
 * Verified Faculty / Trainers (from existing Skillam about.html, with CMS override).
 *
 * @return array<int, array<string, string>>
 */
function skillam_faculty(): array
{
    $cms = skillam_cms_section('home', 'faculty');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        ['name' => 'Ankur',     'role' => 'Director',                        'bio' => 'Founder & head of Skillam Institute.',                                'image' => 'images/client1-optimized.webp'],
        ['name' => 'Sachin',    'role' => 'Aviation Trainer',                'bio' => 'Cabin crew & ground staff training expert.',                          'image' => 'images/client4-optimized.webp'],
        ['name' => 'Siddharth', 'role' => 'English Trainer',                 'bio' => 'Expert in spoken English, IELTS, and communication skills.',          'image' => 'images/Sids.webp'],
        ['name' => 'Aditya',    'role' => 'GD Trainer',                      'bio' => 'Trains students for group discussions & interview skills.',           'image' => 'images/client2-optimized.webp'],
        ['name' => 'Sagar',     'role' => 'Computer Instructor',             'bio' => 'Teaches basic to advanced computer skills & coding.',                 'image' => 'images/client3-optimized.webp'],
        ['name' => 'Ansul',     'role' => 'Personality Development Trainer', 'bio' => 'Focuses on confidence building & leadership skills.',                 'image' => 'images/client3-optimized.webp'],
        ['name' => 'Rohan',     'role' => 'Soft Skills Coach',               'bio' => 'Teaches etiquette, communication & business skills.',                 'image' => 'images/client4-optimized.webp'],
        ['name' => 'Vishal',    'role' => 'CAD Course Instructor',           'bio' => 'Expert in AutoCAD, 3D modeling, and design software.',                'image' => 'images/client2-optimized.webp'],
    ];
}

function skillam_normalize_course_category(string $rawCategory): string
{
    $cat = strtolower(trim($rawCategory));
    if (strpos($cat, 'aviation') !== false || strpos($cat, 'cabin') !== false || strpos($cat, 'ground') !== false) {
        return 'aviation';
    }
    if (strpos($cat, 'english') !== false || strpos($cat, 'language') !== false || strpos($cat, 'communication') !== false) {
        return 'english';
    }
    if (strpos($cat, 'computer') !== false || strpos($cat, 'it') !== false || strpos($cat, 'tech') !== false) {
        return 'computer';
    }
    return $cat !== '' ? $cat : 'computer';
}

/**
 * Verified Courses Catalog (Core Programs + Dynamic DB Courses).
 *
 * @return array<string, array<string, mixed>>
 */
function skillam_courses(): array
{
    static $cachedCourses = null;
    if ($cachedCourses !== null) {
        return $cachedCourses;
    }

    $catalog = [];
    $defaultImages = [
        'aviation' => 'images/Aviation Training.png',
        'english'  => 'images/english-hero.jpg',
        'computer' => 'images/computer-hero.jpg',
    ];
    $slugImages = [
        'cabin-crew'        => 'images/Cabin Crew Training.png',
        'ground-staff'      => 'images/Ground Staff Training.png',
        'hospitality'       => 'images/Hospitality Training.png',
        'basic-computer'    => 'images/course-basic-it.jpg',
        'advanced-computer' => 'images/course-advanced-it.jpg',
    ];

    try {
        $dbCourses = Database::fetchAll(
            'SELECT course_code, title, category, duration, fees, eligibility, curriculum, description, image_path, is_active
             FROM courses
             WHERE is_active = 1
             ORDER BY id ASC'
        );

        foreach ($dbCourses as $row) {
            $code = strtolower(trim((string) ($row['course_code'] ?? '')));
            if ($code === '') {
                continue;
            }

            $normCat = skillam_normalize_course_category((string) ($row['category'] ?? ''));
            $lines   = array_values(array_filter(array_map('trim', preg_split('/\r\n|\r|\n/', (string) ($row['curriculum'] ?? '')) ?: [])));
            $modules = [];
            foreach ($lines as $idx => $line) {
                $modules[] = [
                    'title'    => 'Module ' . ($idx + 1) . ': ' . $line,
                    'duration' => (string) ($row['duration'] ?: 'Included'),
                    'topics'   => $line,
                ];
            }

            $imagePath = trim((string) ($row['image_path'] ?? ''));

            $catalog[$code] = [
                'slug'        => $code,
                'title'       => (string) $row['title'],
                'category'    => $normCat,
                'tag'         => (string) ($row['category'] ?: ucfirst($normCat)),
                'duration'    => (string) ($row['duration'] ?: 'Flexible'),
                'mode'        => 'Offline',
                'eligibility' => (string) ($row['eligibility'] ?: 'Open to All'),
                'image'       => $imagePath !== '' ? $imagePath : ($slugImages[$code] ?? ($defaultImages[$normCat] ?? 'images/computer.webp')),
                'page_url'    => 'courses/detail.php?course=' . urlencode($code),
                'short_desc'  => (string) ($row['description'] ?: 'Career-focused practical training at Skillam.'),
                'highlights'  => array_slice($lines, 0, 3) ?: ['Practical Training', 'Expert Faculty', 'Skillam Certification'],
                'careers'     => [],
                'modules'     => $modules,
            ];
        }
    } catch (Throwable $e) {
        $catalog = [];
    }

    $cachedCourses = $catalog;
    return $cachedCourses;
}

/**
 * Fetch courses belonging to a specific category ('computer', 'aviation', 'english').
 *
 * @return array<string, array<string, mixed>>
 */
function skillam_courses_by_category(string $category): array
{
    $norm = skillam_normalize_course_category($category);
    return array_filter(
        skillam_courses(),
        static fn (array $course): bool => ($course['category'] ?? '') === $norm
    );
}

/**
 * Verified Testimonials (with CMS override support).
 *
 * @return array<int, array<string, string>>
 */
function skillam_testimonials(): array
{
    $cms = skillam_cms_section('home', 'testimonials');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        return $cms['meta']['items'];
    }

    return [
        [
            'name'   => 'Muskan',
            'role'   => 'Skillam Student',
            'image'  => 'images/aviation1.webp',
            'quote'  => 'I truly enjoyed my time here. The environment is very welcoming, and everyone is supportive which makes the overall experience smooth and stress-free.',
            'rating' => '5',
        ],
        [
            'name'   => 'Rahul',
            'role'   => 'Skillam Student',
            'image'  => 'images/aviation15.webp',
            'quote'  => 'The institute maintains a high level of professionalism. From the way they guide to the way they handle every detail, everything feels well organized and reliable.',
            'rating' => '5',
        ],
        [
            'name'   => 'Nisha',
            'role'   => 'Skillam Student',
            'image'  => 'images/testi4.webp',
            'quote'  => 'I felt motivated and confident throughout. The atmosphere is positive, and they genuinely focus on making sure each individual feels valued.',
            'rating' => '5',
        ],
        [
            'name'   => 'Chavi',
            'role'   => 'Skillam Student',
            'image'  => 'images/testi5.webp',
            'quote'  => "It's rare to find such a friendly and helpful place. They pay attention to every small detail and make you feel comfortable from day one.",
            'rating' => '5',
        ],
        [
            'name'   => 'Kashish',
            'role'   => 'Skillam Student',
            'image'  => 'images/testi7.webp',
            'quote'  => 'I am very happy with the experience. The people here are approachable, encouraging, and always ready to provide the right guidance whenever needed.',
            'rating' => '5',
        ],
    ];
}

/**
 * Verified FAQs (with CMS override support).
 *
 * @return array<int, array<string, string>>
 */
function skillam_faqs(string $category = 'all'): array
{
    $cms = skillam_cms_section('faqs', 'items');
    if ($cms && !empty($cms['meta']['items']) && is_array($cms['meta']['items'])) {
        $items = $cms['meta']['items'];
    } else {
        $items = [
            ['category' => 'english',  'q' => 'What courses does Skillam offer for English learning?', 'a' => 'Skillam provides Spoken English, Business English, IELTS Preparation, and Personality Development courses.'],
            ['category' => 'english',  'q' => 'How long does it take to become fluent in English?', 'a' => 'It depends on your current level, but with regular practice and our structured courses, you can see improvement within 3–6 months.'],
            ['category' => 'aviation', 'q' => 'What courses does Skillam Aviation offer?', 'a' => 'Skillam Aviation offers Cabin Crew Training, Ground Staff Training, and Hospitality Training.'],
            ['category' => 'general',  'q' => 'What teaching methods does Skillam use?', 'a' => 'We use interactive learning techniques, role-playing, real-life conversations, practical simulations, and personalized coaching.'],
            ['category' => 'general',  'q' => 'Who can join Skillam?', 'a' => 'Anyone! Our courses are designed for beginners, 10+2 students, graduates, and working professionals looking to upskill.'],
            ['category' => 'general',  'q' => 'Do I get a certificate after completion?', 'a' => 'Yes! All Skillam courses come with a verified certificate upon successful completion.'],
            ['category' => 'aviation', 'q' => 'Does Skillam Aviation provide placement assistance?', 'a' => 'Yes, we offer dedicated placement support including resume building, mock interviews, and airline interview connections.'],
            ['category' => 'general',  'q' => 'How can I enroll in a course at Skillam?', 'a' => 'You can visit our Delhi or Kanpur centre, call 011-45066413, or submit the admission enquiry form on our website.'],
            ['category' => 'computer', 'q' => 'What is the eligibility for Basic & Advanced Computer courses?', 'a' => '10th Pass with basic English knowledge for Basic Computer (3 months), and basic computer familiarity or 10+2 for Advanced Computer (3–6 months).'],
            ['category' => 'english',  'q' => 'Will I get speaking practice in the English course?', 'a' => 'Yes, our courses include interactive speaking exercises, group discussions, and live practice sessions.'],
        ];
    }

    if ($category === 'all') {
        return $items;
    }

    return array_values(array_filter($items, static fn ($item) => ($item['category'] ?? 'general') === $category));
}

/**
 * Published gallery sections for a given target ('main_gallery', 'aviation', 'english', 'computer').
 *
 * @return array<int, array{key:string, title:string}>
 */
function skillam_gallery_sections(string $target = 'main_gallery'): array
{
    $sections = skillam_get_cms_sections('gallery_section');
    $matched = [];
    foreach ($sections as $key => $row) {
        $rowTarget = (string) ($row['meta']['target'] ?? 'main_gallery');
        if ($rowTarget === $target) {
            $matched[] = [
                'key'   => (string) $key,
                'title' => (string) ($row['title'] ?? $key),
            ];
        }
    }

    return $matched;
}

/**
 * Fetch published gallery images assigned to sections of a given target.
 * Falls back to $fallback if no DB gallery items exist for that target yet.
 *
 * @param array<int, array<string, string>> $fallback
 * @return array<int, array<string, string>>
 */
function skillam_gallery_items_for_target(string $target, array $fallback = []): array
{
    $sections = skillam_gallery_sections($target);
    if (empty($sections)) {
        return $fallback;
    }

    $sectionMap = [];
    foreach ($sections as $sec) {
        $sectionMap[$sec['key']] = $sec['title'];
    }

    $rawItems = skillam_get_cms_sections('gallery_item');
    if (empty($rawItems)) {
        return $fallback;
    }

    $grouped = [];
    foreach ($sections as $sec) {
        $grouped[$sec['key']] = [];
    }

    foreach ($rawItems as $row) {
        $secKey = (string) ($row['meta']['section'] ?? '');
        $src = trim((string) ($row['media_path'] ?? ''));
        if ($src === '' || !isset($sectionMap[$secKey])) {
            continue;
        }
        $label = trim((string) ($row['title'] ?? ''));
        if ($label === '') {
            $label = $sectionMap[$secKey];
        }
        $alt = trim((string) ($row['subtitle'] ?? ''));
        if ($alt === '') {
            $alt = $label;
        }
        $grouped[$secKey][] = [
            'src'      => $src,
            'category' => $secKey,
            'label'    => $label,
            'alt'      => $alt,
        ];
    }

    // Round-robin interleave: pick 1 image per subsection in section order per pass
    $matched = [];
    $maxLen = 0;
    foreach ($grouped as $list) {
        $maxLen = max($maxLen, count($list));
    }
    for ($i = 0; $i < $maxLen; $i++) {
        foreach ($sections as $sec) {
            $key = $sec['key'];
            if (isset($grouped[$key][$i])) {
                $matched[] = $grouped[$key][$i];
            }
        }
    }

    return !empty($matched) ? $matched : $fallback;
}

/**
 * Gallery Items from Gallery Manager (returns empty array when no photos are uploaded).
 *
 * @return array<int, array<string, string>>
 */
function skillam_gallery_items(): array
{
    return skillam_gallery_items_for_target('main_gallery', []);
}
