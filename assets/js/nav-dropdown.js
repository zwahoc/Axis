/**
 * Header Navigation Dropdowns
 * Mega dropdown menus for Categories and Brands with localStorage caching
 */

(function () {
    'use strict';

    const CACHE_KEY = 'axisNavData';
    const CACHE_DURATION = 60 * 60 * 1000; // 1 hour in milliseconds

    let navData = {
        categories: [],
        brands: []
    };

    /**
     * Get cached data from localStorage
     */
    function getCachedData() {
        try {
            const cached = localStorage.getItem(CACHE_KEY);
            if (!cached) return null;

            const data = JSON.parse(cached);
            const now = Date.now();

            // Check if cache is expired
            if (data.timestamp && (now - data.timestamp) < CACHE_DURATION) {
                return data;
            }

            // Cache expired, remove it
            localStorage.removeItem(CACHE_KEY);
            return null;
        } catch (e) {
            console.error('Error reading nav cache:', e);
            return null;
        }
    }

    /**
     * Save data to localStorage cache
     */
    function setCachedData(categories, brands) {
        try {
            const data = {
                categories: categories,
                brands: brands,
                timestamp: Date.now()
            };
            localStorage.setItem(CACHE_KEY, JSON.stringify(data));
        } catch (e) {
            console.error('Error saving nav cache:', e);
        }
    }

    /**
     * Fetch categories from API
     */
    function fetchCategories() {
        return fetch('/Axis/product/api/available-categories')
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.success && data.payload && data.payload.categories) {
                    return data.payload.categories;
                }
                return [];
            })
            .catch(function (err) {
                console.error('Error fetching categories:', err);
                return [];
            });
    }

    /**
     * Fetch brands from API
     */
    function fetchBrands() {
        return fetch('/Axis/product/api/available-brands')
            .then(function (response) { return response.json(); })
            .then(function (data) {
                if (data.success && data.payload && data.payload.brands) {
                    return data.payload.brands;
                }
                return [];
            })
            .catch(function (err) {
                console.error('Error fetching brands:', err);
                return [];
            });
    }

    /**
     * Load navigation data (from cache or API)
     */
    function loadNavData() {
        // Check cache first
        const cached = getCachedData();
        if (cached) {
            navData.categories = cached.categories || [];
            navData.brands = cached.brands || [];
            renderDropdowns();
            return;
        }

        // Fetch from API
        Promise.all([fetchCategories(), fetchBrands()])
            .then(function (results) {
                navData.categories = results[0] || [];
                navData.brands = results[1] || [];

                // Cache the data
                setCachedData(navData.categories, navData.brands);

                // Render dropdowns
                renderDropdowns();
            });
    }

    /**
     * Render dropdown content for Categories
     */
    function renderCategoriesDropdown() {
        const container = document.getElementById('navCategoriesDropdown');
        if (!container) return;

        if (navData.categories.length === 0) {
            container.innerHTML = `
                <div style="padding: 30px; text-align: center; color: #757575;">
                    <i class="fas fa-folder-open" style="font-size: 24px; margin-bottom: 10px; opacity: 0.5;"></i>
                    <p style="margin: 0;">No categories available</p>
                </div>
            `;
            return;
        }

        let html = '<div class="mega-dropdown-grid">';

        navData.categories.forEach(function (category) {
            const name = category.Name || category.name || 'Category';
            const id = category.CategoryID || category.id || 0;

            html += `
                <a href="/Axis/products?category_id=${id}" class="mega-dropdown-item">
                    <i class="fas fa-dumbbell"></i>
                    <span>${escapeHtml(name)}</span>
                </a>
            `;
        });

        html += '</div>';
        html += `
            <div class="mega-dropdown-footer">
                <a href="/Axis/products" class="mega-dropdown-view-all">
                    View All Products <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        `;

        container.innerHTML = html;
    }

    /**
     * Render dropdown content for Brands
     */
    function renderBrandsDropdown() {
        const container = document.getElementById('navBrandsDropdown');
        if (!container) return;

        if (navData.brands.length === 0) {
            container.innerHTML = `
                <div style="padding: 30px; text-align: center; color: #757575;">
                    <i class="fas fa-building" style="font-size: 24px; margin-bottom: 10px; opacity: 0.5;"></i>
                    <p style="margin: 0;">No brands available</p>
                </div>
            `;
            return;
        }

        let html = '<div class="mega-dropdown-grid">';

        navData.brands.forEach(function (brand) {
            const name = brand.Name || brand.name || 'Brand';
            const id = brand.BrandID || brand.id || 0;

            html += `
                <a href="/Axis/products?brand_id=${id}" class="mega-dropdown-item">
                    <i class="fas fa-dumbbell"></i>
                    <span>${escapeHtml(name)}</span>
                </a>
            `;
        });

        html += '</div>';
        html += `
            <div class="mega-dropdown-footer">
                <a href="/Axis/products" class="mega-dropdown-view-all">
                    View All Products <i class="fas fa-arrow-right"></i>
                </a>
            </div>
        `;

        container.innerHTML = html;
    }

    /**
     * Render all dropdowns
     */
    function renderDropdowns() {
        renderCategoriesDropdown();
        renderBrandsDropdown();
    }

    /**
     * Escape HTML to prevent XSS
     */
    function escapeHtml(text) {
        const div = document.createElement('div');
        div.textContent = text;
        return div.innerHTML;
    }

    /**
     * Setup hover events for dropdowns
     */
    function setupHoverEvents() {
        const navItems = document.querySelectorAll('.nav-dropdown-trigger');

        navItems.forEach(function (item) {
            const dropdown = item.querySelector('.mega-dropdown');
            if (!dropdown) return;

            let hideTimeout = null;

            // Show on mouseenter
            item.addEventListener('mouseenter', function () {
                if (hideTimeout) {
                    clearTimeout(hideTimeout);
                    hideTimeout = null;
                }
                // Hide other dropdowns
                document.querySelectorAll('.mega-dropdown').forEach(function (d) {
                    d.classList.remove('show');
                });
                dropdown.classList.add('show');
            });

            // Hide on mouseleave with delay
            item.addEventListener('mouseleave', function () {
                hideTimeout = setTimeout(function () {
                    dropdown.classList.remove('show');
                }, 150);
            });
        });
    }

    /**
     * Initialize navigation dropdowns
     */
    function init() {
        loadNavData();
        setupHoverEvents();
    }

    // Auto-init when DOM is ready
    document.addEventListener('DOMContentLoaded', init);

    // Expose for manual refresh if needed
    window.NavDropdowns = {
        refresh: function () {
            localStorage.removeItem(CACHE_KEY);
            loadNavData();
        }
    };
})();
