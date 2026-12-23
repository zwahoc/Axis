<!-- Edit Product Modal -->
<div id="editProductModal" style="display: none;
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
                    Edit Product
                </h3>
                <p id="editProductSubtitle" style="margin: 4px 0 0 0;
                              font-size: 12px;
                              color: #757575;">
                    ID: #-
                </p>
            </div>
            <button onclick="closeEditProductModal()" style="background: none;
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

        <!-- Modal Body -->
        <div style="padding: 25px;
                    overflow-y: auto;
                    flex: 1;">

            <!-- Loading State -->
            <div id="editProductLoading" style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #ff6b00;"></i>
                <p style="margin-top: 15px; color: #757575;">Loading product details...</p>
            </div>

            <!-- Error Message -->
            <div id="editProductError" style="display: none;
                        background: #ffebee;
                        border: 2px solid #ffcdd2;
                        padding: 15px;
                        margin-bottom: 20px;
                        color: #c62828;
                        font-size: 14px;
                        border-radius: 6px;">
            </div>

            <!-- Content Form -->
            <form id="editProductForm" style="display: none;">

                <!-- Section 1: Product Header -->
                <div style="margin-bottom: 25px;">
                    <h4 style="margin: 0 0 15px 0;
                               font-size: 12px;
                               font-weight: 700;
                               text-transform: uppercase;
                               letter-spacing: 0.5px;
                               color: #ff6b00;">
                        Product Information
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
                            <input type="text" id="editProductName" required style="width: 100%;
                                          padding: 10px 14px;
                                          border: 2px solid #e5e5e5;
                                          font-size: 14px;
                                          border-radius: 6px;
                                          box-sizing: border-box;
                                          transition: border-color 0.2s ease;"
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
                                Brand
                            </label>
                            <select id="editProductBrand" style="width: 100%;
                                          padding: 10px 14px;
                                          border: 2px solid #e5e5e5;
                                          font-size: 14px;
                                          border-radius: 6px;
                                          box-sizing: border-box;
                                          cursor: pointer;
                                          transition: border-color 0.2s ease;"
                                onfocus="this.style.borderColor='#ff6b00'" onblur="this.style.borderColor='#e5e5e5'">
                            </select>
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
                                Category
                            </label>
                            <select id="editProductCategory" style="width: 100%;
                                          padding: 10px 14px;
                                          border: 2px solid #e5e5e5;
                                          font-size: 14px;
                                          border-radius: 6px;
                                          box-sizing: border-box;
                                          cursor: pointer;
                                          transition: border-color 0.2s ease;"
                                onfocus="this.style.borderColor='#ff6b00'" onblur="this.style.borderColor='#e5e5e5'">
                            </select>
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
                            <textarea id="editProductDesc" rows="3" style="width: 100%;
                                          padding: 10px 14px;
                                          border: 2px solid #e5e5e5;
                                          font-size: 14px;
                                          border-radius: 6px;
                                          box-sizing: border-box;
                                          resize: vertical;
                                          font-family: inherit;
                                          transition: border-color 0.2s ease;"
                                onfocus="this.style.borderColor='#ff6b00'"
                                onblur="this.style.borderColor='#e5e5e5'"></textarea>
                        </div>
                    </div>

                    <!-- Save Header Button -->
                    <div style="margin-top: 15px; text-align: right;">
                        <button type="button" onclick="saveProductHeader()" style="background: #000;
                                       color: #fff;
                                       border: none;
                                       padding: 10px 20px;
                                       font-size: 13px;
                                       font-weight: 600;
                                       cursor: pointer;
                                       border-radius: 6px;
                                       transition: all 0.2s ease;" onmouseover="this.style.background='#333'"
                            onmouseout="this.style.background='#000'">
                            <i class="fas fa-save" style="margin-right: 6px;"></i>
                            Save Product Info
                        </button>
                    </div>
                </div>

                <hr style="border: none; border-top: 2px solid #e5e5e5; margin: 25px 0;">

                <!-- Section 2: SKU Management -->
                <div>
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h4 style="margin: 0;
                                   font-size: 12px;
                                   font-weight: 700;
                                   text-transform: uppercase;
                                   letter-spacing: 0.5px;
                                   color: #ff6b00;">
                            Manage Variants (SKUs)
                        </h4>
                        <button type="button" onclick="showAddSkuForm()" style="background: transparent;
                                       color: #ff6b00;
                                       border: 2px dashed #ff6b00;
                                       padding: 8px 14px;
                                       font-size: 12px;
                                       font-weight: 600;
                                       cursor: pointer;
                                       border-radius: 6px;
                                       transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0'"
                            onmouseout="this.style.background='transparent'">
                            <i class="fas fa-plus" style="margin-right: 5px;"></i>
                            Add New SKU
                        </button>
                    </div>

                    <!-- Add SKU Form (hidden by default) -->
                    <div id="addSkuFormContainer" style="display: none;
                                background: #fff5f0;
                                border: 2px solid #ff6b00;
                                padding: 20px;
                                margin-bottom: 15px;
                                border-radius: 8px;">
                        <h5 style="margin: 0 0 15px 0; font-size: 13px; font-weight: 700; color: #000;">
                            Add New Variant
                        </h5>
                        <p style="margin: 0 0 15px 0; font-size: 12px; color: #757575;">
                            <i class="fas fa-info-circle"></i>
                            Attribute names must match this product's schema. Values cannot be changed after creation.
                        </p>

                        <!-- Variant Name -->
                        <div style="margin-bottom: 15px;">
                            <label
                                style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 4px;">
                                Variant Name
                            </label>
                            <input type="text" id="addSkuVariantName"
                                style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">
                        </div>

                        <div id="addSkuAttributeInputs" style="margin-bottom: 15px;">
                            <!-- Will be populated dynamically based on product schema -->
                        </div>

                        <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px; margin-bottom: 15px;">
                            <div>
                                <label
                                    style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 4px;">
                                    Price <span style="color: #c62828;">*</span>
                                </label>
                                <input type="number" id="addSkuPrice" step="0.01" min="0" required
                                    style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">
                            </div>
                            <div>
                                <label
                                    style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 4px;">
                                    Quantity <span style="color: #c62828;">*</span>
                                </label>
                                <input type="number" id="addSkuQuantity" min="0" required
                                    style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">
                            </div>
                        </div>

                        <div style="display: flex; gap: 10px; justify-content: flex-end;">
                            <button type="button" onclick="hideAddSkuForm()"
                                style="background: #fff; color: #757575; border: 2px solid #e5e5e5; padding: 8px 16px; font-size: 12px; font-weight: 600; cursor: pointer; border-radius: 4px;">
                                Cancel
                            </button>
                            <button type="button" onclick="submitNewSku()"
                                style="background: #ff6b00; color: #fff; border: none; padding: 8px 16px; font-size: 12px; font-weight: 600; cursor: pointer; border-radius: 4px;">
                                Add SKU
                            </button>
                        </div>
                    </div>

                    <!-- SKU List Table -->
                    <div id="editSkuList" style="border: 2px solid #e5e5e5;">
                        <!-- SKU rows will be rendered here -->
                    </div>
                </div>

                <hr style="border: none; border-top: 2px solid #e5e5e5; margin: 25px 0;">

                <!-- Section 3: Product Images -->
                <div>
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h4 style="margin: 0;
                                   font-size: 12px;
                                   font-weight: 700;
                                   text-transform: uppercase;
                                   letter-spacing: 0.5px;
                                   color: #ff6b00;">
                            Product Images
                        </h4>
                        <label style="background: transparent;
                                      color: #ff6b00;
                                      border: 2px dashed #ff6b00;
                                      padding: 8px 14px;
                                      font-size: 12px;
                                      font-weight: 600;
                                      cursor: pointer;
                                      border-radius: 6px;
                                      transition: all 0.2s ease;" onmouseover="this.style.background='#fff5f0'"
                            onmouseout="this.style.background='transparent'">
                            <i class="fas fa-plus" style="margin-right: 5px;"></i>
                            Add Images
                            <input type="file" id="editProductImageInput" accept=".jpg,.jpeg,image/jpeg" multiple
                                style="display: none;" onchange="uploadEditProductImages(this.files)">
                        </label>
                    </div>

                    <!-- Image Gallery -->
                    <div id="editProductImageGallery" style="min-height: 100px;
                               border: 2px dashed #e5e5e5;
                               border-radius: 8px;
                               padding: 20px;
                               display: grid;
                               grid-template-columns: repeat(auto-fill, minmax(120px, 1fr));
                               gap: 15px;"
                        ondragover="event.preventDefault(); this.style.borderColor='#ff6b00'; this.style.background='#fff5f0';"
                        ondragleave="this.style.borderColor='#e5e5e5'; this.style.background='transparent';"
                        ondrop="event.preventDefault(); this.style.borderColor='#e5e5e5'; this.style.background='transparent'; handleEditProductDrop(event);">
                        <!-- Empty state -->
                        <div id="editProductNoImages"
                            style="grid-column: 1 / -1; text-align: center; padding: 20px; color: #757575;">
                            <i class="fas fa-images" style="font-size: 32px; margin-bottom: 10px; opacity: 0.5;"></i>
                            <p style="margin: 0; font-size: 13px;">No images uploaded yet</p>
                            <p style="margin: 5px 0 0 0; font-size: 11px;">Drag & drop images here or click "Add Images"
                            </p>
                        </div>
                    </div>
                </div>
            </form>
        </div>

        <!-- Modal Footer -->
        <div style="padding: 15px 25px;
                    background: #fafafa;
                    border-top: 2px solid #e5e5e5;
                    display: flex;
                    justify-content: flex-end;
                    align-items: center;
                    flex-shrink: 0;">
            <button onclick="closeEditProductModal()" style="background: #ffffff;
                           color: #757575;
                           border: 2px solid #e5e5e5;
                           padding: 10px 24px;
                           font-size: 13px;
                           font-weight: 600;
                           cursor: pointer;
                           border-radius: 6px;
                           transition: all 0.2s ease;"
                onmouseover="this.style.borderColor='#ff6b00'; this.style.color='#ff6b00'"
                onmouseout="this.style.borderColor='#e5e5e5'; this.style.color='#757575'">
                Done
            </button>
        </div>
    </div>
