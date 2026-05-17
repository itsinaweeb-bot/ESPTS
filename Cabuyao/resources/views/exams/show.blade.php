@extends('layouts.app')

@section('content')
<div class="container-fluid">
	<div class="row">
		<div class="col-12">
			<!-- Header Section -->
			<div class="card shadow-sm border-0 mb-4">
				<div class="card-header bg-gradient-primary text-white">
					<div class="row align-items-center">
						<div class="col">
							<div class="d-flex align-items-center">
								<i class="fas fa-file-signature fa-2x me-3"></i>
								<div>
									<h3 class="mb-1 fw-bold">{{ $exam->title }}</h3>
									<p class="mb-0 opacity-75">{{ $exam->description }}</p>
									@if(session('attempt_started'))
										<div class="alert alert-info py-2 px-3 mt-2 mb-0">
											<i class="fas fa-info-circle me-2"></i>{{ session('attempt_started') }}
										</div>
									@endif
									@if(!auth()->user()->isHrAdmin() && !auth()->user()->isHrCoordinator() && !auth()->user()->isHrHead())
										@php
											$userAttempt = $exam->attempts()->where('user_id', auth()->id())->first();
										@endphp
                                        @if($userAttempt)
                                            @if($userAttempt->is_passed)
												<div class="mt-2">
													<span class="badge bg-success fs-6">
														<i class="fas fa-check-circle me-1"></i>Exam Passed
													</span>
													<small class="ms-2 opacity-75">Score: {{ $userAttempt->score }}/{{ $exam->questions->sum('points') }}</small>
												</div>
											@else
                                                <div class="mt-2">
                                                    <span class="badge bg-danger fs-6">
                                                        <i class="fas fa-times-circle me-1"></i>Not Passed
                                                    </span>
                                                    <small class="ms-2 opacity-75">Score: {{ $userAttempt->score }}/{{ $exam->questions->sum('points') }}</small>
                                                </div>
											@endif
										@endif
									@endif
								</div>
							</div>
						</div>
						<div class="col-auto">
							@if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
								<div class="btn-group">
									<a href="{{ route('exams.edit', $exam) }}" class="btn btn-light btn-sm">
										<i class="fas fa-edit me-1"></i> Edit Exam
									</a>
									<form action="{{ route('exams.destroy', $exam) }}" method="POST" class="d-inline" onsubmit="return confirm('Delete this exam? This cannot be undone.')">
										@csrf
										@method('DELETE')
										<button type="submit" class="btn btn-outline-light btn-sm">
											<i class="fas fa-trash me-1"></i> Delete
										</button>
									</form>
								</div>
							@else
								@php
									$userAttempt = $exam->attempts()->where('user_id', auth()->id())->first();
								@endphp
                                @if($userAttempt && !$userAttempt->is_passed)
                                    <a href="{{ route('exams.take', $exam) }}" class="btn btn-success btn-sm">
                                        <i class="fas fa-redo me-1"></i> Retake Exam
                                    </a>
								@elseif($userAttempt && $userAttempt->is_passed)
									<a href="{{ route('exams.result', $userAttempt) }}" class="btn btn-info btn-sm">
										<i class="fas fa-chart-line me-1"></i> View Results
									</a>
								@elseif(!$userAttempt)
									<a href="{{ route('exams.take', $exam) }}" class="btn btn-success btn-sm">
										<i class="fas fa-file-signature me-1"></i> Take Exam
									</a>
								@endif
							@endif
						</div>
					</div>
				</div>
				<div class="card-body">
					<!-- Exam Details Cards -->
					<div class="row g-3 mb-4">
						<div class="col-md-3">
							<div class="card border-0 bg-light h-100">
								<div class="card-body text-center">
									<i class="fas fa-trophy text-warning fa-2x mb-2"></i>
									<h6 class="card-title text-muted">Passing Score</h6>
									<h4 class="fw-bold text-warning">{{ $exam->passing_score }}%</h4>
								</div>
							</div>
						</div>
						@if($exam->time_limit_minutes)
						<div class="col-md-3">
							<div class="card border-0 bg-light h-100">
								<div class="card-body text-center">
									<i class="fas fa-clock text-info fa-2x mb-2"></i>
									<h6 class="card-title text-muted">Time Limit</h6>
									<h4 class="fw-bold text-info">{{ $exam->time_limit_minutes }} mins</h4>
								</div>
							</div>
						</div>
						@endif
						@if($exam->max_attempts)
						<div class="col-md-3">
							<div class="card border-0 bg-light h-100">
								<div class="card-body text-center">
									<i class="fas fa-redo text-warning fa-2x mb-2"></i>
									<h6 class="card-title text-muted">Max Attempts</h6>
									<h4 class="fw-bold text-warning">{{ $exam->max_attempts }}</h4>
								</div>
							</div>
						</div>
						@endif
						<div class="col-md-3">
							<div class="card border-0 bg-light h-100">
								<div class="card-body text-center">
									<i class="fas fa-question-circle text-primary fa-2x mb-2"></i>
									<h6 class="card-title text-muted">Questions</h6>
									<h4 class="fw-bold text-primary">{{ $exam->questions->count() }}</h4>
								</div>
							</div>
						</div>
					</div>

					<!-- Exam Features removed -->
				</div>
					</div>

				<!-- Statistics section removed -->

					@if(auth()->user()->isHrAdmin() || auth()->user()->isHrCoordinator() || auth()->user()->isHrHead())
				<!-- User Attempts Management -->
				<div class="card shadow-sm border-0 mb-4">
					<div class="card-header bg-white border-bottom">
						<div class="row align-items-center">
							<div class="col">
								<h5 class="mb-0">
									<i class="fas fa-users-cog me-2 text-primary"></i>User Exam Attempts
								</h5>
							</div>
							<div class="col-auto">
								<div class="btn-group">
									<button class="btn btn-outline-success btn-sm" id="export-csv" type="button">
										<i class="fas fa-download me-1"></i> Export CSV
									</button>
									<button class="btn btn-warning btn-sm" id="bulk-reset-btn" type="button">
										<i class="fas fa-redo me-1"></i> Reset Selected
									</button>
								</div>
							</div>
						</div>
					</div>
					<div class="card-body">
						<!-- Filters and Search -->
						<div class="row g-3 mb-4">
							<div class="col-md-4">
								<label for="attempts-filter" class="form-label fw-semibold">Filter by Status</label>
								<select id="attempts-filter" class="form-select">
									<option value="all">All Users</option>
									<option value="with_attempts">With Attempts</option>
										<option value="passed">Passed</option>
										<option value="failed">Failed</option>
									<option value="not_started">Not Started</option>
									</select>
								</div>
							<div class="col-md-6">
								<label for="attempts-search" class="form-label fw-semibold">Search Users</label>
								<input type="text" id="attempts-search" class="form-control" placeholder="Search by name or email...">
							</div>
							<div class="col-md-2">
								<label class="form-label">&nbsp;</label>
								<button class="btn btn-outline-secondary w-100" id="clear-search" type="button">
									<i class="fas fa-times me-1"></i> Clear
								</button>
							</div>
						</div>

							<form action="{{ route('exams.reset-attempts', $exam) }}" method="POST" id="bulk-reset-form" class="d-none">
									@csrf
									<input type="hidden" name="user_ids[]" id="bulk-user-ids">
								</form>
						<!-- Users Table -->
						<div class="table-responsive">
							<table class="table table-hover mb-0" id="attempts-table">
								<thead class="table-dark">
									<tr>
										<th style="width:50px">
											<div class="form-check">
												<input type="checkbox" class="form-check-input" id="select-all">
							</div>
										</th>
										<th data-sort="number" class="text-center">ID</th>
										<th data-sort="text">
											<i class="fas fa-user me-1"></i>Name
										</th>
										<th data-sort="text">
											<i class="fas fa-envelope me-1"></i>Email
										</th>
										<th data-sort="number" class="text-center">
											<i class="fas fa-redo me-1"></i>Attempts
										</th>
										<th data-sort="number" class="text-center">
											<i class="fas fa-trophy me-1"></i>Best Score
										</th>
										<th data-sort="text" class="text-center">
											<i class="fas fa-flag me-1"></i>Status
										</th>
										<th class="text-center">
											<i class="fas fa-cog me-1"></i>Actions
										</th>
										</tr>
									</thead>
									<tbody id="attempts-table-body">
										@foreach($exam->training->enrollments as $enrollment)
											@php
												$user = $enrollment->user;
												$attempts = $exam->attempts()->where('user_id', $user->id)->get();
												$bestScore = $attempts->max('score') ?? 0;
												$totalPoints = $exam->questions->sum('points');
												$bestPercentage = $totalPoints > 0 ? round(($bestScore / $totalPoints) * 100) : 0;
												$hasPassed = $attempts->where('is_passed', true)->count() > 0;
												$rowStatus = $hasPassed ? 'passed' : ($attempts->count() > 0 ? 'failed' : 'not_started');
											@endphp
										<tr data-status="{{ $rowStatus }}" data-attempts="{{ $attempts->count() }}" class="align-middle">
											<td>
												<div class="form-check">
													<input type="checkbox" class="form-check-input row-select" value="{{ $user->id }}">
												</div>
											</td>
											<td class="text-center">
												<span class="badge bg-light text-dark">{{ $user->id }}</span>
											</td>
											<td>
												<div class="d-flex align-items-center">
													<div class="avatar-sm bg-primary text-white rounded-circle d-flex align-items-center justify-content-center me-3">
														{{ strtoupper(substr($user->name, 0, 1)) }}
													</div>
													<div>
														<div class="fw-semibold">{{ $user->name }}</div>
													</div>
												</div>
											</td>
											<td>
												<span class="text-muted">{{ $user->email }}</span>
											</td>
											<td class="text-center">
												@if($attempts->count() > 0)
													<span class="badge bg-info">{{ $attempts->count() }}</span>
												@else
													<span class="text-muted">-</span>
												@endif
											</td>
											<td class="text-center">
													@if($attempts->count() > 0)
													<div class="d-flex flex-column">
														<span class="fw-semibold">{{ $bestScore }}/{{ $totalPoints }}</span>
														<small class="text-muted">{{ $bestPercentage }}%</small>
													</div>
													@else
													<span class="text-muted">No attempts</span>
													@endif
												</td>
											<td class="text-center">
													@if($hasPassed)
													<span class="badge bg-success fs-6">
														<i class="fas fa-check me-1"></i>Passed
													</span>
													@elseif($attempts->count() > 0)
													<span class="badge bg-warning fs-6">
														<i class="fas fa-times me-1"></i>Failed
													</span>
													@else
													<span class="badge bg-secondary fs-6">
														<i class="fas fa-clock me-1"></i>Not Started
													</span>
													@endif
												</td>
											<td class="text-center">
													@if($attempts->count() > 0 && !$hasPassed)
														<form action="{{ route('exams.reset-attempts', $exam) }}" method="POST" class="d-inline">
															@csrf
															<input type="hidden" name="user_id" value="{{ $user->id }}">
															<button type="submit" class="btn btn-warning btn-sm" 
																	onclick="return confirm('Reset attempts for {{ $user->name }}?')">
															<i class="fas fa-redo me-1"></i>Reset
															</button>
														</form>
													@else
													<button class="btn btn-outline-secondary btn-sm" disabled>
														<i class="fas fa-minus me-1"></i>No Action
													</button>
													@endif
												</td>
											</tr>
										@endforeach
									</tbody>
								</table>
							</div>
						</div>
					@endif

			<!-- Questions Section -->
			<div class="card shadow-sm border-0">
				<div class="card-header bg-white border-bottom">
					<h5 class="mb-0">
						<i class="fas fa-question-circle me-2 text-primary"></i>Exam Questions
						<span class="badge bg-primary ms-2">{{ $exam->questions->count() }} Questions</span>
					</h5>
				</div>
				<div class="card-body">
					@php $index = 1; @endphp
					@foreach($exam->questions as $q)
						<div class="card border-0 bg-light mb-4">
							<div class="card-body">
								<div class="d-flex align-items-start">
									<div class="question-number me-3">
										<span class="badge bg-primary fs-6 px-3 py-2">{{ $index++ }}</span>
									</div>
									<div class="flex-grow-1">
										<h6 class="fw-bold mb-3">{{ $q->question }}</h6>
										
							@if(!empty($q->image_path))
								@php
									$imgPath = $q->image_path;
									if (\Illuminate\Support\Str::startsWith($imgPath, 'public/')) {
										$imgPath = substr($imgPath, 7);
									}
								@endphp
											<div class="text-center mb-3">
												<img src="{{ asset('storage/' . ltrim($imgPath, '/')) }}" 
													 alt="Question Image" 
													 class="img-fluid rounded shadow-sm" 
													 style="max-height: 300px; max-width: 100%;">
								</div>
							@endif
										
							@if(is_array($q->options))
											<div class="row g-2">
                                                @foreach(['A', 'B', 'C', 'D'] as $option)
                                                    @php 
                                                        $idx = array_search($option, ['A','B','C','D']);
                                                        $optVal = is_array($q->options) ? ($q->options[$option] ?? ($q->options[$idx] ?? '')) : '';
                                                    @endphp
                                                    @if($optVal !== '')
														<div class="col-md-6">
															<div class="option-item p-3 border rounded bg-white">
																<span class="badge bg-secondary me-2">{{ $option }}</span>
                                                                <span>{{ $optVal }}</span>
															</div>
														</div>
													@endif
												@endforeach
											</div>
							@endif
									</div>
								</div>
							</div>
						</div>
					@endforeach
				</div>
			</div>
			</div>
		</div>
	</div>
