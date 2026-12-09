@extends('layouts.app')

@section('content')
    <div class="container">
        <div class="row justify-content-center">
            <div class="col-md-8">
                <div class="card">
                    <div class="card-header">{{ __('Leave Application') }}</div>

                    <div class="card-body">
                        @if (session('status'))
                            <div class="alert alert-success" role="alert">
                                {{ session('status') }}
                            </div>
                        @endif
                        @if(auth()->user()->role == 'employee')
                            <a class="btn btn-primary" href="{{ route('addleave') }}">Add Leave</a>    

                        @endif

                        <table class="table table-responsive">
                            <tr>
                                <th>Sl no</th>
                                <th>Leave Type</th>
                                <th>Leave On</th>
                                <th>Leave Reason</th>
                                <th>Leave applied on </th>
                                <th>Leave Status</th>
                                <th>Action</th>
                            </tr>

                            @foreach($leavedet as $res)
                                <tr>
                                    <td>{{ $loop->iteration }}</td>
                                    <td>{{ $res->leave_type }}</td>
                                    <td>From Date : {{ $res->from_date }} <br> To Date : {{ $res->to_date }} </td>
                                    <td>{{ $res->reason }}</td>
                                    <td>{{ $res->application_date }}</td>
                                    <td>{{ $res->status }}<br> {{ date('d-m-Y', strtotime($res->approved_at)) ?? ''}}</td>



                                    <td>
                                        @if(auth()->user()->role == 'admin' && $res->status == 'Pending')
                                            <a class="btn btn-warning" href="{{ route('approveleave', ['id' => $res->id]) }}">Approve </a>
                                            <a class="btn btn-danger" href="{{ route('rejectleave', ['id' => $res->id]) }}">Reject </a>
                                        @elseif(auth()->user()->role == 'admin' && $res->status == 'Approved')
                                            <a class="btn btn-danger" href="{{ route('rejectleave', ['id' => $res->id]) }}">Reject </a>
                                        @elseif(auth()->user()->role == 'admin')
                                            <a class="btn btn-warning" href="{{ route('approveleave', ['id' => $res->id]) }}">Approve </a>
                                            <a class="btn btn-danger" href="{{ route('rejectleave', ['id' => $res->id]) }}">Reject </a>

                                        @endif

                                    </td>
                                </tr>

                            @endforeach
                        </table>
                        <div class="d-flex justify-content-center">

                            {{ $leavedet->links('pagination::bootstrap-5') }}
                        </div>

                    </div>
                </div>
            </div>
        </div>
    </div>
@endsection
