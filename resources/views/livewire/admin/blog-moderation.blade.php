<div>
    <div class="ph rise">
        <div>
            <h2>Blog Editorial &amp; Comment Moderation</h2>
            <p>Review professional articles and moderate reader comments to uphold medical laboratory standards.</p>
        </div>
    </div>

    <div class="clc-tabs">
        <button wire:click="$set('tab', 'posts')" class="clc-tab {{ $tab === 'posts' ? 'on' : '' }}">Articles Review</button>
        <button wire:click="$set('tab', 'comments')" class="clc-tab {{ $tab === 'comments' ? 'on' : '' }}">Comments Moderation</button>
    </div>

    @if($tab === 'posts')
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead><tr><th>Article</th><th>Author</th><th>Category</th><th>Status</th><th style="text-align:right">Editorial Actions</th></tr></thead>
                    <tbody>
                        @forelse($posts as $post)
                            <tr>
                                <td>
                                    <div class="t">{{ $post->title }}</div>
                                    <div class="s">{{ \Illuminate\Support\Str::limit($post->excerpt, 85) }}</div>
                                </td>
                                <td>{{ $post->author->name }}</td>
                                <td>{{ $post->category?->name ?? '—' }}</td>
                                <td><span class="bdg {{ $post->status->badgeClass() }}">{{ $post->status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        <a href="{{ route('blog.show', $post->slug) }}" target="_blank" class="btn sm sec">Preview</a>
                                        <button wire:click="publishPost({{ $post->id }})" class="btn sm">Publish</button>
                                        <button wire:click="startRejectPost({{ $post->id }})" class="btn sm dng">Reject</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">No articles found.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $posts->links() }}</div>
        </div>
    @else
        <div class="card rise">
            <div class="tw">
                <table>
                    <thead><tr><th>Comment</th><th>Article</th><th>Author</th><th>Status</th><th style="text-align:right">Action</th></tr></thead>
                    <tbody>
                        @forelse($comments as $c)
                            <tr>
                                <td>{{ \Illuminate\Support\Str::limit($c->body, 100) }}</td>
                                <td>{{ \Illuminate\Support\Str::limit($c->post->title, 34) }}</td>
                                <td>{{ $c->user->name }}</td>
                                <td><span class="bdg {{ $c->status->badgeClass() }}">{{ $c->status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        <button wire:click="moderateComment({{ $c->id }}, 'approved')" class="btn sm">Approve</button>
                                        <button wire:click="moderateComment({{ $c->id }}, 'rejected')" class="btn sm dng">Reject</button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="5"><div class="empty">No comments submitted yet.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            <div style="margin-top:14px">{{ $comments->links() }}</div>
        </div>
    @endif

    @if($rejectingPostId)
        <div class="modal-backdrop-lw">
            <div class="modal-box-lw">
                <h4 style="margin-bottom:12px">Return Article with Editorial Feedback</h4>
                <form wire:submit="rejectPost">
                    <div class="fld">
                        <label>Feedback for Author</label>
                        <textarea wire:model="rejectionReason" rows="3" required></textarea>
                        @error('rejectionReason')<span class="err-msg">{{ $message }}</span>@enderror
                    </div>
                    <div style="display:flex;gap:10px;justify-content:flex-end">
                        <button type="button" wire:click="$set('rejectingPostId', null)" class="btn sec">Cancel</button>
                        <x-button type="submit" target="rejectPost" variant="danger">Return Article</x-button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
