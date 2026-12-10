<!DOCTYPE html>
<html lang="en">
    <head>
        @include('partials.head')
        <title>Current status</title>
    </head>
    <body class="min-h-screen bg-zinc-50 text-zinc-900">
        <main class="mx-auto w-full max-w-[1400px] px-6 py-10">
            @include('partials.meeting-report', ['report' => $report, 'actions' => false])
        </main>
        @fluxScripts
    </body>
</html>
