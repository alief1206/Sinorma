<!DOCTYPE html>
<html lang="en">
<head>
  <meta charset="UTF-8">
  <meta name="viewport" content="width=device-width, initial-scale=1.0">
  <title>SINORMA - Tani</title>
<link rel="shortcut icon" href="/assets/images/logo-sinorma-crop.png" type="image/x-icon">
  <!-- Bootstrap CSS -->
  <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/css/bootstrap.min.css" rel="stylesheet">
  <style>
    /* Navbar transparent */
    .navbar {
      background-color: transparent;
    }
    #logo-sinorma {
        height: cover ;
        width: 150px;
    }

    /* Background blend for hero section */
    .hero-section {
      background-image:url("/assets/images/bg-sinorma.jpg");
      background-size: cover;
      position: relative;
      height: 100vh;
      justify-content: center;
      color: white;
      background-color: rgb(73, 70, 70); /* Warna blend hitam */
      background-blend-mode: multiply; /* Mode blend multiply untuk menggabungkan gambar dengan warna hitam */
    }

    /* Hero content */
    .hero-content {
      position: relative;
      z-index: 2;
      text-align: center;
    }
  </style>
</head>
<body>

  <!-- Navbar -->
  <nav class="navbar navbar-expand-lg navbar-light fixed-top">
    <div class="container-fluid">
    <img id="logo-sinorma" src="/assets/images/logo-sinorma.png" alt="">
      <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#navbarNav" aria-controls="navbarNav" aria-expanded="false" aria-label="Toggle navigation">
        <span class="navbar-toggler-icon"></span>
      </button>
      <div class="collapse navbar-collapse" id="navbarNav">
        <ul class="navbar-nav ms-auto">
          <li class="nav-item">
           {{-- navigasi code --}}
          </li>
        </ul>
      </div>
    </div>
  </nav>

  <!-- Hero Section -->
  <section class="hero-section d-flex align-items-center">
<div class="card justifiy-content-center align-items-center rounded" @style('background-color:#F5F5F5;width:500px')>
    <div class="">
   <img class="mb-4 mt-2" @style('height: fit-content; width:150px;justifiy-content:center;align-items:center;') src="/assets/images/logo-sinorma.png" alt="">
    </div>
    <div>
<h6 class="text-black fst-italic mb-2">Silahkan Masukkan Data Diri Anda</h6>
<div class="form-group">
    <form>
        <div class="form-group row mb-3">
            <label for="name" class="col-sm-3 col-form-label text-black">Nama</label>
            <div class="col-sm-9">
                <input type="text" id="name" name="name" class="form-control border-success" placeholder="Masukkan Nama">
            </div>
        </div>

        <div class="form-group row mb-3">
            <label for="name" class="col-sm-3 col-form-label text-black">Email</label>
            <div class="col-sm-9">
                <input type="text" id="email" name="email" class="form-control border-success" placeholder="Masukkan Email">
            </div>
        </div>

        <div class="form-group row mb-3">
            <label for="nik" class="col-sm-3 col-form-label text-black">NIK</label>
            <div class="col-sm-9">
                <input type="text" id="nik" name="nik" class="form-control border-success" placeholder="Masukkan NIK">
            </div>
        </div>
        <div class="mb-3 form-check">
          <input type="checkbox" class="form-check-input border-success" id="exampleCheck1">
          <label class="form-check-label text-black" for="exampleCheck1">Check me out</label>
        </div>
        <button type="submit" class="btn btn-success mb-2" @style('margin-left:125px;')>Submit</button>
      </form>
</div>
    </div>
</div>
  </section>

  <!-- Bootstrap JS (optional for the navbar toggle) -->
  <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0-alpha1/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
