<!-- View Product Modal -->
<div id="viewProductModal" style="display: none;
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
                max-width: 700px;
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
                <h3 id="viewProductTitle" style="margin: 0;
                           font-size: 18px;
                           font-weight: 800;
                           color: #000000;">
                    Product Details
                </h3>
                <p id="viewProductId" style="margin: 4px 0 0 0;
                              font-size: 12px;
                              color: #757575;">
                    ID: #-
                </p>
            </div>
            <button onclick="closeViewProductModal()" style="background: none;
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
            <div id="viewProductLoading" style="text-align: center; padding: 40px;">
                <i class="fas fa-spinner fa-spin" style="font-size: 32px; color: #ff6b00;"></i>
                <p style="margin-top: 15px; color: #757575;">Loading product details...</p>
            </div>

            <!-- Content (hidden initially) -->
            <div id="viewProductContent" style="display: none;">

                <!-- Product Info Section -->
                <div style="background: #fafafa;
                            border: 2px solid #e5e5e5;
                            padding: 20px;
                            margin-bottom: 20px;">

                    <!-- Status Badge -->
                    <div id="viewProductStatus" style="margin-bottom: 15px;"></div>

                    <!-- Info Grid -->
                    <div style="display: grid; grid-template-columns: 1fr 1fr; gap: 20px;">
                        <div>
                            <div style="font-size: 10px;
                                        font-weight: 700;
                                        text-transform: uppercase;
                                        letter-spacing: 0.5px;
                                        color: #757575;
                                        margin-bottom: 5px;">
                                Brand
                            </div>
                            <div id="viewProductBrand" style="font-size: 14px;
                                        font-weight: 600;
                                        color: #ff6b00;">
                                -
                            </div>
                        </div>
                        <div>
                            <div style="font-size: 10px;
                                        font-weight: 700;
                                        text-transform: uppercase;
                                        letter-spacing: 0.5px;
                                        color: #757575;
                                        margin-bottom: 5px;">
                                Category
                            </div>
                            <div id="viewProductCategory" style="font-size: 14px;
                                        font-weight: 600;
                                        color: #000;">
                                -
                            </div>
                        </div>
                    </div>

                    <!-- Description -->
                    <div style="margin-top: 15px;">
                        <div style="font-size: 10px;
                                    font-weight: 700;
                                    text-transform: uppercase;
                                    letter-spacing: 0.5px;
                                    color: #757575;
                                    margin-bottom: 5px;">
                            Description
                        </div>
                        <div id="viewProductDesc" style="font-size: 13px;
                                    color: #555;
                                    line-height: 1.5;">
                            No description available.
                        </div>
                    </div>
                </div>

                <!-- Product Images Section -->
                <div style="margin-bottom: 20px;">
                    <h4 style="margin: 0 0 15px 0;
                               font-size: 14px;
                               font-weight: 700;
                               text-transform: uppercase;
                               letter-spacing: 0.5px;
                               color: #000;">
                        Product Images
                    </h4>
                    <div id="viewProductImages" style="border: 2px solid #e5e5e5; padding: 15px; background: #fafafa;">
                        <!-- Images will be rendered here -->
                        <div id="viewProductNoImages" style="text-align: center; padding: 20px; color: #757575;">
                            <i class="fas fa-images" style="font-size: 32px; margin-bottom: 10px; opacity: 0.5;"></i>
                            <p style="margin: 0; font-size: 12px;">No images uploaded</p>
                        </div>
                        <div id="viewProductImageGrid"
                            style="display: none; grid-template-columns: repeat(auto-fill, minmax(100px, 1fr)); gap: 10px;">
                        </div>
                    </div>
                </div>

                <!-- SKU Section -->
                <div style="margin-bottom: 20px;">
                    <div
                        style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 15px;">
                        <h4 style="margin: 0;
                                   font-size: 14px;
                                   font-weight: 700;
                                   text-transform: uppercase;
                                   letter-spacing: 0.5px;
                                   color: #000;">
                            Variants / SKUs
                        </h4>
                        <span id="viewProductSkuCount" style="font-size: 12px; color: #757575;">0 variants</span>
                    </div>

                    <div id="viewProductSkuList" style="border: 2px solid #e5e5e5;">
                        <!-- SKU rows will be rendered here -->
                    </div>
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

            <div>
                <button id="viewProductDeleteBtn" onclick="toggleProductDelete()" style="background: #ffebee;
                               color: #c62828;
                               border: none;
                               padding: 10px 18px;
                               font-size: 13px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               display: inline-flex;
                               align-items: center;
                               gap: 8px;
                               transition: all 0.2s ease;" onmouseover="this.style.background='#ffcdd2'"
                    onmouseout="this.style.background='#ffebee'">
                    <i class="fas fa-toggle-off"></i>
                    <span>Deactivate</span>
                </button>
            </div>

            <div style="display: flex; gap: 10px;">
                <button onclick="closeViewProductModal()" style="background: #ffffff;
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
                    Close
                </button>
                <button onclick="openEditProductModalFromView()" style="background: linear-gradient(135deg, #ff6b00 0%, #ff8534 100%);
                               color: #ffffff;
                               border: none;
                               padding: 10px 20px;
                               font-size: 13px;
                               font-weight: 600;
                               cursor: pointer;
                               border-radius: 6px;
                               display: inline-flex;
                               align-items: center;
                               gap: 8px;
                               transition: all 0.2s ease;
                               box-shadow: 0 4px 12px rgba(255, 107, 0, 0.25);"
                    onmouseover="this.style.transform='translateY(-1px)'"
                    onmouseout="this.style.transform='translateY(0)'">
                    <i class="fas fa-edit"></i>
                    Edit Product
                </button>
            </div>
        </div>
    </div>
