<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Models\Speciality;
use App\Models\Doctor;
use App\Models\TopCategory;
use App\Models\SiteSetting;
use App\Models\District;
use App\Models\Product; // For future implementation of product section if needed on home

class HomeController extends Controller
{
    /**
     * Show the application dashboard.
     *
     * @return \Illuminate\Contracts\Support\Renderable
     */
    public function index()
    {
        $specialities = Speciality::where('is_active', true)->take(10)->get();
        $searchSpecialities = Speciality::where('is_active', true)->get();
        // Fetch doctors who are approved and have an active user account
        // Initial home list: random specialist doctors (everyone except General Physicians)
        $gpSpecialityIds = $this->gpSpecialityIds();
        $gpSpecialityId = $gpSpecialityIds[0] ?? null;
        $doctors = Doctor::with(['user', 'speciality', 'reviews'])
                         ->where('status', 'approved')
                         ->whereHas('user') // Ensure user exists
                         ->whereNotIn('speciality_id', $gpSpecialityIds)
                         ->inRandomOrder()
                         ->take(4)
                         ->get();

        $productCategories = \App\Models\ProductCategory::with([
                'children' => function ($q) { $q->where('is_active', true)->orderBy('name'); },
                'children.children' => function ($q) { $q->where('is_active', true)->orderBy('name'); },
            ])
            ->whereNull('parent_id')
            ->where('is_active', true)
            ->orderBy('name')
            ->get();

        // Get top categories
        $topCategories = TopCategory::getActiveCategories();

        // Get banner settings
        $bannerSettings = SiteSetting::getByGroup('banner');

        // Get active banners
        $banners = \App\Models\Banner::active()->ordered()->get();

        // Get all districts for search dropdown
        $districts = District::orderBy('name')->get();

        // Get products for homepage grid
        // One random product per category (re-randomized on every page load)
        $randomIds = Product::where('is_active', true)
                          ->whereNotNull('product_category_id')
                          ->inRandomOrder()
                          ->get(['id', 'product_category_id'])
                          ->unique('product_category_id')
                          ->take(4)
                          ->pluck('id');

        $products = Product::whereIn('id', $randomIds)
                          ->with(['category', 'variants'])
                          ->withCount('approvedProductReviews as reviews_count')
                          ->withAvg('approvedProductReviews as rating', 'rating')
                          ->get()
                          ->shuffle();

        // Get active health packages
        $healthPackages = \App\Models\HealthPackage::active()->ordered()->get();

        // Health education courses for the home page (4 on desktop, 2 on mobile)
        $homeCourses = \Modules\Courses\Models\Course::where('is_active', true)
            ->with('instructor')
            ->withCount('lessons')
            ->orderByDesc('is_featured')
            ->latest('id')
            ->take(4)
            ->get();

        // Get live running campaign for homepage
        $homeCampaign = \Modules\Ecommerce\Models\Campaign::active()
            ->where('show_on_homepage', true)
            ->with(['products' => function ($q) {
                $q->where('is_active', true)->take(16);
            }])
            ->latest('id')
            ->first();

        return view('frontend.home', compact(
            'specialities',
            'searchSpecialities',
            'doctors',
            'gpSpecialityId',
            'productCategories',
            'topCategories',
            'bannerSettings',
            'banners',
            'districts',
            'products',
            'healthPackages',
            'homeCourses',
            'homeCampaign'
        ));
    }

    /** All health packages (View All Packages on the home page). */
    public function healthPackages()
    {
        $packages = \App\Models\HealthPackage::active()->ordered()->get();
        if ($packages->isEmpty()) {
            $packages = \App\Models\HealthPackage::demoPackages();
        }

        return view('frontend.health-packages', compact('packages'));
    }

    public function filterDoctors(Request $request)
    {
        $query = Doctor::with(['user', 'speciality', 'area'])
            ->where('status', 'approved')
            ->whereHas('user');

        $speciality = $request->string('speciality')->toString();
        if ($speciality !== '' && $speciality !== 'all') {
            $query->where('speciality_id', (int) $speciality);
        } elseif ($request->string('group')->toString() === 'mbbs') {
            $query->whereIn('speciality_id', $this->gpSpecialityIds());
        } else {
            // Default / "specialist": everyone except General Physicians
            $query->whereNotIn('speciality_id', $this->gpSpecialityIds());
        }

        $search = trim((string) $request->input('search'));
        if ($search !== '') {
            $query->whereHas('user', function ($q) use ($search) {
                $q->where('name', 'like', '%' . $search . '%');
            });
        }

        $doctors = $query->inRandomOrder()->take(4)->get()->map(function ($doctor) {
            return [
                'id' => $doctor->id,
                'name' => $doctor->user->name ?? 'Doctor',
                'profile_image' => $doctor->profile_image ? asset($doctor->profile_image) : asset('assets/img/doctors/doctor-thumb-01.jpg'),
                'pricing' => $doctor->pricing,
                'custom_price' => $doctor->custom_price,
                'speciality' => $doctor->speciality->name ?? 'General',
                'average_rating' => (float) $doctor->average_rating,
                'review_count' => (int) $doctor->review_count,
                'clinic_name' => $doctor->clinic_name,
                'area_name' => $doctor->area->name ?? 'Dhaka',
                'designation' => $doctor->short_designation,
                'location' => $doctor->short_location,
            ];
        });

        return response()->json($doctors);
    }

    /**
     * IDs of the "General Physician" (MBBS / GP) speciality.
     * Always returns at least one value so whereIn / whereNotIn stay valid.
     */
    private function gpSpecialityIds(): array
    {
        $ids = Speciality::where('name', 'like', '%General Physician%')->pluck('id')->all();

        return $ids ?: [0];
    }
}
