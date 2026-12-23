<?php

namespace App\Services;

use App\Classes\Payment;
use App\Classes\Order;
use App\Services\OrderServices;
use Stripe\Checkout\Session;
use Stripe\Webhook;
use Stripe\PaymentIntent;
use Stripe\Charge;
use Stripe\Stripe;

class PaymentServices
{
    private Payment $paymentDAO;
    private Order $orderDAO;
    private OrderServices $orderServices;

    public function __construct()
    {
        $this->paymentDAO = new Payment();
        $this->orderDAO = new Order();
        $this->orderServices = new OrderServices();
        // Ensure Stripe API key is set whenever this service is used
        $secretKey = $_ENV['STRIPE_SECRET_KEY'] ?? getenv('STRIPE_SECRET_KEY') ?? '';
        if ($secretKey !== '') {
            Stripe::setApiKey($secretKey);
        } else {
            error_log('Stripe secret key is not configured in .env (PaymentServices)');
        }
    }

    /**
     * Create Stripe Checkout Session and corresponding PENDING payment row
     * for the given order & user.
     *
     * @param int $userId
     * @param int $orderId
     * @return array{
     *   success: bool,
     *   message: string,
     *   data?: array{
     *     order_id: int,
     *     pay_ref_no: string|null,
     *     amount: float,
     *     currency: string,
     *     stripe_session_id: string,
     *     checkout_url: string
     *   }
     * }
     */
    public function createCheckoutSessionForOrder(int $userId, int $orderId): array
    {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'message' => 'order_id is required.',
            ];
        }

        // 1) Load order detail for this user
        $detail = $this->orderServices->getOrderDetailForUser($userId, $orderId);

        // If service returns null/false ⇒ really not found
        if ($detail === null || $detail === false) {
            return [
                'success' => false,
                'message' => 'Order not found.',
            ];
        }

        // Support both shapes:
        // - ['header' => [...], 'items' => [...]]
        // - or just the header array itself
        $header = $detail['order'] ?? $detail;

        if (empty($header)) {
            return [
                'success' => false,
                'message' => 'Order not found.',
            ];
        }

        // From here down, keep your existing logic:
        // -----------------------------------------
        // 2) Validate status & expiry
        if (($header['status_code'] ?? '') !== 'PENDING_PAYMENT') {
            return [
                'success' => false,
                'message' => 'Order is not in PENDING_PAYMENT status.',
            ];
        }

        if (!empty($header['expires_at'])) {
            $expiresTs = strtotime($header['expires_at']);
            if ($expiresTs !== false && $expiresTs < time()) {
                return [
                    'success' => false,
                    'message' => 'Order has expired. Please create a new order.',
                ];
            }
        }

        // 3) Retry cooldown guard (60 seconds) — one Payment row per attempt
        // Prevent rapid re-tries that create many Checkout Sessions / Payment rows.
        $cooldownSeconds = 60;
        try {
            $latestPayment = $this->paymentDAO->getLatestPaymentForOrder($orderId);

            if ($latestPayment && !empty($latestPayment['CreatedAt'])) {
                $createdTs = strtotime($latestPayment['CreatedAt']);
                if ($createdTs !== false) {
                    $age = time() - $createdTs;

                    if ($age < $cooldownSeconds) {
                        $retryIn = max(0, $cooldownSeconds - $age);

                        // If we are blocked, try to return the latest checkout URL so frontend can re-open it.
                        $existingCheckoutUrl = null;
                        $rawPayload = $latestPayment['RawPayload'] ?? null;

                        if (is_array($rawPayload)) {
                            $existingCheckoutUrl = $rawPayload['url'] ?? null;
                        } elseif (is_string($rawPayload) && $rawPayload !== '') {
                            $decoded = json_decode($rawPayload, true);
                            if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                                $existingCheckoutUrl = $decoded['url'] ?? null;
                            }
                        }

                        if ($existingCheckoutUrl) {
                            error_log('PaymentServices::createCheckoutSessionForOrder returning existing checkout_url=' . $existingCheckoutUrl);
                        }

                        return [
                            'success' => false,
                            'code' => 429,
                            'message' => "Please wait {$retryIn} seconds before retrying payment.",
                            'payload' => [
                                'order_id' => $orderId,
                                'checkout_url' => $existingCheckoutUrl,
                                'retry' => [
                                    'allowed' => false,
                                    'cooldown_seconds' => $cooldownSeconds,
                                    'retry_in_seconds' => $retryIn,
                                    'existing_checkout_url' => $existingCheckoutUrl,
                                ],
                                'latest_payment' => [
                                    'payment_id' => (int) ($latestPayment['PaymentID'] ?? 0),
                                    'status' => $latestPayment['Status'] ?? null,
                                    'created_at' => $latestPayment['CreatedAt'] ?? null,
                                    'gateway_payment_id' => $latestPayment['GatewayPaymentID'] ?? null,
                                    'payment_intent_id' => $latestPayment['PaymentIntentID'] ?? null,
                                    'checkout_url' => $existingCheckoutUrl,
                                ],
                            ],
                        ];
                    }
                }
            }

            error_log(sprintf(
                'PaymentServices::createCheckoutSessionForOrder cooldown OK (order_id=%d)',
                $orderId
            ));
        } catch (\Exception $e) {
            // Do not block checkout if cooldown check fails — just log.
            error_log('PaymentServices::createCheckoutSessionForOrder cooldown check error: ' . $e->getMessage());
        }

        $amount = (float) ($header['final_price'] ?? 0);
        $currency = strtoupper($_ENV['STRIPE_CURRENCY'] ?? getenv('STRIPE_CURRENCY') ?: 'MYR');
        $baseUrl = rtrim($_ENV['APP_BASE_URL'] ?? getenv('APP_BASE_URL') ?: 'http://localhost:8888/Axis', '/');

        if ($amount <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid order amount.',
            ];
        }

        $successUrl = $baseUrl . '/order/payment-success?order_id=' . $orderId . '&session_id={CHECKOUT_SESSION_ID}';
        $cancelUrl = $baseUrl . '/order/payment-fail?order_id=' . $orderId . '&session_id={CHECKOUT_SESSION_ID}';

        try {
            $session = Session::create([
                'mode' => 'payment',
                'currency' => strtolower($currency),
                'line_items' => [
                    [
                        'quantity' => 1,
                        'price_data' => [
                            'currency' => strtolower($currency),
                            'product_data' => [
                                'name' => 'Order ' . ($header['pay_ref_no'] ?? ('#' . $orderId)),
                            ],
                            'unit_amount' => (int) round($amount * 100),
                        ],
                    ]
                ],
                'metadata' => [
                    'order_id' => $header['order_id'] ?? $orderId,
                    'user_id' => $userId,
                    'pay_ref_no' => $header['pay_ref_no'] ?? '',
                ],
                // Ensure the underlying PaymentIntent ALSO has order metadata
                'payment_intent_data' => [
                    'metadata' => [
                        'order_id' => $header['order_id'] ?? $orderId,
                        'user_id' => $userId,
                        'pay_ref_no' => $header['pay_ref_no'] ?? '',
                    ],
                ],
                'success_url' => $successUrl,
                'cancel_url' => $cancelUrl,
            ]);
        } catch (\Exception $e) {
            error_log('Stripe Checkout create error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to create Stripe checkout session.',
            ];
        }

        $sessionArray = method_exists($session, 'toArray') ? $session->toArray() : [];

        $paymentResult = $this->createPendingPaymentForOrder(
            $orderId,
            $session->id,
            $amount,
            $currency,
            $sessionArray
        );

        if (!($paymentResult['success'] ?? false)) {
            error_log('Failed to create payment record for session ' . $session->id);
            return [
                'success' => false,
                'message' => $paymentResult['message'] ?? 'Failed to create payment record.',
            ];
        }

        return [
            'success' => true,
            'message' => 'Checkout session created.',
            'data' => [
                'order_id' => $orderId,
                'pay_ref_no' => $header['pay_ref_no'] ?? null,
                'amount' => $amount,
                'currency' => $currency,
                'stripe_session_id' => $session->id,
                'checkout_url' => $session->url,
            ],
        ];
    }

    /**
     * Create a PENDING payment row for an order.
     *
     * Typically called right after creating a Stripe Checkout Session.
     *
     * @param int        $orderId
     * @param string     $gatewayPaymentId  Stripe session/payment_intent id
     * @param float      $amount            Final price to be paid
     * @param string     $currency          e.g. 'MYR'
     * @param array|null $sessionPayload    Optional: raw session payload to store
     *
     * @return array{
     *   success: bool,
     *   message: string,
     *   payment_id: int|null,
     *   order_id: int|null
     * }
     */
    public function createPendingPaymentForOrder(
        int $orderId,
        string $gatewayPaymentId,
        float $amount,
        string $currency = 'MYR',
        ?array $sessionPayload = null
    ): array {
        // Basic validation
        if ($orderId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid order ID.',
                'payment_id' => null,
                'order_id' => null,
            ];
        }

        if ($amount <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid payment amount.',
                'payment_id' => null,
                'order_id' => $orderId,
            ];
        }

        if ($gatewayPaymentId === '') {
            return [
                'success' => false,
                'message' => 'Gateway payment ID is required.',
                'payment_id' => null,
                'order_id' => $orderId,
            ];
        }

        // For now we fix gateway to 'stripe'; later you can generalise if needed.
        $gateway = 'stripe';
        $status = 'PENDING';

        $paymentId = $this->paymentDAO->createPayment(
            $orderId,
            $gateway,
            $gatewayPaymentId,
            $amount,
            $currency,
            $status,
            $sessionPayload
        );

        if ($paymentId <= 0) {
            return [
                'success' => false,
                'message' => 'Failed to create payment record.',
                'payment_id' => null,
                'order_id' => $orderId,
            ];
        }

        return [
            'success' => true,
            'message' => 'Payment record created.',
            'payment_id' => $paymentId,
            'order_id' => $orderId,
        ];
    }


    /**
     * Handle Stripe webhook payload: verify signature, route event types,
     * update payments/orders and card info.
     *
     *
     * @param string $payload   Raw request body (JSON)
     * @param string $sigHeader Stripe-Signature header
     * @return array{
     *   success: bool,
     *   code: int,
     *   body: string
     * }
     */
    public function handleStripeWebhook(string $payload, string $sigHeader): array
    {
        $endpointSecret = $_ENV['STRIPE_WEBHOOK_SECRET'] ?? getenv('STRIPE_WEBHOOK_SECRET') ?: '';

        if ($endpointSecret === '') {
            error_log('Stripe webhook error: STRIPE_WEBHOOK_SECRET not configured.');
            return [
                'success' => false,
                'code' => 500,
                'body' => 'Webhook secret not configured',
            ];
        }

        // 1) Verify and construct the event
        try {
            $event = Webhook::constructEvent(
                $payload,
                $sigHeader,
                $endpointSecret
            );
        } catch (\UnexpectedValueException $e) {
            // Invalid payload
            error_log('Stripe webhook error: invalid payload - ' . $e->getMessage());
            return [
                'success' => false,
                'code' => 400,
                'body' => 'Invalid payload',
            ];
        } catch (\Stripe\Exception\SignatureVerificationException $e) {
            // Invalid signature
            error_log('Stripe webhook error: invalid signature - ' . $e->getMessage());
            return [
                'success' => false,
                'code' => 400,
                'body' => 'Invalid signature',
            ];
        }

        $type = $event->type ?? '';
        $object = $event->data->object ?? null;

        switch ($type) {
            case 'checkout.session.completed':
                /** @var \Stripe\Checkout\Session $session */
                $session = $object;

                $sessionId = $session->id ?? null;
                $orderIdMeta = $session->metadata->order_id ?? null;
                $orderId = $orderIdMeta !== null ? (int) $orderIdMeta : null;
                $amountTotalCents = $session->amount_total ?? null;
                $currency = $session->currency ?? 'myr';
                $paymentIntentId = $session->payment_intent ?? null;

                if ($sessionId === null || $orderId === null || $amountTotalCents === null) {
                    error_log('Stripe webhook error: missing session_id/order_id/amount_total on checkout.session.completed');
                    return [
                        'success' => true,
                        'code' => 200,
                        'body' => 'Event received but missing core fields',
                    ];
                }

                $amount = ((float) $amountTotalCents) / 100;
                $currencyUpper = strtoupper($currency);

                // 1) Mark payment as SUCCEEDED (this also cleans up other pending attempts)
                $markResult = $this->markPaymentSucceededFromWebhook(
                    $sessionId,
                    $amount,
                    $currencyUpper,
                    $event->toArray()
                );

                if (!($markResult['success'] ?? false)) {
                    error_log('Stripe webhook: failed to mark payment succeeded: ' . ($markResult['message'] ?? 'unknown error'));
                }

                // 2) Guard BEFORE updating order status:
                //    CANCELLED/EXPIRED orders must NEVER become PAID.
                //    Also block PAID transition if the order is past ExpiresAt.
                $orderMarkedPaid = false;

                if ($orderId > 0) {
                    $shouldUpdateToPaid = true;

                    try {
                        // Use admin detail because webhook is a system call.
                        $adminDetail = $this->orderServices->getOrderDetailForAdmin($orderId);
                        $orderHeader = is_array($adminDetail) ? ($adminDetail['order'] ?? $adminDetail) : null;

                        $currentStatus = strtoupper((string) (
                            $orderHeader['status_code'] ?? ''
                        ));

                        $expiresAt = $orderHeader['expires_at'] ?? null;

                        // Terminal guard: never allow CANCELLED/EXPIRED to become PAID
                        if (in_array($currentStatus, ['CANCELLED', 'EXPIRED'], true)) {
                            $shouldUpdateToPaid = false;
                            error_log(sprintf(
                                'Stripe webhook guard: blocking PAID transition (order_id=%d, status=%s)',
                                $orderId,
                                $currentStatus
                            ));
                        }

                        // Time-based guard: if already expired by time, block PAID transition
                        if ($shouldUpdateToPaid && !empty($expiresAt)) {
                            $expiresTs = strtotime((string) $expiresAt);
                            if ($expiresTs !== false && $expiresTs < time()) {
                                $shouldUpdateToPaid = false;
                                error_log(sprintf(
                                    'Stripe webhook guard: blocking PAID transition because ExpiresAt passed (order_id=%d, expires_at=%s)',
                                    $orderId,
                                    (string) $expiresAt
                                ));
                            }
                        }

                        // If already paid or beyond, no transition needed but consider it paid.
                        if ($shouldUpdateToPaid && in_array($currentStatus, ['PAID', 'SHIPPED', 'DELIVERED'], true)) {
                            $orderMarkedPaid = true;
                            $shouldUpdateToPaid = false;
                        }
                    } catch (\Exception $e) {
                        // If guard cannot verify order state, we do NOT block payment persistence.
                        // We still attempt the status update (OrderServices should be safe).
                        error_log('Stripe webhook guard: error reading order state: ' . $e->getMessage());
                    }

                    if ($shouldUpdateToPaid) {
                        $statusResult = $this->orderServices->updateOrderStatus($orderId, 'PAID');
                        if (!($statusResult['success'] ?? false)) {
                            error_log('Stripe webhook: failed to update order status to PAID for order ' . $orderId . ': ' . ($statusResult['message'] ?? 'unknown error'));
                        } else {
                            $orderMarkedPaid = true;
                        }
                    }
                }

                // 3) Try to retrieve card brand + last4 and store in our Payment table,
                //    together with the payment_intent_id.
                $cardBrand = null;
                $cardLast4 = null;
                $piId = null;

                if (!empty($paymentIntentId)) {
                    $piId = is_string($paymentIntentId)
                        ? $paymentIntentId
                        : ($paymentIntentId->id ?? null);

                    if ($piId) {
                        try {
                            error_log('Stripe webhook: attempting to retrieve PaymentIntent ' . $piId);
                            $pi = PaymentIntent::retrieve($piId, [
                                'expand' => ['payment_method', 'charges.data.payment_method'],
                            ]);

                            // First try: PaymentIntent->payment_method->card
                            if (
                                isset($pi->payment_method)
                                && isset($pi->payment_method->card)
                            ) {
                                $pmCard = $pi->payment_method->card;
                                $cardBrand = $pmCard->brand ?? null;
                                $cardLast4 = $pmCard->last4 ?? null;
                                error_log(sprintf(
                                    'Stripe webhook: card info from PaymentMethod (brand=%s, last4=%s)',
                                    $cardBrand,
                                    $cardLast4
                                ));
                            }

                            // Fallback: look at charges list
                            if (($cardBrand === null || $cardLast4 === null) && isset($pi->charges) && !empty($pi->charges->data)) {
                                $charge = $pi->charges->data[0];
                                $pmDetails = $charge->payment_method_details->card ?? null;
                                if ($pmDetails) {
                                    $cardBrand = $cardBrand ?? ($pmDetails->brand ?? null);
                                    $cardLast4 = $cardLast4 ?? ($pmDetails->last4 ?? null);
                                    error_log(sprintf(
                                        'Stripe webhook: card info from PaymentIntent->charges (brand=%s, last4=%s)',
                                        $cardBrand,
                                        $cardLast4
                                    ));
                                }
                            }

                            // Last-resort fallback: fetch charges directly via Charge::all
                            if ($cardBrand === null || $cardLast4 === null) {
                                $charges = Charge::all([
                                    'payment_intent' => $piId,
                                    'limit' => 1,
                                ]);

                                if (!empty($charges->data)) {
                                    $charge = $charges->data[0];
                                    $pmDetails = $charge->payment_method_details->card ?? null;
                                    if ($pmDetails) {
                                        $cardBrand = $cardBrand ?? ($pmDetails->brand ?? null);
                                        $cardLast4 = $cardLast4 ?? ($pmDetails->last4 ?? null);
                                        error_log(sprintf(
                                            'Stripe webhook: card info from Charge::all (brand=%s, last4=%s)',
                                            $cardBrand,
                                            $cardLast4
                                        ));
                                    }
                                }
                            }
                        } catch (\Exception $e) {
                            error_log('Stripe webhook: error retrieving PaymentIntent/charges: ' . $e->getMessage());
                        }
                    }
                }

                // If we managed to get any card info OR have a payment_intent_id, update the payment row
                if ($cardBrand !== null || $cardLast4 !== null || $piId !== null) {
                    $cardResult = $this->updateCardInfoForPayment($sessionId, $cardBrand, $cardLast4, $piId);
                    if (!($cardResult['success'] ?? false)) {
                        error_log('Stripe webhook: failed to update card/payment intent info for session ' . $sessionId . ': ' . ($cardResult['message'] ?? 'unknown error'));
                    } else {
                        error_log(sprintf(
                            'Stripe webhook: card/payment intent info stored for session_id=%s (brand=%s, last4=%s, pi_id=%s)',
                            $sessionId,
                            $cardBrand,
                            $cardLast4,
                            $piId
                        ));
                    }
                }

                // 4) Send e-receipt email to user ONLY if we consider the order paid.
                if ($orderId > 0 && !empty($orderMarkedPaid)) {
                    $this->sendReceiptEmailForOrder($orderId);
                }

                // Simple response; Stripe only needs a 2xx status.
                return [
                    'success' => true,
                    'code' => 200,
                    'body' => 'Webhook handled: checkout.session.completed',
                ];
            case 'checkout.session.expired':
                /** @var \Stripe\Checkout\Session $session */
                $session = $object;

                $sessionId = $session->id ?? null;
                $orderIdMeta = $session->metadata->order_id ?? null;
                $orderId = $orderIdMeta !== null ? (int) $orderIdMeta : null;

                error_log(sprintf(
                    'Stripe webhook: checkout.session.expired (session_id=%s, order_id=%s)',
                    $sessionId,
                    $orderId
                ));

                if ($sessionId) {
                    $failResult = $this->markPaymentFailedFromWebhook(
                        $sessionId,
                        $event->toArray()
                    );

                    if (!($failResult['success'] ?? false)) {
                        error_log(
                            'Stripe webhook: failed to mark payment as FAILED for expired session '
                            . $sessionId . ': '
                            . ($failResult['message'] ?? 'unknown error')
                        );
                    }
                }

                // Note:
                // We intentionally DO NOT change the Sales_Order status here.
                // The order stays in PENDING_PAYMENT so the user can create
                // a new Checkout Session and try again.
                // Order expiry / stock release should be handled by your
                // TTL job based on ExpiresAt, not this event.
                return [
                    'success' => true,
                    'code' => 200,
                    'body' => 'Webhook handled: checkout.session.expired',
                ];

            case 'payment_intent.payment_failed':
                /** @var \Stripe\PaymentIntent $pi */
                $pi = $object;
                $piId = $pi->id ?? null;
                $status = $pi->status ?? null;

                $orderIdMeta = $pi->metadata->order_id ?? null;
                $orderId = $orderIdMeta !== null ? (int) $orderIdMeta : null;

                error_log(sprintf(
                    'Stripe webhook: payment_intent.payment_failed (pi_id=%s, status=%s, order_id=%s)',
                    $piId,
                    $status,
                    $orderId !== null ? $orderId : 'null'
                ));

                if ($orderId !== null && $orderId > 0) {
                    $failResult = $this->markPaymentFailedForOrderFromWebhook($orderId, $event->toArray());
                    if (!($failResult['success'] ?? false)) {
                        error_log('Stripe webhook: failed to mark payment FAILED for order '
                            . $orderId . ': ' . ($failResult['message'] ?? 'unknown error'));
                    }
                } else {
                    error_log('Stripe webhook: payment_intent.payment_failed has no order_id in metadata; skipping payment status update.');
                }

                // NOTE: We intentionally do NOT auto-cancel the order here.
                // The order remains PENDING_PAYMENT so the user can retry with a new Checkout Session.
                return [
                    'success' => true,
                    'code' => 200,
                    'body' => 'Webhook handled: payment_intent.payment_failed',
                ];

            default:
                // For now, ignore other event types but log them
                error_log('Stripe webhook: unhandled event type ' . $type);
                return [
                    'success' => true,
                    'code' => 200,
                    'body' => 'Event type ignored',
                ];
        }
    }

    /**
     * Update stored card brand / last4 (and optionally payment_intent_id)
     * for a payment row identified by gatewayPaymentId.
     *
     * This does NOT change payment status.
     * Intended to be called from checkout.session.completed webhook.
     *
     * @param string      $gatewayPaymentId  Stripe Checkout Session ID
     * @param string|null $cardBrand
     * @param string|null $cardLast4
     * @param string|null $paymentIntentId
     * @return array{
     *   success: bool,
     *   message: string,
     *   order_id: int|null
     * }
     */
    public function updateCardInfoForPayment(
        string $gatewayPaymentId,
        ?string $cardBrand,
        ?string $cardLast4,
        ?string $paymentIntentId = null
    ): array {
        if ($gatewayPaymentId === '') {
            return [
                'success' => false,
                'message' => 'Missing gateway payment ID.',
                'order_id' => null,
            ];
        }

        if ($cardBrand === null && $cardLast4 === null && $paymentIntentId === null) {
            return [
                'success' => false,
                'message' => 'No card or payment intent info provided to update.',
                'order_id' => null,
            ];
        }

        $existing = $this->paymentDAO->findByGatewayPaymentId($gatewayPaymentId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Payment record not found for this gateway ID.',
                'order_id' => null,
            ];
        }

        $orderId = (int) $existing['OrderID'];

        $ok = $this->paymentDAO->updateCardInfoByGatewayPaymentId(
            $gatewayPaymentId,
            $cardBrand,
            $cardLast4,
            $paymentIntentId
        );

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update card/payment intent info for payment.',
                'order_id' => $orderId,
            ];
        }

        return [
            'success' => true,
            'message' => 'Card/payment intent info updated for payment.',
            'order_id' => $orderId,
        ];
    }



    /**
     * Best-effort: ensure card info (brand + last4 + payment_intent_id)
     * is stored for the given Stripe Checkout Session ID.
     *
     * Used by /order/payment-success to avoid race between webhook + redirect.
     */
    public function ensureCardInfoForSession(string $sessionId): void
    {
        if ($sessionId === '') {
            return;
        }

        // 1) Check if we already have card info + payment_intent_id
        $existing = $this->paymentDAO->findByGatewayPaymentId($sessionId);
        if (!$existing) {
            // No payment row for this session – nothing to do
            return;
        }

        $alreadyHasCard =
            !empty($existing['CardBrand']) &&
            !empty($existing['CardLast4']) &&
            !empty($existing['PaymentIntentID']);

        if ($alreadyHasCard) {
            // Nothing to do – data is already complete
            return;
        }

        try {
            // 2) Retrieve Checkout Session with expanded PaymentIntent + PaymentMethod
            $session = Session::retrieve($sessionId, [
                'expand' => [
                    'payment_intent.payment_method',
                    'payment_intent.charges.data.payment_method',
                ],
            ]);

            $paymentIntent = $session->payment_intent ?? null;
            $piId = is_string($paymentIntent)
                ? $paymentIntent
                : ($paymentIntent->id ?? null);

            $cardBrand = null;
            $cardLast4 = null;

            if ($piId) {
                $pi = PaymentIntent::retrieve($piId, [
                    'expand' => ['payment_method', 'charges.data.payment_method'],
                ]);

                // Try PaymentIntent -> payment_method -> card
                if (isset($pi->payment_method) && isset($pi->payment_method->card)) {
                    $cardBrand = $pi->payment_method->card->brand ?? null;
                    $cardLast4 = $pi->payment_method->card->last4 ?? null;
                }

                // Fallback: PaymentIntent -> charges
                if (
                    ($cardBrand === null || $cardLast4 === null)
                    && isset($pi->charges)
                    && !empty($pi->charges->data)
                ) {
                    $charge = $pi->charges->data[0];
                    $pmDetails = $charge->payment_method_details->card ?? null;
                    if ($pmDetails) {
                        $cardBrand = $cardBrand ?? ($pmDetails->brand ?? null);
                        $cardLast4 = $cardLast4 ?? ($pmDetails->last4 ?? null);
                    }
                }

                // Last-resort: search via Charge::all (usually not needed)
                if ($cardBrand === null || $cardLast4 === null) {
                    $charges = Charge::all([
                        'payment_intent' => $piId,
                        'limit' => 1,
                    ]);

                    if (!empty($charges->data)) {
                        $charge = $charges->data[0];
                        $pmDetails = $charge->payment_method_details->card ?? null;
                        if ($pmDetails) {
                            $cardBrand = $cardBrand ?? ($pmDetails->brand ?? null);
                            $cardLast4 = $cardLast4 ?? ($pmDetails->last4 ?? null);
                        }
                    }
                }
            }

            // 3) If we found anything, persist it
            if ($cardBrand !== null || $cardLast4 !== null || $piId !== null) {
                $this->updateCardInfoForPayment($sessionId, $cardBrand, $cardLast4, $piId);
            }
        } catch (\Exception $e) {
            error_log('ensureCardInfoForSession error: ' . $e->getMessage());
        }
    }

    /**
     * Mark a payment as SUCCEEDED from webhook (by gatewayPaymentId).
     *
     * Called from Stripe webhook on checkout.session.completed.
     *
     * @param string $gatewayPaymentId
     * @param float  $amount
     * @param string $currency
     * @param array  $eventPayload Full webhook payload (or relevant parts)
     * @return array{
     *   success: bool,
     *   message: string,
     *   order_id: int|null
     * }
     */
    public function markPaymentSucceededFromWebhook(
        string $gatewayPaymentId,
        float $amount,
        string $currency,
        array $eventPayload
    ): array {
        if ($gatewayPaymentId === '') {
            return [
                'success' => false,
                'message' => 'Missing gateway payment ID.',
                'order_id' => null,
            ];
        }

        $existing = $this->paymentDAO->findByGatewayPaymentId($gatewayPaymentId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Payment record not found for this gateway ID.',
                'order_id' => null,
            ];
        }

        $orderId = (int) $existing['OrderID'];

        // Idempotency: if already SUCCEEDED, just return.
        if (isset($existing['Status']) && $existing['Status'] === 'SUCCEEDED') {
            return [
                'success' => true,
                'message' => 'Payment already marked as succeeded.',
                'order_id' => $orderId,
            ];
        }

        // 1) Update this payment to SUCCEEDED (also store card info if provided)
        $ok = $this->paymentDAO->updateStatusByGatewayId(
            $gatewayPaymentId,
            'SUCCEEDED',
            $eventPayload,
            $amount,
            $currency
        );

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update payment status to SUCCEEDED.',
                'order_id' => $orderId,
            ];
        }

        // 2) Fail other PENDING payments for the same order (multi-attempt cleanup)
        if (method_exists($this->paymentDAO, 'failOtherPendingPaymentsForOrder')) {
            $this->paymentDAO->failOtherPendingPaymentsForOrder($orderId, $gatewayPaymentId);
        }

        return [
            'success' => true,
            'message' => 'Payment marked as succeeded.',
            'order_id' => $orderId,
        ];
    }

    /**
     * Mark a payment as FAILED from webhook (by gatewayPaymentId).
     *
     * Useful for failed/expired payment events.
     *
     * @param string $gatewayPaymentId
     * @param array  $eventPayload
     * @return array{
     *   success: bool,
     *   message: string,
     *   order_id: int|null
     * }
     */
    public function markPaymentFailedFromWebhook(
        string $gatewayPaymentId,
        array $eventPayload
    ): array {
        if ($gatewayPaymentId === '') {
            return [
                'success' => false,
                'message' => 'Missing gateway payment ID.',
                'order_id' => null,
            ];
        }

        $existing = $this->paymentDAO->findByGatewayPaymentId($gatewayPaymentId);
        if (!$existing) {
            return [
                'success' => false,
                'message' => 'Payment record not found for this gateway ID.',
                'order_id' => null,
            ];
        }

        $orderId = (int) $existing['OrderID'];

        // Don't downgrade SUCCEEDED to FAILED
        if (isset($existing['Status']) && $existing['Status'] === 'SUCCEEDED') {
            return [
                'success' => true,
                'message' => 'Payment already succeeded; not changing to FAILED.',
                'order_id' => $orderId,
            ];
        }

        $ok = $this->paymentDAO->updateStatusByGatewayId(
            $gatewayPaymentId,
            'FAILED',
            $eventPayload,
            null,     // keep original amount
            null      // keep original currency
        );

        if (!$ok) {
            return [
                'success' => false,
                'message' => 'Failed to update payment status to FAILED.',
                'order_id' => $orderId,
            ];
        }

        return [
            'success' => true,
            'message' => 'Payment marked as failed.',
            'order_id' => $orderId,
        ];
    }

    /**
     * Mark the latest PENDING payment for an order as FAILED (from webhook),
     * using only the order_id (e.g. from PaymentIntent metadata).
     *
     * This internally locates the latest PENDING payment and then calls
     * markPaymentFailedFromWebhook() using its gateway payment ID (session id).
     *
     * @param int   $orderId
     * @param array $eventPayload
     *
     * @return array{
     *   success: bool,
     *   message: string,
     *   order_id: int|null
     * }
     */
    public function markPaymentFailedForOrderFromWebhook(
        int $orderId,
        array $eventPayload
    ): array {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'message' => 'Invalid order_id for markPaymentFailedForOrderFromWebhook.',
                'order_id' => null,
            ];
        }

        // Find the latest PENDING payment for this order
        $pending = $this->paymentDAO->findPendingByOrderId($orderId);
        if (!$pending) {
            return [
                'success' => false,
                'message' => 'No pending payment found for this order.',
                'order_id' => $orderId,
            ];
        }

        $gatewayId = $pending['GatewayPaymentID'] ?? null;
        if (!$gatewayId) {
            return [
                'success' => false,
                'message' => 'Pending payment has no GatewayPaymentID.',
                'order_id' => $orderId,
            ];
        }

        // Reuse existing logic which updates Payment.Status by gatewayPaymentId
        return $this->markPaymentFailedFromWebhook($gatewayId, $eventPayload);
    }



    /**
     * Get paginated payment list for admin.
     *
     * Supported filters:
     *  - status      => 'SUCCEEDED' | 'PENDING' | 'FAILED' | 'REFUNDED'
     *  - gateway     => 'stripe'
     *  - start_date  => 'YYYY-MM-DD'
     *  - end_date    => 'YYYY-MM-DD'
     *  - order_id    => int
     *  - pay_ref_no  => string
     *  - min_amount  => float
     *  - max_amount  => float
     *
     * @param array $filters
     * @param int   $page
     * @param int   $perPage
     *
     * @return array{
     *   payments: array,
     *   total: int,
     *   page: int,
     *   per_page: int
     * }
     */
    public function getPayments(array $filters, int $page, int $perPage): array
    {
        // Normalise filters
        if (!empty($filters['status'])) {
            $filters['status'] = strtoupper(trim($filters['status']));
        }

        if (!empty($filters['gateway'])) {
            $filters['gateway'] = strtolower(trim($filters['gateway']));
        }

        if (!empty($filters['start_date'])) {
            $filters['start_date'] = trim($filters['start_date']);
        }

        if (!empty($filters['end_date'])) {
            $filters['end_date'] = trim($filters['end_date']);
        }

        if (!empty($filters['pay_ref_no'])) {
            $filters['pay_ref_no'] = trim($filters['pay_ref_no']);
        }

        if (!empty($filters['order_id'])) {
            $filters['order_id'] = (int) $filters['order_id'];
        }

        if (isset($filters['min_amount']) && $filters['min_amount'] !== '') {
            $filters['min_amount'] = (float) $filters['min_amount'];
        }

        if (isset($filters['max_amount']) && $filters['max_amount'] !== '') {
            $filters['max_amount'] = (float) $filters['max_amount'];
        }

        $page = max(1, $page);
        $perPage = max(1, $perPage);
        $offset = ($page - 1) * $perPage;

        $total = $this->paymentDAO->countPayments($filters);
        $payments = [];

        if ($total > 0) {
            $payments = $this->paymentDAO->getPayments($filters, $perPage, $offset);
        }

        return [
            'payments' => $payments,
            'total' => $total,
            'page' => $page,
            'per_page' => $perPage,
        ];
    }

    /**
     * Get a single payment detail for admin.
     *
     * @param int $paymentId
     * @return array|null
     */
    public function getPaymentDetail(int $paymentId): ?array
    {
        if ($paymentId <= 0) {
            return null;
        }

        $row = $this->paymentDAO->getPaymentById($paymentId);
        if (!$row) {
            return null;
        }

        // Optionally cast some numeric fields
        if (isset($row['Amount'])) {
            $row['Amount'] = (float) $row['Amount'];
        }
        if (isset($row['FinalPrice'])) {
            $row['FinalPrice'] = (float) $row['FinalPrice'];
        }
        if (isset($row['BeforePrice'])) {
            $row['BeforePrice'] = (float) $row['BeforePrice'];
        }
        if (isset($row['DiscountAmount'])) {
            $row['DiscountAmount'] = (float) $row['DiscountAmount'];
        }
        if (isset($row['DeliveryCharge'])) {
            $row['DeliveryCharge'] = (float) $row['DeliveryCharge'];
        }

        return $row;
    }

    /**
     * Poll current payment state for the cooldown/timer page.
     *
     * - Returns order status + expires_at
     * - Returns latest payment attempt (if any)
     * - Returns retry cooldown information (60 sec by default)
     *
     * @param int $userId
     * @param int $orderId
     * @param int $cooldownSeconds
     * @return array
     */
    public function pollOrderPaymentStatus(int $userId, int $orderId, int $cooldownSeconds = 60): array
    {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'code' => 400,
                'message' => 'order_id is required.',
            ];
        }

        // Use your existing DAO method that ensures ownership (user restriction)
        $header = $this->orderDAO->getOrderHeaderForUser($userId, $orderId);
        if (!$header) {
            return [
                'success' => false,
                'code' => 404,
                'message' => 'Order not found.',
            ];
        }

        $statusCode = strtoupper((string) ($header['status_code'] ?? ''));
        $expiresAt = $header['expires_at'] ?? null;

        // Compute expiry
        $nowTs = time();
        $expiresTs = $expiresAt ? strtotime($expiresAt) : null;

        $isExpiredByTime = false;
        $secondsToExpiry = null;

        if ($expiresTs !== null && $expiresTs !== false) {
            $secondsToExpiry = max(0, $expiresTs - $nowTs);
            $isExpiredByTime = ($expiresTs < $nowTs);
        }

        $isPaid = ($statusCode === 'PAID');
        $isExpired = ($statusCode === 'EXPIRED') || (!$isPaid && $isExpiredByTime);

        // Latest payment attempt
        $latestPayment = $this->paymentDAO->getLatestPaymentForOrder($orderId);

        // Compute retry cooldown based on latest payment created_at
        $retryAllowed = true;
        $retryInSeconds = 0;

        if ($latestPayment && !empty($latestPayment['CreatedAt'])) {
            $createdTs = strtotime($latestPayment['CreatedAt']);
            if ($createdTs !== false) {
                $age = $nowTs - $createdTs;
                if ($age < $cooldownSeconds) {
                    $retryAllowed = false;
                    $retryInSeconds = max(0, $cooldownSeconds - $age);
                }
            }
        }

        // If order expired, block retry
        if ($isExpired) {
            $retryAllowed = false;
            $retryInSeconds = 0;
        }

        // UI hint (so frontend knows what to do without extra logic)
        $action = 'WAIT';
        $uiMessage = 'Waiting for payment update...';

        if ($isPaid) {
            $action = 'PAID';
            $uiMessage = 'Payment confirmed.';
        } elseif ($isExpired) {
            $action = 'EXPIRED';
            $uiMessage = 'Order expired. Payment cannot be retried.';
        } else {
            // Not paid and not expired → pending
            if ($latestPayment) {
                $pStatus = strtoupper((string) ($latestPayment['Status'] ?? ''));
                if ($pStatus === 'FAILED') {
                    $uiMessage = $retryAllowed
                        ? 'Last payment attempt failed. You can retry now.'
                        : 'Last payment attempt failed. Please wait before retrying.';
                } elseif ($pStatus === 'SUCCEEDED') {
                    // Sometimes payment succeeded but order not yet marked PAID (eventual consistency)
                    $uiMessage = 'Payment succeeded. Confirming order status...';
                } else {
                    $uiMessage = 'Payment attempt in progress...';
                }
            } else {
                $uiMessage = 'No payment attempt yet. You can start payment.';
            }

            $action = $retryAllowed ? 'RETRY_ALLOWED' : 'BLOCKED';
        }

        // Map latest payment row into a stable payload shape
        $paymentPayload = null;
        if ($latestPayment) {
            // Optional: expose latest Stripe Checkout URL for UI (if stored in RawPayload)
            $latestCheckoutUrl = null;
            $rawPayload = $latestPayment['RawPayload'] ?? null;

            if (is_array($rawPayload)) {
                $latestCheckoutUrl = $rawPayload['url'] ?? null;
            } elseif (is_string($rawPayload) && $rawPayload !== '') {
                $decoded = json_decode($rawPayload, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $latestCheckoutUrl = $decoded['url'] ?? null;
                }
            }

            if ($latestCheckoutUrl) {
                error_log('PaymentServices::pollOrderPaymentStatus latest checkout_url=' . $latestCheckoutUrl);
            }

            $paymentPayload = [
                'payment_id' => (int) ($latestPayment['PaymentID'] ?? 0),
                'gateway' => $latestPayment['Gateway'] ?? null,
                'gateway_payment_id' => $latestPayment['GatewayPaymentID'] ?? null,
                'payment_intent_id' => $latestPayment['PaymentIntentID'] ?? null,
                'amount' => isset($latestPayment['Amount']) ? (float) $latestPayment['Amount'] : null,
                'currency' => $latestPayment['Currency'] ?? null,
                'status' => $latestPayment['Status'] ?? null,
                'card_brand' => $latestPayment['CardBrand'] ?? null,
                'card_last4' => $latestPayment['CardLast4'] ?? null,
                'created_at' => $latestPayment['CreatedAt'] ?? null,
                'updated_at' => $latestPayment['UpdatedAt'] ?? null,
                'paid_at' => $latestPayment['PaidAt'] ?? null,
                'checkout_url' => $latestCheckoutUrl,
            ];
        }

        return [
            'success' => true,
            'code' => 200,
            'payload' => [
                'order' => [
                    'order_id' => (int) $header['order_id'],
                    'pay_ref_no' => $header['pay_ref_no'] ?? null,
                    'status_code' => $statusCode,
                    'expires_at' => $expiresAt,
                    'seconds_to_expiry' => $secondsToExpiry,
                    'final_price' => isset($header['final_price']) ? (float) $header['final_price'] : null,
                    'currency' => 'MYR',
                ],
                'latest_payment' => $paymentPayload,
                'retry' => [
                    'allowed' => $retryAllowed,
                    'cooldown_seconds' => $cooldownSeconds,
                    'retry_in_seconds' => $retryInSeconds,
                ],
                'ui_hint' => [
                    'action' => $action,
                    'message' => $uiMessage,
                ],
            ],
        ];
    }

    /**
     * Send e-receipt email for an order.
     * 
     * Called automatically after successful payment.
     * Generates PDF receipt and emails it to the user.
     * 
     * @param int $orderId
     * @return void
     */
    private function sendReceiptEmailForOrder(int $orderId): void
    {
        try {
            // Get order details (use admin method since this is a system call)
            $result = $this->orderServices->getOrderDetailForAdmin($orderId);

            if ($result === null) {
                error_log("sendReceiptEmailForOrder: Order $orderId not found");
                return;
            }

            $order = $result['order'] ?? [];
            $items = $result['items'] ?? [];
            $address = $result['address'] ?? [];
            $payment = $result['payment'] ?? null;

            // Get user ID from order
            $userId = (int) ($order['UserID'] ?? $order['user_id'] ?? 0);
            if ($userId <= 0) {
                error_log("sendReceiptEmailForOrder: No user ID for order $orderId");
                return;
            }

            // Get user email
            $userService = new UserService();
            $userResult = $userService->getUserById($userId);

            if (!($userResult['success'] ?? false) || empty($userResult['data']['Email'])) {
                error_log("sendReceiptEmailForOrder: User email not found for user $userId");
                return;
            }

            $userData = $userResult['data'];
            $userEmail = $userData['Email'];
            $username = $userData['Username'] ?? $userData['FirstName'] ?? 'Customer';
            $payRefNo = $order['PayRefNo'] ?? $order['pay_ref_no'] ?? 'Order';

            // Generate PDF
            $pdfService = new PDFServices();
            $pdfContent = $pdfService->generateReceiptAsString($order, $items, $address, $payment);
            $pdfFilename = $pdfService->getReceiptFilename($order);

            // Send email
            $mailerService = new MailerService();
            $emailResult = $mailerService->sendReceiptEmail(
                $userEmail,
                $username,
                $payRefNo,
                $pdfContent,
                $pdfFilename
            );

            if ($emailResult['success'] ?? false) {
                error_log("sendReceiptEmailForOrder: Receipt sent to $userEmail for order $orderId");
            } else {
                error_log("sendReceiptEmailForOrder: Failed to send email - " . ($emailResult['message'] ?? 'unknown error'));
            }
        } catch (\Exception $e) {
            error_log("sendReceiptEmailForOrder error: " . $e->getMessage());
        }
    }

    /**
     * Expire (invalidate) a Stripe Checkout Session so the customer can no longer complete payment.
     *
     * Notes:
     * - Stripe only allows expiring sessions that are still OPEN.
     * - This does NOT refund anything (it only prevents a not-yet-paid session from being paid).
     *
     * @param string $sessionId Stripe Checkout Session ID (cs_...)
     * @return array{success:bool,message:string,payload?:array}
     */
    public function expireStripeCheckoutSession(string $sessionId): array
    {
        $sessionId = trim($sessionId);
        if ($sessionId === '') {
            return [
                'success' => false,
                'message' => 'session_id is required.',
            ];
        }

        try {
            // Some stripe-php versions expose expire() as an instance method,
            // so we retrieve the session first to avoid static-call warnings.
            $session = Session::retrieve($sessionId);
            $expired = $session->expire();

            return [
                'success' => true,
                'message' => 'Checkout session expired on Stripe.',
                'payload' => [
                    'session_id' => $sessionId,
                    'status' => $expired->status ?? null,
                ],
            ];
        } catch (\Exception $e) {
            error_log('PaymentServices::expireStripeCheckoutSession error: ' . $e->getMessage());
            return [
                'success' => false,
                'message' => 'Failed to expire Stripe checkout session.',
                'payload' => [
                    'session_id' => $sessionId,
                ],
            ];
        }
    }

    /**
     * Expire the latest PENDING Stripe Checkout attempt for an order.
     *
     * Call this when a user cancels an order on YOUR system and you want to prevent
     * the still-open Stripe Checkout tab from completing payment.
     *
     * @param int $orderId
     * @return array{success:bool,message:string,payload?:array}
     */
    public function expireLatestPendingCheckoutForOrder(int $orderId): array
    {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'message' => 'order_id is required.',
            ];
        }

        $latest = $this->paymentDAO->getLatestPaymentForOrder($orderId);
        if (!$latest) {
            return [
                'success' => true,
                'message' => 'No payment attempt found for this order.',
                'payload' => [
                    'order_id' => $orderId,
                    'expired_any' => false,
                ],
            ];
        }

        $status = strtoupper((string) ($latest['Status'] ?? ''));
        $sessionId = (string) ($latest['GatewayPaymentID'] ?? '');

        if ($status !== 'PENDING' || $sessionId === '') {
            return [
                'success' => true,
                'message' => 'No PENDING checkout session to expire for this order.',
                'payload' => [
                    'order_id' => $orderId,
                    'expired_any' => false,
                    'latest_payment' => [
                        'payment_id' => (int) ($latest['PaymentID'] ?? 0),
                        'status' => $latest['Status'] ?? null,
                        'gateway_payment_id' => $latest['GatewayPaymentID'] ?? null,
                    ],
                ],
            ];
        }

        // 1) Expire on Stripe
        $expireResult = $this->expireStripeCheckoutSession($sessionId);

        // 2) Mark our payment row as FAILED (best-effort; won't downgrade SUCCEEDED)
        $failPayload = [
            'source' => 'system_cancel',
            'stripe' => $expireResult['payload'] ?? null,
        ];
        $markFailed = $this->markPaymentFailedFromWebhook($sessionId, $failPayload);

        return [
            'success' => true,
            'message' => 'Latest pending checkout attempt processed.',
            'payload' => [
                'order_id' => $orderId,
                'expired_any' => ($expireResult['success'] ?? false),
                'stripe' => $expireResult,
                'payment' => $markFailed,
            ],
        ];
    }

    /**
     * Expire ALL PENDING Stripe Checkout attempts for an order.
     *
     * Useful if you want to guarantee that no open Stripe sessions remain for a cancelled order.
     *
     * @param int $orderId
     * @return array{success:bool,message:string,payload?:array}
     */
    public function expireAllPendingCheckoutsForOrder(int $orderId): array
    {
        if ($orderId <= 0) {
            return [
                'success' => false,
                'message' => 'order_id is required.',
            ];
        }

        if (!method_exists($this->paymentDAO, 'findAllPendingByOrderId')) {
            return [
                'success' => false,
                'message' => 'Payment DAO missing findAllPendingByOrderId().',
            ];
        }

        $pendingRows = $this->paymentDAO->findAllPendingByOrderId($orderId);
        if (empty($pendingRows)) {
            return [
                'success' => true,
                'message' => 'No pending checkout sessions to expire for this order.',
                'payload' => [
                    'order_id' => $orderId,
                    'expired_count' => 0,
                ],
            ];
        }

        $results = [];
        $expiredCount = 0;

        foreach ($pendingRows as $row) {
            $sessionId = (string) ($row['GatewayPaymentID'] ?? '');
            if ($sessionId === '') {
                continue;
            }

            $expireResult = $this->expireStripeCheckoutSession($sessionId);
            $failPayload = [
                'source' => 'system_cancel_all',
                'stripe' => $expireResult['payload'] ?? null,
            ];
            $markFailed = $this->markPaymentFailedFromWebhook($sessionId, $failPayload);

            if ($expireResult['success'] ?? false) {
                $expiredCount++;
            }

            $results[] = [
                'payment_id' => (int) ($row['PaymentID'] ?? 0),
                'gateway_payment_id' => $row['GatewayPaymentID'] ?? null,
                'expire' => $expireResult,
                'mark_failed' => $markFailed,
            ];
        }

        return [
            'success' => true,
            'message' => 'Processed pending checkout sessions for order.',
            'payload' => [
                'order_id' => $orderId,
                'expired_count' => $expiredCount,
                'attempts' => $results,
            ],
        ];
    }
}