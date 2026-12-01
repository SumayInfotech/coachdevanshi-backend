@extends('admin.layouts.master')

@section('title', 'Edit Notification')

@section('content')
<div class="main-container container-fluid">
    <div class="page-header">
        <h1 class="page-title">Edit Notification</h1>
        <div class="breadcrumb-style3">
            <ol class="breadcrumb1">
                <li class="breadcrumb-item1 active"><a href="{{ route('admin.dashboard') }}">Dashboard</a></li>
                <li class="breadcrumb-item1 active"><a href="{{ route($routePrefix . '.index') }}">Notifications</a></li>
                <li class="breadcrumb-item1" aria-current="page">Edit</li>
            </ol>
        </div>
    </div>

    <form id="broadcastForm" method="POST" action="{{ route($routePrefix . '.update', $broadcast->uuid) }}" enctype="multipart/form-data" autocomplete="off">
        @csrf
        @method('PUT')
        @include('admin.broadcast-notifications._form')
    </form>
</div>
@endsection

@section('scripts')
    @include('admin.broadcast-notifications._form_scripts')
@endsection
