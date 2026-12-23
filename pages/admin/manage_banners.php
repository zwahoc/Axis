<?php
require_once __DIR__ . '/../../config/config.php';

// Set page variables
$current_page = 'banners';
$page_title = 'Banner Management';
$page_icon = 'fas fa-images';

// Simulated admin data
$admin = [
    'name' => 'Admin User',
    'role' => 'Administrator'
];

// Include header
include __DIR__ . '/../includes/admin_header.php';
?>

<!-- Swiper CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<style>
    /* Custom Styles for Banner Admin */
    :root {
        --primary-red: #ff0000;
        --accent-orange: #ff6600;
        --black: #000000;
        --white: #ffffff;
        --off-white: #f5f5f5;
    }

    .banner-preview-section {
        background: #fff;
        border: 2px solid #e5e5e5;
        padding: 30px;
        margin-bottom: 40px;
    }

    .swiper {
        width: 100%;
        height: 500px;
        background: #000;
    }

    .swiper-slide {
        position: relative;
        display: flex;
        align-items: center;
        justify-content: flex-start;
        background-size: cover;
        background-position: center;
        overflow: hidden;
    }

    /* Dark Gradient Overlay for Better Contrast */
    .swiper-slide::before {
        content: '';
        position: absolute;
        top: 0;
        left: 0;
        right: 0;
        bottom: 0;
        background: linear-gradient(90deg, rgba(0, 0, 0, 0.85) 0%, rgba(0, 0, 0, 0.4) 60%, rgba(0, 0, 0, 0.1) 100%);
        z-index: 1;
    }

    .slide-content {
        position: relative;
        z-index: 2;
        text-align: left;
        color: #fff;
        max-width: 600px;
        padding: 0 0 0 60px;
        opacity: 0;
        transform: translateY(30px);
        animation: fadeInUp 0.8s cubic-bezier(0.4, 0, 0.2, 1) forwards 0.2s;
    }

    @keyframes fadeInUp {
        to {
            opacity: 1;
            transform: translateY(0);
        }
    }

    /* Typography - Athletic Style */
    .slide-title {
        font-family: 'Helvetica Neue', Arial, sans-serif;
        font-size: 56px;
        font-weight: 900;
        margin-bottom: 20px;
        text-transform: uppercase;
        line-height: 0.95;
        letter-spacing: -3px;
        text-shadow: 3px 3px 8px rgba(0, 0, 0, 0.7);
        color: #fff;
    }

    .slide-description {
        font-size: 18px;
        margin-bottom: 40px;
        line-height: 1.7;
        font-weight: 400;
        opacity: 0.95;
        text-shadow: 2px 2px 6px rgba(0, 0, 0, 0.6);
        max-width: 500px;
    }

    /* CTA Button - Sporty */
    .slide-btn {
        display: inline-block;
        padding: 18px 50px;
        background: #fff;
        color: #000;
        text-decoration: none;
        font-weight: 800;
        text-transform: uppercase;
        letter-spacing: 1.5px;
        font-size: 14px;
        transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
        border: none;
        border-radius: 50px;
        box-shadow: 0 4px 15px rgba(0, 0, 0, 0.3);
    }

    .slide-btn:hover {
        background: #ff0000;
        color: #fff;
        transform: translateY(-2px) scale(1.03);
        box-shadow: 0 6px 20px rgba(255, 0, 0, 0.4);
    }

    /* Custom Navigation Buttons - Athletic Theme */
    .swiper-button-next,
    .swiper-button-prev {
        width: 60px;
        height: 60px;
        background: rgba(0, 0, 0, 0.8);
        border-radius: 50%;
        color: #fff !important;
        transition: all 0.3s ease;
        backdrop-filter: blur(10px);
    }

    .swiper-button-next:after,
    .swiper-button-prev:after {
        font-size: 20px;
        font-weight: 900;
    }

    .swiper-button-next:hover,
    .swiper-button-prev:hover {
        background: #ff0000;
        transform: scale(1.1);
        box-shadow: 0 4px 15px rgba(255, 0, 0, 0.5);
    }

    /* Custom Pagination - Sporty Dots */
    .swiper-pagination {
        bottom: 30px !important;
    }

    .swiper-pagination-bullet {
        width: 12px;
        height: 12px;
        background: rgba(255, 255, 255, 0.5);
        opacity: 1;
        margin: 0 6px !important;
        transition: all 0.3s ease;
    }

    .swiper-pagination-bullet-active {
        background: #ff0000;
        width: 40px;
        border-radius: 6px;
        box-shadow: 0 0 10px rgba(255, 0, 0, 0.6);
    }

    /* Admin Panel Styles - Flip Card */
    .banner-list {
        display: grid;
        grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
        gap: 30px;
        /* Increased gap to prevent visual overlap during rotation */
        padding: 10px;
        /* Add padding to container */
    }

    .banner-card-container {
        background-color: transparent;
        height: 450px;
        /* Fixed height */
        width: 100%;
        /* Fixed width */
        perspective: 1000px;
        position: relative;
        z-index: 1;
        box-sizing: border-box;
    }

    .banner-card-container:hover {
        z-index: 10;
    }

    .banner-card-container.flipped {
        z-index: 1005;
        /* Higher than sidebar (1000) and other cards */
    }

    .banner-card-inner {
        position: relative;
        width: 100%;
        height: 100%;
        text-align: center;
        transition: transform 0.6s cubic-bezier(0.4, 0.2, 0.2, 1);
        transform-style: preserve-3d;
        box-shadow: 0 4px 6px -1px rgba(0, 0, 0, 0.1), 0 2px 4px -1px rgba(0, 0, 0, 0.06);
        border-radius: 8px;
        background: #fff;
        /* Ensure background is solid */
    }

    .banner-card-container.flipped .banner-card-inner {
        transform: rotateY(180deg);
    }

    .banner-card-front,
    .banner-card-back {
        position: absolute;
        width: 100%;
        height: 100%;
        -webkit-backface-visibility: hidden;
        backface-visibility: hidden;
        border: 2px solid #e5e5e5;
        background: #fff;
        display: flex;
        flex-direction: column;
        overflow: hidden;
        border-radius: 8px;
        /* Rounded corners */
        box-sizing: border-box;
        /* Ensure padding doesn't increase size */
    }

    .banner-card-front {
        align-items: center;
        justify-content: center;
        transition: all 0.3s ease;
        cursor: pointer;
    }

    .banner-card-container:hover .banner-card-front {
        border-color: var(--accent-orange);
        box-shadow: 0 20px 25px -5px rgba(0, 0, 0, 0.1), 0 10px 10px -5px rgba(0, 0, 0, 0.04);
    }

    .banner-card-back {
        transform: rotateY(180deg);
        padding: 25px;
        text-align: left;
        border-color: var(--accent-orange);
        overflow-y: auto;
        /* Allow scrolling if content is too long */
    }

    /* Front Face Styling */
    .card-preview-image {
        width: 100%;
        height: 220px;
        object-fit: cover;
        margin-bottom: 20px;
        border-bottom: 1px solid #eee;
    }

    .card-preview-title {
        font-size: 18px;
        font-weight: 800;
        color: #000;
        margin-bottom: 10px;
        padding: 0 20px;
    }

    .card-preview-desc {
        font-size: 13px;
        color: #757575;
        padding: 0 20px;
        display: -webkit-box;
        -webkit-line-clamp: 3;
        -webkit-box-orient: vertical;
        overflow: hidden;
        line-height: 1.5;
    }

    .click-to-edit {
        margin-top: auto;
        margin-bottom: 20px;
        font-size: 12px;
        font-weight: 700;
        color: var(--accent-orange);
        text-transform: uppercase;
        letter-spacing: 1px;
        opacity: 0;
        transform: translateY(10px);
        transition: all 0.3s ease;
    }

    .banner-card-container:hover .click-to-edit {
        opacity: 1;
        transform: translateY(0);
    }

    /* Common Drag Handle */
    .drag-handle-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 30px;
        height: 30px;
        background: rgba(255, 255, 255, 0.9);
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #757575;
        cursor: grab;
        z-index: 50;
        /* High z-index */
        box-shadow: 0 2px 5px rgba(0, 0, 0, 0.1);
        transition: all 0.2s ease;
    }

    .drag-handle-btn:hover {
        color: var(--accent-orange);
        transform: scale(1.1);
    }

    .drag-handle-btn:active {
        cursor: grabbing;
    }

    /* Back Face Specifics */
    /* Position Drag Handle on Left for Back Face */
    .banner-card-back .drag-handle-btn {
        right: auto;
        left: 10px;
    }

    /* Delete Icon Button (Top Right) */
    .delete-icon-btn {
        position: absolute;
        top: 10px;
        right: 10px;
        width: 30px;
        height: 30px;
        background: #ffebee;
        border-radius: 50%;
        display: flex;
        align-items: center;
        justify-content: center;
        color: #d32f2f;
        cursor: pointer;
        z-index: 100;
        transition: all 0.2s ease;
        border: none;
    }

    .delete-icon-btn:hover {
        background: #ffcdd2;
        color: #b71c1c;
        transform: scale(1.1);
    }

    .form-group {
        margin-bottom: 12px;
        /* Reduced margin */
    }

    .form-label {
        display: block;
        font-size: 10px;
        /* Slightly smaller */
        font-weight: 700;
        text-transform: uppercase;
        color: #757575;
        margin-bottom: 4px;
    }

    .form-input {
        width: 100%;
        padding: 8px 10px;
        border: 2px solid #e5e5e5;
        font-size: 12px;
        transition: all 0.3s ease;
        border-radius: 4px;
        box-sizing: border-box;
        /* Ensure padding doesn't overflow */
    }

    .form-input:focus {
        border-color: var(--accent-orange);
        outline: none;
    }

    .done-btn {
        width: 100%;
        padding: 10px;
        background: #000;
        color: #fff;
        border: none;
        font-weight: 700;
        text-transform: uppercase;
        font-size: 11px;
        letter-spacing: 1px;
        cursor: pointer;
        margin-top: 10px;
        transition: all 0.3s ease;
        border-radius: 4px;
    }

    .done-btn:hover {
        background: var(--accent-orange);
    }

    /* Sync Button Styles */
    .sync-btn {
        background: #000;
        color: #fff;
        border: none;
        padding: 8px 20px;
        font-size: 12px;
        font-weight: 700;
        text-transform: uppercase;
        letter-spacing: 1px;
        border-radius: 4px;
        cursor: pointer;
        display: flex;
        align-items: center;
        gap: 8px;
        transition: all 0.3s ease;
    }

    .sync-btn:hover {
        background: var(--accent-orange);
        transform: translateY(-1px);
    }

    .sync-btn:active {
        transform: translateY(0);
    }

    /* Custom Modal Styles */
    .custom-modal {
        display: none;
        position: fixed;
        top: 0;
        left: 0;
        width: 100%;
        height: 100%;
        background: rgba(0, 0, 0, 0.5);
        z-index: 2000;
        justify-content: center;
        align-items: center;
        opacity: 0;
        transition: opacity 0.3s ease;
    }

    .custom-modal.active {
        display: flex;
        opacity: 1;
    }

    .custom-modal-content {
        background: white;
        width: 90%;
        max-width: 400px;
        border-radius: 12px;
        overflow: hidden;
        box-shadow: 0 10px 30px rgba(0, 0, 0, 0.2);
        transform: scale(0.9);
        transition: transform 0.3s ease;
    }

    .custom-modal.active .custom-modal-content {
        transform: scale(1);
    }

    .custom-modal-header {
        padding: 15px 20px;
        border-bottom: 1px solid #eee;
        display: flex;
        justify-content: space-between;
        align-items: center;
    }

    .custom-modal-header h3 {
        margin: 0;
        font-size: 18px;
        font-weight: 700;
    }

    .close-modal-btn {
        background: none;
        border: none;
        font-size: 24px;
        cursor: pointer;
        color: #999;
    }

    .custom-modal-body {
        padding: 20px;
        font-size: 14px;
        color: #555;
        line-height: 1.5;
    }

    .custom-modal-footer {
        padding: 15px 20px;
        background: #f9f9f9;
        display: flex;
        justify-content: flex-end;
        gap: 10px;
    }

    .modal-btn {
        padding: 8px 16px;
        border-radius: 4px;
        font-size: 13px;
        font-weight: 600;
        cursor: pointer;
        border: none;
        transition: background 0.2s;
    }

    .modal-btn.cancel {
        background: #eee;
        color: #333;
    }

    .modal-btn.confirm {
        background: #000;
        color: #fff;
    }

    .modal-btn.cancel:hover {
        background: #ddd;
    }

    .modal-btn.confirm:hover {
        background: #333;
    }
