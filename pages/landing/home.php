<?php
require_once __DIR__ . '/../../config/config.php';
require_once __DIR__ . '/../includes/header.php';
?>

<!-- Swiper CSS -->
<link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.css" />

<style>
    /* Swiper Container */
    .swiper {
        width: 100%;
        height: 600px;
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

    /* Slide Content */
    .slide-content {
        position: relative;
        z-index: 2;
        text-align: left;
        color: #fff;
        max-width: 650px;
        padding: 0 0 0 8%;
        opacity: 0;
        transform: translateY(30px);
    }

    .slide-content.animate {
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
        font-size: 72px;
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

    /* Responsive Adjustments */
    @media (max-width: 768px) {
        .swiper {
            height: 500px;
        }

        .slide-title {
            font-size: 48px;
            letter-spacing: -2px;
        }

        .slide-description {
            font-size: 16px;
        }

        .slide-content {
            padding: 0 5%;
        }

        .swiper-button-next,
        .swiper-button-prev {
            width: 45px;
            height: 45px;
        }

        .swiper-button-next:after,
        .swiper-button-prev:after {
            font-size: 16px;
        }
    }
</style>

<!-- Hero Section - Swiper Carousel -->
<section
    style="padding: 0; margin-bottom: 80px; position: relative; width: 100vw; margin-left: calc(-50vw + 50%); margin-right: calc(-50vw + 50%);">
    <div class="swiper mySwiper">
        <div class="swiper-wrapper" id="heroSwiperWrapper">
            <!-- Slides will be injected here by JS -->
            <div class="swiper-slide"
                style="background-color: #f5f5f5; display: flex; justify-content: center; align-items: center;">
                <p style="color: #333;">Loading Banners...</p>
            </div>
        </div>
        <div class="swiper-pagination"></div>
        <div class="swiper-button-next"></div>
        <div class="swiper-button-prev"></div>
    </div>
</section>

<!-- Main Content Wrapper -->
<div class="content-wrapper">

    <!-- Featured Categories - Grid Layout -->
    <section style="margin-bottom: 100px;">
        <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
            <h2 style="font-size: 28px; 
                       font-weight: 900; 
                       color: #000000; 
                       text-transform: uppercase; 
                       letter-spacing: 1px;
                       margin: 0;">
                Featured
            </h2>
            <a href="/Axis/products" style="color: #000000; 
                                           text-decoration: none; 
                                           font-weight: 700; 
                                           font-size: 14px; 
                                           text-transform: uppercase; 
                                           letter-spacing: 1px;" onmouseover="this.style.opacity='0.6'"
                onmouseout="this.style.opacity='1'">
                View All →
            </a>
        </div>
        <div class="row g-3">
            <?php
            $fallbackImage = '/Axis/assets/images/Axis_Default_Img.png';
            $categoryGradients = [
                'rgba(0,0,0,0.7)',
                'rgba(255,0,0,0.7)',
                'rgba(0,0,0,0.7)',
            ];

            if (!empty($featuredCategories)):
                foreach ($featuredCategories as $index => $category):
                    $gradient = $categoryGradients[$index % count($categoryGradients)];
                    $imageUrl = !empty($category['image_url']) ? $category['image_url'] : $fallbackImage;
                    ?>
                    <div class="col-md-4 animate-fade-in" style="animation-delay: <?= $index * 0.1 ?>s;">
                        <a href="<?= htmlspecialchars($category['link']) ?>" style="text-decoration: none; display: block;">
                            <div style="background: url('<?= htmlspecialchars($imageUrl) ?>'); 
                                background-size: cover;
                                background-position: center;
                                padding: 0; 
                                cursor: pointer; 
                                transition: all 0.3s ease; 
                                position: relative; 
                                overflow: hidden; 
                                height: 400px; 
                                display: flex; 
                                flex-direction: column; 
                                justify-content: flex-end;" onmouseover="this.style.transform='scale(1.02)'"
                                onmouseout="this.style.transform='scale(1)'">
                                <div style="padding: 40px 30px; 
                                    background: linear-gradient(to top, <?= $gradient ?> 0%, transparent 100%);">
                                    <h3 style="color: #ffffff; 
                                       font-size: 32px; 
                                       font-weight: 900; 
                                       margin-bottom: 10px; 
                                       text-transform: uppercase;">
                                        <?= htmlspecialchars($category['CategoryName']) ?>
                                    </h3>
                                    <span style="color: #ffffff; 
                                         font-weight: 700; 
                                         font-size: 14px; 
                                         display: inline-block; 
                                         border-bottom: 2px solid #ffffff; 
                                         padding-bottom: 2px; 
                                         text-transform: uppercase; 
                                         letter-spacing: 1px;">
                                        Shop Now
                                    </span>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php
                endforeach;
            else:
                ?>
                <!-- Fallback: No categories available -->
                <div class="col-12 text-center" style="padding: 60px 0; color: #757575;">
                    <i class="fas fa-folder-open" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p style="margin: 0;">No featured categories available</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Featured Products -->
    <section style="margin-bottom: 100px;">
        <div style="display: flex; 
                    justify-content: space-between; 
                    align-items: center; 
                    margin-bottom: 40px;">
            <h2 style="font-size: 28px; 
                       font-weight: 900; 
                       color: #000000; 
                       text-transform: uppercase; 
                       letter-spacing: 1px; 
                       margin: 0;">
                Trending Now
            </h2>
            <a href="/Axis/products" style="color: #000000; 
                                           text-decoration: none; 
                                           font-weight: 700; 
                                           font-size: 14px; 
                                           text-transform: uppercase; 
                                           letter-spacing: 1px;" onmouseover="this.style.opacity='0.6'"
                onmouseout="this.style.opacity='1'">
                View All →
            </a>
        </div>
        <div class="row g-4">
            <?php
            $fallbackImage = '/Axis/assets/images/Axis_Default_Img.png';

            if (!empty($trendingProducts)):
                foreach ($trendingProducts as $index => $product):
                    $imageUrl = !empty($product['image_url']) ? $product['image_url'] : $fallbackImage;

                    // Format price display
                    $priceDisplay = '';
                    if ($product['MinPrice'] !== null) {
                        if ($product['MinPrice'] == $product['MaxPrice'] || $product['MaxPrice'] === null) {
                            $priceDisplay = 'RM ' . number_format($product['MinPrice'], 2);
                        } else {
                            $priceDisplay = 'RM ' . number_format($product['MinPrice'], 2) . ' - ' . number_format($product['MaxPrice'], 2);
                        }
                    }
                    ?>
                    <div class="col-md-3 animate-fade-in" style="animation-delay: <?= $index * 0.1 ?>s;">
                        <a href="<?= htmlspecialchars($product['link']) ?>" style="text-decoration: none; display: block;">
                            <div style="background: #ffffff; 
                                transition: all 0.3s ease; 
                                cursor: pointer;" onmouseover="this.style.transform='translateY(-8px)'"
                                onmouseout="this.style.transform='translateY(0)'">
                                <div style="background-image: url('<?= htmlspecialchars($imageUrl) ?>'); 
                                    background-size: cover; 
                                    background-position: center;
                                    padding: 40px; 
                                    margin-bottom: 20px; 
                                    display: flex; 
                                    align-items: center; 
                                    justify-content: center; 
                                    min-height: 280px;">
                                </div>
                                <div style="padding: 0 10px 20px 10px;">
                                    <?php if (!empty($product['BrandName'])): ?>
                                        <p style="color: #ff0000; 
                                      font-size: 13px; 
                                      font-weight: 700; 
                                      margin-bottom: 8px; 
                                      text-transform: uppercase; 
                                      letter-spacing: 1px;">
                                            <?= htmlspecialchars($product['BrandName']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <h4 style="font-size: 16px; 
                                       font-weight: 700; 
                                       color: #000000; 
                                       margin-bottom: 4px;">
                                        <?= htmlspecialchars($product['Name']) ?>
                                    </h4>
                                    <?php if (!empty($product['CategoryName'])): ?>
                                        <p style="color: #757575; 
                                      font-size: 14px; 
                                      margin-bottom: 12px;">
                                            <?= htmlspecialchars($product['CategoryName']) ?>
                                        </p>
                                    <?php endif; ?>
                                    <?php if ($priceDisplay): ?>
                                        <p style="font-size: 16px; 
                                      font-weight: 700; 
                                      color: #000000;">
                                            <?= $priceDisplay ?>
                                        </p>
                                    <?php endif; ?>
                                </div>
                            </div>
                        </a>
                    </div>
                    <?php
                endforeach;
            else:
                ?>
                <!-- Fallback: No products available -->
                <div class="col-12 text-center" style="padding: 60px 0; color: #757575;">
                    <i class="fas fa-box-open" style="font-size: 48px; margin-bottom: 15px; opacity: 0.5;"></i>
                    <p style="margin: 0;">No trending products available</p>
                </div>
            <?php endif; ?>
        </div>
    </section>

    <!-- Top Brands -->
    <section
        style="margin-bottom: 100px; background: #f5f5f5; padding: 60px 0; margin-left: calc(-50vw + 50%); margin-right: calc(-50vw + 50%); width: 100vw;">
        <div class="content-wrapper">
            <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 40px;">
                <h2 style="font-size: 28px; 
                           font-weight: 900; 
                           color: #000000; 
                           text-transform: uppercase; 
                           letter-spacing: 1px;
                           margin: 0;">
                    Shop by Brand
                </h2>
                <a href="/Axis/products" style="color: #000000; 
                                               text-decoration: none; 
                                               font-weight: 700; 
                                               font-size: 14px; 
                                               text-transform: uppercase; 
                                               letter-spacing: 1px;" onmouseover="this.style.opacity='0.6'"
                    onmouseout="this.style.opacity='1'">
                    View All →
                </a>
            </div>
            <div
                style="display: flex; gap: 20px; overflow-x: auto; padding-bottom: 10px; scroll-snap-type: x mandatory;">
                <?php
                $fallbackImage = '/Axis/assets/images/Axis_Default_Img.png';

                if (!empty($homeBrands)):
                    foreach ($homeBrands as $index => $brand):
                        $imageUrl = !empty($brand['image_url']) ? $brand['image_url'] : $fallbackImage;
                        ?>
                        <a href="<?= htmlspecialchars($brand['link']) ?>"
                            style="text-decoration: none; display: block; flex: 0 0 auto; scroll-snap-align: start;">
                            <div style="width: 180px; 
                                        background: #ffffff; 
                                        overflow: hidden;
                                        transition: all 0.3s ease; 
                                        cursor: pointer;
                                        box-shadow: 0 2px 10px rgba(0,0,0,0.08);"
                                onmouseover="this.style.transform='translateY(-5px)'; this.style.boxShadow='0 10px 30px rgba(0,0,0,0.15)';"
                                onmouseout="this.style.transform='translateY(0)'; this.style.boxShadow='0 2px 10px rgba(0,0,0,0.08)';">
                                <div style="width: 180px; height: 180px; overflow: hidden; background: #fff;">
                                    <img src="<?= htmlspecialchars($imageUrl) ?>"
                                        alt="<?= htmlspecialchars($brand['BrandName']) ?>"
                                        style="width: 100%; height: 100%; object-fit: cover; transition: transform 0.3s ease;"
                                        onmouseover="this.style.transform='scale(1.05)';"
                                        onmouseout="this.style.transform='scale(1)';">
                                </div>
                                <div style="padding: 15px; background: #000000;">
                                    <h4 style="font-size: 13px; 
                                               font-weight: 800; 
                                               color: #ffffff; 
                                               margin: 0;
                                               text-transform: uppercase;
                                               letter-spacing: 1px;
                                               text-align: center;
                                               white-space: nowrap;
                                               overflow: hidden;
                                               text-overflow: ellipsis;">
                                        <?= htmlspecialchars($brand['BrandName']) ?>
                                    </h4>
                                </div>
                            </div>
                        </a>
                        <?php
                    endforeach;
                else:
                    ?>
                    <!-- Fallback: No brands available -->
                    <div style="width: 100%; text-align: center; padding: 40px 0; color: #757575;">
                        <i class="fas fa-building" style="font-size: 36px; margin-bottom: 10px; opacity: 0.5;"></i>
                        <p style="margin: 0;">No brands available</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </section>

    <!-- Why Choose AXIS -->
    <section style="background: #000000; 
                    padding: 80px 60px; 
                    margin: 0 -30px 100px -30px;">
        <div class="row align-items-center">
            <div class="col-md-6">
                <h2 style="font-size: 48px; 
                           font-weight: 900; 
                           color: #ffffff; 
                           margin-bottom: 30px; 
                           line-height: 1.2; 
                           text-transform: uppercase;">
                    Gear Up<br>For Greatness
                </h2>
                <p style="font-size: 16px; 
                          color: #757575; 
                          line-height: 1.8; 
                          margin-bottom: 40px; 
                          max-width: 500px;">
                    From home gyms to commercial fitness centers, we supply professional-grade equipment built to push
                    your limits and transform your training.
                </p>
                <div class="row g-4">
                    <div class="col-6">
                        <div style="border: 1px solid #333333; 
                                    padding: 30px;
                                    height: 180px; 
                                    transition: all 0.3s ease;" onmouseover="this.style.borderColor='#ffffff'"
                            onmouseout="this.style.borderColor='#333333'">
                            <i class="fas fa-dumbbell" style="font-size: 32px; 
                                                              color: #ff0000; 
                                                              margin-bottom: 15px;"></i>
                            <h4 style="color: #ffffff; 
                                       font-size: 16px; 
                                       font-weight: 700; 
                                       margin-bottom: 8px; 
                                       text-transform: uppercase;">
                                Pro Grade
                            </h4>
                            <p style="color: #757575; 
                                      font-size: 13px; 
                                      line-height: 1.6;">
                                Commercial-quality equipment for serious athletes
                            </p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div style="border: 1px solid #333333; 
                                    padding: 30px;
                                    height: 180px; 
                                    transition: all 0.3s ease;" onmouseover="this.style.borderColor='#ffffff'"
                            onmouseout="this.style.borderColor='#333333'">
                            <i class="fas fa-shield-alt" style="font-size: 32px; 
                                                                 color: #ff0000; 
                                                                 margin-bottom: 15px;"></i>
                            <h4 style="color: #ffffff; 
                                       font-size: 16px; 
                                       font-weight: 700; 
                                       margin-bottom: 8px; 
                                       text-transform: uppercase;">
                                Built to Last
                            </h4>
                            <p style="color: #757575; 
                                      font-size: 13px; 
                                      line-height: 1.6;">
                                Heavy-duty steel construction with lifetime warranty
                            </p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div style="border: 1px solid #333333; 
                                    padding: 30px;
                                    height: 180px; 
                                    transition: all 0.3s ease;" onmouseover="this.style.borderColor='#ffffff'"
                            onmouseout="this.style.borderColor='#333333'">
                            <i class="fas fa-truck" style="font-size: 32px; 
                                                           color: #ff0000; 
                                                           margin-bottom: 15px;"></i>
                            <h4 style="color: #ffffff; 
                                       font-size: 16px; 
                                       font-weight: 700; 
                                       margin-bottom: 8px; 
                                       text-transform: uppercase;">
                                Fast Delivery
                            </h4>
                            <p style="color: #757575; 
                                      font-size: 13px; 
                                      line-height: 1.6;">
                                Free shipping on orders over RM500
                            </p>
                        </div>
                    </div>
                    <div class="col-6">
                        <div style="border: 1px solid #333333; 
                                    padding: 30px;
                                    height: 180px; 
                                    transition: all 0.3s ease;" onmouseover="this.style.borderColor='#ffffff'"
                            onmouseout="this.style.borderColor='#333333'">
                            <i class="fas fa-headset" style="font-size: 32px; 
                                                             color: #ff0000; 
                                                             margin-bottom: 15px;"></i>
                            <h4 style="color: #ffffff; 
                                       font-size: 16px; 
                                       font-weight: 700; 
                                       margin-bottom: 8px; 
                                       text-transform: uppercase;">
                                Expert Support
                            </h4>
                            <p style="color: #757575; 
                                      font-size: 13px; 
                                      line-height: 1.6;">
                                Fitness consultants ready to help you choose
                            </p>
                        </div>
                    </div>
                </div>
            </div>
            <div class="col-md-6 text-center">
                <i class="fas fa-dumbbell" style="font-size: 280px; 
                                               color: #111111;
                                               transform: rotate(-15deg);"></i>
            </div>
        </div>
    </section>

</div>

<?php include __DIR__ . '/../includes/footer.php'; ?>

<!-- Swiper JS -->
<script src="https://cdn.jsdelivr.net/npm/swiper@11/swiper-bundle.min.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', async function () {
        try {
            const response = await fetch('/Axis/api/banners');
            const result = await response.json();

            if (result.success && result.data.length > 0) {
                const wrapper = document.getElementById('heroSwiperWrapper');
                wrapper.innerHTML = result.data.map(banner => `
                    <div class="swiper-slide" style="background-image: url('${banner.image}')">
                        <div class="slide-content">
                            <div class="slide-title">${banner.title}</div>
                            <div class="slide-description">${banner.description}</div>
                            <a href="${banner.button_link || '#'}" class="slide-btn">${banner.button_text || 'Shop Now'}</a>
                        </div>
                    </div>
                `).join('');

                // Initialize Swiper
                const swiper = new Swiper(".mySwiper", {
                    spaceBetween: 0,
                    effect: 'fade',
                    fadeEffect: {
                        crossFade: true
                    },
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
                        init: function () {
                            // Animate first slide
                            const activeSlide = this.slides[this.activeIndex];
                            const content = activeSlide.querySelector('.slide-content');
                            if (content) content.classList.add('animate');
                        },
                        slideChangeTransitionStart: function () {
                            // Reset animations
                            this.slides.forEach(slide => {
                                const content = slide.querySelector('.slide-content');
                                if (content) content.classList.remove('animate');
                            });
                        },
                        slideChangeTransitionEnd: function () {
                            // Animate active slide
                            const activeSlide = this.slides[this.activeIndex];
                            const content = activeSlide.querySelector('.slide-content');
                            if (content) content.classList.add('animate');
                        }
                    }
                });
            } else {
                // Fallback if no banners
                document.getElementById('heroSwiperWrapper').innerHTML = `
                    <div class="swiper-slide" style="background-color: #f5f5f5; display: flex; justify-content: center; align-items: center; height: 600px;">
                        <div class="text-center">
                            <h1 style="font-size: 48px; font-weight: 900; margin-bottom: 20px;">WELCOME TO AXIS</h1>
                            <p style="font-size: 18px; color: #777;">Premium Gym Equipment</p>
                        </div>
                    </div>
                `;
            }
        } catch (error) {
            console.error('Error loading banners:', error);
        }
    });
</script>