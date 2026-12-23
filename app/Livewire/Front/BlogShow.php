<?php

namespace App\Livewire\Front;

use App\Enums\BlogPostStatus;
use App\Enums\CommentStatus;
use App\Models\BlogComment;
use App\Models\BlogPost;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.front')]
class BlogShow extends Component
{
    public BlogPost $post;

    public string $commentBody = '';

    public function mount(string $slug): void
    {
        $this->post = BlogPost::query()
            ->with(['author.professionalProfile', 'category', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        if ($this->post->status !== BlogPostStatus::Published && auth()->id() !== $this->post->author_id && ! auth()->user()?->isAdmin()) {
            abort(404);
        }

        $this->post->increment('views_count');
    }

    public function postComment(): void
    {
        if (! auth()->check()) {
            return;
        }

        $this->validate([
            'commentBody' => ['required', 'string', 'min:4', 'max:1500'],
        ]);

        BlogComment::create([
            'blog_post_id' => $this->post->id,
            'user_id' => auth()->id(),
            'body' => $this->commentBody,
            'status' => auth()->user()->isAdmin() ? CommentStatus::Approved : CommentStatus::Pending,
            'moderated_by' => auth()->user()->isAdmin() ? auth()->id() : null,
            'moderated_at' => auth()->user()->isAdmin() ? now() : null,
        ]);

        $this->reset('commentBody');
        session()->flash('comment_success', auth()->user()->isAdmin()
            ? 'Comment published.'
            : 'Thank you! Your comment has been submitted for moderation.');
    }

    public function render(): View
    {
        $comments = $this->post->approvedComments()->get();

        return view('livewire.front.blog-show', compact('comments'))
            ->title($this->post->title);
    }
}
