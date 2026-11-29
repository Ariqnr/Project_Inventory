<?php

namespace App\Http\Controllers;

use App\Http\Requests\StoreSupplierRequest;
use App\Models\Supplier;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;

class SupplierController extends Controller
{
    /**
     * List suppliers with product and open PO counts.
     */
    public function index(): View
    {
        $suppliers = Supplier::query()
            ->withCount([
                'products',
                'purchaseOrders as open_purchase_orders_count' => fn ($query) => $query->whereIn('status', ['draft', 'approved', 'sent']),
            ])
            ->orderBy('name')
            ->get();

        return view('admin.suppliers.index', [
            'suppliers' => $suppliers,
        ]);
    }

    public function store(StoreSupplierRequest $request): RedirectResponse
    {
        $supplier = Supplier::query()->create($request->validated());

        return back()->with('success', "Supplier {$supplier->name} berhasil ditambahkan.");
    }

    public function update(StoreSupplierRequest $request, Supplier $supplier): RedirectResponse
    {
        $supplier->update($request->validated());

        return back()->with('success', "Supplier {$supplier->name} berhasil diperbarui.");
    }
}
