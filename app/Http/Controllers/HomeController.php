<?php

namespace App\Http\Controllers;

use App\Services\LessonStreamService;
use App\Support\LandingCatalog;
use Illuminate\Contracts\Support\Renderable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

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
     * Show the authenticated learner LMS dashboard.
     */
    public function index(Request $request): Renderable
    {
        $user = Auth::user();
        $isAdmin = $user?->isAdmin() ?? false;
        $readyStreams = $this->streams->listStreams();
        $sourceVideos = $isAdmin ? $this->streams->listSourceVideos() : [];
        $playableLessons = $this->streams->listPlayableLessons();
        $courses = LandingCatalog::courses();

        $defaultSlug = $playableLessons[0]['slug'] ?? 'sample';

        $enrollments = $user
            ? $user->enrollments()->with(['coupon:id,code', 'order:id,order_number,payment_method,total_amount'])->latest('enrolled_at')->get()
            : collect();

        $enrolledTracks = [];
        $enrolledCourseIds = [];

        foreach ($enrollments as $enrollment) {
            $course = LandingCatalog::findCourse($enrollment->course_id, includeDrafts: true);
            if ($course === null) {
                continue;
            }

            $enrolledCourseIds[] = $course['id'];
            $firstModule = $course['curriculum'][0]['title'] ?? 'Module 1: Interactive Foundations';
            $courseVideoSlug = $course['videoSlug'] ?? null;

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

        $recommendedCourses = array_values(array_filter(
            $courses,
            static fn (array $course): bool => ! in_array($course['id'], $enrolledCourseIds, true),
        ));

        $recentOrders = $user
            ? $user->orders()->latest('id')->take(6)->get()
            : collect();

        $prefillRedeemCode = strtoupper(trim((string) ($request->query('redeem') ?: $request->session()->get('redeem_code', ''))));

        return view('home', [
            'readyStreams' => $readyStreams,
            'sourceVideos' => $sourceVideos,
            'playableLessons' => $playableLessons,
            'enrolledTracks' => $enrolledTracks,
            'recommendedCourses' => array_slice($recommendedCourses, 0, 4),
            'allCatalogCourses' => $courses,
            'recentOrders' => $recentOrders,
            'prefillRedeemCode' => $prefillRedeemCode,
        ]);
    }
}