</div>

<script>
    var currentViewProductId = null;
    var currentViewProductData = null;

    // Open View Product Modal
    function openViewProductModal(productId) {
        currentViewProductId = productId;
        $('#viewProductModal').css('display', 'flex');

        // Show loading
        $('#viewProductLoading').show();
        $('#viewProductContent').hide();

        // Fetch product details
        $.ajax({
            url: '/Axis/admin/product/api/detail?product_id=' + productId + '&include_deleted=1',
            method: 'GET',
            dataType: 'json',
            success: function (data) {
                if (data.success && data.payload && data.payload.product) {
                    currentViewProductData = data.payload.product;
                    // Add 400ms delay so user can see loading state
                    setTimeout(function () {
                        renderViewProduct(data.payload.product);
                    }, 400);
                } else {
                    alert(data.message || 'Failed to load product details');
                    closeViewProductModal();
                }
            },
            error: function (error) {
                console.error('Error:', error);
                alert('Failed to load product details');
                closeViewProductModal();
            }
        });
    }

    // Render view product data
    function renderViewProduct(product) {
        $('#viewProductLoading').hide();
        $('#viewProductContent').show();

        $('#viewProductTitle').text(product.name || 'Product');
        $('#viewProductId').text('ID: #' + product.product_id);

        // Status badge
        var isDeleted = product.deleted == 1;
        $('#viewProductStatus').html(isDeleted
            ? '<span style="display: inline-block; padding: 4px 12px; background: #ffebee; color: #c62828; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px;">Deactivated</span>'
            : '<span style="display: inline-block; padding: 4px 12px; background: #e8f5e9; color: #2e7d32; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px;">Active</span>');

        // Update delete button
        var $deleteBtn = $('#viewProductDeleteBtn');
        if (isDeleted) {
            $deleteBtn.html('<i class="fas fa-undo"></i><span>Restore</span>')
                .css({ 'background': '#e8f5e9', 'color': '#2e7d32' })
                .off('mouseenter mouseleave')
                .on('mouseenter', function () { $(this).css('background', '#c8e6c9'); })
                .on('mouseleave', function () { $(this).css('background', '#e8f5e9'); });
        } else {
            $deleteBtn.html('<i class="fas fa-trash"></i><span>Remove</span>')
                .css({ 'background': '#ffebee', 'color': '#c62828' })
                .off('mouseenter mouseleave')
                .on('mouseenter', function () { $(this).css('background', '#ffcdd2'); })
                .on('mouseleave', function () { $(this).css('background', '#ffebee'); });
        }

        // Info
        $('#viewProductBrand').text((product.brand && product.brand.name) ? product.brand.name : '-');
        $('#viewProductCategory').text((product.category && product.category.name) ? product.category.name : '-');
        $('#viewProductDesc').text(product.description || 'No description available.');

        // SKUs
        var skus = product.skus || [];
        $('#viewProductSkuCount').text(skus.length + ' variant' + (skus.length !== 1 ? 's' : ''));

        if (skus.length === 0) {
            $('#viewProductSkuList').html(
                '<div style="padding: 30px; text-align: center; color: #757575;">' +
                '<i class="fas fa-inbox" style="font-size: 24px;"></i>' +
                '<p style="margin-top: 10px;">No variants available</p>' +
                '</div>'
            );
        } else {
            var skuRows = '';
            $.each(skus, function (i, sku) {
                var attrs = '';
                $.each(sku.attributes || [], function (j, a) {
                    attrs += '<span style="display: inline-block; background: #f0f0f0; padding: 2px 8px; border-radius: 3px; font-size: 11px; margin-right: 5px; margin-bottom: 3px;"><strong>' + escapeHtml(a.name) + ':</strong> ' + escapeHtml(a.value) + '</span>';
                });
                var isAvailable = sku.availability == 1;
                var statusBg = isAvailable ? 'background: #e8f5e9; color: #2e7d32;' : 'background: #ffebee; color: #c62828;';
                var statusText = isAvailable ? 'Available' : 'Unavailable';
                var qtyStyle = sku.quantity === 0 ? 'color: #c62828; font-weight: 700;' : (sku.quantity < 10 ? 'color: #ef6c00; font-weight: 700;' : '');

                skuRows += '<tr style="border-bottom: 1px solid #e5e5e5;">' +
                    '<td style="padding: 12px 15px; font-size: 13px; min-width: 200px;">' +
                    (attrs || '<span style="color: #9e9e9e;">No attributes</span>') +
                    '</td>' +
                    '<td style="padding: 12px 15px; text-align: right; font-weight: 700; font-size: 14px; width: 100px; white-space: nowrap;">' +
                    'RM ' + parseFloat(sku.price).toFixed(2) +
                    '</td>' +
                    '<td style="padding: 12px 15px; text-align: center; font-size: 13px; width: 80px; ' + qtyStyle + '">' +
                    sku.quantity +
                    '</td>' +
                    '<td style="padding: 12px 15px; text-align: center; width: 100px;">' +
                    '<span style="display: inline-block; padding: 3px 10px; font-size: 9px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; border-radius: 3px; ' + statusBg + '">' +
                    statusText +
                    '</span>' +
                    '</td>' +
                    '</tr>';
            });

            $('#viewProductSkuList').html(
                '<table style="width: 100%; border-collapse: collapse;">' +
                '<thead style="background: #f5f5f5;">' +
                '<tr>' +
                '<th style="padding: 12px 15px; text-align: left; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; min-width: 200px;">Attributes</th>' +
                '<th style="padding: 12px 15px; text-align: right; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 100px;">Price</th>' +
                '<th style="padding: 12px 15px; text-align: center; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 80px;">Qty</th>' +
                '<th style="padding: 12px 15px; text-align: center; font-size: 10px; font-weight: 700; text-transform: uppercase; letter-spacing: 0.5px; color: #000; border-bottom: 2px solid #e5e5e5; width: 100px;">Status</th>' +
                '</tr>' +
                '</thead>' +
                '<tbody>' + skuRows + '</tbody>' +
                '</table>'
            );
        }

        // Load product images
        loadViewProductImages(product.product_id);
    }

    // Load and render images for view modal
    function loadViewProductImages(productId) {
        var $noImages = $('#viewProductNoImages');
        var $imageGrid = $('#viewProductImageGrid');

        $.ajax({
            url: '/Axis/product/admin/api/images/list?product_id=' + productId,
            method: 'GET',
            dataType: 'json',
            success: function (data) {
                if (data.success && data.payload && data.payload.images && data.payload.images.length > 0) {
                    $noImages.hide();
                    $imageGrid.css('display', 'grid').empty();

                    $.each(data.payload.images, function (i, img) {
                        var $card = $('<div></div>').css({
                            'position': 'relative',
                            'aspect-ratio': '1',
                            'border-radius': '6px',
                            'overflow': 'hidden',
                            'border': '2px solid ' + (img.is_primary ? '#ff6b00' : '#e5e5e5'),
                            'background': '#fff'
                        });

                        var $imgEl = $('<img>')
                            .attr('src', img.url)
                            .attr('alt', 'Product image')
                            .css({ 'width': '100%', 'height': '100%', 'object-fit': 'cover' });

                        if (img.is_primary) {
                            var $badge = $('<span></span>')
                                .html('<i class="fas fa-star"></i>')
                                .css({
                                    'position': 'absolute',
                                    'top': '4px',
                                    'left': '4px',
                                    'background': '#ff6b00',
                                    'color': 'white',
                                    'font-size': '10px',
                                    'padding': '3px 5px',
                                    'border-radius': '3px'
                                });
                            $card.append($badge);
                        }

                        $card.append($imgEl);
                        $imageGrid.append($card);
                    });
                } else {
                    $noImages.show();
                    $imageGrid.hide();
                }
            },
            error: function (error) {
                console.error('Error loading images:', error);
                $noImages.show();
                $imageGrid.hide();
            }
        });
    }

    // Close View Modal
    function closeViewProductModal() {
        $('#viewProductModal').hide();
        currentViewProductId = null;
        currentViewProductData = null;
    }

    // Toggle deactivate/activate product
    function toggleProductDelete() {
        if (!currentViewProductData) return;

        var isDeleted = currentViewProductData.deleted == 1;
        var action = isDeleted ? 'activate' : 'deactivate';
        var title = isDeleted ? 'Activate Product' : 'Deactivate Product';
        var message = isDeleted
            ? 'Are you sure you want to activate this product? All its variants will also be restored.'
            : 'Are you sure you want to deactivate this product? All its variants will also be marked as unavailable.';

        var endpoint = isDeleted ? '/Axis/product/api/restore' : '/Axis/product/api/delete';

        showConfirmModal(title, message, {
            confirmText: action.charAt(0).toUpperCase() + action.slice(1),
            cancelText: 'Cancel',
            isDanger: !isDeleted,
            onConfirm: function () {
                $.ajax({
                    url: endpoint,
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({ product_id: currentViewProductId }),
                    dataType: 'json',
                    success: function (data) {
                        if (data.success) {
                            closeViewProductModal();
                            loadProducts(currentPage);
                        } else {
                            showAlertModal('Error', data.message || 'Operation failed', null, { type: 'error' });
                        }
                    },
                    error: function (error) {
                        console.error('Error:', error);
                        showAlertModal('Error', 'An error occurred', null, { type: 'error' });
                    }
                });
            }
        });
    }

    // Open Edit Modal from View
    function openEditProductModalFromView() {
        if (!currentViewProductData) return;
        var productId = currentViewProductId; // Save ID before closing
        closeViewProductModal();
        openEditProductModal(productId);
    }

    // Close on outside click
    $(document).on('click', '#viewProductModal', function (e) {
        if ($(e.target).is('#viewProductModal')) {
            closeViewProductModal();
        }
    });

    // Close on Escape key
    $(document).on('keydown', function (e) {
        if (e.key === 'Escape' && $('#viewProductModal').css('display') === 'flex') {
            closeViewProductModal();
        }
    });
</script>