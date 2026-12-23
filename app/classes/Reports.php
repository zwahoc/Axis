<?php

namespace App\Classes;

use PDO;
use PDOException;

class Reports
{

    private $db;

    public function __construct()
    {
        $this->db = Database::getInstance();
    }

    public function getUserGrowthOverTime($year)
    {
        try {
            $sql = "SELECT MONTH(CreatedAt) as month, COUNT(*) as count 
                   FROM User 
                   WHERE YEAR(CreatedAt) = :year AND Role = 1
                   GROUP BY MONTH(CreatedAt)";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':year', $year, PDO::PARAM_INT);
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Initialize all 12 months with 0
            $monthData = array_fill(1, 12, 0);
            foreach ($rows as $row) {
                $monthData[(int) $row['month']] = (int) $row['count'];
            }

            // Format into expected array structure
            $result = [];
            for ($i = 1; $i <= 12; $i++) {
                $result[] = [
                    'month' => $i,
                    'count' => $monthData[$i]
                ];
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Error fetching the user growth from database: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get monthly revenue for a given year.
     * Returns an array of 12 entries (Jan..Dec) with keys:
     *  - month (int 1-12)
     *  - monthName (string e.g. 'Jan')
     *  - revenue (float, rounded to 2 decimals)
     *
     * @param int $year
     * @return array|null Returns null on failure.
     */
    public function getMonthlyRevenue(int $year)
    {
        try {
            $sql = "SELECT MONTH(OrderDate) as month, COALESCE(SUM(FinalPrice),0) as revenue
                    FROM Sales_Order
                    WHERE YEAR(OrderDate) = :year AND PaidAt IS NOT NULL
                    GROUP BY MONTH(OrderDate)";

            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':year', $year, PDO::PARAM_INT);
            $stmt->execute();

            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Initialize months 1..12 with zero revenue
            $months = array_fill(1, 12, 0.0);

            foreach ($rows as $r) {
                $m = (int) $r['month'];
                $months[$m] = round((float) $r['revenue'], 2);
            }

            $monthNames = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];

            $result = [];
            for ($i = 1; $i <= 12; $i++) {
                $result[] = [
                    'month' => $i,
                    'monthName' => $monthNames[$i - 1],
                    'revenue' => $months[$i]
                ];
            }

            return $result;
        } catch (PDOException $e) {
            error_log("Error fetching monthly revenue: " . $e->getMessage());
            return null;
        }
    }


    public function getBestSalesItem($limit = 10, $offset = 0)
    {
        try {
            if ($limit == 5 && $offset == 0) {
                // Compact view mode - top 5 ranking when modal is closed
                $sql = "SELECT SUM(op.Quantity * op.UnitPrice) as total_sales,SUM(op.Quantity) as quan,p.ProductID, p.Name, 
                        (SELECT ImageData FROM image WHERE ProductID = p.ProductID LIMIT 1) as ImageData,
                        (SELECT SUM(Availability) FROM sku WHERE ProductID = p.ProductID LIMIT 1) as stock
                        FROM sales_order so
                        JOIN order_product op ON so.OrderID = op.OrderID
                        JOIN sku s ON op.SKU = s.SKU
                        JOIN product p ON s.ProductID = p.ProductID
                        JOIN orderstatus os ON so.StatusID = os.StatusID AND os.Code = 'DELIVERED'
                        GROUP BY p.ProductID, p.Name
                        ORDER BY quan DESC
                        LIMIT 5";
                $stmt = $this->db->prepare($sql);
            } else {
                // Full ranking mode - paginated results for modal
                $sql = "SELECT SUM(op.Quantity * op.UnitPrice) as total_sales,SUM(op.Quantity) as quan, p.ProductID, p.Name,
                        (SELECT ImageData FROM image WHERE ProductID = p.ProductID LIMIT 1) as ImageData
                        FROM sales_order so
                        JOIN order_product op ON so.OrderID = op.OrderID
                        JOIN sku s ON op.SKU = s.SKU
                        JOIN product p ON s.ProductID = p.ProductID
                        JOIN orderstatus os ON so.StatusID = os.StatusID AND os.Code = 'DELIVERED'
                        GROUP BY p.ProductID, p.Name
                        ORDER BY quan DESC
                        LIMIT :limit OFFSET :offset";
                $stmt = $this->db->prepare($sql);
                $stmt->bindParam(':limit', $limit, PDO::PARAM_INT);
                $stmt->bindParam(':offset', $offset, PDO::PARAM_INT);
            }
            $stmt->execute();
            $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
            return $results;
        } catch (PDOException $e) {
            error_log("Error fetching best sales items from database: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get top bestsellers grouped by category.
     * Returns an associative array keyed by category containing top products for that category.
     *
     * @param int $limitPerCategory Number of top products to return per category
     * @return array|null
     */
    public function getTopBestsellersByCategory(int $limitPerCategory = 3, ?string $categoryName = null)
    {
        try {
            // Aggregate sales per product along with category info
            $sql = "SELECT c.CategoryID, c.Name AS CategoryName,
                           p.ProductID, p.Name AS ProductName,
                           COALESCE(SUM(op.Quantity), 0) AS total_qty,
                           COALESCE(SUM(op.Quantity * op.UnitPrice), 0) AS total_sales,
                           (SELECT ImageData FROM Image WHERE ProductID = p.ProductID LIMIT 1) AS ImageData
                    FROM Sales_Order so
                    JOIN Order_Product op ON so.OrderID = op.OrderID
                    JOIN SKU s ON op.SKU = s.SKU
                    JOIN Product p ON s.ProductID = p.ProductID
                    JOIN Category c ON p.CategoryID = c.CategoryID
                    JOIN OrderStatus os ON so.StatusID = os.StatusID AND os.Code = 'DELIVERED'
                    %s
                    GROUP BY c.CategoryID, c.Name, p.ProductID, p.Name
                    ORDER BY c.CategoryID, total_qty DESC";
            // If a category filter is provided, add a WHERE clause
            if ($categoryName !== null && $categoryName !== '') {
                $where = "WHERE c.Name = :categoryName";
            } else {
                $where = "";
            }

            $sql = sprintf($sql, $where);
            $stmt = $this->db->prepare($sql);
            if ($where !== "") {
                $stmt->bindParam(':categoryName', $categoryName, PDO::PARAM_STR);
            }
            $stmt->execute();
            $rows = $stmt->fetchAll(PDO::FETCH_ASSOC);

            // Group by category and take top N per category
            $byCategory = [];
            foreach ($rows as $r) {
                $catId = $r['CategoryID'];
                if (!isset($byCategory[$catId])) {
                    $byCategory[$catId] = [
                        'category_id' => $catId,
                        'category_name' => $r['CategoryName'],
                        'products' => []
                    ];
                }

                if (count($byCategory[$catId]['products']) < $limitPerCategory) {
                    $byCategory[$catId]['products'][] = [
                        'product_id' => $r['ProductID'],
                        'name' => $r['ProductName'],
                        'total_qty' => (int) $r['total_qty'],
                        'total_sales' => round((float) $r['total_sales'], 2),
                        'image' => $r['ImageData'] // format later in service
                    ];
                }
            }

            // Re-index as a sequential array
            return array_values($byCategory);
        } catch (PDOException $e) {
            error_log("Error fetching top bestsellers by category: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get order count by status.
     * @return array|null
     */
    public function getOrderStatusDistribution()
    {
        try {
            $sql = "SELECT os.Label, os.Code, COUNT(so.OrderID) as count
                    FROM Sales_Order so
                    JOIN OrderStatus os ON so.StatusID = os.StatusID
                    GROUP BY os.StatusID, os.Label, os.Code";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching order status distribution: " . $e->getMessage());
            return null;
        }
    }

    /**
     * Get low stock items.
     * @param int $threshold
     * @return array|null
     */
    public function getLowStockItems($threshold = 10)
    {
        try {
            $sql = "SELECT p.Name, s.VariantName, s.Quantity, 
                           (SELECT ImageData FROM Image WHERE ProductID = p.ProductID LIMIT 1) as ImageData
                    FROM SKU s
                    JOIN Product p ON s.ProductID = p.ProductID
                    WHERE s.Quantity <= :threshold AND s.Availability = 1
                    ORDER BY s.Quantity ASC
                    LIMIT 10";
            $stmt = $this->db->prepare($sql);
            $stmt->bindParam(':threshold', $threshold, PDO::PARAM_INT);
            $stmt->execute();
            return $stmt->fetchAll(PDO::FETCH_ASSOC);
        } catch (PDOException $e) {
            error_log("Error fetching low stock items: " . $e->getMessage());
            return null;
        }
    }
}
