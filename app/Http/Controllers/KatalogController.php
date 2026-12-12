<?php

namespace App\Http\Controllers;

use App\Http\Resources\BarangKasirResource;
use App\Http\Resources\BarangOwnerResource;
use App\Http\Resources\PaketResource;
use App\Services\KatalogService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class KatalogController extends Controller
{
    public function __construct(
        private readonly KatalogService $katalogService
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $initialOpsi = $this->katalogService->opsiFilter();

        return view('katalog.index', [
            'isOwner' => $user->isOwner(),
            'initialOpsi' => $initialOpsi,
        ]);
    }

    public function data(Request $request): JsonResponse
    {
        $user = $request->user();
        $result = $this->katalogService->cari($request->all(), $user);
        $paginator = $result['paginator'];

        if ($result['jenis'] === 'Paket') {
            $items = PaketResource::collection($paginator->getCollection())->resolve($request);
        } else {
            $resourceClass = $user->isOwner()
                ? BarangOwnerResource::class
                : BarangKasirResource::class;

            $items = $resourceClass::collection($paginator->getCollection())->resolve($request);
        }

        return response()->json([
            'jenis' => $result['jenis'],
            'data' => $items,
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
            ],
            'filter_opsi' => $result['filter_opsi'],
        ]);
    }
}
