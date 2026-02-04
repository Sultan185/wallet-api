<?php

namespace Modules\Catalog\Http\Controllers;

use Illuminate\Routing\Controller;
use Illuminate\Support\Str;
use Modules\Catalog\Actions\PurchaseServiceAction;
use Modules\Catalog\Models\Service;
use Modules\Catalog\Http\Requests\StoreServiceRequest;
use Modules\Catalog\Http\Requests\UpdateServiceRequest;
use Modules\Catalog\Http\Requests\PurchaseServiceRequest;
use Modules\Catalog\Http\Resources\ServiceResource;

class ServiceController extends Controller
{
    public function __construct(
        private PurchaseServiceAction $purchaseAction,
    ) {}

    public function index()
    {
        $services = Service::where('is_active', true)->paginate(15);

        return response()->json(['data' => ServiceResource::collection($services)]);
    }

    public function store(StoreServiceRequest $request)
    {
        try {
            $service = Service::create([
                'name' => $request->name,
                'slug' => Str::slug($request->name),
                'description' => $request->description,
                'price' => $request->price,
                'is_active' => true,
            ]);

            return response()->json([
                'message' => 'Service created successfully',
                'data' => new ServiceResource($service),
            ], 201);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function show(Service $service)
    {
        return response()->json(['data' => new ServiceResource($service)]);
    }

    public function update(UpdateServiceRequest $request, Service $service)
    {
        try {
            $service->update([
                'name' => $request->name ?? $service->name,
                'description' => $request->description ?? $service->description,
                'price' => $request->price ?? $service->price,
                'is_active' => $request->is_active ?? $service->is_active,
            ]);

            return response()->json([
                'message' => 'Service updated successfully',
                'data' => new ServiceResource($service),
            ]);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function destroy(Service $service)
    {
        try {
            $service->delete();

            return response()->json(['message' => 'Service deleted successfully']);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }
    }

    public function purchase(PurchaseServiceRequest $request)
    {
        try {
            $service = Service::findOrFail($request->service_id);
            $wallet = auth()->user()->wallet;

            if (!$wallet) {
                return response()->json(['message' => 'Wallet not found'], 404);
            }

            $transaction = $this->purchaseAction->execute($wallet, $service);

            return response()->json([
                'message' => 'Service purchased successfully',
                'data' => [
                    'transaction' => $transaction,
                    'wallet_balance' => $wallet->fresh()->balance,
                ],
            ], 201);
        } catch (\InvalidArgumentException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } catch (\Exception $e) {
            return response()->json(['message' => $e->getMessage()], 500);
        }
    }
}
