<?php

namespace App\Livewire\Front;

use App\Models\BlogPost;
use App\Support\CachedTaxonomy;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.front')]
#[Title('Knowledge Hub & Professional Blog')]
class BlogIndex extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    #[Url]
    public string $search = '';

    #[Url]
    public string $category = '';

    #[Url]
    public string $tag = '';

    public function updated(): void
    {
        $this->resetPage();
    }

    public function render(): View
    {
        $posts = BlogPost::query()
            ->select(['id', 'author_id', 'blog_category_id', 'title', 'slug', 'excerpt', 'featured_image_path', 'published_at'])
            ->with(['author:id,name', 'category:id,name,slug', 'tags:id,name,slug'])
            ->published()
            ->when($this->search !== '', function ($q): void {
                $q->where(function ($sub): void {
                    $sub->where('title', 'like', '%'.$this->search.'%')
                        ->orWhere('excerpt', 'like', '%'.$this->search.'%');
                });
            })
            ->when($this->category !== '', fn ($q) => $q->whereHas('category', fn ($c) => $c->where('slug', $this->category)))
            ->when($this->tag !== '', fn ($q) => $q->whereHas('tags', fn ($t) => $t->where('slug', $this->tag)))
            ->latest('published_at')
            ->paginate(9);

        $categories = CachedTaxonomy::blogCategories();
        $tags = CachedTaxonomy::blogTags();

        return view('livewire.front.blog-index', compact('posts', 'categories', 'tags'));
    }
}
