@extends('layouts.front')
@section('title', 'Terms of Service')
@section('content')
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Terms of Service</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active">Terms of Service</li></ol></nav>
        </div>
    </section>
    <section class="pt-80 pb-100">
        <div class="container">
            <div class="clc-card p-4 p-md-5">
                <h3 style="color:#0C1F42" class="mb-3">Platform Terms &amp; Acceptable Use</h3>
                <p>By registering on Clinical Lab Connect, users confirm that all submitted academic certificates, HLPC registration numbers, licences, and institutional documents are authentic and accurate.</p>
                <h5>1. Credential Authenticity</h5>
                <p>Submitting falsified certificates, licences, or institutional registrations results in immediate account suspension and audit logging.</p>
                <h5>2. Editorial &amp; Job Moderation</h5>
                <p>All job vacancies, knowledge-hub articles, and public comments are subject to administrative review to uphold medical laboratory standards.</p>
            </div>
        </div>
    </section>
@endsection
