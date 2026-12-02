@extends('layouts.app')

@section('title', 'Health Card - ' . ($siteSettings['site_name'] ?? 'abcsheba'))

@section('content')
<div class="content" style="padding: 120px 0 60px;">
    <div class="container" style="max-width: 520px;">
        <div class="card text-center">
            <div class="card-body py-5">
                <i class="fas fa-times-circle fa-3x text-danger mb-3"></i>
                <h4>এই Health Card সচল নয়</h4>
                <p class="text-muted mb-0">কার্ডটি বাতিল, মেয়াদোত্তীর্ণ বা ভুল। কার্ড ধারককে নতুন QR সহ কার্ড দেখাতে বলুন।</p>
            </div>
        </div>
    </div>
</div>
@endsection
