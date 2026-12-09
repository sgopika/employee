@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">{{ __('Employee Details') }}</div>

                <div class="card-body">
                    @if (session('status'))
                        <div class="alert alert-success" role="alert">
                            {{ session('status') }}
                        </div>
                    @endif
                <a class="btn btn-primary" href="{{ route('addemp') }}">Add Employees</a>    

                <form method="GET" action="{{ route('emplist') }}">
                    <label>Name/Email</label> <input type="text" name="search" value="">
                    <label>Filter by Role </label> <select name="role" id="role">
                        <option value="">All role</option>
                        <option value="admin">Admin</option>
                        <option value="employee">Employee</option>
                    </select>
                    <button type="submit" class="btn btn-primary">
                    Search
                </button>
                </form>

<table class="table table-responsive">
    <tr>
        <th>Sl no</th>
        <th>Name</th>
        <th>Email</th>
        <th>Action</th>
    </tr>

    @foreach($userdet as $res)
     <tr>
        <td>{{ $loop->iteration }}</td>
        <td>{{ $res->name }}</td>
        <td>{{ $res->email }}</td>
        <td><a class="btn btn-warning" href="{{ route('empedit',$res->id) }}">Edit </a>
            <form action="{{ route('empdelete',$res->id) }}" method="POST">
                @csrf
                @method('PUT')
            <button class="btn btn-danger" >Delete </button>
        </form>
        </td>
    </tr>

@endforeach
</table>
<div class="d-flex justify-content-center">
    
     {{ $userdet->links('pagination::bootstrap-5') }}
</div>
                   
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
