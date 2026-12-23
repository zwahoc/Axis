<?php

namespace App\Controllers;

use App\Helpers\Attributes\Route;
use App\Services\ProductServices;


class LandingController
{
    private ProductServices $productServices;

    public function __construct()
    {
        $this->productServices = new ProductServices();
    }

    #[Route('/home', method: 'GET')]
    public function home()
    {
        try {
            $featuredCategories = $this->productServices->getHomeFeaturedCategories(3);
            $trendingProducts = $this->productServices->getHomeTrendingProducts(4);
            $homeBrands = $this->productServices->getHomeBrands(7);

            render('landing/home', compact('featuredCategories', 'trendingProducts', 'homeBrands'));
        } catch (\Throwable $e) {
            error_log('LandingController::home error: ' . $e->getMessage());

            // Hard fallback: render page with empty arrays (view must show placeholders)
            $featuredCategories = [];
            $trendingProducts = [];
            $homeBrands = [];

            render('landing/home', compact('featuredCategories', 'trendingProducts', 'homeBrands'));
        }
    }


}
