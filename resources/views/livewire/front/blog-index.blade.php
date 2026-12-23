<div>
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Knowledge Hub &amp; Laboratory Blog</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active">Blog</li></ol></nav>
        </div>
    </section>

    <section class="pt-80 pb-100">
        <div class="container">
            <div class="clc-filter-bar">
                <div class="row g-3">
                    <div class="col-md-5"><input type="text" wire:model.live.debounce.300ms="search" class="form-control" placeholder="Search articles on ISO 15189, PCR, hematology..."></div>
                    <div class="col-md-4">
                        <select wire:model.live="category" class="form-select">
                            <option value="">All Categories</option>
                            @foreach($categories as $c)<option value="{{ $c->slug }}">{{ $c->name }} ({{ $c->posts_count }})</option>@endforeach
                        </select>
                    </div>
                    <div class="col-md-3">
                        <select wire:model.live="tag" class="form-select">
                            <option value="">All Tags</option>
                            @foreach($tags as $t)<option value="{{ $t->slug }}">#{{ $t->name }}</option>@endforeach
                        </select>
                    </div>
                </div>
            </div>

            <div class="row gy-30">
                @forelse($posts as $post)
                    <div class="col-xl-4 col-md-6">
                        <div class="blog__post-item blog__post-item-five h-100">
                            <div class="blog__post-thumb image-anim">
                                <a href="{{ route('blog.show', $post->slug) }}">
                                    <img src="{{ asset($post->featured_image_path ?: 'front/uploads/post_1767608186.png') }}" alt="{{ $post->title }}">
                                </a>
                            </div>
                            <div class="blog__post-content">
                                <div class="blog__post-meta">
                                    <ul class="list-wrap">
                                        <li><i class="fas fa-calendar"></i> {{ $post->published_at?->format('d M, Y') }}</li>
                                        <li><i class="fas fa-user"></i> {{ $post->author->name }}</li>
                                    </ul>
                                </div>
                                <h3 class="title">
                                    <a href="{{ route('blog.show', $post->slug) }}">{{ $post->title }}</a>
                                </h3>
                                <p class="small text-secondary mb-3">{{ \Illuminate\Support\Str::limit($post->excerpt, 110) }}</p>
                                <div class="blog__post-bottom">
                                    <a href="{{ route('blog.show', $post->slug) }}" class="link-btn">READ MORE <i class="fas fa-angle-double-right"></i></a>
                                </div>
                            </div>
                        </div>
                    </div>
                @empty
                    <div class="col-12 text-center py-5 text-muted">No published articles matched your search.</div>
                @endforelse
            </div>

            <div class="mt-4">{{ $posts->links() }}</div>
        </div>
    </section>
</div>
