<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>404 Not Found</title>

    <!-- Bootstrap 5 -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <style>
        body {
            background: linear-gradient(135deg, #4e73df, #1cc88a);
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-family: 'Poppins', sans-serif;
        }

        .card-404 {
            background: rgba(255, 255, 255, 0.15);
            backdrop-filter: blur(10px);
            border-radius: 20px;
            padding: 40px;
            text-align: center;
            color: #fff;
            width: 100%;
            max-width: 480px;
            box-shadow: 0 15px 30px rgba(0, 0, 0, 0.2);
        }

        .btn-home {
            background: #fff;
            color: #4e73df;
            font-weight: 600;
            border-radius: 50px;
            padding: 10px 25px;
            transition: .3s;
        }

        .btn-home:hover {
            background: #4e73df;
            transform: scale(1.05);
        }

        .big-text {
            font-size: 6rem;
            font-weight: 800;
            margin-bottom: 20px;
        }
    </style>
</head>

<body>

    <div class="card-404 animate__animated animate__fadeInDown">
        <div class="big-text">404</div>
        <h3 class="mb-3">Oops! Halaman Tidak Ditemukan</h3>
        <p class="mb-4">
            Sepertinya halaman yang kamu cari sudah tidak ada atau sedang dipindahkan.
        </p>

        <a href="{{ url('/') }}" class="btn btn-home">
            Kembali ke Beranda
        </a>
    </div>

</body>

</html>
