@extends('layouts.front')
@section('title', 'Privacy Policy')
@section('content')
    <section class="clc-breadcrumb-banner">
        <div class="container">
            <h1>Privacy Policy</h1>
            <nav aria-label="breadcrumb"><ol class="breadcrumb"><li class="breadcrumb-item"><a href="{{ route('home') }}">Home</a></li><li class="breadcrumb-item active">Privacy Policy</li></ol></nav>
        </div>
    </section>
    <section class="pt-80 pb-100">
        <div class="container">
            <div class="clc-card p-4 p-md-5">
                <h3 style="color:#0C1F42" class="mb-3">Data Protection &amp; Privacy Notice</h3>
                <p>Clinical Lab Connect is committed to safeguarding personal data in accordance with the Personal Data Protection Act of the United Republic of Tanzania.</p>
                <h5>1. Information We Collect</h5>
                <p>We collect account contact details, professional credentials, HLPC registration and licence records, academic certificates, CVs, institutional registration documents, and platform activity audit logs solely for verification, recruitment, and platform governance.</p>
                <h5>2. Protected Storage &amp; Access Control</h5>
                <p>All uploaded certificates, licences, and CVs are stored in private non-public storage and accessed exclusively via authenticated, role-authorized download endpoints.</p>
                <h5>3. Contact for Data Rights</h5>
                <p>Users may update their profiles at any time or contact <strong>support@clinicallabconnect.co.tz</strong> for data inquiries.</p>
            </div>
        </div>
    </section>
@endsection
