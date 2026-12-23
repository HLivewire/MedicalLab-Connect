<?php

namespace App\Livewire\Admin;

use App\Enums\BlogPostStatus;
use App\Enums\CommentStatus;
use App\Models\BlogComment;
use App\Models\BlogPost;
use App\Notifications\VerificationStatusNotification;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;

#[Layout('layouts.dashboard')]
#[Title('Blog & Comment Moderation')]
class BlogModeration extends Component
{
    use WithPagination;

    public string $tab = 'posts';

    public ?int $rejectingPostId = null;

    public string $rejectionReason = '';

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

        $this->dispatch('notify', message: 'Comment moderation saved.');
    }

    public function render(): View
    {
        $posts = BlogPost::with(['author', 'category'])->latest()->paginate(12, ['*'], 'postPage');
        $comments = BlogComment::with(['post', 'user'])->latest()->paginate(15, ['*'], 'commentPage');

        return view('livewire.admin.blog-moderation', compact('posts', 'comments'));
    }
}
