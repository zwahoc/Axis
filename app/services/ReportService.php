<?php
namespace App\Services;
use App\Classes\Reports;
use App\Helpers\ImageHelper;

class ReportService
{
    private Reports $reportsDAO;

    public function __construct()
    {
        $this->reportsDAO = new Reports();
    }

    /**
     * Get user growth over time for a given year
     */
    public function getUserGrowthOverTime(int $year): array
    {
        $data = $this->reportsDAO->getUserGrowthOverTime($year);

        if ($data === null) {
            return [
                'success' => false,
                'message' => 'Error fetching user growth data',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'data' => $data
        ];
    }
    public function getBestSalesItem(int $page = 1, int $perPage = 10): array
    {
        if ($perPage == 5 && $page == 1) {
            // Compact view mode - top 5 ranking when modal is closed
            $data = $this->reportsDAO->getBestSalesItem(5, 0);

            if ($data === null) {
                return [
                    'success' => false,
                    'message' => 'Error fetching best sales item data',
                    'code' => 500
                ];
            }

            $formattedItems = array_map(function ($item) {
                return [
                    'product_id' => $item['ProductID'],
                    'name' => $item['Name'],
                    'total_sales' => (float) $item['total_sales'],
                    'total_quantity' => (int) $item['quan'],
                    'image' => !empty($item['ImageData'])
                        ? ImageHelper::binaryToBase64($item['ImageData'])
                        : null
                ];
            }, $data);

            return [
                'success' => true,
                'data' => $formattedItems
            ];
        } else {
            $offset = ($page - 1) * $perPage;
            $items = $this->reportsDAO->getBestSalesItem($perPage, $offset);

            if ($items === null) {
                return [
                    'success' => false,
                    'message' => 'Error fetching best sales items',
                    'code' => 500,
                    'data' => []
                ];
            }

            $formattedItems = array_map(function ($item) {
                return [
                    'product_id' => $item['ProductID'],
                    'name' => $item['Name'],
                    'total_sales' => (float) $item['total_sales'],
                    'total_quantity' => (int) $item['quan'],
                    'image' => !empty($item['ImageData'])
                        ? ImageHelper::binaryToBase64($item['ImageData'])
                        : null
                ];
            }, $items);

            return [
                'success' => true,
                'data' => $formattedItems,
                'page' => $page,
                'per_page' => $perPage
            ];
        }
    }

    public function getMonthlyRevenue(int $year): array
    {
        $data = $this->reportsDAO->getMonthlyRevenue($year);

        if ($data === null) {
            return [
                'success' => false,
                'message' => 'Error fetching monthly revenue data',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'data' => $data
        ];
    }

    public function getTopBestsellersByCategory(int $limitPerCategory = 3, ?string $categoryName = null): array
    {
        $data = $this->reportsDAO->getTopBestsellersByCategory($limitPerCategory, $categoryName);

        if ($data === null) {
            return [
                'success' => false,
                'message' => 'Error fetching bestsellers by category',
                'code' => 500
            ];
        }

        // Format images using ImageHelper if present
        $formatted = array_map(function ($cat) {
            $products = array_map(function ($p) {
                return [
                    'product_id' => $p['product_id'],
                    'name' => $p['name'],
                    'total_qty' => (int) $p['total_qty'],
                    'total_sales' => (float) $p['total_sales'],
                    'image' => !empty($p['image']) ? \App\Helpers\ImageHelper::binaryToBase64($p['image']) : null
                ];
            }, $cat['products']);

            return [
                'category_id' => $cat['category_id'],
                'category_name' => $cat['category_name'],
                'products' => $products
            ];
        }, $data);

        return [
            'success' => true,
            'data' => $formatted
        ];
    }
    public function getOrderStatusDistribution(): array
    {
        $data = $this->reportsDAO->getOrderStatusDistribution();

        if ($data === null) {
            return [
                'success' => false,
                'message' => 'Error fetching order status distribution',
                'code' => 500
            ];
        }

        return [
            'success' => true,
            'data' => $data
        ];
    }

    public function getLowStockItems(int $threshold = 10): array
    {
        $data = $this->reportsDAO->getLowStockItems($threshold);

        if ($data === null) {
            return [
                'success' => false,
                'message' => 'Error fetching low stock items',
                'code' => 500
            ];
        }

        $formatted = array_map(function ($item) {
            return [
                'name' => $item['Name'],
                'variant' => $item['VariantName'],
                'quantity' => (int) $item['Quantity'],
                'image' => !empty($item['ImageData']) ? \App\Helpers\ImageHelper::binaryToBase64($item['ImageData']) : null
            ];
        }, $data);

        return [
            'success' => true,
            'data' => $formatted
        ];
    }
}