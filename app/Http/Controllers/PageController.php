<?php

namespace App\Http\Controllers;

use App\Models\Faq;
use App\Models\GalleryImage;
use App\Models\Post;
use App\Models\Professional;
use App\Models\Promotion;
use App\Models\Specialty;
use Illuminate\View\View;

class PageController extends Controller
{
    public function home(): View
    {
        return view('public.home', [
            'featured' => Specialty::active()->where('is_featured', true)->take(6)->get(),
            'specialtyNames' => Specialty::active()->pluck('name'),
            'professionals' => Professional::active()->with('specialty')->take(4)->get(),
            'promotions' => Promotion::current()->with('specialty')->latest()->take(3)->get(),
            'posts' => Post::published()->take(3)->get(),
            'gallery' => GalleryImage::orderBy('sort')->take(5)->get(),
            'faqs' => Faq::active()->get(),
        ]);
    }

    public function about(): View
    {
        return view('public.about', ['gallery' => GalleryImage::orderBy('sort')->take(3)->get()]);
    }

    public function team(): View
    {
        return view('public.team', [
            'professionals' => Professional::active()->with('specialty')->get(),
        ]);
    }

    public function promotions(): View
    {
        return view('public.promotions', [
            'promotions' => Promotion::current()->with('specialty')->latest()->get(),
        ]);
    }

    public function facilities(): View
    {
        return view('public.facilities', ['gallery' => GalleryImage::orderBy('sort')->get()]);
    }

    public function contact(): View
    {
        return view('public.contact', ['faqs' => Faq::active()->get()]);
    }

    public function appointment(): View
    {
        return view('public.appointment');
    }

    public function privacy(): View
    {
        return view('public.privacy');
    }
}
