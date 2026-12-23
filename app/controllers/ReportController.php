<?php

namespace App\Controllers;

use App\Helpers\Attributes\Route;
use App\Services\ReportService;
use App\Helpers\JsonResponse;

class ReportController
{
    private ReportService $reportService;

    public function __construct()
    {
        $this->reportService = new ReportService();
    }

    #[Route('reports/user-growth', method: 'GET')]
    public function getUserGrowthOverTime()
    {
        try {
            $year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');
            $result = $this->reportService->getUserGrowthOverTime($year);
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    //compact
    #[Route('reports/sales-item', method: 'GET')]
    public function getBestSalesItem()
    {
        try {
            $result = $this->reportService->getBestSalesItem(1, 5);
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    //modal
    #[Route('reports/sales-items', method: 'GET')]
    public function getBestSalesItems()
    {
        try {
            $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
            $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 10;

            if ($page < 1)
                $page = 1;
            if ($perPage < 1 || $perPage > 100)
                $perPage = 10;

            $result = $this->reportService->getBestSalesItem($page, $perPage);
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    #[Route('reports/monthly-revenue', method: 'GET')]
    public function getMonthlyRevenue(): void
    {
        try {
            $year = isset($_GET['year']) ? (int) $_GET['year'] : (int) date('Y');

            // Optional: validate year range
            if ($year < 1900 || $year > (int) date('Y')) {
                JsonResponse::error('Invalid year parameter', 400);
                return;
            }

            $result = $this->reportService->getMonthlyRevenue($year);
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    #[Route('reports/bestsellers-by-category', method: 'GET')]
    public function getBestsellersByCategory()
    {
        try {
            $limit = isset($_GET['limit']) ? (int) $_GET['limit'] : 3;
            $category = isset($_GET['category']) ? trim($_GET['category']) : null;
            $result = $this->reportService->getTopBestsellersByCategory($limit, $category);
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    #[Route('reports/order-status', method: 'GET')]
    public function getOrderStatusDistribution()
    {
        try {
            $result = $this->reportService->getOrderStatusDistribution();
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    #[Route('reports/low-stock', method: 'GET')]
    public function getLowStockItems()
    {
        try {
            $threshold = isset($_GET['threshold']) ? (int) $_GET['threshold'] : 10;
            $result = $this->reportService->getLowStockItems($threshold);
            JsonResponse::send($result);
        } catch (\Exception $e) {
            JsonResponse::error("An unexpected error occurred: " . $e->getMessage(), 500);
        }
    }

    #[Route("admin/manage_reports", method: "GET")]
    public function getReport()
    {
        render("admin/manage_reports");
    }
}
