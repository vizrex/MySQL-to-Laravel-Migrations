@extends('layouts.app')

@section('content')
<div class="container text-center py-5">
    <h1 class="display-4">MySQL to Laravel</h1>
    <p class="lead mb-4">Convert an existing MySQL database to Laravel migrations.</p>

    <a class="btn btn-primary btn-lg" href="{{ route('home') }}">Get started</a>

    <ul class="nav justify-content-center mt-5">
        <li class="nav-item"><a class="nav-link" href="http://vizrex.com">Vizrex Website</a></li>
        <li class="nav-item"><a class="nav-link" href="https://facebook.com/VizrexPakistan">Facebook</a></li>
        <li class="nav-item"><a class="nav-link" href="https://twitter.com/VizrexPakistan">Twitter</a></li>
        <li class="nav-item"><a class="nav-link" href="https://www.linkedin.com/company/vizrex">LinkedIn</a></li>
        <li class="nav-item"><a class="nav-link" href="https://github.com/Vizrex">GitHub</a></li>
    </ul>
</div>
@endsection
