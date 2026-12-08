<?php

namespace App\Http\Controllers;

use App\Http\Resources\VaultItemResource;
use App\Models\ActivityLog;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

class VaultItemController extends Controller
{
    public function index(Request $request): AnonymousResourceCollection
    {
        $vaultItems = $request->user()->vaultItems()->latest()->get();

        return VaultItemResource::collection($vaultItems);
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $this->validateVaultItem($request);

        $vaultItem = $request->user()->vaultItems()->create($validated);

        ActivityLog::record($request, 'vault_item_created');

        return (new VaultItemResource($vaultItem))->response()->setStatusCode(201);
    }

    public function show(Request $request, string $vaultItem): VaultItemResource
    {
        $foundVaultItem = $request->user()->vaultItems()->findOrFail($vaultItem);

        return new VaultItemResource($foundVaultItem);
    }

    public function update(Request $request, string $vaultItem): VaultItemResource
    {
        $foundVaultItem = $request->user()->vaultItems()->findOrFail($vaultItem);

        $validated = $this->validateVaultItem($request);

        $foundVaultItem->update($validated);

        ActivityLog::record($request, 'vault_item_updated');

        return new VaultItemResource($foundVaultItem);
    }

    public function destroy(Request $request, string $vaultItem): Response
    {
        $foundVaultItem = $request->user()->vaultItems()->findOrFail($vaultItem);

        $foundVaultItem->delete();

        ActivityLog::record($request, 'vault_item_deleted');

        return response()->noContent();
    }

    private function validateVaultItem(Request $request): array
    {
        return $request->validate([
            'ciphertext' => ['required', 'string'],
            'iv' => ['required', 'string', 'max:255'],
            'version' => ['required', 'integer', 'min:1'],
        ]);
    }
}
