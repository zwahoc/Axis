<?php
namespace App\Controllers;

use App\Services\BannerService;
use App\Helpers\Attributes\Route;
use App\Helpers\JsonResponse;

class BannerController
{
    private $bannerService;

    public function __construct()
    {
        $this->bannerService = new BannerService();
    }

    /**
     * GET /api/admin/banners
     * Fetch all banners
     */
    #[Route('api/admin/banners', method: 'GET')]
    public function getBanners()
    {
        $result = $this->bannerService->getAllBanners();
        JsonResponse::send($result, $result['code']);
    }

    /**
     * GET /api/banners
     * Public endpoint to fetch all banners
     */
    #[Route('api/banners', method: 'GET')]
    public function getPublicBanners()
    {
        $result = $this->bannerService->getAllBanners();
        JsonResponse::send($result, $result['code']);
    }

    /**
     * POST /api/admin/banners/sync
     * Update/Sync all banners (reorder & update content)
     */
    #[Route('api/admin/banners/sync', method: 'POST')]
    public function syncBanners()
    {
        $input = json_decode(file_get_contents('php://input'), true);

        if (!isset($input['banners'])) {
            JsonResponse::error('No banner data provided', 400);
            return;
        }

        $result = $this->bannerService->updateBanners($input['banners']);
        JsonResponse::send($result, $result['code']);
    }

    /**
     * DELETE /api/admin/banners/{id}
     * Delete a banner
     */
    #[Route('api/admin/banners/(\d+)', method: 'DELETE')]
    public function deleteBanner($id)
    {
        $result = $this->bannerService->deleteBanner($id);
        JsonResponse::send($result, $result['code']);
    }
}
