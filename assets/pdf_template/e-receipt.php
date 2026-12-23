<?php
/**
 * E-Receipt PDF Template
 * 
 * This file is included by PDFServices::generateReceipt()
 * 
 * Available variables:
 * - $order (array): Order details
 * - $items (array): Order items
 * - $address (array): Delivery address
 * - $payment (array|null): Payment info
 */

// Helper function for escaping
if (!function_exists('e')) {
    function e(?string $text): string
    {
        return htmlspecialchars($text ?? '', ENT_QUOTES, 'UTF-8');
    }
}

// Extract order info
$payRefNo = e($order['PayRefNo'] ?? $order['pay_ref_no'] ?? 'N/A');
$orderDateRaw = $order['OrderDate'] ?? $order['order_date'] ?? 'now';
$orderDate = date('F j, Y', strtotime($orderDateRaw));
$statusLabel = e($order['StatusLabel'] ?? $order['status_label'] ?? 'Unknown');

// Address
$fullName = e($address['FullName'] ?? $address['recipient_name'] ?? '');
$phone = e($address['PhoneNo'] ?? $address['phone'] ?? '');
$addr1 = $address['address1'] ?? $address['Address1'] ?? '';
$addr2 = $address['address2'] ?? $address['Address2'] ?? '';
$postcode = $address['postcode'] ?? $address['Postcode'] ?? '';
$state = $address['state'] ?? $address['State'] ?? '';
$country = $address['country'] ?? $address['Country'] ?? 'Malaysia';
$addressLine = e(implode(', ', array_filter([$addr1, $addr2, trim("$postcode $state"), $country])));

// Totals
$beforePrice = (float) ($order['BeforePrice'] ?? $order['before_price'] ?? 0);
$discountAmount = (float) ($order['DiscountAmount'] ?? $order['discount_amount'] ?? 0);
$deliveryCharge = (float) ($order['DeliveryCharge'] ?? $order['delivery_charge'] ?? 0);
$finalPrice = (float) ($order['FinalPrice'] ?? $order['final_price'] ?? 0);
$promoCode = e($order['PromoCodeValue'] ?? $order['promo_code'] ?? '');

// Payment
$paymentMethod = e($payment['Method'] ?? $payment['card_brand'] ?? 'N/A');
$cardLast4 = e($payment['CardLast4'] ?? $payment['card_last4'] ?? '');
$paidAtRaw = $payment['PaidAt'] ?? $payment['paid_at'] ?? null;
$paidAt = $paidAtRaw ? date('F j, Y g:i A', strtotime($paidAtRaw)) : 'N/A';
?>
<!DOCTYPE html>
<html>

