<?php
namespace App\Controllers;

use App\Services\OrderServices;
use App\Services\PaymentServices;
use App\Services\PDFServices;
use App\Services\MailerService;
use App\Helpers\Attributes\Route;
use App\Helpers\JsonResponse;

class OrderController
{
    private OrderServices $orderServices;
    private PaymentServices $paymentService;
    private MailerService $mailerServices;
    private PDFServices $pdfServices;

    public function __construct()
    {
        $this->orderServices = new OrderServices();
        $this->paymentService = new PaymentServices();
        $this->mailerServices = new MailerService();
        $this->pdfServices = new PDFServices();
    }

    #[Route('admin/manage_orders', method: 'GET')]
    public function manageOrders()
    {
        render("admin/manage_orders");
    }



    /**
     * POST /order/create
     *
     * Create a new order from the current user's cart.
     *
     * Expected JSON body:
     * {
     *   "address_id": 1,
     *   "promo_code": 1,         // optional
     *   "delivery_charge": 5.0,  // optional
     *   "ttl_minutes": 15        // optional
     * }
     *
     * On success (201):
     * {
     *   "success": true,
     *   "message": "Order created successfully.",
     *   "data": {
     *     "order_id": 1,
     *     "pay_ref_no": "ORD-000001",
     *     "before_price": 199.99,
     *     "discount_amount": 15.0,
     *     "delivery_charge": 5.0,
     *     "final_price": 189.99,
     *     "expires_at": "2025-11-18 12:34:56"
     *   }
     * }
     */
    #[Route('/order/api/create', method: 'POST')]
    public function create(array $data)
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            return JsonResponse::error('Not authenticated', 401);
        }

        $result = $this->orderServices->createOrderFromCart((int) $userId, $data);

        // Error path: preserve full result structure (message + errors)
        if (!($result['success'] ?? false)) {
            $status = $result['code'] ?? 400;
            return JsonResponse::send($result, $status);
        }

        // Success path
        $payload = $result['data'] ?? [];
        $message = $result['message'] ?? 'Order created successfully.';

        return JsonResponse::created($payload, $message);
    }

    // payment countdown page
    #[Route('/order/pay', method: 'GET')]
    public function createOrderAndPay(array $data)
    {
        try {
            $userId = $_SESSION['user_id'] ?? null;

            if (!$userId) {
                render('error/unauthorized');
                return;
            }

            // If router doesn't pass GET params into $data, merge them.
            $payload = array_merge($_GET ?? [], $data ?? []);

            // -----------------------------
            // A) RESUME FLOW
            // /order/pay?orderRefNo=ORD-000011
            // -----------------------------
            $orderRefNo = $payload['orderRefNo'] ?? $payload['order_ref_no'] ?? null;
            if ($orderRefNo !== null && trim((string) $orderRefNo) !== '') {

                $resume = $this->orderServices->buildResumePayPageData((int) $userId, (string) $orderRefNo);

                if (!($resume['success'] ?? false)) {
                    $errorMessage = $resume['message'] ?? 'Unable to resume payment.';
                    $code = $resume['code'] ?? 400;

                    // Render same page but show error state
                    render('/order/pay', compact('errorMessage', 'code'));
                    return;
                }

                $order = $resume['data']['order'] ?? [];
                $message = $resume['message'] ?? 'Resume payment.';
                $countdownSeconds = (int) ($resume['data']['countdownSeconds'] ?? 0);

                render('/order/pay', compact('order', 'message', 'countdownSeconds'));
                return;
            }

            // -----------------------------
            // B) NORMAL FLOW (existing)
            // /order/pay?address_id=X&promo_code=XXX
            // -----------------------------
            $result = $this->orderServices->createOrderFromCart((int) $userId, $payload);

            if (!($result['success'] ?? false)) {
                $errorMessage = $result['message'] ?? 'Failed to create order.';
                $errors = $result['errors'] ?? null;
                $code = $result['code'] ?? 400;

                render('/order/pay', compact('errorMessage', 'errors', 'code'));
                return;
            }

            $order = $result['data'] ?? [];
            $message = $result['message'] ?? 'Order created successfully.';

            $expiresAt = $order['expires_at'] ?? null;
            $expiresTs = $expiresAt ? strtotime($expiresAt) : null;
            $countdownSeconds = $expiresTs ? max(0, $expiresTs - time()) : 0;

            render('/order/pay', compact('order', 'message', 'countdownSeconds'));
        } catch (\Throwable $e) {
            error_log('OrderController::createOrderAndPay error: ' . $e->getMessage());
            render('error/internalError');
        }
    }

    #[Route('/order/api/list', method: 'GET')]
    public function list()
    {
        // For demo, hardcode user ID
        $userId = $_SESSION['user_id'] ?? null;

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 4;

        $filters = [
            // status_code is optional; pass ?status=PENDING_PAYMENT
            'status_code' => $_GET['status'] ?? null,

            // date range filters: pass ?start_date=2025-11-01&end_date=2025-11-30
            'start_date' => $_GET['start_date'] ?? null,
            'end_date' => $_GET['end_date'] ?? null,
        ];

        $result = $this->orderServices->getOrdersForUser($userId, $filters, $page, $perPage);

        return JsonResponse::paginated(
            $result['orders'],
            $result['total'],
            $result['page'],
            $result['per_page']
        );
    }


    #[Route('/order/admin/list', method: 'GET')]
    public function adminOrderList()
    {

        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 3;

        $filters = [
            'status_code' => $_GET['status'] ?? null,
            'start_date' => $_GET['start_date'] ?? null,
            'end_date' => $_GET['end_date'] ?? null,
            'search' => $_GET['search'] ?? null,
        ];

        $quickRange = $_GET['quick_range'] ?? null;
        if ($quickRange) {
            $today = new \DateTime('today');

            switch (strtolower($quickRange)) {
                case 'today':
                    $filters['start_date'] = $today->format('Y-m-d');
                    $filters['end_date'] = $today->format('Y-m-d');
                    break;

                case 'last7':
                    $start = (clone $today)->modify('-6 days');
                    $filters['start_date'] = $start->format('Y-m-d');
                    $filters['end_date'] = $today->format('Y-m-d');
                    break;

                case 'this_month':
                    $start = new \DateTime('first day of this month');
                    $end = new \DateTime('last day of this month');
                    $filters['start_date'] = $start->format('Y-m-d');
                    $filters['end_date'] = $end->format('Y-m-d');
                    break;
            }
        }

        $result = $this->orderServices->getAllOrders($filters, $page, $perPage);

        return JsonResponse::paginated(
            $result['orders'],
            $result['total'],
            $result['page'],
            $result['per_page']
        );
    }

    #[Route('/order/api/detail', method: 'GET')]
    public function detail()
    {
        // replace with your real auth helper
        $userId = $_SESSION['user_id'] ?? null;

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if ($orderId <= 0) {
            return JsonResponse::error('order_id is required.', 400);
        }

        $result = $this->orderServices->getOrderDetailForUser($userId, $orderId);

        if ($result === null) {
            return JsonResponse::error('Order not found.', 404);
        }

        // Here we want to return the detail as payload:
        JsonResponse::data($result);
    }

    #[Route('/order/admin/detail', method: 'GET')]
    public function adminDetail()
    {

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if ($orderId <= 0) {
            return JsonResponse::error('order_id is required.', 400);
        }

        $result = $this->orderServices->getOrderDetailForAdmin($orderId);

        if ($result === null) {
            return JsonResponse::error('Order not found.', 404);
        }

        return JsonResponse::data($result);
    }

    #[Route('/order/payment-success', method: 'GET')]
    public function paymentSuccess()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            render("error/unauthorized");
        }
        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        $sessionId = $_GET['session_id'] ?? null;

        // NEW: try to ensure card info is stored for this session
        if (!empty($sessionId)) {
            // Best-effort; any errors are just logged inside the service
            $this->paymentService->ensureCardInfoForSession($sessionId);
        }

        $result = $this->orderServices->getPaymentSuccessInfo($userId, $orderId, $sessionId);

        render("payment/payment-success", compact('result'));
    }

    #[Route('/order/payment-fail', method: 'GET')]
    public function paymentFail()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            render("error/unauthorized");
        }
        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        $sessionId = $_GET['session_id'] ?? null;

        $result = $this->orderServices->getPaymentCancelInfo($userId, $orderId, $sessionId);

        render("payment/payment-fail", compact('result'));
    }


    #[Route('/order/admin/update-status', method: 'POST')]
    public function adminUpdateStatus(array $data)
    {
        // 1. Extract and validate input
        $orderId = isset($data['order_id']) ? (int) $data['order_id'] : 0;
        $newStatusCode = $data['status_code'] ?? $data['new_status'] ?? null;

        if ($orderId <= 0 || $newStatusCode === null || $newStatusCode === '') {
            return JsonResponse::error(
                'order_id and status_code are required.',
                400
            );
        }

        // 2. Delegate to service (handles transition rules + DB changes)
        $result = $this->orderServices->updateOrderStatus($orderId, (string) $newStatusCode);

        if (!($result['success'] ?? false)) {
            return JsonResponse::error(
                $result['message'] ?? 'Failed to update order status.',
                $result['code'] ?? 400
            );
        }

        // 3. On success, return minimal data for frontend to refresh UI
        return JsonResponse::data([
            'order_id' => $result['data']['order_id'] ?? $orderId,
            'pay_ref_no' => $result['data']['pay_ref_no'] ?? null,
            'old_status' => $result['data']['old_status'] ?? null,
            'new_status' => $result['data']['new_status'] ?? strtoupper((string) $newStatusCode),
            'message' => $result['message'] ?? 'Order status updated successfully.',
        ]);
    }

    /**
     * POST /order/user/cancel
     * 
     * Allow a user to cancel their own order.
     * Only orders in PENDING_PAYMENT status can be cancelled by users.
     * 
     * JSON body:
     *   - order_id: int (required)
     * 
     * @param array $data
     * @return void
     */
    #[Route('/order/user/cancel', method: 'POST')]
    public function userCancelOrder(array $data)
    {
        // 1. Check if user is logged in
        if (session_status() === PHP_SESSION_NONE) {
            session_start();
        }
        $userId = $_SESSION['user_id'] ?? null;

        if (!$userId) {
            return JsonResponse::error('You must be logged in to cancel an order.', 401);
        }

        // 2. Validate order_id
        $orderId = isset($data['order_id']) ? (int) $data['order_id'] : 0;

        if ($orderId <= 0) {
            return JsonResponse::error('order_id is required.', 400);
        }

        // 3. Get order and validate ownership
        $orderDetail = $this->orderServices->getOrderDetailForUser($userId, $orderId);

        if ($orderDetail === null) {
            return JsonResponse::error('Order not found or access denied.', 404);
        }

        $order = $orderDetail['order'] ?? [];
        $currentStatus = strtoupper($order['status_code'] ?? '');

        // 4. Validate that order is in PENDING_PAYMENT status
        if ($currentStatus !== 'PENDING_PAYMENT') {
            $statusMessages = [
                'PAID' => 'This order has already been paid and cannot be cancelled. Please contact support.',
                'SHIPPED' => 'This order has been shipped and cannot be cancelled. Please contact support.',
                'DELIVERED' => 'This order has been delivered and cannot be cancelled.',
                'CANCELLED' => 'This order has already been cancelled.',
                'EXPIRED' => 'This order has expired and is no longer active.',
            ];
            $message = $statusMessages[$currentStatus] ?? 'This order cannot be cancelled in its current state.';
            return JsonResponse::error($message, 400);
        }

        // 5. Cancel the order
        $result = $this->orderServices->updateOrderStatus($orderId, 'CANCELLED');

        if (!($result['success'] ?? false)) {
            return JsonResponse::error(
                $result['message'] ?? 'Failed to cancel order.',
                $result['code'] ?? 500
            );
        }

        // 5.1 Expire associated payment session if any
        $pending = $this->paymentService->expireLatestPendingCheckoutForOrder($orderId);
        if (!($pending['success'] ?? false)) {
            return JsonResponse::error(
                $pending['message'] ?? 'Failed to cancel payment session.',
                $pending['code'] ?? 500
            );
        }

        // 6. Return success
        return JsonResponse::data([
            'order_id' => $orderId,
            'pay_ref_no' => $order['pay_ref_no'] ?? null,
            'old_status' => $currentStatus,
            'new_status' => 'CANCELLED',
            'message' => 'Order cancelled successfully.',
        ]);
    }

    /**
     * GET /order/receipt
     * 
     * Generate and display PDF e-receipt for an order.
     * Opens in browser for user to download/print.
     * 
     * Query params:
     *   - order_id: int (required)
     */
    #[Route('/order/receipt', method: 'GET')]
    public function generateReceipt()
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            http_response_code(401);
            echo 'Not authenticated.';
            return;
        }

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if ($orderId <= 0) {
            http_response_code(400);
            echo 'order_id is required.';
            return;
        }

        // Get order details
        $result = $this->orderServices->getOrderDetailForUser($userId, $orderId);

        if ($result === null) {
            http_response_code(404);
            echo 'Order not found.';
            return;
        }

        $order = $result['order'] ?? [];
        $items = $result['items'] ?? [];
        $address = $result['address'] ?? [];
        $payment = $result['payment'] ?? null;

        // Generate PDF using PDFServices
        try {
            $this->pdfServices->generateReceipt($order, $items, $address, $payment);
        } catch (\Exception $e) {
            error_log('Receipt generation error: ' . $e->getMessage());
            http_response_code(500);
            echo 'Failed to generate receipt: ' . $e->getMessage();
        }
    }

    /**
     * POST /order/email-receipt
     * 
     * Email e-receipt PDF to the user's email address.
     * 
     * JSON body:
     *   - order_id: int (required)
     */
    #[Route('/order/email-receipt', method: 'POST')]
    public function emailReceipt(array $data)
    {
        $userId = $_SESSION['user_id'] ?? null;
        if (!$userId) {
            return JsonResponse::error('Not authenticated.', 401);
        }

        $orderId = isset($data['order_id']) ? (int) $data['order_id'] : 0;
        if ($orderId <= 0) {
            return JsonResponse::error('order_id is required.', 400);
        }

        // Get order details
        $result = $this->orderServices->getOrderDetailForUser($userId, $orderId);

        if ($result === null) {
            return JsonResponse::error('Order not found.', 404);
        }

        $order = $result['order'] ?? [];
        $items = $result['items'] ?? [];
        $address = $result['address'] ?? [];
        $payment = $result['payment'] ?? null;

        // Get user info for email
        $userService = new \App\Services\UserService();
        $userResult = $userService->getUserById($userId);

        if (!($userResult['success'] ?? false) || empty($userResult['data']['Email'])) {
            return JsonResponse::error('User email not found.', 400);
        }

        $userData = $userResult['data'];
        $userEmail = $userData['Email'];
        $username = $userData['Username'] ?? $userData['FirstName'] ?? 'Customer';
        $payRefNo = $order['PayRefNo'] ?? $order['pay_ref_no'] ?? 'Order';

        // Generate PDF as string
        try {
            $pdfContent = $this->pdfServices->generateReceiptAsString($order, $items, $address, $payment);
            $pdfFilename = $this->pdfServices->getReceiptFilename($order);
        } catch (\Exception $e) {
            error_log('PDF generation error: ' . $e->getMessage());
            return JsonResponse::error('Failed to generate receipt PDF.', 500);
        }

        // Send email with PDF attachment
        try {
            $emailResult = $this->mailerServices->sendReceiptEmail(
                $userEmail,
                $username,
                $payRefNo,
                $pdfContent,
                $pdfFilename
            );

            if (!$emailResult['success']) {
                return JsonResponse::error($emailResult['message'], 500);
            }

            return JsonResponse::data([
                'message' => 'Receipt sent to ' . $userEmail,
                'email' => $userEmail
            ]);
        } catch (\Exception $e) {
            error_log('Email sending error: ' . $e->getMessage());
            return JsonResponse::error('Failed to send email.', 500);
        }
    }
}

