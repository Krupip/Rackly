<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Buat Kata Sandi Baru — Rackly Billiard</title>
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
        <h1 class="mb-2 text-2xl font-extrabold text-gray-900">Buat kata sandi baru</h1>
        <p class="mb-6 text-sm leading-relaxed text-gray-600">Pilih kata sandi baru untuk akun Rackly kamu.</p>

        <form method="POST" action="{{ route('password.store') }}" class="space-y-4">
            @csrf
            <input type="hidden" name="token" value="{{ $token }}">

            <div>
                <label for="email" class="mb-1.5 block text-sm font-semibold text-gray-700">Alamat email</label>
                <input id="email" name="email" type="email" autocomplete="email" required autofocus
                       value="{{ old('email', $email) }}" placeholder="kamu@email.com"
                       class="focus-brand w-full rounded-lg border border-gray-300 px-4 py-3 text-sm transition">
                @error('email')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password" class="mb-1.5 block text-sm font-semibold text-gray-700">Kata sandi baru</label>
                <input id="password" name="password" type="password" autocomplete="new-password" required
                       class="focus-brand w-full rounded-lg border border-gray-300 px-4 py-3 text-sm transition">
                @error('password')
                    <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                @enderror
            </div>

            <div>
                <label for="password_confirmation" class="mb-1.5 block text-sm font-semibold text-gray-700">Konfirmasi kata sandi</label>
                <input id="password_confirmation" name="password_confirmation" type="password" autocomplete="new-password" required
                       class="focus-brand w-full rounded-lg border border-gray-300 px-4 py-3 text-sm transition">
            </div>

            <button type="submit" class="bg-brand-green hover-brand w-full rounded-lg px-6 py-3.5 text-sm font-bold text-white transition">
                Simpan kata sandi baru
            </button>
        </form>
    </main>
</body>
</html>
