@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">MySQL Database to Laravel Migrations Generator</div>

                <div class="card-body" id="processing" data-url="{{ route('dump.process') }}">
                    <div id="status" role="status">
                        File uploaded. Please wait while it is being processed&hellip;
                    </div>

                    <form id="tables-form" action="{{ route('migrations.generate') }}" method="POST" hidden>
                        @csrf

                        <p>Select the tables for which you want to generate migrations:</p>
                        <div id="tables" class="mb-3"></div>

                        <button type="button" id="toggle" class="btn btn-outline-secondary">Toggle selection</button>
                        <button type="submit" id="generate" class="btn btn-success" disabled>Generate migrations</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
    <script src="{{ asset('js/processing.js') }}"></script>
@endpush
