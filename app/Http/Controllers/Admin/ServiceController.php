<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ServiceRequest;
use App\Models\Order;
use App\Models\Service;
use App\Support\AuditTrail;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Str;

class ServiceController extends Controller
{
    private const FIELDS = ['name', 'slug', 'description', 'default_duration_minutes', 'base_price', 'icon', 'is_active'];

    public function index(): View
    {
        $services = Service::withCount('therapists')->orderBy('name')->get();

        return view('admin.services.index', compact('services'));
    }

    public function create(): View
    {
        return view('admin.services.form', ['service' => new Service(['is_active' => true, 'default_duration_minutes' => 60])]);
    }

    public function store(ServiceRequest $request): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');
        $data['slug'] = $this->uniqueSlug($data['name']);

        $service = Service::create($data);

        AuditTrail::record('service.created', 'service', $service->id, null, $service->only(self::FIELDS));

        return redirect()->route('admin.services.index')
            ->with('status', "Layanan \"{$service->name}\" berhasil ditambahkan.");
    }

    public function edit(Service $service): View
    {
        return view('admin.services.form', compact('service'));
    }

    public function update(ServiceRequest $request, Service $service): RedirectResponse
    {
        $data = $request->validated();
        $data['is_active'] = $request->boolean('is_active');

        $service->fill($data);
        $changes = $service->getDirty();

        if ($changes) {
            $old = array_intersect_key($service->getOriginal(), $changes);
            $service->save();
            AuditTrail::record('service.updated', 'service', $service->id, $old, $changes);
        }

        return redirect()->route('admin.services.index')
            ->with('status', "Layanan \"{$service->name}\" berhasil diperbarui.");
    }

    public function destroy(Service $service): RedirectResponse
    {
        // FK orders & therapist_services memakai onDelete('cascade'): menghapus layanan
        // yang sudah dipakai akan ikut menghapus pesanan & tarif terapis. Jadi diblokir.
        $hasOrders = Order::where('service_id', $service->id)->exists();
        $usedByTherapists = $service->therapists()->exists();

        if ($hasOrders || $usedByTherapists) {
            return back()->with('error', "Layanan \"{$service->name}\" sudah dipakai terapis atau pesanan, jadi tidak bisa dihapus. Nonaktifkan saja lewat tombol Ubah.");
        }

        $id = $service->id;
        $snapshot = $service->only(self::FIELDS);
        $service->delete();

        AuditTrail::record('service.deleted', 'service', $id, $snapshot, null);

        return back()->with('status', "Layanan \"{$snapshot['name']}\" berhasil dihapus.");
    }

    private function uniqueSlug(string $name): string
    {
        $base = Str::slug($name) ?: 'layanan';
        $slug = $base;
        $i = 2;

        while (Service::where('slug', $slug)->exists()) {
            $slug = $base.'-'.$i++;
        }

        return $slug;
    }
}
