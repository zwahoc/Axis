<!-- Create Promo Modal -->
<div id="createPromoModal" style="display: none;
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
                max-width: 500px;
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
                Create Promo
            </h3>
            <button onclick="closeCreateModal()" style="background: none;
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
            <!-- Error Message -->
            <div id="createModalError" style="display: none;
                                        background: #ffebee;
                                        color: #c62828;
                                        padding: 10px 12px;
                                        border-radius: 6px;
                                        font-size: 13px;
                                        margin-bottom: 16px;">
            </div>

            <!-- Code -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Code <span style="color: #c62828;">*</span>
                </label>
                <input type="text" id="createCode" maxlength="10" placeholder="e.g., SAVE10"
                    style="width: 100%;
                              padding: 10px 12px;
                              border: 2px solid #e5e5e5;
                              border-radius: 6px;
                              font-size: 14px;
                              box-sizing: border-box;
                              transition: border-color 0.2s ease;"
                    onfocus="this.style.borderColor='#ff6b00'"
                    onblur="this.style.borderColor='#e5e5e5'"
                    oninput="this.value = this.value.toUpperCase().replace(/[^A-Z0-9]/g, '');">
                <p style="margin: 6px 0 0 0; font-size: 12px; color: #757575;">Maximum 10 characters, letters and numbers only</p>
            </div>

            <!-- Promo Name -->
            <div style="margin-bottom: 16px;">
                <label style="display: block; font-size: 13px; font-weight: 600; color: #000000; margin-bottom: 6px;">
                    Promo Name <span style="color: #c62828;">*</span>
                </label>
                <input type="text" id="createPromoName" placeholder="e.g., 10% Off Summer Sale"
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
                <textarea id="createPromoDesc" rows="3" placeholder="Describe when and how to use this promo..."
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
                    <input type="number" id="createDiscountRate" step="0.01" min="0" max="100" placeholder="10"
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
                    <input type="number" id="createMinOrderAmount" step="0.01" min="0" placeholder="50.00"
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
                <select id="createAvailability"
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
        </div>

        <!-- Modal Footer -->
        <div style="padding: 16px 24px;
                    border-top: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: flex-end;
                    gap: 12px;">
            <button onclick="closeCreateModal()" style="background: #ffffff;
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
            <button id="createPromoBtn" onclick="createPromo()" style="background: #ff6b00;
                           color: #ffffff;
                           border: none;
                           padding: 10px 20px;
                           font-size: 14px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;" onmouseover="this.style.background='#e55a00'"
                onmouseout="this.style.background='#ff6b00'">
                Create Promo
            </button>
        </div>
    </div>
</div>
