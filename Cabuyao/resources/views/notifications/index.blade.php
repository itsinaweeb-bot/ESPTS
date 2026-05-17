@extends('layouts.app')

@section('content')
<div class="container py-4">
    <div class="d-flex justify-content-between align-items-center mb-4">
        <h1 class="fw-bold mb-0">Notifications</h1>
        <div class="btn-group">
            <form action="{{ route('notifications.mark-all-read') }}" method="POST" class="d-inline">
                @csrf
                <button type="submit" class="btn btn-outline-primary btn-sm">
                    <i class="fas fa-check-double me-1"></i> Mark All as Read
                </button>
            </form>
        </div>
    </div>

    @if($notifications->count() > 0)
        <div class="row">
            @foreach($notifications as $notification)
                <div class="col-12 mb-3">
                    <div class="card {{ $notification->read_at ? '' : 'border-primary' }}">
                        <div class="card-body">
                            <div class="d-flex justify-content-between align-items-start">
                                <div class="flex-grow-1">
                                    <div class="d-flex align-items-center mb-2">
                                        @if($notification->read_at)
                                            <i class="fas fa-envelope-open text-muted me-2"></i>
                                        @else
                                            <i class="fas fa-envelope text-primary me-2"></i>
                                        @endif
                                        <h6 class="mb-0 {{ $notification->read_at ? 'text-muted' : 'fw-bold' }}">
                                            {{ $notification->data['message'] ?? 'New notification' }}
                                        </h6>
                                    </div>
                                    
                                    @if(isset($notification->data['training_title']))
                                        <p class="text-muted mb-2">
                                            <strong>Training:</strong> {{ $notification->data['training_title'] }}
                                        </p>
                                    @endif
                                    
                                    <small class="text-muted">
                                        {{ $notification->created_at->diffForHumans() }}
                                    </small>
                                </div>
                                
                                <div class="btn-group">
                                    @if(isset($notification->data['action_url']))
                                        <a href="{{ $notification->data['action_url'] }}" class="btn btn-outline-primary btn-sm">
                                            <i class="fas fa-external-link-alt me-1"></i> View
                                        </a>
                                    @endif
                                    
                                    @if(!$notification->read_at)
                                        <form action="{{ route('notifications.mark-read', $notification->id) }}" method="POST" class="d-inline">
                                            @csrf
                                            <button type="submit" class="btn btn-outline-success btn-sm">
                                                <i class="fas fa-check me-1"></i> Mark Read
                                            </button>
                                        </form>
                                    @endif
                                    
                                    <form action="{{ route('notifications.destroy', $notification->id) }}" method="POST" class="d-inline" onsubmit="return confirm('Are you sure you want to delete this notification?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-outline-danger btn-sm">
                                            <i class="fas fa-trash me-1"></i> Delete
                                        </button>
                                    </form>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            @endforeach
        </div>

        <div class="d-flex justify-content-center">
            {{ $notifications->links() }}
        </div>
    @else
        <div class="text-center py-5">
            <i class="fas fa-bell-slash fa-3x text-muted mb-3"></i>
            <h4 class="text-muted">No notifications yet</h4>
            <p class="text-muted">You'll see notifications here when you're assigned to trainings or other important updates.</p>
        </div>
    @endif
</div>
@endsection
