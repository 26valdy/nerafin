@extends('layouts.app')

@section('title', 'Beranda - Keuangan LSP')

@section('content')
<script>
    window.location.href = "{{ Auth::user()->isKetua() ? route('ketua.dashboard') : route('dashboard') }}";
</script>
<div class="p-8 text-center text-xs text-lspgray-muted">
    Mengarahkan ke dashboard sesuai peran...
</div>
@endsection
