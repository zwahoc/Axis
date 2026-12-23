<!-- Edit Promo Modal -->
<div id="editPromoModal" style="display: none;
                           position: fixed;
                           top: 0;
                           left: 0;
                           width: 100%;
                           height: 100%;
                           background: rgba(0, 0, 0, 0.5);
                           z-index: 1000;
                           justify-content: center;
                           align-items: center;">
    <div style="background: #ffffff;
                width: 100%;
                max-width: 550px;
                border-radius: 8px;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);
                max-height: 90vh;
                overflow-y: auto;">

        <!-- Modal Header -->
        <div style="padding: 20px 24px;
                    border-bottom: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;">
            <h3 style="margin: 0; font-size: 18px; font-weight: 700; color: #000000;">
                Edit Promo
            </h3>
            <button onclick="closeEditModal()" style="background: none;
                           border: none;
                           font-size: 20px;
                           cursor: pointer;
                           color: #757575;
                           padding: 4px 8px;" onmouseover="this.style.color='#000000'"
                onmouseout="this.style.color='#757575'">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <!-- Modal Body -->
        <div style="padding: 24px;">
            <input type="hidden" id="editPromoCode">

            <!-- Error Message -->
            <div id="editModalError" style="display: none;
                                        background: #ffebee;
                                        color: #c62828;
                                        padding: 10px 12px;
                                        border-radius: 6px;
                                        font-size: 13px;
                                        margin-bottom: 16px;">
            </div>

            <!-- Code (Disabled) -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Code
                </label>
                <input type="text" id="editCodeDisplay" disabled
                    style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              background: #f5f5f5;
                              color: #757575;
                              cursor: not-allowed;">
                <p style="margin: 6px 0 0 0; font-size: 12px; color: #757575;">Code cannot be changed after creation</p>
            </div>

            <!-- Promo Name -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Promo Name <span style="color: #c62828;">*</span>
                </label>
                <input type="text" id="editPromoName" placeholder="e.g., 10% Off Summer Sale"
                    style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              transition: border-color 0.2s ease;"
                    onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'">
            </div>

            <!-- Description -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Description <span style="color: #c62828;">*</span>
                </label>
                <textarea id="editPromoDesc" rows="3" placeholder="Describe when and how to use this promo..."
                    style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              resize: vertical;
                              font-family: inherit;
                              transition: border-color 0.2s ease;"
                    onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'"></textarea>
            </div>

            <!-- Discount and Min Order Row -->
            <div style="display: flex; gap: 16px; margin-bottom: 16px;">
                <!-- Discount Rate -->
                <div style="flex: 1;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                        Discount (%) <span style="color: #c62828;">*</span>
                    </label>
                    <input type="number" id="editDiscountRate" step="0.01" min="0" max="100" placeholder="10"
                        style="width: 100%;
                                   padding: 10px 12px;
                                   border: 2px solid #e5e5e5;
                                   border-radius: 6px;
                                   font-size: 14px;
                                   box-sizing: border-box;
                                   transition: border-color 0.2s ease;"
                        onfocus="this.style.borderColor='#ff6b00'"
                        onblur="this.style.borderColor='#e5e5e5'">
                </div>

                <!-- Min Order Amount -->
                <div style="flex: 1;">
                    <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                        Min Order (RM) <span style="color: #c62828;">*</span>
                    </label>
                    <input type="number" id="editMinOrderAmount" step="0.01" min="0" placeholder="50.00"
                        style="width: 100%;
                                   padding: 10px 12px;
                                   border: 2px solid #e5e5e5;
                                   border-radius: 6px;
                                   font-size: 14px;
                                   box-sizing: border-box;
                                   transition: border-color 0.2s ease;"
                        onfocus="this.style.borderColor='#ff6b00'"
                        onblur="this.style.borderColor='#e5e5e5'">
                </div>
            </div>

            <!-- Availability -->
            <div style="margin-bottom: 20px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Availability
                </label>
                <select id="editAvailability"
                    style="width: 100%;
                                   padding: 10px 12px;
                                   border: 2px solid #e5e5e5;
                                   border-radius: 6px;
                                   font-size: 14px;
                                   box-sizing: border-box;
                                   cursor: pointer;
                                   background: #ffffff;"
                    onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'">
                    <option value="1">Available</option>
                    <option value="0">Unavailable</option>
                </select>
            </div>

            <!-- Usage History Section -->
            <div class="usage-history-section">
                <div class="usage-history-header">
                    <h3 class="usage-history-title"><i class="fas fa-history" style="margin-right: 8px; color: #ff6b00;"></i>Usage History</h3>
                    <span id="usageCountBadge" class="usage-count-badge">0 uses</span>
                </div>
                <div id="usageHistoryList" class="usage-list">
                    <div class="usage-loading">
                        <i class="fas fa-spinner fa-spin"></i> Loading usage history...
                    </div>
                </div>
            </div>
        </div>

        <!-- Modal Footer -->
        <div style="padding: 16px 24px;
                    border-top: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: flex-end;
                    gap: 12px;">
            <button onclick="closeEditModal()" style="background: #ffffff;
                           color: #757575;
                           border: 2px solid #e5e5e5;
                           padding: 10px 20px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;" onmouseover="this.style.borderColor='#757575'"
                onmouseout="this.style.borderColor='#e5e5e5'">
                Cancel
            </button>
            <button id="updatePromoBtn" onclick="updatePromo()" style="background: #ff6b00;
                           color: #ffffff;
                           border: none;
                           padding: 10px 20px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;" onmouseover="this.style.background='#e55a00'"
                onmouseout="this.style.background='#ff6b00'">
                Update Promo
            </button>
        </div>
    </div>
</div>
