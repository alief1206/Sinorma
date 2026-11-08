@extends('dashboard.template')
@section('title', 'Dashboard')

@include('dashboard.js.profile')

@section('content')
<div class="main-content-container container-fluid px-4">
  <!-- Page Header -->
  <div class="page-header row no-gutters py-4">
    <div class="col-12 col-sm-4 text-center text-sm-left mb-0">
      <span class="text-uppercase page-subtitle">Overview</span>
      <h3 class="page-title">User Profile</h3>
    </div>
   
  </div>
  <!-- End Page Header -->
  <!-- Default Light Table -->
  <div class="row">
    <div class="col-lg-4">
      <div class="card card-small mb-4 pt-3">
        <div class="card-header border-bottom text-center">
          <div class="mb-3 mx-auto">
            <img class="rounded-circle" src="{{ url('assets/images/avatars/0.png') }}" alt="User Avatar" width="110"> </div>
          <h4 class="mb-0">{{ $user->name }}</h4>
          <span class="text-muted d-block mb-2">{{ $user->role=='1'?"Admin":"Petugas Lapang" }}</span>
        </div>
      </div>
    </div>
    <div class="col-lg-8">
      <div class="card card-small mb-4">
        <div class="card-header border-bottom">
          <h6 class="m-0">Account Detail</h6>
        </div>
        <ul class="list-group list-group-flush">
          <li class="list-group-item p-3">
            <div class="row">
              <div class="col">
                <form>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="feFirstName">Nama</label>
                            <input type="text" class="form-control" id="feFirstName" placeholder="Nama" name="name" value="{{ $user->name }}">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="email">Email</label>
                            <input type="text" class="form-control" readonly id="email" placeholder="Email" value="{{ $user->email }}">
                        </div>
                    </div>
                    <div class="form-row">
                        <div class="form-group col-md-6">
                            <label for="password">Password</label>
                            <input type="password" class="form-control" id="password" name="password" placeholder="********">
                        </div>
                        <div class="form-group col-md-6">
                            <label for="fePassword">Konfirmasi Password</label>
                            <input type="password" class="form-control" id="fePassword" name="password_confirmation" placeholder="********">
                        </div>
                    </div>
                  <button type="button" class="btn btn-primary w-100 btn-update-profile">Ubah Profile</button>
                </form>
              </div>
            </div>
          </li>
        </ul>
      </div>
    </div>
  </div>
  <!-- End Default Light Table -->
</div>
@endsection
