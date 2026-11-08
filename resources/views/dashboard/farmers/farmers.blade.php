@extends('dashboard.template')
@section('title', 'Pertanian')

@include('dashboard.js.main')

@section('content')
<script src=""></script>
<div class="main-content-container container-fluid px-4 m-2">
    <!-- Page Header -->
    <div class="page-header row no-gutters py-4">
      <div class="col-12 col-sm-4  text-sm-left mb-0">
        <span class="text-uppercase page-subtitle">Dashboard</span>
        <h3 class="page-title">DATA PETANI</h3>
      </div>
    </div>
    <div class="row">
        <div class="col">
          <div class="card card-small mb-4">
            <div class="card-header border-bottom">
            <button type="button" class="btn btn-primary" data-bs-toggle="modal" data-bs-target="#add-pertanian">Tambah Data</button>
            </div>
            <div class="card-body p-0 pb-3 text-center">
        <table class="table table-striped" id="table-1">
            <thead>
                <tr>
                    <th class="text-center">No</th>
                    <th>Id</th>
                    <th>Nama</th>
                    <th>NIK</th>
                    <th>Kecamatan</th>
                    <th>Land Area</th>
                    <th>Alamat</th>
                    <th>Action</th>
                </tr>
            </thead>
            <tfoot>
                <!-- footer content -->
            </tfoot>
            @include('dashboard.farmers.add-farmers ')
            <tbody>
                @foreach ($farmers as $data)
                <tr class="text-center">
                    <td class="text-center">{{ $loop->iteration }}</td>
                    <td>{{ $data->id }}</td>
                    <td>{{ $data->name }}</td>
                    <td>{{ $data->nik }}</td>
                    <td>{{ $data->id_subdistrict }}</td>
                    <td>{{ $data->land_area }}</td>
                    <td>{{ $data->address }}</td>

                    <td>

                        <button onclick="editFarmer({{ $data->id }})" type="button" data-bs-toggle="modal" data-bs-target="#edit-farmers" class="btn btn-warning">Edit</button>
                        <button class="btn btn-danger btn-delete" data-id="{{ $data->id }}">Delete</button>

                    </td>
                </tr>

                @endforeach
            </tbody>
        </table>
    </div>
    </div>
    </div>
    </div>
    </div>

    @include('dashboard.farmers.edit-farmers')
        <!-- Modal untuk menampilkan koordinat -->
        <div class="modal fade" id="coordinateModal" tabindex="-1" role="dialog" aria-labelledby="coordinateModalLabel" aria-hidden="true">
            <div class="modal-dialog modal-dialog-scrollable" role="document">
                <div class="modal-content">
                    <div class="modal-header">
                        <h5 class="modal-title" id="coordinateModalLabel">Koordinat</h5>
                        <button type="button" class="close" data-dismiss="modal" aria-label="Close">
                            <span aria-hidden="true">&times;</span>
                        </button>
                    </div>
                    <div class="modal-body">
                        <p id="coordinateContent"></p>

                    </div>
                    <script>
                       $(document).ready(function () {
                            $('#table-3').DataTable({
                                "paging": true,
                                "pageLength": 25
                            });

                            // Menampilkan koordinat dalam modal saat tombol mata ditekan
                            $('.show-coordinate').on('click', function () {
                                var coordinate = $(this).data('coordinate');
                                $('#coordinateContent').text("Koordinat: " + coordinate);
                            });
                        });

                    </script>
                    <div class="modal-footer">
                        <button type="button" class="btn btn-secondary" data-dismiss="modal">Close</button>
                    </div>
                </div>
            </div>
        </div>


@include('dashboard.farmers.pertanianAjax')

@endsection
