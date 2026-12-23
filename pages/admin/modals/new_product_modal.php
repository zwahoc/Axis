<!-- New Product Modal -->
<div id="newProductModal" style="display: none;
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            bottom: 0;
            background: rgba(0, 0, 0, 0.5);
            z-index: 2000;
            justify-content: center;
            align-items: center;">
    <div style="background: #ffffff;
                width: 95%;
                max-width: 800px;
                max-height: 90vh;
                border-radius: 12px;
                overflow: hidden;
                display: flex;
                flex-direction: column;
                box-shadow: 0 20px 60px rgba(0, 0, 0, 0.3);">

        <!-- Modal Header -->
        <div style="padding: 20px 25px;
                    background: #fafafa;
                    border-bottom: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-shrink: 0;">
            <div>
                <h3 style="margin: 0;
                           font-size: 18px;
                           font-weight: 800;
                           color: #000000;">
                    Create New Product
                </h3>
                <p id="newProductStepIndicator" style="margin: 4px 0 0 0;
                              font-size: 12px;
                              color: #757575;">
                    Step 1 of 3: Product Information
                </p>
            </div>
            <button onclick="closeNewProductModal()" style="background: none;
                           border: none;
                           font-size: 28px;
                           color: #757575;
                           cursor: pointer;
                           line-height: 1;
                           padding: 0 5px;" onmouseover="this.style.color='#ff6b00'"
                onmouseout="this.style.color='#757575'">
                &times;
            </button>
        </div>

        <!-- Progress Bar -->
        <div style="background: #e5e5e5; height: 4px;">
            <div id="newProductProgressBar"
                style="background: #ff6b00; height: 100%; width: 33%; transition: width 0.3s ease;"></div>
        </div>

        <!-- Modal Body -->
        <div style="padding: 25px;
                    overflow-y: auto;
                    flex: 1;">

            <!-- Error Message -->
            <div id="newProductError" style="display: none;
                        background: #ffebee;
                        border: 2px solid #ffcdd2;
                        padding: 15px;
                        margin-bottom: 20px;
                        color: #c62828;
                        font-size: 14px;
                        border-radius: 6px;">
            </div>

            <!-- Step 1: Product Information -->
            <div id="newProductStep1" class="new-product-step">
                <h4 style="margin: 0 0 20px 0;
                           font-size: 14px;
                           font-weight: 700;
                           color: #ff6b00;">
                    <i class="fas fa-info-circle" style="margin-right: 8px;"></i>
                    Basic Product Information
                </h4>

                <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 15px;">
                    <!-- Name -->
                    <div style="grid-column: 1 / -1;">
                        <label style="display: block;
                                      font-size: 11px;
                                      font-weight: 700;
                                      text-transform: uppercase;
                                      letter-spacing: 0.5px;
                                      color: #757575;
                                      margin-bottom: 6px;">
                            Product Name <span style="color: #c62828;">*</span>
                        </label>
                        <input type="text" id="newProductName" required style="width: 100%;
                                      padding: 12px 14px;
                                      border: 2px solid #e5e5e5;
                                      font-size: 14px;
                                      border-radius: 6px;
                                      box-sizing: border-box;
                                      transition: border-color 0.2s ease;" placeholder="e.g. Dumbbell"
                            onfocus="this.style.borderColor='#ff6b00'" onblur="this.style.borderColor='#e5e5e5'">
                    </div>

                    <!-- Brand -->
                    <div>
                        <label style="display: block;
                                      font-size: 11px;
                                      font-weight: 700;
                                      text-transform: uppercase;
                                      letter-spacing: 0.5px;
                                      color: #757575;
                                      margin-bottom: 6px;">
                            Brand <span style="color: #c62828;">*</span>
                        </label>
                        <div style="display: flex; gap: 8px; align-items: stretch;">
                            <select id="newProductBrandSelect" style="flex: 1;
                                          padding: 12px 14px;
                                          border: 2px solid #e5e5e5;
                                          font-size: 14px;
                                          border-radius: 6px;
                                          box-sizing: border-box;
                                          cursor: pointer;">
                                <option value="">Select Brand</option>
                            </select>
                            <input type="text" id="newProductBrandInput" placeholder="Enter new brand name" style="display: none;
                                       flex: 1;
                                       padding: 12px 14px;
                                       border: 2px solid #ff6b00;
                                       font-size: 14px;
                                       border-radius: 6px;
                                       box-sizing: border-box;">
                            <button type="button" id="newBrandToggle" onclick="toggleNewBrandInput()"
                                title="Add new brand" style="width: 44px;
                                       background: #fff;
                                       border: 2px solid #e5e5e5;
                                       border-radius: 6px;
                                       cursor: pointer;
                                       color: #ff6b00;
                                       font-size: 16px;
                                       display: flex;
                                       align-items: center;
                                       justify-content: center;
                                       transition: all 0.2s ease;"
                                onmouseover="this.style.borderColor='#ff6b00'; this.style.background='#fff5f0'"
                                onmouseout="this.style.borderColor='#e5e5e5'; this.style.background='#fff'">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Category -->
                    <div>
                        <label style="display: block;
                                      font-size: 11px;
                                      font-weight: 700;
                                      text-transform: uppercase;
                                      letter-spacing: 0.5px;
                                      color: #757575;
                                      margin-bottom: 6px;">
                            Category <span style="color: #c62828;">*</span>
                        </label>
                        <div style="display: flex; gap: 8px; align-items: stretch;">
                            <select id="newProductCategorySelect" style="flex: 1;
                                          padding: 12px 14px;
                                          border: 2px solid #e5e5e5;
                                          font-size: 14px;
                                          border-radius: 6px;
                                          box-sizing: border-box;
                                          cursor: pointer;">
                                <option value="">Select Category</option>
                            </select>
                            <input type="text" id="newProductCategoryInput" placeholder="Enter new category name" style="display: none;
                                       flex: 1;
                                       padding: 12px 14px;
                                       border: 2px solid #ff6b00;
                                       font-size: 14px;
                                       border-radius: 6px;
                                       box-sizing: border-box;">
                            <button type="button" id="newCategoryToggle" onclick="toggleNewCategoryInput()"
                                title="Add new category" style="width: 44px;
                                       background: #fff;
                                       border: 2px solid #e5e5e5;
                                       border-radius: 6px;
                                       cursor: pointer;
                                       color: #ff6b00;
                                       font-size: 16px;
                                       display: flex;
                                       align-items: center;
                                       justify-content: center;
                                       transition: all 0.2s ease;"
                                onmouseover="this.style.borderColor='#ff6b00'; this.style.background='#fff5f0'"
                                onmouseout="this.style.borderColor='#e5e5e5'; this.style.background='#fff'">
                                <i class="fas fa-plus"></i>
                            </button>
                        </div>
                    </div>

                    <!-- Description -->
                    <div style="grid-column: 1 / -1;">
                        <label style="display: block;
                                      font-size: 11px;
                                      font-weight: 700;
                                      text-transform: uppercase;
                                      letter-spacing: 0.5px;
                                      color: #757575;
                                      margin-bottom: 6px;">
                            Description
                        </label>
                        <textarea id="newProductDesc" rows="3" style="width: 100%;
                                      padding: 12px 14px;
                                      border: 2px solid #e5e5e5;
                                      font-size: 14px;
                                      border-radius: 6px;
                                      box-sizing: border-box;
                                      resize: vertical;
                                      font-family: inherit;" placeholder="Enter product description..."
                            onfocus="this.style.borderColor='#ff6b00'"
                            onblur="this.style.borderColor='#e5e5e5'"></textarea>
                    </div>
                </div>
            </div>

            <!-- Step 2: Attribute Schema -->
            <div id="newProductStep2" class="new-product-step" style="display: none;">
                <h4 style="margin: 0 0 10px 0;
                           font-size: 14px;
                           font-weight: 700;
                           color: #ff6b00;">
                    <i class="fas fa-tags" style="margin-right: 8px;"></i>
                    Define Attribute Schema
                </h4>
                <p style="margin: 0 0 20px 0; font-size: 13px; color: #757575; line-height: 1.5;">
                    Define the attribute types for this product (e.g., Color, Size). These will apply to all variants
                    and <strong>cannot be changed</strong> after creation.
                </p>

                <div id="newProductSchemaList" style="margin-bottom: 15px;">
                    <!-- Schema attributes will be added here -->
                </div>

                <button type="button" onclick="addSchemaAttribute()" style="background: transparent;
                               color: #ff6b00;
                               border: 2px dashed #ff6b00;
                               padding: 10px 20px;
                               font-size: 13px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               width: 100%;
                               transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0'"
                    onmouseout="this.style.background='transparent'">
                    <i class="fas fa-plus" style="margin-right: 6px;"></i>
                    Add Attribute Type
                </button>

                <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 6px;">
                    <p style="margin: 0; font-size: 12px; color: #1565c0;">
                        <i class="fas fa-lightbulb" style="margin-right: 6px;"></i>
                        <strong>Tip:</strong> Common attributes include Color, Size, Material, Style, etc.
                    </p>
                </div>
            </div>

            <!-- Step 3: SKU Builder -->
            <div id="newProductStep3" class="new-product-step" style="display: none;">
                <h4 style="margin: 0 0 10px 0;
                           font-size: 14px;
                           font-weight: 700;
                           color: #ff6b00;">
                    <i class="fas fa-cubes" style="margin-right: 8px;"></i>
                    Add Product Variants (SKUs)
                </h4>
                <p style="margin: 0 0 20px 0; font-size: 13px; color: #757575; line-height: 1.5;">
                    Add at least one variant with pricing and stock information. Each variant must have values for all
                    attributes.
                </p>

                <div id="newProductSkuList" style="border: 2px solid #e5e5e5; margin-bottom: 15px;">
                    <!-- SKU rows will be added here -->
                </div>

                <button type="button" onclick="addSkuRow()" style="background: transparent;
                               color: #ff6b00;
                               border: 2px dashed #ff6b00;
                               padding: 10px 20px;
                               font-size: 13px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               width: 100%;
                               transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0'"
                    onmouseout="this.style.background='transparent'">
                    <i class="fas fa-plus" style="margin-right: 6px;"></i>
                    Add Another Variant
                </button>
            </div>

            <!-- Step 4: Upload Images -->
            <div id="newProductStep4" class="new-product-step" style="display: none;">
                <h4 style="margin: 0 0 10px 0;
                           font-size: 14px;
                           font-weight: 700;
                           color: #ff6b00;">
                    <i class="fas fa-images" style="margin-right: 8px;"></i>
                    Upload Product Images
                </h4>
                <p style="margin: 0 0 20px 0; font-size: 13px; color: #757575; line-height: 1.5;">
                    Add images for your product. JPEG format only. The first image will be set as the primary image.
                </p>

                <!-- Hidden file input -->
                <input type="file" id="newProductImageInput" accept=".jpg,.jpeg,image/jpeg" multiple
                    style="display: none;" onchange="previewNewProductImages(this.files)">

                <!-- Drag & Drop Zone -->
                <div id="newProductDropZone" onclick="document.getElementById('newProductImageInput').click()" style="border: 2px dashed #e5e5e5;
                           border-radius: 8px;
                           padding: 40px;
                           text-align: center;
                           cursor: pointer;
                           transition: all 0.2s ease;
                           background: #fafafa;"
                    onmouseover="this.style.borderColor='#ff6b00'; this.style.background='#fff5f0';"
                    onmouseout="this.style.borderColor='#e5e5e5'; this.style.background='#fafafa';"
                    ondragover="event.preventDefault(); this.style.borderColor='#ff6b00'; this.style.background='#fff5f0';"
                    ondragleave="this.style.borderColor='#e5e5e5'; this.style.background='#fafafa';"
                    ondrop="event.preventDefault(); handleNewProductDrop(event);">
                    <i class="fas fa-cloud-upload-alt"
                        style="font-size: 48px; color: #ff6b00; margin-bottom: 15px;"></i>
                    <p style="margin: 0 0 5px 0; font-size: 14px; font-weight: 600; color: #333;">
                        Drop images here or click to browse
                    </p>
                    <p style="margin: 0; font-size: 12px; color: #757575;">
                        JPEG format only (max 5MB per file)
                    </p>
                </div>

                <!-- Image Preview Area -->
                <div id="newProductImagePreview" style="display: none; margin-top: 20px;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 10px;">
                        <h5
                            style="margin: 0; font-size: 12px; font-weight: 700; text-transform: uppercase; color: #757575;">
                            Selected Images
                        </h5>
                        <button type="button" onclick="clearNewProductImages()"
                            style="background: none; border: none; color: #c62828; cursor: pointer; font-size: 12px; font-weight: 600;">
                            <i class="fas fa-times" style="margin-right: 4px;"></i>
                            Clear All
                        </button>
                    </div>
                    <div id="newProductImageGrid"
                        style="display: grid; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px;">
                        <!-- Image thumbnails will be added here -->
                    </div>
                </div>

                <!-- Info Box -->
                <div style="margin-top: 20px; padding: 15px; background: #e3f2fd; border-radius: 6px;">
                    <p style="margin: 0; font-size: 12px; color: #1565c0;">
                        <i class="fas fa-info-circle" style="margin-right: 6px;"></i>
                        <strong>Note:</strong> You can skip this step and add images later from the Edit Product modal.
                    </p>
                </div>
            </div>

        </div>

        <!-- Modal Footer -->
        <div style="padding: 15px 25px;
                    background: #fafafa;
                    border-top: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: space-between;
                    align-items: center;
                    flex-shrink: 0;">

            <button id="newProductBackBtn" onclick="prevStep()" style="display: none;
                           background: #ffffff;
                           color: #757575;
                           border: 2px solid #e5e5e5;
                           padding: 10px 20px;
                           font-size: 13px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;"
                onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#757575'">
                <i class="fas fa-arrow-left" style="margin-right: 6px;"></i>
                Back
            </button>

            <div style="margin-left: auto; display: flex; gap: 10px;">
                <button onclick="closeNewProductModal()" style="background: #ffffff;
                               color: #757575;
                               border: 2px solid #e5e5e5;
                               padding: 10px 20px;
                               font-size: 13px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               transition: all 0.2s ease;"
                    onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                    onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#757575'">
                    Cancel
                </button>
                <button id="newProductNextBtn" onclick="nextStep()" style="background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
                               color: #ffffff;
                               border: none;
                               padding: 10px 24px;
                               font-size: 13px;
                               font-weight: 700;
                               cursor: pointer;
                               border-radius: 6px;
                               transition: all 0.2s ease;
                               box-shadow: 0 4px 12px rgba(255, 107, 0, 0.25);"
                    onmouseover="this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.transform='translateY(0)'">
                    Next
                    <i class="fas fa-arrow-right" style="margin-left: 6px;"></i>
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    var newProductStep = 1;
    var newProductSchema = [];
    var newProductSkus = [];
    var skuRowCounter = 0;
    var createdProductId = null;
    var newProductSelectedFiles = [];

    // Open New Product Modal
    function openNewProductModal() {
        newProductStep = 1;
        newProductSchema = [];
        newProductSkus = [];
        skuRowCounter = 0;

        // Populate dropdowns
        populateNewProductDropdowns();

        // Reset form
        $('#newProductName').val('');
        $('#newProductDesc').val('');
        $('#newProductBrandSelect').val('');
        $('#newProductCategorySelect').val('');
        $('#newProductBrandInput').val('').hide();
        $('#newProductCategoryInput').val('').hide();
        $('#newProductBrandSelect').show();
        $('#newProductCategorySelect').show();
        $('#newBrandToggle').html('<i class="fas fa-plus"></i>');
        $('#newCategoryToggle').html('<i class="fas fa-plus"></i>');

        // Reset schema
        $('#newProductSchemaList').empty();
        addSchemaAttribute(); // Add one default

        // Reset SKU list
        $('#newProductSkuList').empty();

        // Reset Step 4 image state
        createdProductId = null;
        newProductSelectedFiles = [];
        $('#newProductImagePreview').hide();
        $('#newProductImageGrid').empty();
        $('#newProductImageInput').val('');

        // Hide error
        $('#newProductError').hide();

        // Show step 1
        updateStepDisplay();

        // Show modal
        $('#newProductModal').css('display', 'flex');
    }

    // Populate dropdowns
    function populateNewProductDropdowns() {
        var $brandSelect = $('#newProductBrandSelect');
        $brandSelect.html('<option value="">Select Brand</option>');
        $.each(brandsData || [], function (i, b) {
            $brandSelect.append('<option value="' + b.BrandID + '">' + escapeHtml(b.Name) + '</option>');
        });

        var $categorySelect = $('#newProductCategorySelect');
        $categorySelect.html('<option value="">Select Category</option>');
        $.each(categoriesData || [], function (i, c) {
            $categorySelect.append('<option value="' + c.CategoryID + '">' + escapeHtml(c.Name) + '</option>');
        });
    }

    // Toggle new brand input (inline swap approach)
    function toggleNewBrandInput() {
        var $select = $('#newProductBrandSelect');
        var $input = $('#newProductBrandInput');
        var $toggle = $('#newBrandToggle');

        if ($input.css('display') === 'none') {
            $select.hide();
            $input.show().focus();
            $toggle.html('<i class="fas fa-times"></i>').attr('title', 'Cancel');
        } else {
            cancelNewBrand();
        }
    }

    // Cancel new brand
    function cancelNewBrand() {
        var $select = $('#newProductBrandSelect');
        var $input = $('#newProductBrandInput');
        var $toggle = $('#newBrandToggle');

        $input.hide().val('');
        $select.show();
        $toggle.html('<i class="fas fa-plus"></i>').attr('title', 'Add new brand');
    }

    // Toggle new category input (inline swap approach)
    function toggleNewCategoryInput() {
        var $select = $('#newProductCategorySelect');
        var $input = $('#newProductCategoryInput');
        var $toggle = $('#newCategoryToggle');

        if ($input.css('display') === 'none') {
            $select.hide();
            $input.show().focus();
            $toggle.html('<i class="fas fa-times"></i>').attr('title', 'Cancel');
        } else {
            cancelNewCategory();
        }
    }

    // Cancel new category
    function cancelNewCategory() {
        var $select = $('#newProductCategorySelect');
        var $input = $('#newProductCategoryInput');
        var $toggle = $('#newCategoryToggle');

        $input.hide().val('');
        $select.show();
        $toggle.html('<i class="fas fa-plus"></i>').attr('title', 'Add new category');
    }

    // Add schema attribute
    function addSchemaAttribute() {
        var $list = $('#newProductSchemaList');
        var index = $list.children().length;

        var $div = $('<div class="schema-attr-row"></div>').css({
            'display': 'flex',
            'gap': '10px',
            'align-items': 'center',
            'margin-bottom': '10px'
        });

        $div.html(
            '<input type="text" class="schema-attr-input" placeholder="Attribute name (e.g. Color)" style="flex: 1; padding: 10px 14px; border: 2px solid #e5e5e5; font-size: 14px; border-radius: 6px; box-sizing: border-box;">' +
            '<button type="button" onclick="removeSchemaAttribute(this)" style="background: none; border: none; color: #c62828; cursor: pointer; padding: 8px; font-size: 16px;">' +
            '<i class="fas fa-times"></i>' +
            '</button>'
        );
        $list.append($div);
    }

    // Remove schema attribute
    function removeSchemaAttribute(btn) {
        var $list = $('#newProductSchemaList');
        if ($list.children().length > 1) {
            $(btn).closest('.schema-attr-row').remove();
        } else {
            showNewProductError('At least one attribute is required.');
        }
    }

    // Add SKU row
    function addSkuRow() {
        var $list = $('#newProductSkuList');
        var rowId = ++skuRowCounter;

        // Build attribute inputs based on schema
        var attrInputs = '';
        $.each(newProductSchema, function (i, attr) {
            attrInputs += '<div style="min-width: 100px; flex: 1;">' +
                '<label style="display: block; font-size: 9px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 3px;">' + escapeHtml(attr) + '</label>' +
                '<input type="text" class="sku-attr-' + rowId + '" data-attr-name="' + escapeHtml(attr) + '" required style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
                '</div>';
        });

        var $row = $('<div class="sku-row" id="sku-row-' + rowId + '"></div>').css({
            'padding': '15px',
            'border-bottom': '1px solid #e5e5e5',
            'background': '#fff'
        });

        $row.html(
            '<div style="display: flex; align-items: flex-start; gap: 10px; flex-wrap: wrap;">' +
            '<div style="min-width: 120px; flex: 1;">' +
            '<label style="display: block; font-size: 9px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 3px;">Variant Name</label>' +
            '<input type="text" class="sku-variant-name-' + rowId + '" placeholder="e.g. Black / Size 42" style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
            '</div>' +
            attrInputs +
            '<div style="min-width: 90px;">' +
            '<label style="display: block; font-size: 9px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 3px;">Price (RM) *</label>' +
            '<input type="number" class="sku-price-' + rowId + '" step="0.01" min="0" required style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
            '</div>' +
            '<div style="min-width: 70px;">' +
            '<label style="display: block; font-size: 9px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 3px;">Qty *</label>' +
            '<input type="number" class="sku-qty-' + rowId + '" min="0" required style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
            '</div>' +
            '<div style="padding-top: 20px;">' +
            '<button type="button" onclick="removeSkuRow(' + rowId + ')" style="background: none; border: none; color: #c62828; cursor: pointer; padding: 8px; font-size: 14px;">' +
            '<i class="fas fa-trash"></i>' +
            '</button>' +
            '</div>' +
            '</div>'
        );
        $list.append($row);
    }

    // Remove SKU row
    function removeSkuRow(rowId) {
        var $list = $('#newProductSkuList');
        var $row = $('#sku-row-' + rowId);
        if ($list.children().length > 1) {
            $row.remove();
        } else {
            showNewProductError('At least one variant is required.');
        }
    }

    // Update step display
    function updateStepDisplay() {
        // Hide all steps
        $('.new-product-step').hide();

        // Show current step
        $('#newProductStep' + newProductStep).show();

        // Update indicator
        var stepTexts = ['Product Information', 'Attribute Schema', 'Add Variants', 'Upload Images'];
        $('#newProductStepIndicator').text('Step ' + newProductStep + ' of 4: ' + stepTexts[newProductStep - 1]);

        // Update progress bar
        $('#newProductProgressBar').css('width', ((newProductStep / 4) * 100) + '%');

        // Update buttons
        $('#newProductBackBtn').css('display', newProductStep > 1 && newProductStep < 4 ? 'block' : 'none');

        var $nextBtn = $('#newProductNextBtn');
        if (newProductStep === 3) {
            $nextBtn.html('<i class="fas fa-check" style="margin-right: 6px;"></i> Create Product');
        } else if (newProductStep === 4) {
            $nextBtn.html('<i class="fas fa-upload" style="margin-right: 6px;"></i> Upload & Finish');
        } else {
            $nextBtn.html('Next <i class="fas fa-arrow-right" style="margin-left: 6px;"></i>');
        }
    }

    // Next step
    function nextStep() {
        hideNewProductError();

        if (newProductStep === 1) {
            // Validate step 1
            var name = $('#newProductName').val().trim();
            var brandSelect = $('#newProductBrandSelect').val();
            var brandInput = $('#newProductBrandInput').val().trim();
            var categorySelect = $('#newProductCategorySelect').val();
            var categoryInput = $('#newProductCategoryInput').val().trim();

            if (!name) {
                showNewProductError('Product name is required.');
                return;
            }
            if (!brandSelect && !brandInput) {
                showNewProductError('Brand is required.');
                return;
            }
            if (!categorySelect && !categoryInput) {
                showNewProductError('Category is required.');
                return;
            }

            newProductStep = 2;
            updateStepDisplay();

        } else if (newProductStep === 2) {
            // Validate and collect schema
            var $inputs = $('.schema-attr-input');
            newProductSchema = [];
            var seen = {};

            var hasError = false;
            $inputs.each(function () {
                if (hasError) return;
                var val = $(this).val().trim();
                if (!val) {
                    showNewProductError('All attribute names must be filled in.');
                    hasError = true;
                    return;
                }
                var lower = val.toLowerCase();
                if (seen[lower]) {
                    showNewProductError('Duplicate attribute name: ' + val);
                    hasError = true;
                    return;
                }
                seen[lower] = true;
                newProductSchema.push(val);
            });

            if (hasError) return;

            if (newProductSchema.length === 0) {
                showNewProductError('At least one attribute is required.');
                return;
            }

            // Move to step 3 and initialize SKU rows
            newProductStep = 3;
            updateStepDisplay();

            // Add first SKU row
            $('#newProductSkuList').empty();
            addSkuRow();

        } else if (newProductStep === 3) {
            // Validate and submit
            submitNewProduct();
        } else if (newProductStep === 4) {
            // Upload images and finish
            uploadNewProductImages();
        }
    }

    // Previous step
    function prevStep() {
        if (newProductStep > 1) {
            newProductStep--;
            updateStepDisplay();
        }
    }

    // Submit new product
    function submitNewProduct() {
        hideNewProductError();

        var name = $('#newProductName').val().trim();
        var description = $('#newProductDesc').val().trim();
        var brandSelect = $('#newProductBrandSelect').val();
        var brandInput = $('#newProductBrandInput').val().trim();
        var categorySelect = $('#newProductCategorySelect').val();
        var categoryInput = $('#newProductCategoryInput').val().trim();

        // Build payload
        var payload = {
            name: name,
            description: description,
            variants: []
        };

        // Brand
        if (brandInput) {
            payload.brand_name = brandInput;
        } else {
            payload.brand_id = parseInt(brandSelect);
        }

        // Category
        if (categoryInput) {
            payload.category_name = categoryInput;
        } else {
            payload.category_id = parseInt(categorySelect);
        }

        // Collect SKUs
        var $skuRows = $('.sku-row');
        var seenCombos = {};
        var hasError = false;

        $skuRows.each(function () {
            if (hasError) return;

            var $row = $(this);
            var rowId = $row.attr('id').replace('sku-row-', '');
            var $variantNameInput = $row.find('.sku-variant-name-' + rowId);
            var $priceInput = $row.find('.sku-price-' + rowId);
            var $qtyInput = $row.find('.sku-qty-' + rowId);
            var $attrInputs = $row.find('.sku-attr-' + rowId);

            var variantName = $variantNameInput.val() ? $variantNameInput.val().trim() : '';
            var price = parseFloat($priceInput.val());
            var quantity = parseInt($qtyInput.val());

            if (isNaN(price) || price < 0) {
                showNewProductError('Invalid price in one of the variants.');
                hasError = true;
                return;
            }
            if (isNaN(quantity) || quantity < 0) {
                showNewProductError('Invalid quantity in one of the variants.');
                hasError = true;
                return;
            }

            var attributes = [];
            var comboParts = [];

            $attrInputs.each(function () {
                if (hasError) return;
                var $input = $(this);
                var attrName = $input.data('attr-name');
                var attrValue = $input.val().trim();
                if (!attrValue) {
                    showNewProductError('Missing value for attribute "' + attrName + '".');
                    hasError = true;
                    return;
                }
                attributes.push({ name: attrName, value: attrValue });
                comboParts.push(attrName.toLowerCase() + '=' + attrValue.toLowerCase());
            });

            if (hasError) return;

            // Check for duplicate combinations
            var comboKey = comboParts.sort().join('|');
            if (seenCombos[comboKey]) {
                showNewProductError('Duplicate variant combination detected. Each variant must have unique attribute values.');
                hasError = true;
                return;
            }
            seenCombos[comboKey] = true;

            payload.variants.push({
                variant_name: variantName,
                price: price,
                quantity: quantity,
                availability: true,
                attributes: attributes
            });
        });

        if (hasError) return;

        if (payload.variants.length === 0) {
            showNewProductError('At least one variant is required.');
            return;
        }

        // Submit
        var $nextBtn = $('#newProductNextBtn');
        $nextBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin" style="margin-right: 6px;"></i> Creating...');

        $.ajax({
            url: '/Axis/product/api/create',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            dataType: 'json',
            success: function (data) {
                $nextBtn.prop('disabled', false).html('<i class="fas fa-check" style="margin-right: 6px;"></i> Create Product');

                if (data.success) {
                    // Store product ID and advance to Step 4
                    createdProductId = data.payload && data.payload.product_id ? data.payload.product_id : null;
                    newProductStep = 4;
                    updateStepDisplay();
                    $nextBtn.prop('disabled', false).html('<i class="fas fa-upload" style="margin-right: 6px;"></i> Upload & Finish');
                } else {
                    showNewProductError(data.message || 'Failed to create product.');
                }
            },
            error: function (error) {
                $nextBtn.prop('disabled', false).html('<i class="fas fa-check" style="margin-right: 6px;"></i> Create Product');
                console.error('Error:', error);
                showNewProductError('An error occurred while creating the product.');
            }
        });
    }

    // Show error
    function showNewProductError(message) {
        var $errorDiv = $('#newProductError');
        $errorDiv.text(message).show();
        $errorDiv[0].scrollIntoView({ behavior: 'smooth', block: 'nearest' });
    }

    // Hide error
    function hideNewProductError() {
        $('#newProductError').hide();
    }

    // Handle drag & drop
    function handleNewProductDrop(event) {
        var files = event.dataTransfer.files;
        previewNewProductImages(files);
    }

    // Preview selected images
    function previewNewProductImages(files) {
        if (!files || files.length === 0) return;

        // Filter only JPEG files
        var validFiles = [];
        for (var i = 0; i < files.length; i++) {
            var file = files[i];
            if (file.type === 'image/jpeg' || file.name.toLowerCase().endsWith('.jpg') || file.name.toLowerCase().endsWith('.jpeg')) {
                validFiles.push(file);
            }
        }

        if (validFiles.length === 0) {
            showNewProductError('Only JPEG images are allowed.');
            return;
        }

        // Add to selected files
        newProductSelectedFiles = newProductSelectedFiles.concat(validFiles);

        // Show preview area
        $('#newProductImagePreview').show();

        // Render thumbnails
        renderNewProductThumbnails();
    }

    // Render image thumbnails
    function renderNewProductThumbnails() {
        var $grid = $('#newProductImageGrid');
        $grid.empty();

        $.each(newProductSelectedFiles, function (index, file) {
            var $thumb = $('<div></div>').css({
                'position': 'relative',
                'aspect-ratio': '1',
                'border-radius': '6px',
                'overflow': 'hidden',
                'border': '2px solid #e5e5e5'
            });

            var $img = $('<img>');
            $img.attr('src', URL.createObjectURL(file));
            $img.css({ 'width': '100%', 'height': '100%', 'object-fit': 'cover' });
            $img.on('load', function () { URL.revokeObjectURL(this.src); });

            var $removeBtn = $('<button></button>');
            $removeBtn.html('<i class="fas fa-times"></i>');
            $removeBtn.css({
                'position': 'absolute',
                'top': '4px',
                'right': '4px',
                'background': 'rgba(0,0,0,0.7)',
                'color': 'white',
                'border': 'none',
                'border-radius': '50%',
                'width': '20px',
                'height': '20px',
                'font-size': '10px',
                'cursor': 'pointer',
                'display': 'flex',
                'align-items': 'center',
                'justify-content': 'center'
            });
            $removeBtn.on('click', function (e) {
                e.stopPropagation();
                removeNewProductImage(index);
            });

            // Primary badge for first image
            if (index === 0) {
                var $badge = $('<span></span>').text('PRIMARY').css({
                    'position': 'absolute',
                    'bottom': '4px',
                    'left': '4px',
                    'background': '#ff6b00',
                    'color': 'white',
                    'font-size': '8px',
                    'font-weight': '700',
                    'padding': '2px 6px',
                    'border-radius': '3px'
                });
                $thumb.append($badge);
            }

            $thumb.append($img);
            $thumb.append($removeBtn);
            $grid.append($thumb);
        });
    }

    // Remove single image
    function removeNewProductImage(index) {
        newProductSelectedFiles.splice(index, 1);
        if (newProductSelectedFiles.length === 0) {
            $('#newProductImagePreview').hide();
        }
        renderNewProductThumbnails();
    }

    // Clear all images
    function clearNewProductImages() {
        newProductSelectedFiles = [];
        $('#newProductImagePreview').hide();
        $('#newProductImageGrid').empty();
        $('#newProductImageInput').val('');
    }

    // Upload images and finish
    function uploadNewProductImages() {
        var $nextBtn = $('#newProductNextBtn');

        // If no images selected, just close and show success
        if (newProductSelectedFiles.length === 0) {
            closeNewProductModal();
            loadFilterData(); // Refresh brand/category data in case new ones were created
            loadProducts(1);
            showAlertModal('Success', 'Product created successfully!', null, { type: 'success' });
            return;
        }

        // Check if we have a product ID
        if (!createdProductId) {
            showNewProductError('Product ID not found. Please try creating the product again.');
            return;
        }

        // Build FormData
        var formData = new FormData();
        formData.append('product_id', createdProductId);
        $.each(newProductSelectedFiles, function (i, file) {
            formData.append('images[]', file);
        });

        // Disable button and show loading
        $nextBtn.prop('disabled', true).html('<i class="fas fa-spinner fa-spin" style="margin-right: 6px;"></i> Uploading...');

        $.ajax({
            url: '/Axis/product/admin/api/images/upload',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (data) {
                $nextBtn.prop('disabled', false).html('<i class="fas fa-upload" style="margin-right: 6px;"></i> Upload & Finish');

                if (data.success) {
                    closeNewProductModal();
                    loadFilterData(); // Refresh brand/category data in case new ones were created
                    loadProducts(1);
                    showAlertModal('Success', 'Product created with images!', null, { type: 'success' });
                } else {
                    showNewProductError(data.message || 'Failed to upload images.');
                }
            },
            error: function (error) {
                $nextBtn.prop('disabled', false).html('<i class="fas fa-upload" style="margin-right: 6px;"></i> Upload & Finish');
                console.error('Error:', error);
                showNewProductError('An error occurred while uploading images.');
            }
        });
    }

    // Close modal
    function closeNewProductModal() {
        $('#newProductModal').hide();
        newProductStep = 1;
        newProductSchema = [];
        createdProductId = null;
        newProductSelectedFiles = [];
    }

    // Close on outside click
    $(document).on('click', '#newProductModal', function (e) {
        if ($(e.target).is('#newProductModal')) {
            closeNewProductModal();
        }
    });

    // Close on Escape key
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#newProductModal').css('display') === 'flex') {
            closeNewProductModal();
        }
    });
</script>