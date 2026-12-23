<div>
    <div class="ph rise">
        <div>
            <h2>My Knowledge Hub Articles</h2>
            <p>Share medical laboratory research, ISO 15189 quality assurance lessons, diagnostic technologies, and career guidance.</p>
        </div>
        <div class="sp"></div>
        <button wire:click="createNew" class="btn">+ Write New Article</button>
    </div>

    @if($showForm)
        <div class="card rise" style="margin-bottom:20px">
            <div class="sechd">
                <h4>{{ $editingId ? 'Edit Article' : 'Compose New Article' }}</h4>
                <div class="sp"></div>
                <button wire:click="$set('showForm', false)" class="btn sm sec">Cancel</button>
            </div>
            <div class="form-grid">
                <div class="fld">
                    <label>Article Title</label>
                    <input type="text" wire:model="title" placeholder="e.g. Implementing Internal Quality Control in Hematology Labs" required>
                    @error('title')<span class="err-msg">{{ $message }}</span>@enderror
                </div>
                <div class="fld">
                    <label>Category</label>
                    <select wire:model="blog_category_id" required>
                        <option value="">Select category...</option>
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                        @endforeach
                    </select>
                    @error('blog_category_id')<span class="err-msg">{{ $message }}</span>@enderror
                </div>
            </div>
            <div class="fld">
                <label>Short Excerpt / Summary</label>
                <textarea wire:model="excerpt" rows="2" required></textarea>
                @error('excerpt')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Full Article Content</label>
                <textarea wire:model="content" rows="8" required placeholder="Write your clinical laboratory insights..."></textarea>
                @error('content')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Tags</label>
                <div class="pill-list">
                    @foreach($tags as $tag)
                        <label class="pill-check">
                            <input type="checkbox" wire:model="selectedTags" value="{{ $tag->id }}">
                            <span>{{ $tag->name }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
            <div style="display:flex;gap:10px;margin-top:14px">
                <x-button type="button" wire:click="save('pending_review')" target="save">Submit for Editorial Approval</x-button>
                <x-button type="button" wire:click="save('draft')" target="save" variant="secondary">Save as Draft</x-button>
            </div>
        </div>
    @endif

    <div class="card rise">
        <div class="tw">
            <table>
                <thead><tr><th>Article Title</th><th>Category</th><th>Editorial Status</th><th>Views</th><th style="text-align:right">Actions</th></tr></thead>
                <tbody>
                    @forelse($posts as $post)
                        <tr>
                            <td>
                                <div class="t">{{ $post->title }}</div>
                                @if($post->rejection_reason)
                                    <div class="s" style="color:var(--red)">Editorial note: {{ $post->rejection_reason }}</div>
                                @endif
                            </td>
                            <td>{{ $post->category?->name ?? '—' }}</td>
                            <td><span class="bdg {{ $post->status->badgeClass() }}">{{ $post->status->label() }}</span></td>
                            <td>{{ number_format($post->views_count) }}</td>
                            <td style="text-align:right">
                                <div class="act" style="justify-content:flex-end">
                                    @if($post->status === \App\Enums\BlogPostStatus::Published)
                                        <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="btn sm soft">View</a>
                                    @endif
                                    <button wire:click="edit({{ $post->id }})" class="btn sm sec">Edit</button>
                                    <button wire:click="deletePost({{ $post->id }})" wire:confirm="Delete this article?" class="btn sm dng">Delete</button>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5"><div class="empty">You haven't written any articles yet. Share your laboratory knowledge!</div></td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>
