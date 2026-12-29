<div>
    <div class="ph rise">
        <div>
            <h2>CVs &amp; Academic Certificates</h2>
            <p>All files are stored in protected private storage and only shared securely when you apply for vacancies.</p>
        </div>
    </div>

    <div class="dgrid rise">
        <form wire:submit="upload" class="card">
            <h4 style="margin-bottom:12px">Upload Protected Document</h4>
            <div class="fld">
                <label>Document Type</label>
                <select wire:model="type" required>
                    @foreach(\App\Enums\DocumentType::cases() as $dt)
                        <option value="{{ $dt->value }}">{{ $dt->label() }}</option>
                    @endforeach
                </select>
            </div>
            <div class="fld">
                <label>Document Title</label>
                <input type="text" wire:model="title" placeholder="e.g. Updated Lab Scientist CV 2026 or BSc Certificate" required>
                @error('title')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <div class="fld">
                <label>Select File (PDF, DOC, DOCX, JPG, PNG — Max 6MB)</label>
                <input type="file" wire:model="file" required>
                @error('file')<span class="err-msg">{{ $message }}</span>@enderror
            </div>
            <x-button type="submit" target="upload">Upload Securely</x-button>
        </form>

        <div class="card">
            <h4 style="margin-bottom:12px">Uploaded Documents ({{ $documents->count() }})</h4>
            <div class="tw">
                <table>
                    <thead><tr><th>Document</th><th>Type</th><th>Verification</th><th></th></tr></thead>
                    <tbody>
                        @forelse($documents as $doc)
                            <tr>
                                <td>
                                    <div class="t">{{ $doc->title }}</div>
                                    <div class="s">{{ $doc->original_name }} · {{ number_format($doc->file_size / 1024, 1) }} KB</div>
                                    @if($doc->review_notes)
                                        <div class="s" style="color:var(--org)">Note: {{ $doc->review_notes }}</div>
                                    @endif
                                </td>
                                <td><span class="bdg en">{{ $doc->type->label() }}</span></td>
                                <td><span class="bdg {{ $doc->verification_status->badgeClass() }}">{{ $doc->verification_status->label() }}</span></td>
                                <td style="text-align:right">
                                    <div class="act" style="justify-content:flex-end">
                                        @if(in_array(strtolower(pathinfo($doc->file_path, PATHINFO_EXTENSION)), ['pdf', 'jpg', 'jpeg', 'png', 'webp']))
                                            <button type="button" wire:click="previewDocument({{ $doc->id }})" class="btn sm sec">Preview</button>
                                        @endif
                                        <a href="{{ route('documents.professional.download', $doc) }}" class="btn sm soft">Download</a>
                                        <button type="button"
                                                @click="clcConfirm($wire, 'deleteDocument', [{{ $doc->id }}], { title: 'Delete document?', text: 'Are you sure you want to delete {{ addslashes($doc->title) }}?', confirmText: 'Yes, delete' })"
                                                class="btn sm dng">
                                            Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4"><div class="empty">No documents uploaded yet. Upload your CV and academic certificates.</div></td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>

    <x-document-preview-modal
        :url="$previewUrl"
        :download-url="$previewDownloadUrl"
        :title="$previewTitle"
        :is-image="$previewIsImage"
    />
</div>
