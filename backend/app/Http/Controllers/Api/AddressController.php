<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddressRequest;
use App\Http\Resources\AddressResource;
use App\Models\Address;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AddressController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $addresses = $request->user()->addresses()->orderByDesc('is_default')->latest()->get();

        return response()->json([
            'data' => AddressResource::collection($addresses),
        ]);
    }

    public function store(AddressRequest $request): JsonResponse
    {
        $data = $request->validated();
        $user = $request->user();

        if (! empty($data['is_default']) || $user->addresses()->count() === 0) {
            $user->addresses()->update(['is_default' => false]);
            $data['is_default'] = true;
        }

        $address = $user->addresses()->create($data);

        return response()->json([
            'message' => 'Address saved successfully.',
            'data' => new AddressResource($address),
        ], 201);
    }

    public function update(AddressRequest $request, Address $address): JsonResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $data = $request->validated();
        if (! empty($data['is_default'])) {
            $request->user()->addresses()->where('id', '!=', $address->id)->update(['is_default' => false]);
        }

        $address->update($data);

        return response()->json([
            'message' => 'Address updated successfully.',
            'data' => new AddressResource($address->fresh()),
        ]);
    }

    public function destroy(Request $request, Address $address): JsonResponse
    {
        abort_if($address->user_id !== $request->user()->id, 403);

        $address->delete();

        return response()->json([
            'message' => 'Address removed successfully.',
        ]);
    }
}