</div>
@endsection

@push('styles')
<style>
.bg-gradient-primary {
	background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
}

.bg-gradient-info {
	background: linear-gradient(135deg, #74b9ff 0%, #0984e3 100%);
}

.bg-gradient-warning {
	background: linear-gradient(135deg, #fdcb6e 0%, #e17055 100%);
}

.bg-gradient-success {
	background: linear-gradient(135deg, #00b894 0%, #00cec9 100%);
}

.avatar-sm {
	width: 40px;
	height: 40px;
	font-size: 16px;
	font-weight: bold;
}

.option-item {
	transition: all 0.2s ease;
}

.option-item:hover {
	transform: translateY(-2px);
	box-shadow: 0 4px 8px rgba(0,0,0,0.1);
}

.question-number {
	flex-shrink: 0;
}

.table-hover tbody tr:hover {
	background-color: rgba(0,123,255,0.05);
}

.card {
	transition: all 0.3s ease;
}

.card:hover {
	transform: translateY(-2px);
	box-shadow: 0 8px 25px rgba(0,0,0,0.1);
}

.badge {
	font-weight: 500;
}

.option-item .badge {
	font-size: 0.75rem;
}
</style>
@endpush

@push('scripts')
<script>
document.addEventListener('DOMContentLoaded', function() {
	const filter = document.getElementById('attempts-filter');
	const tbody = document.getElementById('attempts-table-body');
	const search = document.getElementById('attempts-search');
	const table = document.getElementById('attempts-table');
	const selectAll = document.getElementById('select-all');
	const clearBtn = document.getElementById('clear-search');
	const exportBtn = document.getElementById('export-csv');
	const bulkBtn = document.getElementById('bulk-reset-btn');
	const bulkForm = document.getElementById('bulk-reset-form');
	const bulkInput = document.getElementById('bulk-user-ids');
	if (!filter || !tbody) return;
	function applyFilters() {
		const val = filter.value;
		const q = (search ? search.value.trim().toLowerCase() : '');
		Array.from(tbody.querySelectorAll('tr')).forEach(row => {
			const status = row.getAttribute('data-status');
			const attempts = parseInt(row.getAttribute('data-attempts') || '0', 10);
			const hay = (row.textContent || '').toLowerCase();
			let show = true;
			if (val === 'with_attempts') show = attempts > 0;
			else if (val === 'passed') show = status === 'passed';
			else if (val === 'failed') show = status === 'failed';
			else if (val === 'not_started') show = status === 'not_started';
			if (show && q) show = hay.includes(q);
			row.style.display = show ? '' : 'none';
		});
	}
	filter.addEventListener('change', applyFilters);
	if (search) search.addEventListener('input', applyFilters);
	if (clearBtn && search) clearBtn.addEventListener('click', () => { search.value = ''; applyFilters(); search.focus(); });
	applyFilters();

	// Sortable headers
	if (table) {
		const ths = table.querySelectorAll('thead th[data-sort]');
		ths.forEach((th, idx) => {
			th.style.cursor = 'pointer';
			th.addEventListener('click', () => {
				const type = th.getAttribute('data-sort');
				const rows = Array.from(tbody.querySelectorAll('tr'));
				const dir = th.getAttribute('data-dir') === 'asc' ? 'desc' : 'asc';
				ths.forEach(t => t.removeAttribute('data-dir'));
				th.setAttribute('data-dir', dir);
				rows.sort((a,b) => {
					const av = a.children[idx+1].innerText.trim().toLowerCase();
					const bv = b.children[idx+1].innerText.trim().toLowerCase();
					let cmp = 0;
					if (type === 'number') cmp = (parseFloat(av) || 0) - (parseFloat(bv) || 0);
					else cmp = av.localeCompare(bv);
					return dir === 'asc' ? cmp : -cmp;
				});
				rows.forEach(r => tbody.appendChild(r));
			});
		});
	}

	// Select all / bulk reset
	if (selectAll) {
		selectAll.addEventListener('change', () => {
			tbody.querySelectorAll('.row-select').forEach(cb => { cb.checked = selectAll.checked; });
		});
	}
	if (bulkBtn && bulkForm && bulkInput) {
		bulkBtn.addEventListener('click', () => {
			const ids = Array.from(tbody.querySelectorAll('.row-select:checked')).map(cb => cb.value);
			if (ids.length === 0) { alert('Select at least one user to reset.'); return; }
			// Fill hidden inputs dynamically
			bulkForm.querySelectorAll('input[name="user_ids[]"]').forEach(n => n.remove());
			ids.forEach(id => {
				const input = document.createElement('input');
				input.type = 'hidden';
				input.name = 'user_ids[]';
				input.value = id;
				bulkForm.appendChild(input);
			});
			if (confirm('Reset attempts for '+ids.length+' user(s)?')) {
				bulkForm.submit();
			}
		});
	}

	// CSV export
	if (exportBtn) {
		exportBtn.addEventListener('click', () => {
			const rows = [['user_id','name','email','attempts','best_score','status']];
			Array.from(tbody.querySelectorAll('tr')).forEach(row => {
				if (row.style.display === 'none') return; // respect filters
				const tds = row.querySelectorAll('td');
				const data = [
					tds[1]?.innerText.trim() || '',
					tds[2]?.innerText.trim() || '',
					tds[3]?.innerText.trim() || '',
					tds[4]?.innerText.trim() || '',
					tds[5]?.innerText.trim() || '',
					tds[6]?.innerText.trim() || ''
				];
				rows.push(data);
			});
			const csv = rows.map(r => r.map(v => '"'+(v.replace(/"/g,'""'))+'"').join(',')).join('\n');
			const blob = new Blob([csv], {type:'text/csv'});
			const url = URL.createObjectURL(blob);
			const a = document.createElement('a');
			a.href = url; a.download = 'exam_attempts.csv'; a.click();
			URL.revokeObjectURL(url);
		});
	}
});
</script>
@endpush 