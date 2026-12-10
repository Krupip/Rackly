<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Lupa Kata Sandi — Rackly Billiard</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    <style>
        * { font-family: 'Inter', sans-serif; }
        .bg-brand-green { background-color: #1a5c38; }
        .hover-brand:hover { background-color: #14422a; }
        .focus-brand:focus { outline: none; border-color: #1a5c38; box-shadow: 0 0 0 3px rgba(26,92,56,0.15); }
    </style>
</head>
<body class="min-h-screen bg-gray-50 antialiased flex items-center justify-center px-5 py-10">
    <main class="w-full max-w-md rounded-2xl bg-white p-8 shadow-sm sm:p-10">
        <div class="mb-6 flex items-center gap-3">
            <div class="flex h-11 w-11 items-center justify-center rounded-full bg-brand-green text-xl font-bold text-white">8</div>
            <div>
                <p class="font-bold uppercase tracking-wide text-gray-900">Rackly</p>
                <p class="text-xs text-gray-500">Billiard Club</p>
            </div>
        </div>

        <p class="mb-2 text-xs font-bold uppercase tracking-widest text-green-800">Pemulihan akun</p>
        <h1 class="mb-2 text-2xl font-extrabold text-gray-900">Lupa kata sandi?</h1>
        <p class="mb-6 text-sm leading-relaxed text-gray-600">
            Masukkan email yang kamu gunakan saat mendaftar. Jika email terdaftar, kami akan mengirim tautan untuk membuat kata sandi baru.
        </p>

        @if (session('status'))
            <div class="mb-4 rounded-lg bg-green-50 p-3 text-sm text-green-800">{{ session('status') }}</div>
        @endif

        <form method="POST" action="{{ route('password.email') }}" class="space-y-4">
            @csrf
            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-gray-700">Alamat email</label>
                <input id="email" name="email" type="email" autocomplete="email" required autofocus
                       value="{{ old('email') }}" placeholder="kamu@email.com"
                       class="focus-brand w-full rounded-lg border border-gray-300 px-4 py-3 text-sm transition">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>
            <button type="submit" class="bg-brand-green hover-brand w-full rounded-lg px-6 py-3.5 text-sm font-bold text-white transition">
                Kirim tautan reset
            </button>
        </form>

        <p class="mt-6 text-center text-sm text-gray-500">
            Ingat kata sandi?
            <a href="{{ route('login') }}" class="font-semibold text-green-800 hover:underline">Kembali ke halaman masuk</a>
        </p>
    </main>
</body>
</html>
