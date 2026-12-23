<?php
namespace App\Classes;

use DateTime;
use PDO;

class Dashboard
{
    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    private function computePercentChange($current, $previous)
    {
        if ($previous === 0 || $previous === 0.0) {
            if($current === 0 || $current === 0.0) {
                return 0.0;
            } else {
                return 100.0;
            }
        }

        return (($current - $previous) / ($previous)) * 100.0;
    }

    public function getOrdersMetrics(): array
    {
        $now = new DateTime();
        $currentYear = (int)$now->format('Y');
        $currentMonth = (int)$now->format('n');

        $prev = clone $now;
        $prev->modify('-1 month');
        $prevYear = (int)$prev->format('Y');
        $prevMonth = (int)$prev->format('n');

        $sql = "SELECT
            SUM(CASE WHEN YEAR(OrderDate) = :cy AND MONTH(OrderDate) = :cm THEN 1 ELSE 0 END) AS current_count,
            SUM(CASE WHEN YEAR(OrderDate) = :py AND MONTH(OrderDate) = :pm THEN 1 ELSE 0 END) AS previous_count,
            COUNT(*) AS total_orders
          FROM Sales_Order";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cy' => $currentYear,
            ':cm' => $currentMonth,
            ':py' => $prevYear,
            ':pm' => $prevMonth,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $current = (int)($row['current_count'] ?? 0);
        $previous = (int)($row['previous_count'] ?? 0);
        $total = (int)($row['total_orders'] ?? 0);

        return [
            'total' => $total,
            'current_month' => $current,
            'previous_month' => $previous,
            'percent_change' => $this->computePercentChange($current, $previous),
        ];
    }

    public function getRevenueMetrics(): array
    {
        $now = new DateTime();
        $currentYear = (int)$now->format('Y');
        $currentMonth = (int)$now->format('n');

        $prev = clone $now;
        $prev->modify('-1 month');
        $prevYear = (int)$prev->format('Y');
        $prevMonth = (int)$prev->format('n');

        $sql = "SELECT
            SUM(CASE WHEN YEAR(OrderDate) = :cy AND MONTH(OrderDate) = :cm AND PaidAt IS NOT NULL THEN FinalPrice ELSE 0 END) AS current_revenue,
            SUM(CASE WHEN YEAR(OrderDate) = :py AND MONTH(OrderDate) = :pm AND PaidAt IS NOT NULL THEN FinalPrice ELSE 0 END) AS previous_revenue,
            SUM(CASE WHEN PaidAt IS NOT NULL THEN FinalPrice ELSE 0 END) AS total_revenue
          FROM Sales_Order";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cy' => $currentYear,
            ':cm' => $currentMonth,
            ':py' => $prevYear,
            ':pm' => $prevMonth,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $current = (float)($row['current_revenue'] ?? 0.0);
        $previous = (float)($row['previous_revenue'] ?? 0.0);
        $total = (float)($row['total_revenue'] ?? 0.0);

        return [
            'total' => $total,
            'current_month' => $current,
            'previous_month' => $previous,
            'percent_change' => $this->computePercentChange($current, $previous),
        ];
    }

    public function getUsersMetrics(): array
    {
        $now = new DateTime();
        $currentYear = (int)$now->format('Y');
        $currentMonth = (int)$now->format('n');

        $prev = clone $now;
        $prev->modify('-1 month');
        $prevYear = (int)$prev->format('Y');
        $prevMonth = (int)$prev->format('n');

        $stmtCols = $this->db->prepare("SHOW COLUMNS FROM `User`");
        $stmtCols->execute();
        $cols = $stmtCols->fetchAll(PDO::FETCH_COLUMN, 0);
        $createdColumn = null;
        foreach ($cols as $c) {
            $lower = strtolower($c);
            if (in_array($lower, ['createdat', 'created_at', 'createddate', 'created_date'])) {
                $createdColumn = $c;
                break;
            }
        }

        if ($createdColumn === null) {
            $stmt = $this->db->prepare("SELECT COUNT(*) AS total_users FROM `User`");
            $stmt->execute();
            $row = $stmt->fetch(PDO::FETCH_ASSOC);
            $total = (int)($row['total_users'] ?? 0);

            return [
                'total' => $total,
                'current_month' => null,
                'previous_month' => null,
                'percent_change' => null,
                'note' => 'created_at_missing',
            ];
        }

        $sql = "SELECT
            SUM(CASE WHEN YEAR(`$createdColumn`) = :cy AND MONTH(`$createdColumn`) = :cm THEN 1 ELSE 0 END) AS current_count,
            SUM(CASE WHEN YEAR(`$createdColumn`) = :py AND MONTH(`$createdColumn`) = :pm THEN 1 ELSE 0 END) AS previous_count,
            COUNT(*) AS total_users
          FROM `User`";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cy' => $currentYear,
            ':cm' => $currentMonth,
            ':py' => $prevYear,
            ':pm' => $prevMonth,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $current = (int)($row['current_count'] ?? 0);
        $previous = (int)($row['previous_count'] ?? 0);
        $total = (int)($row['total_users'] ?? 0);

        return [
            'total' => $total,
            'current_month' => $current,
            'previous_month' => $previous,
            'percent_change' => $this->computePercentChange($current, $previous),
        ];
    }

