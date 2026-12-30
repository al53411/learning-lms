<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Akses Ditolak</title>
    <script src="https://cdn.tailwindcss.com"></script>
</head>
<body class="bg-slate-100 flex items-center justify-center min-h-screen p-4">
    <div class="bg-white border border-slate-200 rounded-xl shadow-sm max-w-md w-full p-6 text-center space-y-4">
        <div class="w-14 h-14 mx-auto rounded-full bg-amber-100 text-amber-600 flex items-center justify-center text-2xl font-bold">
            !
        </div>
        <h1 class="text-lg font-bold text-slate-800">Akses Tidak Diizinkan</h1>
        <p class="text-sm text-slate-600">
            {{ $exception->getMessage() ?: 'Menu ini sedang dinonaktifkan atau khusus untuk role tertentu.' }}
        </p>
        <a href="{{ url()->previous() }}"
           class="inline-block px-5 py-2.5 bg-blue-600 hover:bg-blue-700 text-white text-xs font-bold rounded-lg transition">
            Kembali ke Halaman Sebelumnya
        </a>
    </div>
</body>
</html>