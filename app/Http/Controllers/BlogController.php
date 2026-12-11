<?php

namespace App\Http\Controllers;

use App\Models\Post;
use Illuminate\View\View;

class BlogController extends Controller
{
    public function index(): View
    {
        return view('public.blog.index', ['posts' => Post::published()->get()]);
    }

    public function show(Post $post): View
    {
        abort_if(is_null($post->published_at) || $post->published_at->isFuture(), 404);

        return view('public.blog.show', [
            'post' => $post,
            'more' => Post::published()->whereKeyNot($post->id)->take(2)->get(),
        ]);
    }
}
