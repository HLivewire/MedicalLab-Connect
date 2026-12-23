<div>
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>{{ $post->title }}</h1>
            <nav aria-label="breadcrumb">
                <ol class="breadcrumb">
                    <li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li>
                    <li class="breadcrumb-item"><a href="{{ route('blog.index') }}">Blog</a></li>
                    <li class="breadcrumb-item active">{{ \Illuminate\Support\Str::limit($post->title, 42) }}</li>
                </ol>
            </nav>
        </div>
    </section>

    <section class="pt-80 pb-100">
        <div class="container">
            <div class="row justify-content-center">
                <div class="col-lg-9">
                    <article class="clc-card mb-4">
                        <div class="d-flex flex-wrap gap-3 small text-muted mb-3">
                            <span><i class="fas fa-user text-primary me-1"></i>{{ $post->author->name }}</span>
                            <span><i class="fas fa-calendar text-primary me-1"></i>{{ $post->published_at?->format('d M Y') }}</span>
                            <span><i class="fas fa-clock text-primary me-1"></i>{{ $post->readingTimeMinutes() }} min read</span>
                            @if($post->category)<span class="clc-badge clc-badge-blue">{{ $post->category->name }}</span>@endif
                        </div>

                        <img src="{{ asset($post->featured_image_path ?: 'front/uploads/post_1767608186.png') }}" alt="{{ $post->title }}" class="img-fluid rounded-3 mb-4 w-100" style="max-height:380px;object-fit:cover">

                        <div style="white-space:pre-line;line-height:1.8;font-size:16px;color:#2c3445">{{ $post->content }}</div>

                        @if($post->tags->isNotEmpty())
                            <div class="mt-4 pt-3 border-top d-flex flex-wrap gap-2">
                                @foreach($post->tags as $t)
                                    <a href="{{ route('blog.index', ['tag' => $t->slug]) }}" class="badge bg-light text-primary border px-3 py-2">#{{ $t->name }}</a>
                                @endforeach
                            </div>
                        @endif
                    </article>

                    <!-- Moderated Comments -->
                    <div class="clc-card">
                        <h4 style="color:#0C1F42" class="mb-3">Peer Discussion ({{ $comments->count() }})</h4>

                        @if(session('comment_success'))
                            <div class="alert alert-success small">{{ session('comment_success') }}</div>
                        @endif

                        @auth
                            <form wire:submit="postComment" class="mb-4">
                                <textarea wire:model="commentBody" rows="3" class="form-control mb-2" required placeholder="Share your laboratory insight or question..."></textarea>
                                @error('commentBody')<div class="text-danger small mb-2">{{ $message }}</div>@enderror
                                <x-button type="submit" target="postComment" variant="pill" size="sm">Post Comment</x-button>
                            </form>
                        @else
                            <p class="small text-muted mb-4"><a href="javascript:void(0);" class="fw-bold text-primary js-open-signin">Sign in</a> to join the professional discussion.</p>
                        @endauth

                        @forelse($comments as $c)
                            <div class="p-3 mb-3 rounded-3" style="background:#F5F7FA;border:1px solid #E3E6ED">
                                <div class="d-flex justify-content-between small mb-1">
                                    <strong>{{ $c->user->name }}</strong>
                                    <span class="text-muted">{{ $c->created_at?->diffForHumans() }}</span>
                                </div>
                                <p class="small mb-0 text-secondary">{{ $c->body }}</p>
                            </div>
                        @empty
                            <p class="small text-muted mb-0">No comments yet. Be the first to contribute!</p>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    </section>
</div>