<head>
    <meta charset="UTF-8">
    <style>
        body {
            font-family: "Helvetica Neue", Arial, sans-serif;
            color: #111;
            line-height: 1.5;
            font-size: 13px;
        }

        .header {
            text-align: center;
            padding: 30px 0;
            border-bottom: 2px solid #000;
            margin-bottom: 30px;
        }

        .logo {
            font-size: 36px;
            font-weight: 900;
            letter-spacing: -1px;
            margin-bottom: 5px;
        }

        .receipt-title {
            font-size: 14px;
            color: #757575;
            text-transform: uppercase;
            letter-spacing: 2px;
        }

        .info-block {
            margin-bottom: 20px;
        }

        .info-label {
            font-size: 11px;
            color: #757575;
            text-transform: uppercase;
            letter-spacing: 1px;
            margin-bottom: 4px;
        }

        .info-value {
            font-size: 14px;
            font-weight: 600;
        }

        table {
            width: 100%;
            border-collapse: collapse;
        }

        th {
            background: #f5f5f5;
            padding: 12px;
            text-align: left;
            font-size: 12px;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .summary-table {
            width: 280px;
            margin-left: auto;
            margin-top: 20px;
        }

        .summary-table td {
            padding: 8px 0;
        }

        .total-row {
            border-top: 2px solid #000;
            font-size: 18px;
            font-weight: 700;
        }

        .footer {
            text-align: center;
            margin-top: 40px;
            padding-top: 20px;
            border-top: 1px solid #e5e5e5;
            color: #757575;
            font-size: 12px;
        }

        .status-badge {
            display: inline-block;
            padding: 4px 12px;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            background: #e8f5e9;
            color: #2e7d32;
        }
    </style>
</head>

<body>
    <!-- Header -->
    <div class="header">
        <div class="logo">AXIS</div>
        <div class="receipt-title">E-Receipt</div>
    </div>

    <!-- Order Info & Address -->
    <table style="margin-bottom: 30px;">
        <tr>
            <td style="width: 50%; vertical-align: top;">
                <div class="info-block">
                    <div class="info-label">Order Number</div>
                    <div class="info-value"><?= $payRefNo ?></div>
                </div>
                <div class="info-block">
                    <div class="info-label">Order Date</div>
                    <div class="info-value"><?= $orderDate ?></div>
                </div>
                <div class="info-block">
                    <div class="info-label">Status</div>
                    <div><span class="status-badge"><?= $statusLabel ?></span></div>
                </div>
            </td>
            <td style="width: 50%; vertical-align: top;">
                <div class="info-block">
                    <div class="info-label">Delivery Address</div>
                    <div class="info-value"><?= $fullName ?></div>
                    <div style="font-size: 13px; color: #333;"><?= $phone ?></div>
                    <div style="font-size: 13px; color: #333;"><?= $addressLine ?></div>
                </div>
            </td>
        </tr>
    </table>

    <!-- Order Items -->
    <table>
        <thead>
            <tr>
                <th style="text-align: left;">Product</th>
                <th style="text-align: center;">Qty</th>
                <th style="text-align: right;">Unit Price</th>
                <th style="text-align: right;">Total</th>
            </tr>
        </thead>
        <tbody>
            <?php foreach ($items as $item):
                $productName = e($item['ProductName'] ?? $item['product_name'] ?? 'Product');
                $variantName = e($item['VariantName'] ?? $item['variant_name'] ?? '');
                $qty = (int) ($item['Quantity'] ?? $item['quantity'] ?? 1);
                $unitPrice = (float) ($item['UnitPrice'] ?? $item['unit_price'] ?? 0);
                $lineTotal = (float) ($item['LineTotal'] ?? $item['line_total'] ?? ($qty * $unitPrice));
                ?>
                <tr>
                    <td style="padding: 12px; border-bottom: 1px solid #eee;">
                        <?= $productName ?>
                        <?php if ($variantName): ?>
                            <br><span style="color: #757575; font-size: 12px;"><?= $variantName ?></span>
                        <?php endif; ?>
                    </td>
                    <td style="padding: 12px; text-align: center; border-bottom: 1px solid #eee;"><?= $qty ?></td>
                    <td style="padding: 12px; text-align: right; border-bottom: 1px solid #eee;">RM
                        <?= number_format($unitPrice, 2) ?></td>
                    <td style="padding: 12px; text-align: right; border-bottom: 1px solid #eee; font-weight: 600;">RM
                        <?= number_format($lineTotal, 2) ?></td>
                </tr>
            <?php endforeach; ?>
        </tbody>
    </table>

    <!-- Summary -->
    <table class="summary-table">
        <tr>
            <td style="color: #757575;">Subtotal</td>
            <td style="text-align: right;">RM <?= number_format($beforePrice, 2) ?></td>
        </tr>
        <?php if ($discountAmount > 0): ?>
            <tr>
                <td style="color: #00aa00;">Discount<?= $promoCode ? " ($promoCode)" : '' ?></td>
                <td style="text-align: right; color: #00aa00;">- RM <?= number_format($discountAmount, 2) ?></td>
            </tr>
        <?php endif; ?>
        <tr>
            <td style="color: #757575;">Delivery</td>
            <td style="text-align: right;">RM <?= number_format($deliveryCharge, 2) ?></td>
        </tr>
        <tr class="total-row">
            <td style="padding-top: 12px;">Total</td>
            <td style="text-align: right; padding-top: 12px;">RM <?= number_format($finalPrice, 2) ?></td>
        </tr>
    </table>

    <!-- Payment Info -->
    <div style="margin-top: 30px; padding: 20px; background: #f9f9f9;">
        <div class="info-label">Payment Information</div>
        <div style="margin-top: 8px;">
            <strong>Method:</strong> <?= $paymentMethod ?><?= $cardLast4 ? " •••• $cardLast4" : '' ?><br>
            <strong>Paid:</strong> <?= $paidAt ?>
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        <p>Thank you for shopping with AXIS!</p>
        <p>For questions, contact support@axis.com</p>
        <p style="margin-top: 15px; font-size: 10px; color: #999;">Generated on <?= date('F j, Y g:i A') ?></p>
    </div>
</body>

</html>