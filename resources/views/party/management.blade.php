@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: @if (session('message')){{ session('message') }}@endif </h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Form</li>
            </ol>
        </nav>
    </div>
    <div class="row">

        <div class="col-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Add Party</h4>
                    <p class="card-description"> Fill Product Information
                        <button onclick="exportTableToCSV('partylist.csv')" class="btn btn-sm btn-light btn-sm">Export Data</button>
                    </p>

                    <form action="{{ route('store.party') }}" method="post" class="form-sample">
                        @csrf
                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Party Name</label>
                                    <div class="col-sm-9">
                                        <input type="text" placeholder="Please Fill Party Name" name="name" class="form-control" />
                                        @error('name')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Contact</label>
                                    <!-- <div class="col-sm-9">
                                        <input type="text" placeholder="Please Fill Contact Information" name="contact" class="form-control" />
                                        @error('contact')<span>{{ $message }}</span>@enderror
                                    </div> -->
                                    <div class="col-sm-9">
                                        <input
                                            type="tel"
                                            name="contact"
                                            placeholder="Please Fill Contact Information"
                                            class="form-control"
                                            pattern="^(\+?\d{1,3}[- ]?)?\d{10}$"
                                            title="Enter a valid phone number, e.g., +123 1234567890"
                                            required />
                                        @error('contact')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">To Database</label>
                                    <div class="col-sm-9">
                                        <button type="submit" class="btn btn-gradient-primary me-2">Submit</button>
                                        <button type="reset" class="btn btn-light">Cancel</button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                    <table id="myTable" class="table table-bordered">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Party Name</th>
                                <th>Phone Number</th>
                                <th>Created At</th>
                                <th>Updated At</th>
                                <th>Edit Party</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach($parties as $party)
                            <tr>
                                <td>{{ $party->id }}</td>
                                <td>{{ $party->name }}</td>
                                <td>{{ $party->contact }}</td>
                                <td>{{ $party->created_at->diffForHumans() }}</td>
                                <td>{{ $party->updated_at->diffForHumans() }}</td>
                                <td><a class="btn btn-sm btn-dark" href="{{ route('edit.party', $party->id)}}">Edit</a></td>
                            </tr>
                            @endforeach
                        </tbody>
                    </table>

                </div>
            </div>
        </div>

    </div>
</div>

@endsection