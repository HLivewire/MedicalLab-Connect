<?php

namespace App\Livewire\Admin;

use App\Enums\BlogPostStatus;
use App\Enums\CommentStatus;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\Cache;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Blog & Comment Moderation')]
class BlogModeration extends Component
{
    use WithPagination;

    protected string $paginationTheme = 'bootstrap';

    public string $tab = 'posts';

    public string $search = '';

    public ?int $rejectingPostId = null;

    public string $rejectionReason = '';

    public function updatedSearch(): void
    {
        $this->resetPage('postPage');
        $this->resetPage('commentPage');
    }

    public function updatedTab(): void
    {
        $this->resetPage('postPage');
        $this->resetPage('commentPage');
    }

    public function publishPost(int $id): void
    {
        $post = BlogPost::with('author')->findOrFail($id);
        $post->update([
            'status' => BlogPostStatus::Published,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'published_at' => $post->published_at ?? now(),
            'rejection_reason' => null,
        ]);

        Cache::forget('admin_nav_badges');
        Cache::forget('taxonomy_blog_categories_v2');

        if ($post->author) {
            $post->author->notify(new VerificationStatusNotification(
                'Blog Article Published',
                "Your article \"{$post->title}\" has been approved and published on the Knowledge Hub.",
                route('blog.show', $post->slug),
                'ok'
            ));
        }

        $this->dispatch('notify', message: 'Article approved and published.');
    }

    public function startRejectPost(int $id): void
    {
        $this->rejectingPostId = $id;
        $this->rejectionReason = '';
    }

    public function rejectPost(): void
    {
        $this->validate(['rejectionReason' => ['required', 'string', 'min:5', 'max:500']]);

        $post = BlogPost::with('author')->findOrFail($this->rejectingPostId);
        $post->update([
            'status' => BlogPostStatus::Rejected,
            'reviewed_by' => auth()->id(),
            'reviewed_at' => now(),
            'rejection_reason' => $this->rejectionReason,
        ]);

        Cache::forget('admin_nav_badges');
        Cache::forget('taxonomy_blog_categories_v2');

        if ($post->author) {
            $post->author->notify(new VerificationStatusNotification(
                'Blog Article Needs Revision',
                "Your article \"{$post->title}\" was returned by editorial review: {$this->rejectionReason}",
                route('professional.articles'),
                'er'
            ));
        }

        $this->rejectingPostId = null;
        $this->rejectionReason = '';
        $this->dispatch('notify', message: 'Article rejected with feedback.');
    }

    public function moderateComment(int $id, string $decision): void
    {
        $comment = BlogComment::findOrFail($id);
        $comment->update([
            'status' => $decision === 'approved' ? CommentStatus::Approved : CommentStatus::Rejected,
            'moderated_by' => auth()->id(),
            'moderated_at' => now(),
        ]);

        Cache::forget('admin_nav_badges');

        $this->dispatch('notify', message: 'Comment moderation saved.');
    }

    public function deletePost(int $id): void
    {
        BlogPost::findOrFail($id)->delete();
        Cache::forget('admin_nav_badges');
        Cache::forget('taxonomy_blog_categories_v2');
        $this->dispatch('notify', message: 'Blog article deleted.');
    }

    public function deleteComment(int $id): void
    {
        BlogComment::findOrFail($id)->delete();
        Cache::forget('admin_nav_badges');
        $this->dispatch('notify', message: 'Comment deleted.');
    }

    public function render(): View
    {
        $term = trim($this->search);

        $posts = BlogPost::query()
            ->with(['author', 'category'])
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('title', 'like', '%'.$term.'%')
                        ->orWhereHas('author', fn ($a) => $a->where('name', 'like', '%'.$term.'%'));
                });
            })
            ->latest()
            ->paginate(12, ['*'], 'postPage');

        $comments = BlogComment::query()
            ->with(['post', 'user'])
            ->when($term !== '', function ($q) use ($term): void {
                $q->where(function ($sub) use ($term): void {
                    $sub->where('body', 'like', '%'.$term.'%')
                        ->orWhereHas('user', fn ($u) => $u->where('name', 'like', '%'.$term.'%'))
                        ->orWhereHas('post', fn ($p) => $p->where('title', 'like', '%'.$term.'%'));
                });
            })
            ->latest()
            ->paginate(15, ['*'], 'commentPage');

        return view('livewire.admin.blog-moderation', compact('posts', 'comments'));
    }
}
