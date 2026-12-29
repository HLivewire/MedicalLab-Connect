<?php

namespace App\Livewire\Professional;

use App\Enums\BlogPostStatus;
use App\Models\BlogPost;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Str;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.dashboard')]
#[Title('My Blog Articles')]
class MyArticles extends Component
{
    public ?int $editingId = null;

    public string $title = '';

    public ?int $blog_category_id = null;

    public string $excerpt = '';

    public string $content = '';

    /** @var list<int> */
    public array $selectedTags = [];

    public bool $showForm = false;

    public function createNew(): void
    {
        $this->reset(['editingId', 'title', 'blog_category_id', 'excerpt', 'content', 'selectedTags']);
        $this->showForm = true;
    }

    public function edit(int $id): void
    {
        $post = auth()->user()->blogPosts()->with('tags')->where('id', $id)->firstOrFail();
        $this->editingId = $post->id;
        $this->title = $post->title;
        $this->blog_category_id = $post->blog_category_id;
        $this->excerpt = (string) $post->excerpt;
        $this->content = $post->content;
        $this->selectedTags = $post->tags->pluck('id')->map(fn ($t) => (int) $t)->all();
        $this->showForm = true;
    }

    public function save(string $targetStatus = 'pending_review'): void
    {
        $this->validate([
            'title' => ['required', 'string', 'min:8', 'max:255'],
            'blog_category_id' => ['required', 'exists:blog_categories,id'],
            'excerpt' => ['required', 'string', 'max:400'],
            'content' => ['required', 'string', 'min:50'],
            'selectedTags' => ['array'],
        ]);

        $status = $targetStatus === 'draft' ? BlogPostStatus::Draft : BlogPostStatus::PendingReview;

        if ($this->editingId) {
            $post = auth()->user()->blogPosts()->where('id', $this->editingId)->firstOrFail();
            $post->update([
                'blog_category_id' => $this->blog_category_id,
                'title' => $this->title,
                'excerpt' => $this->excerpt,
                'content' => $this->content,
                'status' => $status,
                'rejection_reason' => null,
            ]);
        } else {
            $post = BlogPost::create([
                'author_id' => auth()->id(),
                'blog_category_id' => $this->blog_category_id,
                'title' => $this->title,
                'slug' => Str::slug($this->title).'-'.Str::lower(Str::random(5)),
                'excerpt' => $this->excerpt,
                'content' => $this->content,
                'featured_image_path' => 'front/uploads/post_1767608186.png',
                'status' => $status,
            ]);
        }

        $post->tags()->sync($this->selectedTags);

        Cache::forget('admin_nav_badges');
        $this->showForm = false;
        $this->reset(['editingId', 'title', 'blog_category_id', 'excerpt', 'content', 'selectedTags']);
        $this->dispatch('notify', message: $status === BlogPostStatus::Draft ? 'Article saved as draft.' : 'Article submitted for editorial review!');
    }

    public function deletePost(int $id): void
    {
        auth()->user()->blogPosts()->where('id', $id)->delete();
        Cache::forget('admin_nav_badges');
        $this->dispatch('notify', message: 'Article deleted.');
    }

    public function render(): View
    {
        $posts = auth()->user()->blogPosts()->with('category')->latest()->get();
        $categories = CachedTaxonomy::blogCategories();
        $tags = CachedTaxonomy::blogTags();

        return view('livewire.professional.my-articles', compact('posts', 'categories', 'tags'));
    }
}
