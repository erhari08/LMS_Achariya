<?php

namespace App\Support;

use App\Models\Course;
use App\Models\CourseBundle;
use Illuminate\Support\Facades\Schema;

class LandingCatalog
{
    /**
     * Get the list of categories displayed in the navbar and course filter tabs.
     *
     * @return array<int, array{id: string, label: string, count: int, icon: string}>
     */
    public static function categories(): array
    {
        $courses = self::publishedCourses();
        $counts = [];
        foreach ($courses as $course) {
            $cat = $course['category'];
            $counts[$cat] = ($counts[$cat] ?? 0) + 1;
        }

        return [
            ['id' => 'all', 'label' => 'All Courses', 'count' => count($courses), 'icon' => 'sparkles'],
            ['id' => 'web-ai', 'label' => 'Web & AI Engineering', 'count' => $counts['web-ai'] ?? 0, 'icon' => 'code'],
            ['id' => 'k12-stem', 'label' => 'K-12 & Exam Prep', 'count' => $counts['k12-stem'] ?? 0, 'icon' => 'atom'],
            ['id' => 'data-science', 'label' => 'Data & Analytics', 'count' => $counts['data-science'] ?? 0, 'icon' => 'chart'],
            ['id' => 'design-product', 'label' => 'UI/UX & Product', 'count' => $counts['design-product'] ?? 0, 'icon' => 'layers'],
        ];
    }

