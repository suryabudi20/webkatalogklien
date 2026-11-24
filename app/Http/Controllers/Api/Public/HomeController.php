<?php

namespace App\Http\Controllers\Api\Public;

use App\Http\Controllers\Controller;
use App\Models\CompanyProfile;
use App\Models\Product;
use App\Models\WebsiteSetting;
use App\Models\WhyChooseUs;
use App\Models\Testimonial;
use Illuminate\Http\JsonResponse;

class HomeController extends Controller
{
    public function index(): JsonResponse
    {
        $settings = WebsiteSetting::pluck('value', 'key');
        $company = CompanyProfile::first();
        $whyChooseUs = WhyChooseUs::where('is_active', true)->orderBy('sort_order', 'asc')->get();
        $testimonials = Testimonial::where('is_published', true)->orderBy('sort_order', 'asc')->get();
        
        $featuredProducts = Product::with(['category', 'primaryImage'])
            ->where('status', 'published')
            ->where('is_featured', true)
            ->take(6)
            ->get();

        return response()->json([
            'success' => true,
            'message' => 'Homepage data retrieved successfully',
            'data' => [
                'settings' => $settings,
                'company' => $company,
                'why_choose_us' => $whyChooseUs,
                'testimonials' => $testimonials,
                'featured_products' => $featuredProducts,
            ]
        ]);
    }
}
