<?php

namespace App\Http\Controllers;

use App\Enums\ComplaintStatus;
use App\Enums\LicenseStatus;
use App\Models\BlogPost;
use App\Models\Complaint;
use App\Models\Institution;
use App\Models\JobVacancy;
use App\Models\ProfessionalLicense;
use App\Models\ProfessionalProfile;
use App\Models\Specialization;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

class PublicSiteController extends Controller
{
    public function home(): View
    {
        $featuredProfessionals = ProfessionalProfile::query()
            ->select(['id', 'user_id', 'slug', 'cadre', 'gender', 'profile_photo_path', 'region_id', 'is_verified', 'created_at'])
            ->with([
                'user:id,name',
                'region:id,name',
            ])
            ->publicVisible()
            ->orderByDesc('is_verified')
            ->latest()
            ->take(4)
            ->get();

        $latestPosts = BlogPost::query()
            ->select(['id', 'author_id', 'blog_category_id', 'title', 'slug', 'excerpt', 'featured_image_path', 'published_at'])
            ->with([
                'author:id,name',
                'category:id,name,slug',
            ])
            ->published()
            ->latest('published_at')
            ->take(3)
            ->get();

        $stats = Cache::remember('home_public_stats', 60, fn (): array => [
            'professionals' => ProfessionalProfile::count(),
            'verified_institutions' => Institution::verified()->count(),
            'active_jobs' => JobVacancy::published()->count(),
            'active_licenses' => ProfessionalLicense::where('status', LicenseStatus::Active)->count(),
        ]);

        return view('front.home', compact('featuredProfessionals', 'latestPosts', 'stats'));
    }

    public function specializations(): View
    {
        $specializations = Specialization::query()
            ->withCount(['professionalProfiles', 'jobVacancies'])
            ->orderBy('name')
            ->get();

        return view('front.specializations', compact('specializations'));
    }

    public function institutions(): View
    {
        $institutions = Institution::query()
            ->with(['region'])
            ->withCount('jobVacancies')
            ->verified()
            ->latest()
            ->paginate(9);

        return view('front.institutions', compact('institutions'));
    }

    public function contact(): View
    {
        return view('front.contact');
    }

    public function submitContact(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'email' => ['required', 'email', 'max:255'],
            'category' => ['required', 'string', 'max:80'],
            'title' => ['required', 'string', 'max:255'],
            'description' => ['required', 'string', 'min:10', 'max:3000'],
        ]);

        Complaint::create([
            'reporter_id' => $request->user()?->id,
            'reporter_name' => $validated['name'],
            'reporter_email' => $validated['email'],
            'subject_type' => 'general',
            'category' => $validated['category'],
            'title' => $validated['title'],
            'description' => $validated['description'],
            'status' => ComplaintStatus::Open,
        ]);

        return back()->with('success', 'Thank you! Your inquiry or complaint has been logged and our administration team will respond shortly.');
    }

    public function privacy(): View
    {
        return view('front.privacy');
    }

    public function terms(): View
    {
        return view('front.terms');
    }
}