    public function getProductsMetrics(): array
    {
        $stmtCols = $this->db->prepare("SHOW COLUMNS FROM `Product`");
        $stmtCols->execute();
        $cols = $stmtCols->fetchAll(PDO::FETCH_COLUMN, 0);
        $createdColumn = null;
        foreach ($cols as $c) {
            $lower = strtolower($c);
            if (in_array($lower, ['createdat', 'created_at', 'createddate', 'created_date'])) {
                $createdColumn = $c;
                break;
            }
        }

        $stmt = $this->db->prepare("SELECT COUNT(*) AS total_products FROM `Product`");
        $stmt->execute();
        $row = $stmt->fetch(PDO::FETCH_ASSOC);
        $total = (int)($row['total_products'] ?? 0);

        if ($createdColumn === null) {
            return [
                'total' => $total,
                'current_month' => 0.0,
                'previous_month' => 0.0,
                'percent_change' => 0.0,
                'note' => 'created_at_missing',
            ];
        }

        $now = new DateTime();
        $currentYear = (int)$now->format('Y');
        $currentMonth = (int)$now->format('n');

        $prev = clone $now;
        $prev->modify('-1 month');
        $prevYear = (int)$prev->format('Y');
        $prevMonth = (int)$prev->format('n');

        $sql = "SELECT
            SUM(CASE WHEN YEAR(`$createdColumn`) = :cy AND MONTH(`$createdColumn`) = :cm THEN 1 ELSE 0 END) AS current_count,
            SUM(CASE WHEN YEAR(`$createdColumn`) = :py AND MONTH(`$createdColumn`) = :pm THEN 1 ELSE 0 END) AS previous_count
          FROM `Product`";

        $stmt = $this->db->prepare($sql);
        $stmt->execute([
            ':cy' => $currentYear,
            ':cm' => $currentMonth,
            ':py' => $prevYear,
            ':pm' => $prevMonth,
        ]);
        $row = $stmt->fetch(PDO::FETCH_ASSOC);

        $current = (int)($row['current_count'] ?? 0);
        $previous = (int)($row['previous_count'] ?? 0);

        return [
            'total' => $total,
            'current_month' => $current,
            'previous_month' => $previous,
            'percent_change' => $this->computePercentChange($current, $previous),
        ];
    }

    public function getAllMetrics(): array
    {
        return [
            'orders' => $this->getOrdersMetrics(),
            'revenue' => $this->getRevenueMetrics(),
            'users' => $this->getUsersMetrics(),
            'products' => $this->getProductsMetrics(),
            'recent_orders' => $this->getRecentOrders(5),
            'top_products' => $this->getTopProducts(5),
        ];
    }
    
    /**
     * Get recent orders for admin dashboard
     * @param int $limit
     * @return array
     */
    public function getRecentOrders(int $limit = 5): array
    {
        try {
            $orderDao = new Order();
            // reuse getAllOrders with no filters
            $rows = $orderDao->getAllOrders([], $limit, 0);

            // Map fields to a small payload for dashboard
            $mapped = array_map(function($r) {
                return [
                    'order_id' => $r['order_id'] ?? null,
                    'pay_ref_no' => $r['pay_ref_no'] ?? null,
                    'username' => $r['username'] ?? null,
                    'final_price' => isset($r['final_price']) ? (float)$r['final_price'] : 0.0,
                    'order_date' => $r['order_date'] ?? null,
                    'status_label' => $r['status_label'] ?? ($r['status_code'] ?? null),
                    'status_code' => $r['status_code'] ?? null,
                    'item_count' => isset($r['item_count']) ? (int)$r['item_count'] : 0,
                ];
            }, $rows);

            return $mapped;
        } catch (\Exception $e) {
            error_log('Dashboard::getRecentOrders error: ' . $e->getMessage());
            return [];
        }
    }

    /**
     * Get top products for dashboard (reuses Reports::getBestSalesItem)
     * @param int $limit
     * @return array
     */
    public function getTopProducts(int $limit = 5): array
    {
        try {
            $reports = new Reports();
            $rows = $reports->getBestSalesItem($limit, 0);

            $mapped = array_map(function($r) {
                $image = $r['ImageData'] ?? null;
                $imgUri = null;
                if (!empty($image)) {
                    try {
                        $imgUri = \App\Helpers\ImageHelper::binaryToBase64($image);
                    } catch (\Exception $e) {
                        $imgUri = null;
                    }
                }

                return [
                    'product_id' => $r['ProductID'] ?? null,
                    'name' => $r['Name'] ?? null,
                    'total_sales' => isset($r['total_sales']) ? (float)$r['total_sales'] : 0.0,
                    'total_quantity' => isset($r['quan']) ? (int)$r['quan'] : 0,
                    'image' => $imgUri,
                    'stock' => isset($r['stock']) ? (int)$r['stock'] : null,
                ];
            }, $rows);

            return $mapped;
        } catch (\Exception $e) {
            error_log('Dashboard::getTopProducts error: ' . $e->getMessage());
            return [];
        }
    }
  }