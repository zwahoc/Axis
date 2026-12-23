<?php
// DashboardService (clean single-copy file)
namespace App\Services;

use App\Classes\Dashboard as DashboardDAO;

class DashboardService
{
    private DashboardDAO $dashboardDAO;

    public function __construct()
    {
        $this->dashboardDAO = new DashboardDAO();
    }

    /**
     * Return dashboard metrics wrapped in a standard envelope
     *
     * @return array ['success'=>bool, 'data'=>array] on success or error envelope on failure
     */
    public function getAllMetrics(): array
    {
        try {
            $data = $this->dashboardDAO->getAllMetrics();
            return [
                'success' => true,
                'data' => $data
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'Error fetching dashboard metrics: ' . $e->getMessage(),
                'code' => 500
            ];
        }
    }

    /**
     * Convenience accessor for a single metric group (orders|revenue|users|products)
     *
     * @param string $key
     * @return array|null
     */
    public function getMetricGroup(string $key): ?array
    {
        $all = $this->getAllMetrics();
        if (!empty($all['success']) && isset($all['data'][$key])) {
            return $all['data'][$key];
        }
        return null;
    }
}