    /**
     * Get published catalog courses from the database, falling back to default catalog entries if none are seeded.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publishedCourses(): array
    {
        if (Schema::hasTable('courses')) {
            if (Course::query()->exists() || ! app()->runningUnitTests()) {
                return Course::query()
                    ->with('units.lessons')
                    ->where('is_published', true)
                    ->orderBy('id')
                    ->get()
                    ->map(static fn (Course $course): array => $course->toCatalogArray())
                    ->all();
            }
        }

        return self::defaultCourses();
    }

    /**
     * Get published course bundles enriched with their included course details.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function publishedBundles(): array
    {
        if (! Schema::hasTable('course_bundles')) {
            return [];
        }

        return CourseBundle::query()
            ->where('is_published', true)
            ->orderBy('id')
            ->get()
            ->map(static function (CourseBundle $bundle): ?array {
                $requestedIds = array_values(array_unique($bundle->course_ids ?? []));
                $courses = self::coursesByIds($requestedIds);

                if (count($courses) === 0 || count($courses) !== count($requestedIds)) {
                    return null;
                }

                $regularTotal = array_sum(array_column($courses, 'price'));

                return [
                    'id' => $bundle->id,
                    'slug' => $bundle->slug,
                    'title' => $bundle->title,
                    'subtitle' => $bundle->subtitle,
                    'badge' => $bundle->badge,
                    'courseIds' => array_column($courses, 'id'),
                    'courses' => $courses,
                    'bundlePrice' => $bundle->bundle_price,
                    'originalPrice' => max($bundle->original_price, $regularTotal),
                ];
            })
            ->filter()
            ->values()
            ->all();
    }

    /**
     * Get the catalog courses used by the landing page grid, search, and modals.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function courses(): array
    {
        return self::publishedCourses();
    }

    /**
     * Get the default built-in catalog course definitions for seeding and fallback.
     *
     * @return array<int, array<string, mixed>>
     */
    public static function defaultCourses(): array
    {
        return [
            [
                'id' => 'fullstack-laravel-ai',
                'title' => 'Full-Stack Web & AI Engineering Bootcamp 2026',
                'subtitle' => 'Master Laravel 13, Tailwind v4, TypeScript, and LLM workflows with 12 live projects.',
                'category' => 'web-ai',
                'categoryLabel' => 'Web & AI Engineering',
                'level' => 'Beginner',
                'instructor' => 'Aarav Mehta',
                'instructorRole' => 'Principal Staff Engineer, Ex-Stripe',
                'rating' => 4.9,
                'reviews' => 14820,
                'students' => '64.2k',
                'duration' => '38h 20m',
                'lessons' => 214,
                'price' => 19,
                'originalPrice' => 89,
                'badge' => 'Bestseller',
                'badgeTone' => 'amber',
                'gradient' => 'from-indigo-600 via-violet-600 to-purple-700',
                'accent' => '#818CF8',
                'illustration' => 'code',
                'outcomes' => [
                    'Build production REST & Inertia apps with authentication, queues, and caching',
                    'Integrate streaming AI assistants, vector search, and prompt guardrails',
                    'Deploy zero-downtime cloud pipelines with automated Pest test suites',
                ],
                'curriculum' => [
                    ['title' => 'Module 1: Modern Architecture, Routing & Blade Components', 'meta' => '18 lessons • 4h 10m'],
                    ['title' => 'Module 2: Interactive Tailwind v4 UI & State Patterns', 'meta' => '24 lessons • 6h 45m'],
                    ['title' => 'Module 3: AI Agents, Retrieval & Production Deployment', 'meta' => '31 lessons • 9h 15m'],
                ],
            ],
            [
                'id' => 'visual-physics-jee',
                'title' => '3D Visual Physics & Calculus Mastery (Grades 11–12 / JEE)',
                'subtitle' => 'Interactive 3D simulations for mechanics, electromagnetism, and differential calculus.',
                'category' => 'k12-stem',
                'categoryLabel' => 'K-12 & Exam Prep',
                'level' => 'Live Cohort',
                'instructor' => 'Dr. Kavya Nair',
                'instructorRole' => 'IIT Madras PhD • 12 Yrs Teaching',
                'rating' => 4.9,
                'reviews' => 19450,
                'students' => '92.5k',
                'duration' => '52h 00m',
                'lessons' => 180,
                'price' => 24,
                'originalPrice' => 99,
                'badge' => 'Live 1:1 Doubt',
                'badgeTone' => 'emerald',
                'gradient' => 'from-fuchsia-600 via-purple-700 to-indigo-800',
                'accent' => '#F472B6',
                'illustration' => 'atom',
                'outcomes' => [
                    'Visualize kinematics, vectors, and wave optics with interactive 3D models',
                    'Solve JEE Advanced & Board multi-concept numericals under 90 seconds',
                    'Get 24/7 2-teacher live doubt resolution and adaptive mock test analytics',
                ],
                'curriculum' => [
                    ['title' => 'Unit 1: Kinematics & Projectile Motion Simulations', 'meta' => '22 visual labs • 7h 30m'],
                    ['title' => 'Unit 2: Rotational Dynamics & Energy Conservation', 'meta' => '26 visual labs • 9h 20m'],
                    ['title' => 'Unit 3: Timed Mock Sprints & 1:1 Error Diagnostics', 'meta' => '15 mock tests • 12h 00m'],
                ],
            ],
            [
                'id' => 'python-data-ml',
                'title' => 'Applied Python, Data Analytics & Machine Learning',
                'subtitle' => 'From SQL and Pandas to predictive modeling, dashboards, and real-world case studies.',
                'category' => 'data-science',
                'categoryLabel' => 'Data & Analytics',
                'level' => 'Intermediate',
                'instructor' => 'Elena Rostova',
                'instructorRole' => 'Lead Data Scientist, FinTech',
                'rating' => 4.8,
                'reviews' => 9310,
                'students' => '41.8k',
                'duration' => '31h 45m',
                'lessons' => 162,
                'price' => 17,
                'originalPrice' => 79,
                'badge' => 'Highest Rated',
                'badgeTone' => 'indigo',
                'gradient' => 'from-cyan-600 via-blue-700 to-indigo-800',
                'accent' => '#38BDF8',
                'illustration' => 'chart',
                'outcomes' => [
                    'Clean, analyze, and visualize multi-million-row datasets with Pandas & Polars',
                    'Train and evaluate classification, regression, and forecasting pipelines',
                    'Present executive-ready insights with interactive cohort notebooks',
                ],
                'curriculum' => [
                    ['title' => 'Module 1: Exploratory Analysis & Statistical Intuition', 'meta' => '20 lessons • 5h 40m'],
                    ['title' => 'Module 2: Supervised ML & Feature Engineering Labs', 'meta' => '28 lessons • 8h 15m'],
                    ['title' => 'Module 3: Capstone Demand Forecasting System', 'meta' => '14 lessons • 6h 20m'],
                ],
            ],
            [
                'id' => 'foundation-math-olympiad',
                'title' => 'Interactive Foundation Math & Logic (Grades 6–10)',
                'subtitle' => 'Gamified visual geometry, algebra stories, and Olympiad problem solving for school learners.',
                'category' => 'k12-stem',
                'categoryLabel' => 'K-12 & Exam Prep',
                'level' => 'Beginner',
                'instructor' => 'Rohan Kulkarni',
                'instructorRole' => 'National Olympiad Mentor',
                'rating' => 4.9,
                'reviews' => 11240,
                'students' => '58.0k',
                'duration' => '28h 15m',
                'lessons' => 145,
                'price' => 15,
                'originalPrice' => 69,
                'badge' => 'Visual 3D',
                'badgeTone' => 'rose',
                'gradient' => 'from-orange-500 via-rose-500 to-pink-600',
                'accent' => '#FDBA74',
                'illustration' => 'shapes',
                'outcomes' => [
                    'Build rock-solid intuition in algebra, ratios, and coordinate geometry',
                    'Practice daily 10-minute adaptive streaks with instant animated hints',
                    'Weekly parent progress reports and personalized revision flashcards',
                ],
                'curriculum' => [
                    ['title' => 'Chapter 1: Visual Algebra & Linear Equations', 'meta' => '19 interactive games • 5h 00m'],
                    ['title' => 'Chapter 2: Geometry Proofs in Motion', 'meta' => '24 visual labs • 6h 30m'],
                    ['title' => 'Chapter 3: Olympiad Puzzles & Speed Drills', 'meta' => '30 challenges • 5h 45m'],
                ],
            ],
            [
                'id' => 'ui-ux-design-systems',
                'title' => 'Product UI/UX, Figma Systems & Motion Prototyping',
                'subtitle' => 'Design high-converting SaaS & EdTech interfaces from wireframes to design tokens.',
                'category' => 'design-product',
                'categoryLabel' => 'UI/UX & Product',
                'level' => 'Beginner',
                'instructor' => 'Maya Lin',
                'instructorRole' => 'Design Director, EdTech Studio',
                'rating' => 4.8,
                'reviews' => 6890,
                'students' => '29.4k',
                'duration' => '24h 50m',
                'lessons' => 118,
                'price' => 18,
                'originalPrice' => 84,
                'badge' => 'New Cohort',
                'badgeTone' => 'amber',
                'gradient' => 'from-violet-600 via-fuchsia-600 to-rose-500',
                'accent' => '#E879F9',
                'illustration' => 'layers',
                'outcomes' => [
                    'Create scalable component libraries with Figma variables and auto-layout',
                    'Run usability tests and micro-interaction prototypes for mobile & web',
                    'Ship 4 portfolio-grade case studies reviewed by senior designers',
                ],
                'curriculum' => [
                    ['title' => 'Module 1: Visual Hierarchy, Typography & Color Tokens', 'meta' => '16 lessons • 4h 20m'],
                    ['title' => 'Module 2: Multi-Brand Design Systems in Figma', 'meta' => '22 lessons • 7h 10m'],
                    ['title' => 'Module 3: Interactive Prototyping & Developer Handoff', 'meta' => '14 lessons • 4h 40m'],
                ],
            ],
            [
                'id' => 'genai-llm-systems',
                'title' => 'Generative AI, RAG & Agentic Workflows in Production',
                'subtitle' => 'Architect reliable AI applications with evals, tool calling, and structured outputs.',
                'category' => 'web-ai',
                'categoryLabel' => 'Web & AI Engineering',
                'level' => 'Intermediate',
                'instructor' => 'Marcus Vance',
                'instructorRole' => 'AI Systems Architect',
                'rating' => 4.9,
                'reviews' => 8430,
                'students' => '37.1k',
                'duration' => '22h 30m',
                'lessons' => 104,
                'price' => 29,
                'originalPrice' => 119,
                'badge' => 'Bestseller',
                'badgeTone' => 'amber',
                'gradient' => 'from-slate-800 via-indigo-900 to-violet-800',
                'accent' => '#A78BFA',
                'illustration' => 'spark',
                'outcomes' => [
                    'Design hybrid retrieval pipelines with chunking, reranking, and citations',
                    'Build automated LLM evaluation suites to eliminate silent regressions',
                    'Orchestrate multi-step tool-calling agents with cost and latency budgets',
                ],
                'curriculum' => [
                    ['title' => 'Module 1: Prompting, Structured JSON & Function Calling', 'meta' => '15 lessons • 4h 00m'],
                    ['title' => 'Module 2: Production RAG & Vector Indexing', 'meta' => '21 lessons • 6h 45m'],
                    ['title' => 'Module 3: Agent Evals, Tracing & Guardrails', 'meta' => '18 lessons • 5h 50m'],
                ],
            ],
            [
                'id' => 'sql-bi-dashboards',
                'title' => 'SQL Mastery, Power BI & Product Experimentation',
                'subtitle' => 'Write fast analytical SQL, design A/B tests, and automate executive KPI dashboards.',
                'category' => 'data-science',
                'categoryLabel' => 'Data & Analytics',
                'level' => 'Beginner',
                'instructor' => 'Priya Sharma',
                'instructorRole' => 'Analytics Lead, E-Commerce',
                'rating' => 4.7,
                'reviews' => 5620,
                'students' => '26.7k',
                'duration' => '19h 10m',
                'lessons' => 96,
                'price' => 14,
                'originalPrice' => 64,
                'badge' => 'Career Track',
                'badgeTone' => 'indigo',
                'gradient' => 'from-emerald-600 via-teal-700 to-cyan-800',
                'accent' => '#34D399',
                'illustration' => 'chart',
                'outcomes' => [
                    'Master CTEs, window functions, and query optimization on real schemas',
                    'Design cohort retention, funnel conversion, and LTV dashboards',
                    'Analyze A/B test significance without statistical pitfalls',
                ],
                'curriculum' => [
                    ['title' => 'Module 1: Relational Modeling & Analytical SQL', 'meta' => '18 lessons • 5h 10m'],
                    ['title' => 'Module 2: Funnel, Cohort & Retention Metrics', 'meta' => '16 lessons • 4h 50m'],
                    ['title' => 'Module 3: Interactive BI & A/B Test Readouts', 'meta' => '12 lessons • 4h 15m'],
                ],
            ],
            [
                'id' => 'cloud-devops-docker',
                'title' => 'Cloud Architecture, Docker & CI/CD Live Cohort',
                'subtitle' => 'Containerize apps, automate GitHub Actions pipelines, and scale reliably on AWS.',
                'category' => 'web-ai',
                'categoryLabel' => 'Web & AI Engineering',
                'level' => 'Live Cohort',
                'instructor' => 'Daniel Okafor',
                'instructorRole' => 'Cloud Infrastructure Lead',
                'rating' => 4.8,
                'reviews' => 4910,
                'students' => '21.3k',
                'duration' => '26h 40m',
                'lessons' => 128,
                'price' => 27,
                'originalPrice' => 109,
                'badge' => 'Live 1:1 Doubt',
                'badgeTone' => 'emerald',
                'gradient' => 'from-blue-700 via-indigo-800 to-slate-900',
                'accent' => '#60A5FA',
                'illustration' => 'code',
                'outcomes' => [
                    'Write multi-stage Dockerfiles and local Compose stacks for PHP & Node',
                    'Automate tests, security scans, and blue-green deploys with CI/CD',
                    'Monitor latency, queues, and database bottlenecks in production',
                ],
                'curriculum' => [
                    ['title' => 'Module 1: Linux, Networking & Multi-Stage Docker', 'meta' => '20 lessons • 6h 00m'],
                    ['title' => 'Module 2: CI/CD Pipelines & Zero-Downtime Deploys', 'meta' => '19 lessons • 6h 40m'],
                    ['title' => 'Module 3: Observability, Scaling & Incident Drills', 'meta' => '16 lessons • 5h 30m'],
                ],
            ],
        ];
    }

