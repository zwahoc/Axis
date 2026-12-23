<!-- View Order Modal -->
<div id="viewOrderModal"
    style="display: none; position: fixed; inset: 0; background: rgba(0,0,0,0.75); z-index: 99999; overflow-y: auto;">
    <div style="min-height: 100%; display: flex; align-items: flex-start; justify-content: center; padding: 40px 20px;">
        <div
            style="background: #ffffff; width: 100%; max-width: 640px; position: relative; box-shadow: 0 20px 60px rgba(0,0,0,0.3);">

            <!-- Modal Header -->
            <div
                style="background: #000000; color: #ffffff; padding: 20px 24px; display: flex; justify-content: space-between; align-items: center;">
                <h2
                    style="margin: 0; font-size: 18px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px;">
                    Order Details</h2>
                <button type="button" class="js-close-order-modal"
                    style="background: transparent; border: none; color: #ffffff; font-size: 24px; cursor: pointer; padding: 0; line-height: 1;">
                    <i class="fas fa-times"></i>
                </button>
            </div>

            <!-- Modal Body -->
            <div style="padding: 24px; max-height: 70vh; overflow-y: auto;">

                <!-- Loading State -->
                <div id="orderDetailLoading" style="text-align: center; padding: 60px 20px;">
                    <i class="fas fa-spinner fa-spin" style="font-size: 40px; color: #000000; margin-bottom: 16px;"></i>
                    <div style="font-size: 14px; color: #757575;">Loading order details...</div>
                </div>

                <!-- Error State -->
                <div id="orderDetailError" style="display: none; text-align: center; padding: 60px 20px;">
                    <i class="fas fa-exclamation-circle"
                        style="font-size: 40px; color: #f44336; margin-bottom: 16px;"></i>
                    <div class="error-message" style="font-size: 14px; color: #f44336; margin-bottom: 20px;">Failed to
                        load order details.</div>
                    <button type="button" class="js-close-order-modal"
                        style="background: #000000; color: #ffffff; border: none; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer;">
                        Close
                    </button>
                </div>

                <!-- Content (populated by JS) -->
                <div id="orderDetailContent" style="display: none;">
                    <!-- Order header, items, summary, address, payment will be rendered here -->
                </div>

            </div>

            <!-- Modal Footer -->
            <div
                style="background: #f5f5f5; padding: 16px 24px; border-top: 1px solid #e5e5e5; display: flex; justify-content: space-between; align-items: center;">
                <button type="button" id="generateReceiptBtn"
                    style="background: transparent; color: #000000; border: 2px solid #000000; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; display: none;"
                    onmouseover="this.style.background='#000000'; this.style.color='#ffffff'"
                    onmouseout="this.style.background='transparent'; this.style.color='#000000'">
                    <i class="fas fa-file-pdf" style="margin-right: 8px;"></i>E-Receipt
                </button>
                <button type="button" id="emailReceiptBtn"
                    style="background: transparent; color: #000000; border: 2px solid #000000; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; display: none; margin-left: 10px;"
                    onmouseover="this.style.background='#000000'; this.style.color='#ffffff'"
                    onmouseout="this.style.background='transparent'; this.style.color='#000000'">
                    <i class="fas fa-envelope" style="margin-right: 8px;"></i>Email Receipt
                </button>
                <button type="button" class="js-close-order-modal"
                    style="background: #000000; color: #ffffff; border: none; padding: 12px 24px; font-size: 12px; font-weight: 700; text-transform: uppercase; letter-spacing: 1px; cursor: pointer; margin-left: auto;">
                    Close
                </button>
            </div>

        </div>
    </div>
</div>

<style>
    body.modal-open {
        overflow: hidden;
    }
</style>