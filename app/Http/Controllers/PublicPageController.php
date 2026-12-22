<?php

namespace App\Http\Controllers;

use App\Enums\GoverningBody;
use App\Models\Mandate;
use Illuminate\View\View;

class PublicPageController extends Controller
{
    public function about(): View
    {
        return view('public.about', [
            'board' => Mandate::ofGoverningBody(GoverningBody::BOARD)->with('user')->get(),
        ]);
    }

    public function team(): View
    {
        return view('public.team', [
            'board' => Mandate::ofGoverningBody(GoverningBody::BOARD)->with('user')->get(),
            'council' => Mandate::ofGoverningBody(GoverningBody::COUNCIL)->with('user')->get(),
        ]);
    }
}
