<div class="modal fade" id="addModuleModal" tabindex="-1" aria-labelledby="addModuleModalLabel" aria-hidden="true">
  <div class="modal-dialog">
    <div class="modal-content">
      <form action="{{ route('trainings.modules.store', $training) }}" method="POST" enctype="multipart/form-data">
        @csrf
        <div class="modal-header">
          <h5 class="modal-title" id="addModuleModalLabel">Add Module</h5>
          <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
        </div>
        <div class="modal-body">
          <div class="mb-3">
            <label for="moduleTitle" class="form-label">Module Title</label>
            <input type="text" class="form-control" id="moduleTitle" name="title" required>
          </div>
          <div class="mb-3">
            <label for="moduleContent" class="form-label">Content</label>
            <textarea class="form-control" id="moduleContent" name="content" rows="4" required></textarea>
          </div>
          <div class="mb-3">
            <label for="moduleDuration" class="form-label">Duration (in minutes)</label>
            <input type="number" class="form-control" id="moduleDuration" name="duration" min="1" required>
          </div>
          <div class="mb-3">
            <label for="moduleOrder" class="form-label">Order (optional)</label>
            <input type="number" class="form-control" id="moduleOrder" name="order" min="1" placeholder="Leave blank to append">
          </div>
          <div class="mb-3 form-check">
            <input type="checkbox" class="form-check-input" id="modulePriority" name="is_priority" value="1">
            <label class="form-check-label" for="modulePriority">Priority module (show on top)</label>
          </div>
          <div class="mb-3">
            <label for="videoLink" class="form-label">Video Link</label>
            <input type="url" class="form-control" id="videoLink" name="video_link" placeholder="https://...">
          </div>
          <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" id="videoViewable" name="video_viewable" value="1" checked>
            <label class="form-check-label" for="videoViewable">Allow Video Viewing</label>
          </div>
          <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" id="videoDownloadable" name="video_downloadable" value="1" checked>
            <label class="form-check-label" for="videoDownloadable">Allow Video Download</label>
          </div>
          <div class="mb-3">
            <label for="moduleFiles" class="form-label">Module Files</label>
            <input type="file" class="form-control" id="moduleFiles" name="module_files[]" multiple>
            <small class="text-muted">You can select multiple files. Maximum size per file: 10MB</small>
          </div>
          <div class="mb-3">
            <label for="moduleVideos" class="form-label">Module Video(s)</label>
            <input type="file" class="form-control" id="moduleVideos" name="module_video[]" accept="video/*" multiple>
            <small class="text-muted">You can select multiple video files. Supported formats: MP4, MOV, AVI. Maximum size: 50MB per video.</small>
          </div>
          <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" id="hasExam" name="has_exam" value="1">
            <label class="form-check-label" for="hasExam">Include Exam</label>
          </div>
          <div class="mb-3">
            <label for="module_content_type" class="form-label">Module Content Type</label>
            <select class="form-select" id="module_content_type" name="module_content_type">
              <option value="info">Information Only</option>
              <option value="exam">Exam Only</option>
              <option value="both">Both Information and Exam</option>
            </select>
          </div>
          <div id="examSelection" style="display: none;">
            <label for="exam_id" class="form-label">Select Exam</label>
            <select class="form-select" id="exam_id" name="exam_id">
              <option value="">Choose an exam...</option>
              <!-- Exams will be populated via JavaScript -->
            </select>
          </div>
          <div class="mb-3 form-check">
            <input class="form-check-input" type="checkbox" id="hasExercise" name="has_exercise" value="1">
            <label class="form-check-label" for="hasExercise">Include Exercise</label>
          </div>
        </div>
        <div class="modal-footer">
          <button type="button" class="btn btn-secondary" data-bs-dismiss="modal">Cancel</button>
          <button type="submit" class="btn btn-primary">Add Module</button>
        </div>
      </form>
    </div>
  </div>
</div>

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
  const hasExamCheckbox = document.getElementById('hasExam');
  const examSelectionDiv = document.getElementById('examSelection');
  const moduleContentType = document.getElementById('module_content_type');

  hasExamCheckbox.addEventListener('change', function() {
    examSelectionDiv.style.display = this.checked ? 'block' : 'none';
    if (this.checked) {
      loadExams();
    }
  });

  moduleContentType.addEventListener('change', function() {
    if (this.value === 'exam' || this.value === 'both') {
      hasExamCheckbox.checked = true;
      examSelectionDiv.style.display = 'block';
      loadExams();
    }
  });

  function loadExams() {
    // This would typically load exams via AJAX
    // For now, we'll leave it as a placeholder
    console.log('Loading exams...');
  }
});
</script>
@endpush