    /**
     * Find a single course from the catalog by its slug ID.
     *
     * @return array<string, mixed>|null
     */
    public static function findCourse(string $courseId, bool $includeDrafts = false): ?array
    {
        if (Schema::hasTable('courses')) {
            $query = Course::query()->with('units.lessons')->where('slug', $courseId);
            if (! $includeDrafts) {
                $query->where('is_published', true);
            }
            $dbCourse = $query->first();
            if ($dbCourse !== null) {
                return $dbCourse->toCatalogArray();
            }

            if (Course::query()->where('slug', $courseId)->exists()) {
                return null;
            }
        }

        foreach (self::defaultCourses() as $course) {
            if ($course['id'] === $courseId) {
                return $course;
            }
        }

        return null;
    }

    /**
     * Find multiple catalog courses matching the given list of IDs, preserving order.
     *
     * @param  array<int, string>  $courseIds
     * @return array<int, array<string, mixed>>
     */
    public static function coursesByIds(array $courseIds, bool $includeDrafts = false): array
    {
        $matched = [];
        foreach (array_values(array_unique($courseIds)) as $id) {
            if ($course = self::findCourse((string) $id, $includeDrafts)) {
                $matched[] = $course;
            }
        }

        return $matched;
    }

    /**
     * Get testimonial entries for the learner stories section.
     *
     * @return array<int, array{name: string, role: string, track: string, trackLabel: string, quote: string, metric: string, initials: string, avatarBg: string}>
     */
    public static function testimonials(): array
    {
        return [
            [
                'name' => 'Ananya Deshmukh',
                'role' => 'Class 12 Student • 99.4%ile JEE Main',
                'track' => 'k12',
                'trackLabel' => 'K-12 Topper',
                'quote' => 'The 3D physics simulations made rotational motion click in 15 minutes, and the 2-teacher live chat cleared my doubts even at 11 PM before mock exams.',
                'metric' => '+34% mock score jump',
                'initials' => 'AD',
                'avatarBg' => 'bg-violet-600',
            ],
            [
                'name' => 'Siddharth Rao',
                'role' => 'Backend Engineer -> AI Full-Stack Lead',
                'track' => 'career',
                'trackLabel' => 'Career Switcher',
                'quote' => 'Having structured Udemy-style tracks combined with live interactive labs meant I was building real RAG apps instead of just watching passive videos.',
                'metric' => 'Hired in 10 weeks',
                'initials' => 'SR',
                'avatarBg' => 'bg-indigo-600',
            ],
            [
                'name' => 'Meera & Kabir Verma',
                'role' => 'Parent & Grade 8 Learner',
                'track' => 'k12',
                'trackLabel' => 'Parent Review',
                'quote' => 'Kabir actually looks forward to his 15-minute daily visual math streak. The weekly mastery report shows us exact topics he needs help with.',
                'metric' => '42-day learning streak',
                'initials' => 'MV',
                'avatarBg' => 'bg-rose-600',
            ],
            [
                'name' => 'Lucas Fernandez',
                'role' => 'Senior Product Designer',
                'track' => 'engineer',
                'trackLabel' => 'Working Pro',
                'quote' => 'The interactive quick-check quizzes and bite-sized design token labs fit cleanly into my commute. Worth every minute.',
                'metric' => '4 portfolio ship-ready systems',
                'initials' => 'LF',
                'avatarBg' => 'bg-emerald-600',
            ],
        ];
    }

