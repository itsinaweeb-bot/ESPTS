@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-10">
            <div class="card">
                <div class="card-header">
                    <h5 class="mb-0">Pending Trainings</h5>
                </div>
                <div class="card-body">
                    @if($trainings->isEmpty())
                        <p class="text-center">No pending trainings found.</p>
                    @else
                        <div class="table-responsive">
                            <table class="table">
                                <thead>
                                    <tr>
                                        <th>Title</th>
                                        <th>Department</th>
                                        <th>Created By</th>
                                        <th>Created At</th>
                                        <th>Actions</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($trainings as $training)
                                        <tr>
                                            <td>{{ $training->title }}</td>
                                            <td>{{ $training->department->name }}</td>
                                            <td>{{ $training->creator->name }}</td>
                                            <td>{{ $training->created_at->format('M d, Y H:i') }}</td>
                                            <td>
                                                <a href="{{ route('trainings.show', $training) }}" class="btn btn-sm btn-info">View</a>
                                                <form action="{{ route('trainings.approve', $training) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-success">Approve</button>
                                                </form>
                                                <form action="{{ route('trainings.reject', $training) }}" method="POST" class="d-inline">
                                                    @csrf
                                                    <button type="submit" class="btn btn-sm btn-danger">Reject</button>
                                                </form>
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    @endif
                </div>
            </div>
        </div>
    </div>
</div>
@endsection 