@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10 col-lg-9">
            <div class="mb-3">
                <div class="mb-2"><h4 class="mb-0">Add New Module to <span class="text-muted">{{ $training->title }}</span></h4></div>

                <div class="p-0">
                    <div class="d-flex justify-content-between align-items-center mb-2">
                        <small class="text-muted">Fields marked with <span class="text-danger">*</span> are required.</small>
                        <a href="{{ route('trainings.show', $training) }}" class="btn btn-outline-secondary btn-sm"><i class="fas fa-arrow-left me-1"></i>Back to Training</a>
                    </div>
                    @if ($errors->any())
                        <div class="alert alert-danger">
                            <ul class="mb-0">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    <form action="{{ route('trainings.modules.store', $training) }}" method="POST" enctype="multipart/form-data" id="create-module-form" onsubmit="console.log('Form submitting...', this); return true;">
                        @csrf

                        <h6 class="text-muted mb-2"><i class="fas fa-info-circle me-2"></i>Details</h6>
                        <div class="mb-3">
                            <label for="title" class="form-label">Module Title <span class="text-danger">*</span></label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror" id="title" name="title" value="{{ old('title') }}" maxlength="255" required>
                            <div class="form-text"><span id="titleCount">0</span>/255</div>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        


                        <div class="mb-3">
                            <label for="content" class="form-label">Module Content <span class="text-danger">*</span></label>
                            <textarea class="form-control @error('content') is-invalid @enderror" id="content" name="content" rows="6" placeholder="Main learning content (supports text/HTML)" required>{{ old('content') }}</textarea>
                            <div class="form-text">Tip: Break long content into multiple modules to keep learners engaged.</div>
                            @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6 mb-3">
                                <label for="duration" class="form-label">Duration (minutes) <span class="text-danger">*</span></label>
                                <input type="number" class="form-control @error('duration') is-invalid @enderror" id="duration" name="duration" value="{{ old('duration', 30) }}" min="1" required>
                                @error('duration')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3">
                                <label for="order" class="form-label">Order (optional)</label>
                                <input type="number" class="form-control @error('order') is-invalid @enderror" id="order" name="order" value="{{ old('order') }}" min="1">
                                <small class="text-muted">Leave blank to append to end.</small>
                                @error('order')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="col-md-6 mb-3 d-flex align-items-center">
                                <div class="form-check mt-4">
                                    <input class="form-check-input" type="checkbox" id="is_priority" name="is_priority" value="1" {{ old('is_priority') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_priority">Priority module (show on top)</label>
                                </div>
                            </div>
                        </div>


                        <h6 class="text-muted mt-4 mb-2"><i class="fas fa-photo-video me-2"></i>Media & Resources</h6>


                        <div class="mb-2">
                            <a class="small" data-bs-toggle="collapse" href="#videoSettings" role="button" aria-expanded="false" aria-controls="videoSettings">
                                <i class="fas fa-caret-down me-1"></i>Video settings
                            </a>
                        </div>
                        <div class="collapse" id="videoSettings">
                            <div class="mb-3">
                                <label for="video_link" class="form-label">Video Link (YouTube, Vimeo, etc.)</label>
                                <input type="url" class="form-control @error('video_link') is-invalid @enderror" id="video_link" name="video_link" value="{{ old('video_link') }}">
                                @error('video_link')
                                    <div class="invalid-feedback">{{ $message }}</div>
                                @enderror
                            </div>
                            <div class="row">
                                <div class="col-md-6 mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="video_viewable" name="video_viewable" value="1" {{ old('video_viewable', true) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="video_viewable">Video Viewable</label>
                                </div>
                                <div class="col-md-6 mb-3 form-check">
                                    <input type="checkbox" class="form-check-input" id="video_downloadable" name="video_downloadable" value="1" {{ old('video_downloadable') ? 'checked' : '' }}>
                                    <label class="form-check-label" for="video_downloadable">Video Downloadable</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="module_files" class="form-label">Module Files (PDFs, documents, etc.)</label>
                            <input type="file" class="form-control @error('module_files.*') is-invalid @enderror" id="module_files" name="module_files[]" multiple>
                            @error('module_files.*')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                            <div class="form-text">Optional handouts or resources (max 10MB each).</div>
                        </div>


                        <div class="mt-4 py-3">
                            <div class="d-flex justify-content-between">
                                <a href="{{ route('trainings.show', $training) }}" class="btn btn-secondary">Cancel</a>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-save me-1"></i>Add Module</button>
                            </div>
                        </div>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-resize textareas
        document.querySelectorAll('textarea').forEach(function(el){
            const resize = () => { el.style.height = 'auto'; el.style.height = (el.scrollHeight+2)+'px'; };
            el.addEventListener('input', resize);
            resize();
        });

        // Live title counter
        const title = document.getElementById('title');
        const titleCount = document.getElementById('titleCount');
        if (title && titleCount) {
            const update = () => { titleCount.textContent = title.value.length; };
            title.addEventListener('input', update);
            update();
        }
    });
</script>
@endpush 
@endsection
