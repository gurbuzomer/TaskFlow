<?php

namespace App\Http\Controllers;

use App\Models\ShareLink;
use App\Services\MeetingReport;
use Illuminate\Http\Response;
use Illuminate\View\View;

class PresentationController extends Controller
{
    public function __invoke(string $token): View|Response
    {
        $link = ShareLink::query()->where('token', $token)->whereNull('revoked_at')->first();

        if (! $link) {
            return response()->view('presentation.closed', [], 404);
        }

        $window = request()->query('window') === 'last14' ? 'last14' : 'last7';

        return view('presentation.show', [
            'report' => app(MeetingReport::class)->payload($window),
        ]);
    }
}