</style>

<!-- Include Sidebar -->
<?php include __DIR__ . '/../includes/admin_sidebar.php'; ?>

<!-- Include Top Navigation -->
<?php include __DIR__ . '/../includes/admin_topnav.php'; ?>

<!-- Main Content -->
<div id="mainContent" class="main-content" style="padding: 100px 40px 40px 40px; min-height: 100vh;">

    <!-- Header -->
    <div style="margin-bottom: 30px;">
        <h2 style="margin: 0 0 10px 0; font-size: 28px; font-weight: 800; color: #000;">
            Banner Management
        </h2>
        <p style="margin: 0; color: #757575; font-size: 14px;">
            Click a card to edit. Drag the handle <i class="fas fa-grip-vertical"></i> to reorder.
        </p>
    </div>

    <!-- Custom Modal -->
    <div id="customModal" class="custom-modal">
        <div class="custom-modal-content">
            <div class="custom-modal-header">
                <h3 id="modalTitle">Title</h3>
                <button class="close-modal-btn" onclick="closeModal()">&times;</button>
            </div>
            <div class="custom-modal-body">
                <p id="modalMessage">Message goes here...</p>
            </div>
            <div class="custom-modal-footer" id="modalFooter">
                <!-- Buttons injected by JS -->
            </div>
        </div>
    </div>

    <!-- Live Preview Section -->
    <div class="banner-preview-section">
        <div style="margin-bottom: 20px; display: flex; justify-content: space-between; align-items: center;">
            <h3 style="margin: 0; font-size: 16px; font-weight: 700; text-transform: uppercase;">
                Live Preview
            </h3>
            <div style="display: flex; gap: 10px;">
                <button id="addBannerBtn" class="sync-btn" style="background: var(--black);">
                    <i class="fas fa-plus"></i> Add Banner
                </button>
                <button id="syncBtn" class="sync-btn">
                    <i class="fas fa-sync-alt"></i> Sync Changes
                </button>
            </div>
        </div>

        <!-- Swiper -->
        <div class="swiper mySwiper">
            <div class="swiper-wrapper" id="previewWrapper">
                <!-- Slides will be injected here by JS -->
            </div>
            <div class="swiper-pagination"></div>
            <div class="swiper-button-next"></div>
            <div class="swiper-button-prev"></div>
        </div>
    </div>

    <!-- Admin Panel Section -->
    <div>
        <h3 style="margin: 0 0 20px 0; font-size: 16px; font-weight: 700; text-transform: uppercase;">
            Banner Cards
        </h3>
        <div id="bannerList" class="banner-list">
            <!-- Banner Cards will be injected here by JS -->
        </div>
    </div>

