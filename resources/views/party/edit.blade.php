@extends('layouts.purple.app')

@section('content')
<div class="content-wrapper">
    <div class="page-header">
        <h3 class="page-title"> Information: @if (session('message')){{ session('message') }}@else Edit party deails! @endif </h3>
        <nav aria-label="breadcrumb">
            <ol class="breadcrumb">
                <li class="breadcrumb-item"><a href="/">Dashboard</a></li>
                <li class="breadcrumb-item active" aria-current="page">Edit Party</li>
            </ol>
        </nav>
    </div>
    <div class="row">

        <div class="col-12 grid-margin">
            <div class="card">
                <div class="card-body">
                    <h4 class="card-title">Edit Party</h4>
                    <p class="card-description"> Update Party Information </p>

                    <!-- Form for editing party -->
                    <form action="{{ route('update.party', $party->id) }}" method="post" class="form-sample">
                        @csrf
                        @method('PUT') <!-- This is necessary for PUT request -->

                        <div class="row">
                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Party Name</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="name" class="form-control"
                                            placeholder="Please Enter Party Name"
                                            value="{{ old('name', $party->name) }}" required />
                                        @error('name')<span>{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Contact</label>
                                    <!-- <div class="col-sm-9">
                                        <input type="text" name="contact" class="form-control" 
                                               placeholder="Please Enter Party Contact" 
                                               value="{{ old('contact', $party->contact) }}" required />
                                        @error('contact')<span>{{ $message }}</span>@enderror
                                    </div> -->
                                    <div class="col-sm-9">
                                        <input
                                            type="tel"
                                            name="contact"
                                            class="form-control"
                                            placeholder="Please Enter Party Contact"
                                            value="{{ old('contact', $party->contact) }}"
                                            pattern="^(\+?\d{1,3}[- ]?)?\d{10}$"
                                            title="Enter a valid phone number, e.g., +123 1234567890"
                                            required />
                                        @error('contact')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">City</label>
                                    <div class="col-sm-9">
                                        <input type="text" name="city" class="form-control" value="{{ old('city', $party->city) }}" />
                                        @error('city')<span class="text-danger">{{ $message }}</span>@enderror
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Freight paid by</label>
                                    <div class="col-sm-9">
                                        <select name="freight_paid_by" class="form-control" required>
                                            <option value="party" @selected(old('freight_paid_by', $party->freight_paid_by) === 'party')>Party</option>
                                            <option value="us" @selected(old('freight_paid_by', $party->freight_paid_by) === 'us')>Us (door delivery)</option>
                                        </select>
                                    </div>
                                </div>
                            </div>

                            <div class="col-md-6">
                                <div class="form-check mb-3">
                                    <input type="checkbox" name="transporter_copy" value="1" class="form-check-input" id="transporter_copy" @checked(old('transporter_copy', $party->transporter_copy))>
                                    <label class="form-check-label" for="transporter_copy">Provide a separate transporter copy</label>
                                </div>
                            </div>

                            <div class="col-12">
                                @include('party._rate-adjustments', [
                                    'sizeRateAdjustments' => old('size_rate_adjustments', $party->size_rate_adjustments ?? []),
                                    'gaugeRateAdjustments' => old('gauge_rate_adjustments', $party->gauge_rate_adjustments ?? []),
                                ])
                            </div>

                            <div class="col-md-6">
                                <div class="form-group row">
                                    <label class="col-sm-3 col-form-label">Update to Database</label>
                                    <div class="col-sm-9">
                                        <button type="submit" class="btn btn-gradient-primary me-2">Update</button>
                                        <a href="{{ route('create.party') }}" class="btn btn-light">Cancel</a>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </form>

                </div>
            </div>
        </div>

    </div>
</div>

@endsection