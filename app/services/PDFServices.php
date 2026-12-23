<?php

namespace App\Services;

use Mpdf\Mpdf;
use Mpdf\Output\Destination;

/**
 * PDFServices - Handles PDF generation using mPDF
 */
class PDFServices
{
    /**
     * Path to PDF templates directory
     */
    private string $templateDir;

    public function __construct()
    {
        $this->templateDir = dirname(__DIR__, 2) . '/assets/pdf_template';
    }

    /**
     * Generate e-receipt PDF for an order and output to browser
     */
    public function generateReceipt(array $order, array $items, array $address, ?array $payment): void
    {
        $html = $this->renderTemplate('e-receipt.php', compact('order', 'items', 'address', 'payment'));
        $mpdf = $this->createMpdf($order);
        $mpdf->WriteHTML($html);
        $mpdf->Output($this->getReceiptFilename($order), Destination::INLINE);
    }

    /**
     * Generate e-receipt PDF as binary string (for email attachment)
     * 
     * @return string PDF binary content
     */
    public function generateReceiptAsString(array $order, array $items, array $address, ?array $payment): string
    {
        $html = $this->renderTemplate('e-receipt.php', compact('order', 'items', 'address', 'payment'));
        $mpdf = $this->createMpdf($order);
        $mpdf->WriteHTML($html);
        return $mpdf->Output('', Destination::STRING_RETURN);
    }

    /**
     * Get the filename for a receipt PDF
     */
    public function getReceiptFilename(array $order): string
    {
        $payRefNo = $order['PayRefNo'] ?? $order['pay_ref_no'] ?? 'Order';
        $orderId = $order['OrderID'] ?? $order['order_id'] ?? 0;
        return 'AXIS_Receipt_' . ($payRefNo ?: $orderId) . '.pdf';
    }

    /**
     * Render a PHP template file to HTML string
     */
    private function renderTemplate(string $templateFile, array $data): string
    {
        $templatePath = $this->templateDir . '/' . $templateFile;

        if (!file_exists($templatePath)) {
            throw new \RuntimeException("Template not found: $templateFile");
        }

        extract($data);
        ob_start();
        include $templatePath;
        return ob_get_clean();
    }

    /**
     * Create and configure mPDF instance
     */
    private function createMpdf(array $order): Mpdf
    {
        try {
            $mpdf = new Mpdf([
                'mode' => 'utf-8',
                'format' => 'A4',
                'margin_left' => 15,
                'margin_right' => 15,
                'margin_top' => 15,
                'margin_bottom' => 15,
                'tempDir' => sys_get_temp_dir() . '/mpdf'
            ]);

            $payRefNo = $order['PayRefNo'] ?? $order['pay_ref_no'] ?? 'Order';
            $mpdf->SetTitle('AXIS Receipt - ' . $payRefNo);
            $mpdf->SetAuthor('AXIS');

            return $mpdf;
        } catch (\Exception $e) {
            error_log('mPDF error: ' . $e->getMessage());
            throw new \RuntimeException('Failed to create PDF: ' . $e->getMessage());
        }
    }
}