</div>

<!-- Scripts -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>
<script src="https://cdn.jsdelivr.net/npm/sortablejs@latest/Sortable.min.js"></script>

<script>
    // Initial Data
    let banners = [];
    let modalCallback = null;

    // Fetch Banners from API
    async function fetchBanners() {
        try {
            const response = await fetch('/Axis/api/admin/banners');
            const result = await response.json();

            if (result.success) {
                banners = result.data;
                renderPreview();
                renderAdminPanel();
            } else {
                console.error('Failed to fetch banners:', result.message);
                showModal('Error', 'Failed to load banners: ' + result.message, 'alert');
            }
        } catch (error) {
            console.error('Error fetching banners:', error);
            showModal('Error', 'Error loading banners. Please check console.', 'alert');
        }
    }

    // Initialize Swiper
    const swiper = new Swiper(".mySwiper", {
        spaceBetween: 0, /* No space for hero slider look */
        effect: 'fade', /* Fade effect for smoother transition */
        fadeEffect: {
            crossFade: true
        },
        centeredSlides: true,
        autoplay: {
            delay: 5000,
            disableOnInteraction: false,
        },
        pagination: {
            el: ".swiper-pagination",
            clickable: true,
        },
        navigation: {
            nextEl: ".swiper-button-next",
            prevEl: ".swiper-button-prev",
        },
        on: {
            slideChangeTransitionStart: function () {
                // Reset animations on slide change
                const activeSlide = this.slides[this.activeIndex];
                if (activeSlide) {
                    const content = activeSlide.querySelector('.slide-content');
                    if (content) {
                        content.style.animation = 'none';
                        content.offsetHeight; /* trigger reflow */
                        content.style.animation = 'fadeInUp 0.8s ease forwards 0.3s';
                    }
                }
            }
        }
    });

    // Render Functions
    function renderPreview() {
        const wrapper = document.getElementById('previewWrapper');
        wrapper.innerHTML = banners.map(banner => `
            <div class="swiper-slide" style="background-image: url('${banner.image}')">
                <div class="slide-content">
                    <div class="slide-title">${banner.title}</div>
                    <div class="slide-description">${banner.description}</div>
                    <a href="${banner.button_link || banner.buttonLink}" class="slide-btn">${banner.button_text || banner.buttonText}</a>
                </div>
            </div>
        `).join('');

        swiper.update();
    }

    function renderAdminPanel() {
        const list = document.getElementById('bannerList');
        // Render list based on current banners data
        list.innerHTML = banners.map((banner) => `
            <div class="banner-card-container" data-id="${banner.id}">
                <div class="banner-card-inner">
                    <!-- Front Face (Preview) -->
                    <div class="banner-card-front" onclick="flipCard(this, event)">
                        <div class="drag-handle-btn" onclick="event.stopPropagation()"><i class="fas fa-grip-vertical"></i></div>
                        
                        <img src="${banner.image}" class="card-preview-image" alt="Banner Preview">
                        <div class="card-preview-title">${banner.title}</div>
                        <div class="card-preview-desc">${banner.description}</div>
                        <div class="click-to-edit">Click to Edit</div>
                    </div>

                    <!-- Back Face (Settings) -->
                    <div class="banner-card-back" onclick="unflipCard(this, event)">
                        <button type="button" class="delete-icon-btn" onclick="deleteBanner(this, event)" title="Delete"><i class="fas fa-trash"></i></button>
                        <div class="drag-handle-btn" onclick="event.stopPropagation()"><i class="fas fa-grip-vertical"></i></div>
                        
                        <div style="margin-top: 30px;">
                            <div class="form-group">
                                <label class="form-label">Banner Image</label>
                                <div style="display: flex; gap: 10px; align-items: center;">
                                    <label class="custom-file-upload" style="cursor: pointer; background: #f5f5f5; padding: 8px 12px; border-radius: 4px; font-size: 12px; border: 1px solid #ddd; display: inline-block;">
                                        <i class="fas fa-cloud-upload-alt"></i> Choose File
                                        <input type="file" accept="image/*" style="display: none;" 
                                               onchange="handleImageUpload(this)" onclick="event.stopPropagation()">
                                    </label>
                                    <span class="file-status" style="font-size: 11px; color: #666; font-style: italic;">
                                        ${banner.image && !banner.image.startsWith('http') ? 'Image Uploaded' : 'Current Image Set'}
                                    </span>
                                </div>
                                <small style="color: #999; font-size: 10px; display: block; margin-top: 4px;">Recommended: 1920x800px (JPEG/PNG/WebP)</small>
                            </div>

                            <div class="form-group">
                                <label class="form-label">Title</label>
                                <input type="text" class="form-input" value="${banner.title}" 
                                       oninput="updateBanner(this, 'title')" onclick="event.stopPropagation()">
                            </div>

                            <div class="form-group">
                                <label class="form-label">Description</label>
                                <textarea class="form-input" rows="2" 
                                          oninput="updateBanner(this, 'description')" onclick="event.stopPropagation()">${banner.description}</textarea>
                            </div>

                            <div class="form-group" style="display: grid; grid-template-columns: 1fr 1fr; gap: 10px;">
                                <div>
                                    <label class="form-label">Button Text</label>
                                    <input type="text" class="form-input" value="${banner.button_text || banner.buttonText}" 
                                           oninput="updateBanner(this, 'buttonText')" onclick="event.stopPropagation()">
                                </div>
                                <div>
                                    <label class="form-label">Button Link</label>
                                    <input type="text" class="form-input" value="${banner.button_link || banner.buttonLink}" 
                                           oninput="updateBanner(this, 'buttonLink')" onclick="event.stopPropagation()">
                                </div>
                            </div>

                            <!-- Done button removed -->
                        </div>
                    </div>
                </div>
            </div>
        `).join('');
    }

    // Flip Logic
    window.flipCard = function (element, event) {
        if (!event.target.closest('.drag-handle-btn')) {
            const container = element.closest('.banner-card-container');
            container.classList.add('flipped');
        }
    };

    window.unflipCard = function (element, event) {
        const container = element.closest('.banner-card-container');
        container.classList.remove('flipped');
    };

    // Update Logic (Local State)
    window.updateBanner = function (inputElement, field) {
        const container = inputElement.closest('.banner-card-container');
        const id = container.getAttribute('data-id');
        const value = inputElement.value;

        const banner = banners.find(b => b.id == id); // Loose equality for string/int ID
        if (banner) {
            // Handle camelCase vs snake_case mapping
            if (field === 'buttonText') banner.button_text = value;
            else if (field === 'buttonLink') banner.button_link = value;
            else banner[field] = value;

            // Update Preview
            renderPreview();

            // Update Front Face Preview text immediately
            if (field === 'title') {
                container.querySelector('.card-preview-title').textContent = value;
            } else if (field === 'description') {
                container.querySelector('.card-preview-desc').textContent = value;
            }
        }
    };

    // Handle Image Upload
    window.handleImageUpload = function (inputElement) {
        const file = inputElement.files[0];
        if (!file) return;

        // Validate File Type
        const validTypes = ['image/jpeg', 'image/png', 'image/webp', 'image/gif'];
        if (!validTypes.includes(file.type)) {
            showModal('Invalid File Type', 'Please upload a valid image file (JPEG, PNG, WebP, or GIF).', 'alert');
            inputElement.value = ''; // Clear input
            return;
        }

        const container = inputElement.closest('.banner-card-container');
        const id = container.getAttribute('data-id');
        const banner = banners.find(b => b.id == id);

        if (banner) {
            const reader = new FileReader();
            reader.onload = function (e) {
                const base64Image = e.target.result;
                banner.image = base64Image;

                // Update UI
                renderPreview();

                // Update Front Face Image
                container.querySelector('.card-preview-image').src = base64Image;

                // Update Status Text
                const statusSpan = inputElement.closest('div').querySelector('.file-status');
                if (statusSpan) {
                    statusSpan.textContent = 'Selected: ' + file.name;
                    statusSpan.style.color = '#4CAF50';
                    statusSpan.style.fontWeight = 'bold';
                }
            };
            reader.readAsDataURL(file);
        }
    };

    // Add New Banner
    document.getElementById('addBannerBtn').addEventListener('click', function () {
        // Create a temporary ID (negative to indicate new, or just use timestamp)
        const tempId = 'new_' + Date.now();

        const newBanner = {
            id: tempId,
            title: 'New Banner',
            description: 'Enter description here',
            image: 'https://via.placeholder.com/1920x800/e5e5e5/999999?text=Upload+Image', // Placeholder
            button_text: 'Button',
            button_link: '#',
            is_new: true // Flag to identify new items if needed
        };

        banners.push(newBanner);
        renderPreview();
        renderAdminPanel();

        // Scroll to new banner
        setTimeout(() => {
            const newCard = document.querySelector(`[data-id="${tempId}"]`);
            if (newCard) {
                newCard.scrollIntoView({ behavior: 'smooth', block: 'center' });
                // Auto flip to edit mode
                newCard.classList.add('flipped');
            }
        }, 100);
    });

    // Delete Logic (API)
    window.deleteBanner = function (element, event) {
        if (event) {
            event.preventDefault();
            event.stopPropagation();
        }

        const container = element.closest('.banner-card-container');
        const id = container.getAttribute('data-id');

        showModal('Confirm Deletion', 'Are you sure you want to delete this banner? This action cannot be undone.', 'confirm', async () => {
            // If it's a new unsaved banner (starts with 'new_'), just remove from local
            if (id.toString().startsWith('new_')) {
                banners = banners.filter(b => b.id != id);
                container.remove();
                renderPreview();
                return;
            }

            try {
                const response = await fetch(`/Axis/api/admin/banners/${id}`, {
                    method: 'DELETE'
                });
                const result = await response.json();

                if (result.success) {
                    // Remove from array
                    banners = banners.filter(b => b.id != id);

                    // Remove from DOM with animation
                    container.style.transform = 'scale(0.8)';
                    container.style.opacity = '0';

                    setTimeout(() => {
                        container.remove();
                        renderPreview();
                    }, 300);
                } else {
                    showModal('Error', 'Failed to delete banner: ' + result.message, 'alert');
                }
            } catch (error) {
                console.error('Error deleting banner:', error);
                showModal('Error', 'Error deleting banner.', 'alert');
            }
        });
    };

    // Initialize Sortable
    new Sortable(document.getElementById('bannerList'), {
        animation: 250,
        handle: '.drag-handle-btn',
        ghostClass: 'sortable-ghost',
        onEnd: function (evt) {
            const newOrder = [];
            const cards = document.querySelectorAll('.banner-card-container');
            cards.forEach(card => {
                const id = card.getAttribute('data-id');
                const banner = banners.find(b => b.id == id);
                newOrder.push(banner);
            });
            banners = newOrder;
            renderPreview();
        }
    });

    // Sync Functionality (API)
    document.getElementById('syncBtn').addEventListener('click', async function () {
        const btn = this;
        const originalText = btn.innerHTML;

        btn.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Saving...';

        try {
            const response = await fetch('/Axis/api/admin/banners/sync', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json'
                },
                body: JSON.stringify({ banners: banners })
            });
            const result = await response.json();

            if (result.success) {
                btn.innerHTML = '<i class="fas fa-check"></i> Synced!';
                btn.style.background = '#4CAF50';

                // Refresh banners to get real IDs for new items
                await fetchBanners();

                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
            } else {
                btn.innerHTML = '<i class="fas fa-times"></i> Error';
                btn.style.background = '#f44336';
                showModal('Sync Failed', result.message, 'alert');
                setTimeout(() => {
                    btn.innerHTML = originalText;
                    btn.style.background = '';
                }, 2000);
            }
        } catch (error) {
            console.error('Error syncing banners:', error);
            btn.innerHTML = '<i class="fas fa-times"></i> Error';
            btn.style.background = '#f44336';
            showModal('Sync Error', 'An error occurred while syncing.', 'alert');
            setTimeout(() => {
                btn.innerHTML = originalText;
                btn.style.background = '';
            }, 2000);
        }
    });

    // Modal Functions
    function showModal(title, message, type, callback = null) {
        const modal = document.getElementById('customModal');
        document.getElementById('modalTitle').textContent = title;
        document.getElementById('modalMessage').textContent = message;

        const footer = document.getElementById('modalFooter');
        footer.innerHTML = ''; // Clear existing buttons

        if (type === 'confirm') {
            const cancelBtn = document.createElement('button');
            cancelBtn.className = 'modal-btn cancel';
            cancelBtn.textContent = 'Cancel';
            cancelBtn.onclick = closeModal;

            const confirmBtn = document.createElement('button');
            confirmBtn.className = 'modal-btn confirm';
            confirmBtn.textContent = 'Confirm';
            confirmBtn.onclick = function () {
                if (callback) callback();
                closeModal();
            };

            footer.appendChild(cancelBtn);
            footer.appendChild(confirmBtn);
        } else {
            // Alert
            const okBtn = document.createElement('button');
            okBtn.className = 'modal-btn confirm';
            okBtn.textContent = 'OK';
            okBtn.onclick = closeModal;
            footer.appendChild(okBtn);
        }

        modal.classList.add('active');
    }

    function closeModal() {
        document.getElementById('customModal').classList.remove('active');
    }

    // Close modal on outside click
    document.getElementById('customModal').addEventListener('click', function (e) {
        if (e.target === this) {
            closeModal();
        }
    });

    // Initial Fetch
    fetchBanners();

</script>

</body>

</html>