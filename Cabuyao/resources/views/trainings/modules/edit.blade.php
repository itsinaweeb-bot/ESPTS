@extends('layouts.app')

@section('content')
<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<div class="mb-4">
				<nav class="breadcrumb-nav mb-2" aria-label="breadcrumb">
					<ol class="breadcrumb mb-0">
						<li class="breadcrumb-item"><a href="{{ route('trainings.index') }}">Trainings</a></li>
						<li class="breadcrumb-item"><a href="{{ route('trainings.show', $training) }}">{{ $training->title }}</a></li>
						<li class="breadcrumb-item"><a href="{{ route('trainings.modules.view', [$training, $module]) }}">{{ $module->title }}</a></li>
						<li class="breadcrumb-item active" aria-current="page">Edit Module</li>
					</ol>
				</nav>
			</div>

			<div class="card" style="border: 1px solid #000 !important;">
				<div class="card-header bg-white d-flex justify-content-between align-items-center">
					<h5 class="mb-0 fw-semibold">Edit Module: {{ $module->title }}</h5>
					<a href="{{ route('trainings.modules.view', [$training, $module]) }}" class="btn btn-outline-secondary btn-sm">
						<i class="fas fa-arrow-left me-1"></i>Back to Module
					</a>
				</div>

				<div class="card-body">
					@if ($errors->any())
						<div class="alert alert-danger">
							<ul class="mb-0">
								@foreach ($errors->all() as $error)
									<li>{{ $error }}</li>
								@endforeach
							</ul>
						</div>
					@endif

					<form action="{{ route('trainings.modules.update', [$training, $module]) }}" method="POST" enctype="multipart/form-data">
						@csrf
						@method('PUT')

						<h6 class="text-muted mb-3"><i class="fas fa-info-circle me-2"></i>Module Details</h6>
                        <div class="mb-3">
                            <label for="title" class="form-label">Module Title</label>
                            <input type="text" class="form-control @error('title') is-invalid @enderror"
                                   id="title" name="title" value="{{ old('title', $module->title) }}" required>
                            @error('title')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="mb-3">
                            <label for="description" class="form-label">Description</label>
                            <textarea class="form-control @error('description') is-invalid @enderror"
                                      id="description" name="description" rows="3">{{ old('description', $module->description) }}</textarea>
                            @error('description')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="duration" class="form-label">Duration (minutes)</label>
                                    <input type="number" min="1" class="form-control @error('duration') is-invalid @enderror" id="duration" name="duration" value="{{ old('duration', $module->duration) }}" required>
                                    @error('duration')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="order" class="form-label">Order (optional)</label>
                                    <input type="number" min="1" class="form-control @error('order') is-invalid @enderror" id="order" name="order" value="{{ old('order', $module->order) }}">
                                    @error('order')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                                <div class="form-check">
                                    <input type="checkbox" class="form-check-input" id="is_priority" name="is_priority" value="1" {{ old('is_priority', $module->is_priority) ? 'checked' : '' }}>
                                    <label class="form-check-label" for="is_priority">Priority module (show on top)</label>
                                </div>
                            </div>
                        </div>

                        <div class="mb-3">
                            <label for="content" class="form-label">Content</label>
                            <textarea class="form-control @error('content') is-invalid @enderror"
                                      id="content" name="content" rows="10">{{ old('content', $module->content) }}</textarea>
                            @error('content')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

						<hr class="my-4">

						<h6 class="text-muted mb-3"><i class="fas fa-photo-video me-2"></i>Media & Materials</h6>
                        <div class="mb-3">
                            <label for="materials" class="form-label">Module Materials</label>
                            <input type="file" class="form-control @error('materials.*') is-invalid @enderror"
                                   id="materials" name="materials[]" multiple>  
                            <small class="text-muted">You can select multiple files. Leave empty to keep existing materials.</small>
                            @error('materials.*')
                                <div class="invalid-feedback">{{ $message }}</div>
                            @enderror
                        </div>

                        @if($module->materials->count() > 0)
                            <div class="mb-3">
                                <label class="form-label">Current Materials</label>
                                <div class="list-group">
                                    @foreach($module->materials as $material)   
                                        <div class="list-group-item d-flex justify-content-between align-items-center">
                                            <div>
                                                <i class="fas fa-file me-2"></i>
                                                {{ $material->original_name ?? basename($material->file_path) }}
                                            </div>
                                            <button type="button" class="btn btn-danger btn-sm"
                                                    onclick="deleteMaterial({{ $material->id }})">
                                                <i class="fas fa-trash"></i>    
                                            </button>
                                        </div>
                                    @endforeach
                                </div>
                            </div>
                        @endif

                        <div class="row">
                            <div class="col-md-6">
                                <div class="mb-3">
                                    <label for="video_link" class="form-label">Video Link (Optional)</label>
                                    <input type="url" class="form-control @error('video_link') is-invalid @enderror" id="video_link" name="video_link" value="{{ old('video_link', $module->video_link) }}">
                                    @error('video_link')
                                        <div class="invalid-feedback">{{ $message }}</div>
                                    @enderror
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="row">
                                    <div class="col-md-6">
                                        <div class="form-check mt-4">
                                            <input type="checkbox" class="form-check-input" id="video_viewable" name="video_viewable" value="1" {{ old('video_viewable', $module->video_viewable) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="video_viewable">Video Viewable</label>
                                        </div>
                                    </div>
                                    <div class="col-md-6">
                                        <div class="form-check mt-4">
                                            <input type="checkbox" class="form-check-input" id="video_downloadable" name="video_downloadable" value="1" {{ old('video_downloadable', $module->video_downloadable) ? 'checked' : '' }}>
                                            <label class="form-check-label" for="video_downloadable">Video Downloadable</label>
                                        </div>
                                    </div>
                                </div>
                            </div>
                        </div>


						<div class="d-flex justify-content-between pt-3 border-top mt-4">
							<a href="{{ route('trainings.modules.view', [$training, $module]) }}" class="btn btn-outline-secondary">Cancel</a>
							<button type="submit" class="btn btn-primary">
								<i class="fas fa-save me-1"></i>Update Module
							</button>
						</div>
					</form>
				</div>
			</div>
		</div>
	</div>
</div>

@push('scripts')
<script>
    function deleteMaterial(materialId) {
        if (confirm('Are you sure you want to delete this material?')) {        
            fetch(`/trainings/modules/materials/${materialId}`, {
                method: 'DELETE',
                headers: {
                    'X-CSRF-TOKEN': '{{ csrf_token() }}',
                    'Accept': 'application/json'
                }
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    location.reload();
                } else {
                    alert('Failed to delete material');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                alert('An error occurred while deleting the material');
            });
        }
    }
</script>
@endpush
@endsection