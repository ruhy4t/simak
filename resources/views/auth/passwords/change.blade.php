@extends('layouts.app')

@section('title', 'Ganti Password')

@section('content')
    <div class="min-h-[80vh] flex items-center justify-center">
        <div class="max-w-md w-full bg-white rounded-xl shadow-lg border border-red-100 overflow-hidden">
            <!-- Header -->
            <div class="bg-red-50 px-6 py-4 border-b border-red-100 flex items-center gap-3">
                <div class="w-10 h-10 bg-red-100 rounded-full flex items-center justify-center shrink-0">
                    <i class="bi bi-shield-lock text-red-600 text-xl"></i>
                </div>
                <div>
                    <h2 class="text-lg font-bold text-red-800">Keamanan Akun</h2>
                    <p class="text-xs text-red-600">Anda wajib mengganti password.</p>
                </div>
            </div>

            <div class="p-6">
                @if(session('warning'))
                    <div class="mb-4 bg-yellow-50 border border-yellow-200 rounded-lg p-4 flex items-start gap-3">
                        <i class="bi bi-exclamation-triangle text-yellow-600 mt-0.5"></i>
                        <p class="text-sm text-yellow-800">{{ session('warning') }}</p>
                    </div>
                @endif
                @if($errors->any())
                    <div class="mb-4 bg-red-50 border border-red-200 rounded-lg p-4" role="alert" aria-live="polite">
                        <p class="text-sm font-medium text-red-800">Password belum diubah. Periksa kembali:</p>
                        <ul class="mt-2 list-disc list-inside text-sm text-red-700">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif
                @if(session('status'))
                    <div class="mb-4 bg-green-50 border border-green-200 rounded-lg p-4 text-sm text-green-800" role="status">{{ session('status') }}</div>
                @endif

                <form action="{{ route('password.update') }}" method="POST" class="space-y-4">
                    @csrf

                    <div>
                        <label for="current_password" class="block text-sm font-medium text-gray-700 mb-1">Password Saat Ini / Password Sementara</label>
                        <div class="relative" x-data="{ show: false }">
                            <input type="password" :type="show ? 'text' : 'password'" id="current_password" name="current_password" required autocomplete="current-password" aria-describedby="current-password-help"
                                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-red-100 focus:border-red-500 outline-hidden pr-10">
                            <button type="button" @click="show = !show"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-hidden z-10 transition-colors cursor-pointer">
                                <i class="bi" :class="show ? 'bi-eye-slash-fill' : 'bi-eye-fill'"></i>
                            </button>
                        </div>
                        <p id="current-password-help" class="text-xs text-gray-500 mt-2">
                            Masukkan password yang digunakan untuk login tadi. Jika akun baru dibuat atau direset, gunakan password sementara terbaru dari admin, bukan password sebelum reset.
                        </p>
                        @error('current_password')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                    </div>

                    <div class="border-t border-gray-100 my-4"></div>

                    <div>
                        <label for="password" class="block text-sm font-medium text-gray-700 mb-1">Password Baru</label>
                        <div class="relative" x-data="{ show: false }">
                            <input type="password" :type="show ? 'text' : 'password'" id="password" name="password" required minlength="8" autocomplete="new-password" aria-describedby="password-help"
                                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary-100 focus:border-primary-500 outline-hidden pr-10">
                            <button type="button" @click="show = !show"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-hidden z-10 transition-colors cursor-pointer">
                                <i class="bi" :class="show ? 'bi-eye-slash-fill' : 'bi-eye-fill'"></i>
                            </button>
                        </div>
                    </div>

                    <div>
                        <label for="password_confirmation" class="block text-sm font-medium text-gray-700 mb-1">Konfirmasi Password Baru</label>
                        <div class="relative" x-data="{ show: false }">
                            <input type="password" :type="show ? 'text' : 'password'" id="password_confirmation" name="password_confirmation" required minlength="8" autocomplete="new-password"
                                class="w-full px-4 py-2 border rounded-lg focus:ring-2 focus:ring-primary-100 focus:border-primary-500 outline-hidden pr-10">
                            <button type="button" @click="show = !show"
                                class="absolute right-3 top-1/2 -translate-y-1/2 text-gray-500 hover:text-gray-700 focus:outline-hidden z-10 transition-colors cursor-pointer">
                                <i class="bi" :class="show ? 'bi-eye-slash-fill' : 'bi-eye-fill'"></i>
                            </button>
                        </div>
                        @error('password')
                            <p class="text-xs text-red-600 mt-1">{{ $message }}</p>
                        @enderror
                        <p class="text-xs text-gray-500 mt-2">
                            <i class="bi bi-info-circle mr-1"></i>
                            <span id="password-help">Minimal 8 karakter, mengandung huruf dan angka. Konfirmasi harus sama persis.</span>
                        </p>
                    </div>

                    <button type="submit"
                        class="w-full py-2.5 bg-red-600 hover:bg-red-700 text-white font-medium rounded-lg transition shadow-md hover:shadow-lg flex items-center justify-center gap-2">
                        <i class="bi bi-check-lg"></i> Simpan Password Baru
                    </button>
                </form>
            </div>

            <div
                class="bg-gray-50 px-6 py-3 border-t border-gray-100 flex justify-between items-center text-xs text-gray-500">
                <span>&copy; {{ date('Y') }} SIMAK</span>
                <form action="{{ route('logout') }}" method="POST">
                    @csrf
                    <button type="submit" class="text-gray-600 hover:text-red-600 font-medium">Log Out</button>
                </form>
            </div>
        </div>
    </div>@endsection
