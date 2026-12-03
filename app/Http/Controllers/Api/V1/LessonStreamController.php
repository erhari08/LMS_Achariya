<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Services\LessonStreamService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Symfony\Component\HttpFoundation\BinaryFileResponse;
use Symfony\Component\HttpFoundation\StreamedResponse;

class LessonStreamController extends Controller
{
    /**
     * Create a new controller instance.
     */
    public function __construct(
        private readonly LessonStreamService $streams,
    ) {}

    /**
     * Serve a signed raw lesson video file with HTTP range support, or redirect to a presigned MinIO URL.
     */
    public function raw(Request $request, string $slug): BinaryFileResponse|StreamedResponse|RedirectResponse|Response
    {
        return $this->streams->streamRawResponse($request, $slug);
    }
}