</div>

<script>
    var editProductId = null;
    var editProductData = null;
    var editProductSchema = [];

    // Open Edit Product Modal
    function openEditProductModal(productId) {
        editProductId = productId;
        var $modal = $('#editProductModal');
        $modal.css('display', 'flex');

        // Show loading
        $('#editProductLoading').show();
        $('#editProductForm').hide();
        $('#editProductError').hide();

        // Populate brand/category dropdowns
        populateEditDropdowns();

        // Fetch product details
        $.ajax({
            url: '/Axis/admin/product/api/detail?product_id=' + productId + '&include_deleted=1',
            method: 'GET',
            dataType: 'json',
            success: function (data) {
                if (data.success && data.payload && data.payload.product) {
                    editProductData = data.payload.product;
                    // Add 400ms delay so user can see loading state
                    setTimeout(function () {
                        renderEditProduct(data.payload.product);
                    }, 400);
                } else {
                    showEditError(data.message || 'Failed to load product');
                }
            },
            error: function (error) {
                console.error('Error:', error);
                showEditError('An error occurred while loading the product');
            }
        });
    }

    // Populate dropdowns
    function populateEditDropdowns() {
        var $brandSelect = $('#editProductBrand');
        $brandSelect.html('<option value="">Select Brand</option>');
        $.each(brandsData || [], function (i, b) {
            $brandSelect.append('<option value="' + b.BrandID + '">' + escapeHtml(b.Name) + '</option>');
        });

        var $categorySelect = $('#editProductCategory');
        $categorySelect.html('<option value="">Select Category</option>');
        $.each(categoriesData || [], function (i, c) {
            $categorySelect.append('<option value="' + c.CategoryID + '">' + escapeHtml(c.Name) + '</option>');
        });
    }

    // Render edit form
    function renderEditProduct(product) {
        $('#editProductLoading').hide();
        $('#editProductForm').show();

        $('#editProductSubtitle').text('ID: #' + product.product_id);
        $('#editProductName').val(product.name || '');
        $('#editProductDesc').val(product.description || '');

        $('#editProductBrand').val(product.brand && product.brand.id ? product.brand.id : '');
        $('#editProductCategory').val(product.category && product.category.id ? product.category.id : '');

        // Extract schema from existing SKUs
        extractSchema(product.skus || []);

        // Render SKUs
        renderEditSkus(product.skus || []);

        // Load product images
        loadProductImages(product.product_id);
    }

    // Extract schema from existing SKUs
    function extractSchema(skus) {
        editProductSchema = [];
        if (skus.length > 0 && skus[0].attributes) {
            $.each(skus[0].attributes, function (i, a) {
                editProductSchema.push(a.name);
            });
        }
    }

    // Render SKU list for editing
    function renderEditSkus(skus) {
        var $container = $('#editSkuList');

        if (skus.length === 0) {
            $container.html(
                '<div style="padding: 30px; text-align: center; color: #757575;">' +
                '<i class="fas fa-inbox" style="font-size: 24px;"></i>' +
                '<p style="margin-top: 10px;">No variants available</p>' +
                '</div>'
            );
            return;
        }

        var rows = '';
        $.each(skus, function (i, sku) {
            rows += renderSkuRow(sku);
        });

        $container.html(
            '<table style="width: 100%; border-collapse: collapse;">' +
            '<thead style="background: #f5f5f5;">' +
            '<tr>' +
            '<th style="padding: 12px 15px; text-align: left; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 120px;">Variant Name</th>' +
            '<th style="padding: 12px 15px; text-align: left; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5;">Attributes</th>' +
            '<th style="padding: 12px 15px; text-align: left; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 100px;">Price</th>' +
            '<th style="padding: 12px 15px; text-align: left; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 80px;">Qty</th>' +
            '<th style="padding: 12px 15px; text-align: center; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 100px;">Status</th>' +
            '<th style="padding: 12px 15px; text-align: center; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 80px;">Actions</th>' +
            '</tr>' +
            '</thead>' +
            '<tbody>' + rows + '</tbody>' +
            '</table>'
        );
    }

    // Render single SKU row
    function renderSkuRow(sku) {
        var attrs = '';
        $.each(sku.attributes || [], function (i, a) {
            attrs += '<span style="display: inline-block; background: #f0f0f0; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin-right: 5px; margin-bottom: 3px;"><strong>' + escapeHtml(a.name) + ':</strong> ' + escapeHtml(a.value) + '</span>';
        });

        var isAvailable = sku.availability == 1;
        var statusBg = isAvailable ? 'background: #e8f5e9; color: #2e7d32;' : 'background: #ffebee; color: #c62828;';
        var statusText = isAvailable ? 'Active' : 'Inactive';
        var hoverBg = isAvailable ? '#c8e6c9' : '#ffcdd2';

        return '<tr id="sku-row-' + sku.sku_id + '" style="border-bottom: 1px solid #e5e5e5;">' +
            '<td style="padding: 12px 15px;">' +
            '<input type="text" id="sku-variant-name-' + sku.sku_id + '" value="' + escapeHtml(sku.variant_name || '') + '" ' +
            'onchange="updateSkuField(' + sku.sku_id + ', \'variant_name\', this.value)" ' +
            'placeholder="e.g. Black / 42" ' +
            'style="width: 100%; padding: 6px 8px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
            '</td>' +
            '<td style="padding: 12px 15px; font-size: 13px;">' +
            (attrs || '<span style="color: #9e9e9e;">No attributes</span>') +
            '</td>' +
            '<td style="padding: 12px 15px;">' +
            '<input type="number" id="sku-price-' + sku.sku_id + '" value="' + parseFloat(sku.price).toFixed(2) + '" step="0.01" min="0" ' +
            'onchange="updateSkuField(' + sku.sku_id + ', \'price\', this.value)" ' +
            'style="width: 100%; padding: 6px 8px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
            '</td>' +
            '<td style="padding: 12px 15px;">' +
            '<input type="number" id="sku-qty-' + sku.sku_id + '" value="' + sku.quantity + '" min="0" ' +
            'onchange="updateSkuField(' + sku.sku_id + ', \'quantity\', this.value)" ' +
            'style="width: 100%; padding: 6px 8px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
            '</td>' +
            '<td style="padding: 12px 15px; text-align: center;">' +
            '<span style="display: inline-block; padding: 4px 12px; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px; ' + statusBg + '">' +
            statusText +
            '</span>' +
            '</td>' +
            '<td style="padding: 12px 15px; text-align: center;">' +
            '<button onclick="toggleSkuAvailability(' + sku.sku_id + ', ' + (isAvailable ? 0 : 1) + ')" ' +
            'title="Click to ' + (isAvailable ? 'deactivate' : 'activate') + '" ' +
            'style="background: none; border: none; cursor: pointer; padding: 5px; font-size: 18px; color: ' + (isAvailable ? '#2e7d32' : '#c62828') + '; transition: all 0.2s ease;" ' +
            'onmouseover="this.style.opacity=\'0.7\'" ' +
            'onmouseout="this.style.opacity=\'1\'">' +
            '<i class="fas ' + (isAvailable ? 'fa-toggle-on' : 'fa-toggle-off') + '"></i>' +
            '</button>' +
            '</td>' +
            '</tr>';
    }

    // Update SKU field (variant_name, price, or quantity)
    function updateSkuField(skuId, field, value) {
        var payload = { sku_id: skuId };
        if (field === 'price') {
            payload[field] = parseFloat(value);
        } else if (field === 'quantity') {
            payload[field] = parseInt(value);
        } else {
            // String fields like variant_name
            payload[field] = value;
        }

        $.ajax({
            url: '/Axis/product/api/sku/update',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            dataType: 'json',
            success: function (data) {
                if (!data.success) {
                    showEditError(data.message || 'Failed to update SKU');
                }
            },
            error: function (error) {
                console.error('Error:', error);
                showEditError('An error occurred');
            }
        });
    }

    // Toggle SKU availability (activate/deactivate)
    function toggleSkuAvailability(skuId, newStatus) {
        var action = newStatus === 0 ? 'deactivate' : 'activate';
        var title = newStatus === 0 ? 'Deactivate Variant' : 'Activate Variant';

        showConfirmModal(title, 'Are you sure you want to ' + action + ' this variant?', {
            confirmText: action.charAt(0).toUpperCase() + action.slice(1),
            cancelText: 'Cancel',
            isDanger: newStatus === 0,
            onConfirm: function () {
                if (newStatus === 0) {
                    // Deactivate
                    $.ajax({
                        url: '/Axis/product/api/sku/delete',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ sku_id: skuId }),
                        dataType: 'json',
                        success: function (data) {
                            if (data.success) {
                                openEditProductModal(editProductId);
                            } else {
                                showEditError(data.message || 'Failed to deactivate SKU');
                            }
                        },
                        error: function (error) {
                            console.error('Error:', error);
                            showEditError('An error occurred');
                        }
                    });
                } else {
                    // Activate
                    $.ajax({
                        url: '/Axis/product/api/sku/restore',
                        method: 'POST',
                        contentType: 'application/json',
                        data: JSON.stringify({ sku_id: skuId }),
                        dataType: 'json',
                        success: function (data) {
                            if (data.success) {
                                openEditProductModal(editProductId);
                            } else {
                                showEditError(data.message || 'Failed to activate SKU');
                            }
                        },
                        error: function (error) {
                            console.error('Error:', error);
                            showEditError('An error occurred');
                        }
                    });
                }
            }
        });
    }

    // Delete SKU
    function deleteSku(skuId) {
        if (!confirm('Are you sure you want to delete this variant?')) return;

        $.ajax({
            url: '/Axis/product/api/sku/delete',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ sku_id: skuId }),
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    // Refresh the product
                    openEditProductModal(editProductId);
                } else {
                    showEditError(data.message || 'Failed to delete SKU');
                }
            },
            error: function (error) {
                console.error('Error:', error);
                showEditError('An error occurred');
            }
        });
    }

    // Save product header
    function saveProductHeader() {
        var name = $('#editProductName').val().trim();
        var description = $('#editProductDesc').val().trim();
        var brandId = $('#editProductBrand').val();
        var categoryId = $('#editProductCategory').val();

        if (!name) {
            showEditError('Product name is required');
            return;
        }

        var payload = {
            product_id: editProductId,
            name: name,
            description: description
        };

        if (brandId) payload.brand_id = parseInt(brandId);
        if (categoryId) payload.category_id = parseInt(categoryId);

        $.ajax({
            url: '/Axis/product/api/update',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    hideEditError();
                    showAlertModal('Success', 'Product information saved successfully!', null, { type: 'success' });
                } else {
                    showEditError(data.message || 'Failed to update product');
                }
            },
            error: function (error) {
                console.error('Error:', error);
                showEditError('An error occurred');
            }
        });
    }

    // Show add SKU form
    function showAddSkuForm() {
        var $container = $('#addSkuAttributeInputs');

        if (editProductSchema.length === 0) {
            $container.html('<p style="color: #c62828; font-size: 12px;">No attribute schema found. Cannot add new SKU.</p>');
        } else {
            var html = '';
            $.each(editProductSchema, function (i, attrName) {
                html += '<div style="margin-bottom: 10px;">' +
                    '<label style="display: block; font-size: 10px; font-weight: 700; text-transform: uppercase; color: #757575; margin-bottom: 4px;">' +
                    escapeHtml(attrName) + ' <span style="color: #c62828;">*</span>' +
                    '</label>' +
                    '<input type="text" class="add-sku-attr" data-attr-name="' + escapeHtml(attrName) + '" required ' +
                    'style="width: 100%; padding: 8px 10px; border: 2px solid #e5e5e5; font-size: 13px; border-radius: 4px; box-sizing: border-box;">' +
                    '</div>';
            });
            $container.html(html);
        }

        $('#addSkuVariantName').val('');
        $('#addSkuPrice').val('');
        $('#addSkuQuantity').val('');
        $('#addSkuFormContainer').show();
    }

    // Hide add SKU form
    function hideAddSkuForm() {
        $('#addSkuFormContainer').hide();
    }

    // Submit new SKU
    function submitNewSku() {
        var price = $('#addSkuPrice').val();
        var quantity = $('#addSkuQuantity').val();

        if (!price || !quantity) {
            showEditError('Price and quantity are required');
            return;
        }

        var attributes = [];
        var hasError = false;
        $('.add-sku-attr').each(function () {
            if (hasError) return;
            var $input = $(this);
            var name = $input.data('attr-name');
            var value = $input.val().trim();
            if (!value) {
                showEditError('All attribute values are required');
                hasError = true;
                return;
            }
            attributes.push({ name: name, value: value });
        });

        if (hasError) return;

        // Build payload
        var variantName = $('#addSkuVariantName').val().trim();
        var payload = {
            product_id: editProductId,
            variant_name: variantName,
            price: parseFloat(price),
            quantity: parseInt(quantity),
            attributes: attributes
        };

        // Submit to backend
        $.ajax({
            url: '/Axis/product/api/sku/create',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify(payload),
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    hideEditError();
                    hideAddSkuForm();
                    showAlertModal('Success', 'New variant added successfully!', function () {
                        // Refresh product data
                        openEditProductModal(editProductId);
                    }, { type: 'success' });
                } else {
                    showEditError(data.message || 'Failed to add variant');
                }
            },
            error: function (xhr) {
                var msg = 'Failed to add variant';
                try {
                    var errData = JSON.parse(xhr.responseText);
                    msg = errData.message || msg;
                } catch (e) { }
                showEditError(msg);
            }
        });
    }

    // Show error
    function showEditError(message) {
        var $errorDiv = $('#editProductError');
        $errorDiv.text(message).show();
    }

    // Hide error
    function hideEditError() {
        $('#editProductError').hide();
    }

    // =============================
    // IMAGE MANAGEMENT FUNCTIONS
    // =============================

    // Load product images
    function loadProductImages(productId) {
        var $gallery = $('#editProductImageGallery');
        var $noImages = $('#editProductNoImages');

        $.ajax({
            url: '/Axis/product/admin/api/images/list?product_id=' + productId,
            method: 'GET',
            dataType: 'json',
            success: function (data) {
                if (data.success && data.payload && data.payload.images) {
                    renderProductImages(data.payload.images);
                } else {
                    $noImages.show();
                }
            },
            error: function (error) {
                console.error('Error loading images:', error);
                $noImages.show();
            }
        });
    }

    // Render product images in gallery
    function renderProductImages(images) {
        var $gallery = $('#editProductImageGallery');
        var $noImages = $('#editProductNoImages');

        // Clear gallery but keep noImages element
        $gallery.empty();
        $gallery.append($noImages);

        if (!images || images.length === 0) {
            $noImages.show();
            return;
        }

        $noImages.hide();

        $.each(images, function (i, img) {
            var $card = $('<div></div>').css({
                'position': 'relative',
                'aspect-ratio': '1',
                'border-radius': '8px',
                'overflow': 'hidden',
                'border': '2px solid ' + (img.is_primary ? '#ff6b00' : '#e5e5e5'),
                'background': '#fafafa'
            });

            var $imgEl = $('<img>').attr('src', img.url).attr('alt', 'Product image').css({
                'width': '100%',
                'height': '100%',
                'object-fit': 'cover'
            });

            // Primary badge
            if (img.is_primary) {
                var $badge = $('<span></span>').html('<i class="fas fa-star"></i> PRIMARY').css({
                    'position': 'absolute',
                    'top': '6px',
                    'left': '6px',
                    'background': '#ff6b00',
                    'color': 'white',
                    'font-size': '8px',
                    'font-weight': '700',
                    'padding': '3px 6px',
                    'border-radius': '3px',
                    'display': 'flex',
                    'align-items': 'center',
                    'gap': '3px'
                });
                $card.append($badge);
            }

            // Action buttons container
            var $actions = $('<div></div>').css({
                'position': 'absolute',
                'bottom': '6px',
                'right': '6px',
                'display': 'flex',
                'gap': '4px'
            });

            // Set primary button (only if not already primary)
            if (!img.is_primary) {
                var $primaryBtn = $('<button></button>').html('<i class="fas fa-star"></i>').attr('title', 'Set as primary').css({
                    'background': 'rgba(255,255,255,0.95)',
                    'color': '#ff6b00',
                    'border': 'none',
                    'border-radius': '4px',
                    'width': '26px',
                    'height': '26px',
                    'font-size': '11px',
                    'cursor': 'pointer',
                    'display': 'flex',
                    'align-items': 'center',
                    'justify-content': 'center',
                    'box-shadow': '0 1px 3px rgba(0,0,0,0.2)'
                });
                (function (imageId) {
                    $primaryBtn.on('click', function (e) {
                        e.stopPropagation();
                        setImageAsPrimary(imageId);
                    });
                })(img.image_id);
                $actions.append($primaryBtn);
            }

            // Delete button
            var $deleteBtn = $('<button></button>').html('<i class="fas fa-trash"></i>').attr('title', 'Delete image').css({
                'background': 'rgba(255,255,255,0.95)',
                'color': '#c62828',
                'border': 'none',
                'border-radius': '4px',
                'width': '26px',
                'height': '26px',
                'font-size': '11px',
                'cursor': 'pointer',
                'display': 'flex',
                'align-items': 'center',
                'justify-content': 'center',
                'box-shadow': '0 1px 3px rgba(0,0,0,0.2)'
            });
            (function (imageId) {
                $deleteBtn.on('click', function (e) {
                    e.stopPropagation();
                    deleteProductImage(imageId);
                });
            })(img.image_id);
            $actions.append($deleteBtn);

            $card.append($imgEl);
            $card.append($actions);
            $gallery.append($card);
        });
    }

    // Handle drag & drop for edit modal
    function handleEditProductDrop(event) {
        var files = event.dataTransfer.files;
        uploadEditProductImages(files);
    }

    // Upload images for existing product
    function uploadEditProductImages(files) {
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
            showEditError('Only JPEG images are allowed.');
            return;
        }

        // Build FormData
        var formData = new FormData();
        formData.append('product_id', editProductId);
        $.each(validFiles, function (i, file) {
            formData.append('images[]', file);
        });

        // Show loading state
        var $gallery = $('#editProductImageGallery');
        var $loadingDiv = $('<div id="editImageUploading"></div>').css({
            'grid-column': '1 / -1',
            'text-align': 'center',
            'padding': '20px'
        });
        $loadingDiv.html('<i class="fas fa-spinner fa-spin" style="font-size: 24px; color: #ff6b00;"></i><p style="margin: 10px 0 0 0; font-size: 12px; color: #757575;">Uploading...</p>');
        $gallery.append($loadingDiv);

        $.ajax({
            url: '/Axis/product/admin/api/images/upload',
            method: 'POST',
            data: formData,
            processData: false,
            contentType: false,
            dataType: 'json',
            success: function (data) {
                // Remove loading
                $('#editImageUploading').remove();

                // Clear file input
                $('#editProductImageInput').val('');

                if (data.success) {
                    loadProductImages(editProductId);
                } else {
                    showEditError(data.message || 'Failed to upload images.');
                }
            },
            error: function (error) {
                $('#editImageUploading').remove();
                console.error('Error:', error);
                showEditError('An error occurred while uploading images.');
            }
        });
    }

    // Delete a product image
    function deleteProductImage(imageId) {
        showConfirmModal('Delete Image', 'Are you sure you want to delete this image?', {
            confirmText: 'Delete',
            cancelText: 'Cancel',
            isDanger: true,
            onConfirm: function () {
                $.ajax({
                    url: '/Axis/product/admin/api/images/delete',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ image_id: imageId }),
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            loadProductImages(editProductId);
                        } else {
                            showEditError(data.message || 'Failed to delete image.');
                        }
                    },
                    error: function (error) {
                        console.error('Error:', error);
                        showEditError('An error occurred while deleting the image.');
                    }
                });
            }
        });
    }

    // Set an image as primary
    function setImageAsPrimary(imageId) {
        $.ajax({
            url: '/Axis/product/admin/api/images/primary',
            method: 'POST',
            contentType: 'application/json',
            data: JSON.stringify({ image_id: imageId, product_id: editProductId }),
            dataType: 'json',
            success: function (data) {
                if (data.success) {
                    loadProductImages(editProductId);
                } else {
                    showEditError(data.message || 'Failed to set primary image.');
                }
            },
            error: function (error) {
                console.error('Error:', error);
                showEditError('An error occurred while setting primary image.');
            }
        });
    }

    // Close modal
    function closeEditProductModal() {
        $('#editProductModal').hide();
        editProductId = null;
        editProductData = null;
        editProductSchema = [];
        loadProducts(currentPage); // Refresh list
    }

    // Close on outside click
    $(document).on('click', '#editProductModal', function (e) {
        if ($(e.target).is('#editProductModal')) {
            closeEditProductModal();
        }
    });

    // Close on Escape key
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#editProductModal').css('display') === 'flex') {
            closeEditProductModal();
        }
    });
</script>