<!DOCTYPE html>
<html lang="id">

<head>
    @include('partials.head')
</head>

<body class="flex min-h-screen items-center justify-center bg-canvas px-4 py-10">
    <div class="w-full max-w-md">
        {{ $slot }}
    </div>
</body>

</html>
