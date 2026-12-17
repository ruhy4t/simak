<script src="{{ asset('js/mutasi-upload.js') }}?v={{ config('app.asset_version') }}"
    data-sign-url="{{ route('api.upload-temp-url') }}"
    @env(['local', 'testing'])
        data-local-url="{{ route('api.upload-temp') }}"
    @endenv
></script>