    /**
     * Get FAQ items for the interactive accordion.
     *
     * @return array<int, array{question: string, answer: string}>
     */
    public static function faqs(): array
    {
        return [
            [
                'question' => 'How is this different from standard video-only course platforms?',
                'answer' => 'Every track combines Udemy-style structured video curricula with BYJU’S-inspired interactive visual simulations, instant concept-check quizzes, and 2-teacher live doubt resolution so learners practice concepts instead of passively watching.',
            ],
            [
                'question' => 'Can both school students (Grades 6–12) and tech professionals use one account?',
                'answer' => 'Yes. Your dashboard adapts to your chosen goal—whether that is board & competitive exam prep (JEE/Olympiads) or career tracks in Full-Stack Web, AI Engineering, Data Analytics, and UI/UX Design.',
            ],
            [
                'question' => 'How does the 1:1 live doubt-solving and free counseling demo work?',
                'answer' => 'Live Cohort courses include instant mentor chat during sessions plus scheduled 1:1 doubt rooms. You can book a free 20-minute live demo session from the button above to test a visual lesson with a subject mentor.',
            ],
            [
                'question' => 'Do courses include certificates and lifetime access?',
                'answer' => 'Self-paced enrollments include lifetime access to recorded modules, interactive labs, and verified completion certificates. Live cohorts add 6 months of mentor office hours and mock exam reviews.',
            ],
        ];
    }
}
