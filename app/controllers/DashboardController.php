<?php

namespace App\Controllers;

use App\Helpers\Attributes\Route;
use App\Services\DashboardService;
use App\Helpers\JsonResponse;
use function render;

class DashboardController
{
	private DashboardService $dashboardService;

	public function __construct()
	{
		$this->dashboardService = new DashboardService();
	}

	#[Route('dashboard/metrics', method: 'GET')]
	public function getMetrics()
	{
		try {
			$result = $this->dashboardService->getAllMetrics();
			JsonResponse::send($result);
		} catch (\Exception $e) {
			JsonResponse::error('An unexpected error occurred: ' . $e->getMessage(), 500);
		}
	}

	// Server-rendered admin dashboard route
	#[Route('admin/dashboard', method: 'GET')]
	public function renderDashboard(): void
	{
		try {
			$resp = $this->dashboardService->getAllMetrics();
			$metrics = ($resp['success'] ?? false) ? ($resp['data'] ?? []) : [];
			render('admin/dashboard', ['metrics' => $metrics]);
		} catch (\Exception $e) {
			// If render fails, show an error page or fallback to existing page
			JsonResponse::error('An unexpected error occurred: ' . $e->getMessage(), 500);
		}
	}
}

