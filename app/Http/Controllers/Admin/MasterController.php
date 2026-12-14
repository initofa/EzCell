<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\DeviceCategoryRequest;
use App\Models\DeviceCategory;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

/** Master kategori kerusakan (device_categories). */
class MasterController extends Controller
{
    public function index(): View
    {
        abort_unless(request()->user()->can('kelola-master-data'), 403);

        return view('admin.master', [
            'categories' => DeviceCategory::query()->withCount('orders')->orderBy('device_type')->orderBy('damage_name')->get(),
        ]);
    }

    public function store(DeviceCategoryRequest $request): RedirectResponse
    {
        DeviceCategory::query()->create($request->validated() + ['is_active' => $request->boolean('is_active', true)]);

        return back()->with('status', 'Kategori kerusakan ditambahkan.');
    }

    public function update(DeviceCategoryRequest $request, DeviceCategory $category): RedirectResponse
    {
        $category->update($request->validated() + ['is_active' => $request->boolean('is_active')]);

        return back()->with('status', 'Kategori kerusakan diperbarui.');
    }

    public function destroy(DeviceCategory $category): RedirectResponse
    {
        abort_unless(request()->user()->can('kelola-master-data'), 403);

        if ($category->orders()->exists()) {
            // Sudah dipakai order: nonaktifkan agar riwayat tidak rusak
            $category->update(['is_active' => false]);

            return back()->with('status', 'Kategori sudah dipakai pesanan, jadi hanya dinonaktifkan.');
        }

        $category->delete();

        return back()->with('status', 'Kategori dihapus.');
    }
}
