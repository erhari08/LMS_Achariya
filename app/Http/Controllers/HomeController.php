<?php

namespace App\Http\Controllers;

use App\Models\Coupon;
use App\Models\Course;
use App\Models\CourseBundle;
use App\Models\Enrollment;
use App\Models\User;
use App\Services\LessonStreamService;
use App\Support\LandingCatalog;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class HomeController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LessonStreamService $streams,
    ) {
        $this->middleware('auth');
    }

    /**
     * Show the authenticated admin overview or student enrolled courses page.
     */
    public function index(Request $request): Renderable
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return $this->renderAdminOverview($user);
        }

        return $this->renderCoursesPage($user);
    }

    /**
     * Show the dedicated My Enrolled Courses page.
     */
    public function courses(Request $request): Renderable
    {
        return $this->renderCoursesPage($request->user());
    }

    /**
     * Show the dedicated Redeem Coupon page for students.
     */
    public function redeem(Request $request): Renderable|RedirectResponse
    {
        $user = $request->user();

        if ($user?->isAdmin()) {
            return redirect()->route('admin.coupons.index');
        }

        $prefillRedeemCode = strtoupper(trim((string) ($request->query('redeem') ?: $request->session()->get('redeem_code', ''))));

        return view('workspace.redeem', [
            'prefillRedeemCode' => $prefillRedeemCode,
        ]);
    }

    /**
     * Show the dedicated Lesson Videos / Video Uploads & FFmpeg page.
     */
    public function videos(Request $request): Renderable
    {
        $user = $request->user();
        $isAdmin = $user?->isAdmin() ?? false;
        $readyStreams = $this->streams->listStreams();
        $sourceVideos = $isAdmin ? $this->streams->listSourceVideos() : [];
        $playableLessons = $this->streams->listPlayableLessons();

        if (! $isAdmin) {
            $enrolled = $this->buildEnrolledCoursesData($user);
            $allowedSlugs = $enrolled['enrolledVideoSlugs'];

            $playableLessons = array_values(array_filter(
                $playableLessons,
                static fn (array $lesson): bool => in_array($lesson['slug'], $allowedSlugs, true),
            ));
        }

        return view('workspace.videos', [
            'readyStreams' => $readyStreams,
            'sourceVideos' => $sourceVideos,
            'playableLessons' => $playableLessons,
            'directUploadEnabled' => $this->streams->supportsDirectUpload(),
        ]);
    }

    /**
     * Show the dedicated user order history and payment receipts page.
     */
    public function orders(Request $request): Renderable
    {
        $user = $request->user();

        $orders = $user
            ? $user->orders()->latest('id')->paginate(15)
            : collect();

        return view('workspace.orders', [
            'orders' => $orders,
        ]);
    }

    /**
     * Render the Admin Dashboard Overview page with KPIs and workspace links.
     */
    private function renderAdminOverview(User $user): Renderable
    {
        $enrolled = $this->buildEnrolledCoursesData($user);
        $readyStreams = $this->streams->listStreams();
        $sourceVideos = $this->streams->listSourceVideos();

        return view('workspace.overview', [
            'enrolledCount' => count($enrolled['enrolledTracks']),
            'completedCount' => collect($enrolled['enrolledTracks'])->where('progress', '>=', 100)->count(),
            'transcodedCount' => count($readyStreams),
            'sourceCount' => count($sourceVideos),
            'ordersCount' => $user->orders()->count(),
            'catalogStats' => [
                'totalCourses' => Course::query()->count(),
                'publishedCourses' => Course::query()->where('is_published', true)->count(),
                'totalBundles' => CourseBundle::query()->count(),
                'totalUsers' => User::query()->count(),
                'activeCoupons' => Coupon::query()->where('is_active', true)->count(),
            ],
        ]);
    }

    /**
     * Render the dedicated My Enrolled Courses page.
     */
    private function renderCoursesPage(?User $user): Renderable
    {
        $enrolled = $this->buildEnrolledCoursesData($user);

        return view('workspace.courses', [
            'enrolledTracks' => $enrolled['enrolledTracks'],
        ]);
    }

    /**
     * Build enrolled course cards and allowed video slugs for a user.
     *
     * @return array{
     *     enrolledTracks: array<int, array{
     *         enrollment: Enrollment,
     *         course: array<string, mixed>,
     *         progress: int,
     *         completedLessons: int,
     *         nextLesson: string,
     *         streamSlug: string,
     *     }>,
     *     enrolledVideoSlugs: array<int, string>,
     * }
     */
    private function buildEnrolledCoursesData(?User $user): array
    {
        if ($user === null) {
            return [
                'enrolledTracks' => [],
                'enrolledVideoSlugs' => [],
            ];
        }

        $playableLessons = $this->streams->listPlayableLessons();
        $defaultSlug = $playableLessons[0]['slug'] ?? 'sample';

        $enrollments = $user->enrollments()
            ->with(['coupon:id,code', 'order:id,order_number,payment_method,total_amount'])
            ->latest('enrolled_at')
            ->get();

        $enrolledTracks = [];
        $enrolledVideoSlugs = [];

        foreach ($enrollments as $enrollment) {
            $course = LandingCatalog::findCourse($enrollment->course_id, includeDrafts: true);
            if ($course === null) {
                continue;
            }

            $firstModule = $course['curriculum'][0]['title'] ?? 'Module 1: Interactive Foundations';
            $courseVideoSlug = $course['videoSlug'] ?? null;

            if (is_string($courseVideoSlug) && $courseVideoSlug !== '') {
                $enrolledVideoSlugs[] = $courseVideoSlug;
            }

            foreach ($course['videoSlugs'] ?? [] as $slugItem) {
                if (is_string($slugItem) && $slugItem !== '') {
                    $enrolledVideoSlugs[] = $slugItem;
                }
            }

            $enrolledTracks[] = [
                'enrollment' => $enrollment,
                'course' => $course,
                'progress' => $enrollment->progress,
                'completedLessons' => $enrollment->completed_lessons,
                'nextLesson' => $enrollment->progress >= 100
                    ? 'Certificate Unlocked — Review Course'
                    : $firstModule,
                'streamSlug' => $courseVideoSlug ?: $defaultSlug,
            ];
        }

        return [
            'enrolledTracks' => $enrolledTracks,
            'enrolledVideoSlugs' => array_values(array_unique($enrolledVideoSlugs)),
        ];
    }
}
