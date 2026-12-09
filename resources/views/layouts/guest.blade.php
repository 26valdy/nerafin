{{-- Layout tamu (sebelum login), digunakan oleh halaman autentikasi --}}
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Login - NERAFIN')</title>

    <!-- Google Fonts Inter -->
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@300;400;500;600;700&display=swap" rel="stylesheet">

    <!-- Tailwind CSS -->
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        navy: {
                            DEFAULT: '#0b1f3a',
                            dark: '#071527',
                            soft: '#133a58',
                        },
                        teal: {
                            DEFAULT: '#0f9188',
                            dark: '#0d8179',
                            soft: '#e8f7f5',
                        },
                        lspgreen: {
                            DEFAULT: '#159570',
                            soft: '#e8f7f1',
                        },
                        lspred: {
                            DEFAULT: '#dd4545',
                            soft: '#fdeeee',
                        },
                        lspyellow: {
                            DEFAULT: '#c78315',
                            soft: '#fff5df',
                        },
                        lspgray: {
                            bg: '#f4f7fa',
                            border: '#dce4ec',
                            text: '#172033',
                            soft: '#60708a',
                            muted: '#8d9bb0',
                        }
                    },
                    fontFamily: {
                        sans: ['Inter', 'ui-sans-serif', 'system-ui', 'sans-serif'],
                    }
                }
            }
        }
    </script>

    <style>
        body { font-family: 'Inter', sans-serif; }
    </style>

    @stack('styles')
</head>
<body class="bg-lspgray-bg text-lspgray-text min-h-screen antialiased">
    @yield('content')
    @stack('scripts')
</body>
</html>
