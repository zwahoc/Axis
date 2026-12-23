/**
 * Product Image Gallery
 * A Nike-style product image gallery with vertical thumbnails and navigation arrows
 */

(function () {
    'use strict';

    // Gallery state
    let productImages = [];
    let currentIndex = 0;

    /**
     * Initialize the gallery
     * @param {number} productId - Product ID to load images for
     */
    function initGallery(productId) {
        if (!productId) return;

        // Load images from API
        fetch('/Axis/product/admin/api/images/list?product_id=' + productId)
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.success && data.payload && data.payload.images && data.payload.images.length > 0) {
                    productImages = data.payload.images;
                    renderGallery();
                } else {
                    // Keep default fallback image
                    renderEmptyGallery();
                }
            })
            .catch(function (err) {
                console.error('Error loading product images:', err);
                renderEmptyGallery();
            });
    }

    /**
     * Render the gallery with loaded images
     */
    function renderGallery() {
        const container = document.getElementById('productGallery');
        if (!container) return;

        const fallbackImg = '/Axis/assets/images/Axis_Default_Img.png';
        const productName = container.dataset.productName || 'Product';

        // Build gallery HTML
        let html = `
            <div class="gallery-thumbnails" id="galleryThumbnails">
                ${productImages.map((img, index) => `
                    <div class="gallery-thumb ${index === 0 ? 'active' : ''}" data-index="${index}">
                        <img src="${img.url}" alt="Thumbnail ${index + 1}">
                    </div>
                `).join('')}
            </div>
            <div class="gallery-main">
                <div class="gallery-main-image" id="galleryMainImage">
                    <img id="mainProductImage" src="${productImages[0]?.url || fallbackImg}" alt="${productName}">
                    ${productImages.length > 1 ? `
                    <div class="gallery-nav">
                        <button type="button" class="gallery-nav-btn gallery-nav-prev" id="galleryPrev">
                            <i class="fas fa-chevron-left"></i>
                        </button>
                        <button type="button" class="gallery-nav-btn gallery-nav-next" id="galleryNext">
                            <i class="fas fa-chevron-right"></i>
                        </button>
                    </div>
                    ` : ''}
                </div>
            </div>
        `;

        container.innerHTML = html;

        // Attach event listeners
        attachEventListeners();

        // Set initial state
        currentIndex = 0;
        updateActiveStates();
    }

    /**
     * Render gallery with just fallback image
     */
    function renderEmptyGallery() {
        const container = document.getElementById('productGallery');
        if (!container) return;

        const fallbackImg = '/Axis/assets/images/Axis_Default_Img.png';
        const productName = container.dataset.productName || 'Product';

        container.innerHTML = `
            <div class="gallery-thumbnails" id="galleryThumbnails"></div>
            <div class="gallery-main">
                <div class="gallery-main-image" id="galleryMainImage">
                    <img id="mainProductImage" src="${fallbackImg}" alt="${productName}">
                </div>
            </div>
        `;
    }

    /**
     * Attach event listeners for gallery interactions
     */
    function attachEventListeners() {
        // Thumbnail clicks
        const thumbnails = document.querySelectorAll('.gallery-thumb');
        thumbnails.forEach(function (thumb) {
            thumb.addEventListener('click', function () {
                const index = parseInt(this.dataset.index, 10);
                if (!isNaN(index)) {
                    goToImage(index);
                }
            });
        });

        // Navigation buttons
        const prevBtn = document.getElementById('galleryPrev');
        const nextBtn = document.getElementById('galleryNext');

        if (prevBtn) {
            prevBtn.addEventListener('click', function () {
                previousImage();
            });
        }

        if (nextBtn) {
            nextBtn.addEventListener('click', function () {
                nextImage();
            });
        }

        // Keyboard navigation
        document.addEventListener('keydown', function (e) {
            // Only if gallery is visible/focused
            const gallery = document.getElementById('productGallery');
            if (!gallery) return;

            if (e.key === 'ArrowLeft') {
                previousImage();
            } else if (e.key === 'ArrowRight') {
                nextImage();
            }
        });
    }

    /**
     * Go to a specific image by index
     * @param {number} index - Image index
     */
    function goToImage(index) {
        if (index < 0 || index >= productImages.length) return;
        currentIndex = index;
        updateActiveStates();
        updateMainImage();
    }

    /**
     * Go to previous image
     */
    function previousImage() {
        if (productImages.length <= 1) return;
        currentIndex = (currentIndex - 1 + productImages.length) % productImages.length;
        updateActiveStates();
        updateMainImage();
    }

    /**
     * Go to next image
     */
    function nextImage() {
        if (productImages.length <= 1) return;
        currentIndex = (currentIndex + 1) % productImages.length;
        updateActiveStates();
        updateMainImage();
    }

    /**
     * Update active states on thumbnails
     */
    function updateActiveStates() {
        const thumbnails = document.querySelectorAll('.gallery-thumb');
        thumbnails.forEach(function (thumb, index) {
            if (index === currentIndex) {
                thumb.classList.add('active');
            } else {
                thumb.classList.remove('active');
            }
        });

        // Scroll active thumbnail into view if needed
        const activeThumb = document.querySelector('.gallery-thumb.active');
        if (activeThumb) {
            activeThumb.scrollIntoView({ behavior: 'smooth', block: 'nearest' });
        }
    }

    /**
     * Update the main image display
     */
    function updateMainImage() {
        const mainImg = document.getElementById('mainProductImage');
        if (mainImg && productImages[currentIndex]) {
            // Add fade transition
            mainImg.style.opacity = '0';
            setTimeout(function () {
                mainImg.src = productImages[currentIndex].url;
                mainImg.style.opacity = '1';
            }, 150);
        }
    }

    // Expose to global scope
    window.ProductGallery = {
        init: initGallery,
        goTo: goToImage,
        prev: previousImage,
        next: nextImage
    };

    // Auto-init when DOM is ready
    document.addEventListener('DOMContentLoaded', function () {
        const gallery = document.getElementById('productGallery');
        if (gallery && gallery.dataset.productId) {
            initGallery(parseInt(gallery.dataset.productId, 10));
        }
    });
})();
