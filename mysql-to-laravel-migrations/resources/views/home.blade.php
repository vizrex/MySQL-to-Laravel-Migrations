@extends('layouts.app')

@section('content')
<div class="container">
    <div class="row justify-content-center">
        <div class="col-md-8">
            <div class="card">
                <div class="card-header">MySQL Database to Laravel Migrations Generator</div>

                <div class="card-body">
                    @if ($errors->any())
                        <div class="alert alert-danger text-break" role="alert">{{ $errors->first() }}</div>
                    @endif

                    <form action="{{ route('dump.upload') }}" method="POST" enctype="multipart/form-data">
                        @csrf

                        <label for="dump" class="form-label">Select MySQL dump file</label>
                        <input type="file" class="form-control" id="dump" name="dump" accept=".sql" required>
                        <div class="form-text">
                            Only .sql files are supported, up to {{ Number::fileSize(config('dumps.max_upload_kilobytes') * 1024) }}.
                        </div>

                        <button type="submit" class="btn btn-primary mt-3">Upload</button>
                    </form>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
