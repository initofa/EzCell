<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\DeviceCategory;
use Illuminate\Contracts\View\View;

class LandingController extends Controller
{
    public function index(): View
    {
        return view('landing', [
            'categories' => DeviceCategory::query()->where('is_active', true)->orderBy('device_type')->orderBy('damage_name')->limit(8)->get(),
        ]);
    }
}
