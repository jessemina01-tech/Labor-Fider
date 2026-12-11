{{-- Upload / replace / remove the signed-in user's profile photo. Usage: @include('partials.photo-modal', ['user' => $user]) --}}
<div class="modal fade" id="photoModal" tabindex="-1" aria-hidden="true">
    <div class="modal-dialog"><div class="modal-content">
        <div class="modal-header"><h5 class="modal-title">{{ __('Profile photo') }}</h5><button type="button" class="btn-close" data-bs-dismiss="modal"></button></div>
        <form method="POST" action="{{ route('account.photo.store') }}" enctype="multipart/form-data">@csrf
            <div class="modal-body">
                <div class="text-center mb-3">@include('partials.avatar', ['user' => $user, 'size' => 120])</div>
                <p class="small text-muted mb-2">{{ __('Use a clear photo of your face. It helps') }} {{ $user->isWorker() ? __('customers recognise the person who comes to their home') : __('workers know who they are serving') }} {{ __('and keeps everyone safer') }}.</p>
                <input type="file" name="photo" id="modalPhoto" accept="image/jpeg,image/png,image/webp" class="form-control" required>
                <div class="form-text">{{ __('JPG, PNG or WebP · at least 200 × 200 px · up to 8 MB. It is cropped to a square automatically') }}.</div>
                <div id="modalPreview" class="text-center mt-3" style="display:none"><img id="modalPreviewImg" class="rounded-circle border" width="96" height="96" style="object-fit:cover" alt="{{ __('Preview') }}"><div class="small text-muted">{{ __('Preview') }}</div></div>
            </div>
            <div class="modal-footer justify-content-between">
                <span>@if($user->hasPhoto())<button type="submit" form="removePhotoForm" class="btn btn-sm btn-outline-danger" onclick="return confirm({{ \Illuminate\Support\Js::from(__('Remove your profile photo?')) }})">{{ __('Remove photo') }}</button>@endif</span>
                <span><button type="button" class="btn btn-outline-secondary" data-bs-dismiss="modal">{{ __('Cancel') }}</button> <button class="btn btn-primary">{{ __('Save photo') }}</button></span>
            </div>
        </form>
        @if($user->hasPhoto())<form id="removePhotoForm" method="POST" action="{{ route('account.photo.destroy') }}">@csrf @method('DELETE')</form>@endif
    </div></div>
</div>
<script>
document.getElementById('modalPhoto').addEventListener('change', function () {
    var f = this.files[0], box = document.getElementById('modalPreview');
    if (!f) { box.style.display = 'none'; return; }
    document.getElementById('modalPreviewImg').src = URL.createObjectURL(f);
    box.style.display = 'block';
});
</script>
