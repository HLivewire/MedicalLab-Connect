@props([
    'url' => null,
    'downloadUrl' => null,
    'title' => 'Document Preview',
    'isImage' => false,
    'closeAction' => 'closePreview',
])

@if($url)
    <div class="modal-backdrop-lw" wire:keydown.escape.window="{{ $closeAction }}" style="z-index:140">
        <div class="modal-box-lw" style="max-width:920px;max-height:92vh;display:flex;flex-direction:column;gap:14px;">
            <div style="display:flex;align-items:center;justify-content:space-between;gap:12px;border-bottom:1px solid var(--bd);padding-bottom:12px;">
                <div style="min-width:0;">
                    <h4 style="margin:0;font-size:16px;white-space:nowrap;overflow:hidden;text-overflow:ellipsis;">{{ $title }}</h4>
                    <span class="s">Private encrypted document preview</span>
                </div>
                <div style="display:flex;align-items:center;gap:8px;flex:none;">
                    @if($downloadUrl)
                        <a href="{{ $downloadUrl }}" class="btn sm sec">Download</a>
                    @endif
                    <button type="button" wire:click="{{ $closeAction }}" class="btn sm sec">Close</button>
                </div>
            </div>

            <div style="flex:1;min-height:460px;background:var(--bg);border:1px solid var(--bd);border-radius:10px;overflow:hidden;display:flex;align-items:center;justify-content:center;">
                @if($isImage)
                    <img src="{{ $url }}" alt="{{ $title }}" style="max-width:100%;max-height:72vh;object-fit:contain;display:block;">
                @else
                    <iframe src="{{ $url }}" title="{{ $title }}" style="width:100%;height:72vh;border:0;background:#fff;"></iframe>
                @endif
            </div>
        </div>
    </div>
@endif
