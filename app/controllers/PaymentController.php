<?php
namespace App\Controllers;

use Stripe\Stripe;
use App\Services\PaymentServices;
use App\Services\OrderServices;
use App\Helpers\JsonResponse;
use App\Helpers\Attributes\Route;

class PaymentController
{
    private OrderServices $orderServices;
    private PaymentServices $paymentServices;
    public function __construct()
    {
        $this->orderServices = new OrderServices();
        $this->paymentServices = new PaymentServices();

        $secretKey = $_ENV['STRIPE_SECRET_KEY'] ?? getenv('STRIPE_SECRET_KEY') ?? '';
        if ($secretKey === '') {
            error_log('Stripe secret key is not configured in .env');
        }

        Stripe::setApiKey($secretKey);
    }

    /**
     * Create Stripe Checkout Session for a given order.
     *
     * @param array{order_id:int} $data
     * @return void
     */
    #[Route('/payment/create-checkout', method: 'POST')]
    public function createCheckout(array $data)
    {
        $userId = $_SESSION['user_id'] ?? null;

        $orderId = isset($data['order_id']) ? (int) $data['order_id'] : 0;

        // Delegate the heavy logic to PaymentServices
        $result = $this->paymentServices->createCheckoutSessionForOrder($userId, $orderId);

        if (!($result['success'] ?? false)) {
            $payload = $result['payload'] ?? ($result['data'] ?? null);

            return JsonResponse::respond([
                'message' => $result['message'] ?? 'Failed to create Stripe checkout session.',
                'payload' => $payload,
            ], $result['code'] ?? 400, false);
        }

        // On success, result['data'] contains the payload for frontend
        return JsonResponse::data($result['data']);
    }

    /**
     * Stripe webhook endpoint.
     *
     * Delegates verification and event handling to PaymentServices
     * so the controller stays thin.
     */
    #[Route('/payment/stripe-webhook', method: 'POST')]
    public function stripeWebhook()
    {
        $payload = file_get_contents('php://input');
        $sigHeader = $_SERVER['HTTP_STRIPE_SIGNATURE'] ?? '';

        $result = $this->paymentServices->handleStripeWebhook($payload, $sigHeader);

        $httpCode = $result['code'] ?? 200;
        $body = $result['body'] ?? 'OK';
        $success = $result['success'] ?? true;

        if (!$success) {
            return JsonResponse::error($body, $httpCode);
        }

        return JsonResponse::data([
            'message' => $body,
        ]);
    }

    /**
     * Admin: list payments with filters.
     *
     * Example:
     *  GET /payment/admin/list?status=SUCCEEDED&gateway=stripe&page=1&per_page=20
     */
    #[Route('/payment/list', method: 'GET')]
    public function list()
    {
        $page = isset($_GET['page']) ? (int) $_GET['page'] : 1;
        $perPage = isset($_GET['per_page']) ? (int) $_GET['per_page'] : 20;

        $filters = [
            'status' => $_GET['status'] ?? null,
            'gateway' => $_GET['gateway'] ?? null,
            'start_date' => $_GET['start_date'] ?? null,
            'end_date' => $_GET['end_date'] ?? null,
            'order_id' => isset($_GET['order_id']) ? (int) $_GET['order_id'] : null,
            'pay_ref_no' => $_GET['pay_ref_no'] ?? null,
            'min_amount' => $_GET['min_amount'] ?? null,
            'max_amount' => $_GET['max_amount'] ?? null,
        ];

        $result = $this->paymentServices->getPayments($filters, $page, $perPage);

        return JsonResponse::paginated(
            $result['payments'],
            $result['total'],
            $result['page'],
            $result['per_page']
        );
    }

    /**
     * Admin: get detail for a single payment.
     *
     * Example:
     *  GET /payment/admin/detail?payment_id=10
     */
    #[Route('/payment/detail', method: 'GET')]
    public function detail()
    {
        $paymentId = isset($_GET['payment_id']) ? (int) $_GET['payment_id'] : 0;

        if ($paymentId <= 0) {
            return JsonResponse::error('Invalid payment_id.', 400);
        }

        $row = $this->paymentServices->getPaymentDetail($paymentId);

        if (!$row) {
            return JsonResponse::error('Payment not found.', 404);
        }

        return JsonResponse::data($row);
    }

    #[Route('/payment/api/poll', method: 'GET')]
    public function poll()
    {
        $userId = $_SESSION['user_id'] ?? null;

        $orderId = isset($_GET['order_id']) ? (int) $_GET['order_id'] : 0;
        if ($orderId <= 0) {
            return JsonResponse::error('order_id is required.', 400);
        }

        $result = $this->paymentServices->pollOrderPaymentStatus($userId, $orderId, 60);

        if (!($result['success'] ?? false)) {
            return JsonResponse::error(
                $result['message'] ?? 'Failed to poll payment status.',
                $result['code'] ?? 400
            );
        }

        return JsonResponse::data($result['payload'] ?? []);
    }
}