<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ReportRangeRequest;
use App\Services\ReportService;
use Illuminate\Http\JsonResponse;

class ReportController extends Controller
{
    public function __construct(
        private readonly ReportService $reportService,
    ) {}

    public function borrowedBooks(ReportRangeRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reportService->borrowedBooks($request->user(), $request->from(), $request->to()),
        ]);
    }

    public function orders(ReportRangeRequest $request): JsonResponse
    {
        return response()->json([
            'data' => $this->reportService->orders($request->user(), $request->from(), $request->to()),
        ]);
    }
}
