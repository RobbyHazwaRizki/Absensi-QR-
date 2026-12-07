<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\ScanDevice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ScanDeviceController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('ScanDevices/Index', [
            'devices' => ScanDevice::with('registrar')->latest()->get(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
        ]);

        ScanDevice::create([
            'name'          => $data['name'],
            'registered_by' => $request->user()->id,
            'is_active'     => true,
        ]);

        return back()->with('success', 'Perangkat scan berhasil didaftarkan.');
    }

    public function update(Request $request, ScanDevice $scanDevice): RedirectResponse
    {
        $scanDevice->update([
            'is_active' => $request->boolean('is_active', ! $scanDevice->is_active),
        ]);

        return back()->with('success', 'Status perangkat scan diperbarui.');
    }

    public function destroy(ScanDevice $scanDevice): RedirectResponse
    {
        $scanDevice->delete();

        return back()->with('success', 'Perangkat scan dihapus.');
    }
}
