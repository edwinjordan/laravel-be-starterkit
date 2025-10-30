<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\MenuRequest;
use App\Http\Resources\MenuResource;
use App\Models\Menu;
use App\Services\MenuService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;

class MenuController extends Controller
{
    protected $menuService;

    public function __construct(MenuService $menuService)
    {
        $this->menuService = $menuService;
    }

    /**
     * Display a listing of the resource.
     */
    public function index(Request $request): JsonResponse
    {
        try {
            $hierarchical = $request->boolean('hierarchical', false);
            
            if ($hierarchical) {
                $menus = $this->menuService->getHierarchical();
            } else {
                $menus = $this->menuService->getActive();
            }

            return response()->json([
                'success' => true,
                'message' => 'Menu berhasil diambil',
                'data' => MenuResource::collection($menus)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Store a newly created resource in storage.
     */
    public function store(MenuRequest $request): JsonResponse
    {
        try {
            $menu = $this->menuService->create($request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Menu berhasil dibuat',
                'data' => new MenuResource($menu)
            ], 201);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal membuat menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Display the specified resource.
     */
    public function show(Menu $menu): JsonResponse
    {
        try {
            return response()->json([
                'success' => true,
                'message' => 'Menu berhasil diambil',
                'data' => new MenuResource($menu->load('parent', 'children'))
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengambil menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Update the specified resource in storage.
     */
    public function update(MenuRequest $request, Menu $menu): JsonResponse
    {
        try {
            $menu = $this->menuService->update($menu, $request->validated());

            return response()->json([
                'success' => true,
                'message' => 'Menu berhasil diperbarui',
                'data' => new MenuResource($menu)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Remove the specified resource from storage.
     */
    public function destroy(Menu $menu): JsonResponse
    {
        try {
            $this->menuService->delete($menu);

            return response()->json([
                'success' => true,
                'message' => 'Menu berhasil dihapus'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal menghapus menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Toggle menu status
     */
    public function toggleStatus(Menu $menu): JsonResponse
    {
        try {
            $menu = $this->menuService->toggleStatus($menu);

            return response()->json([
                'success' => true,
                'message' => 'Status menu berhasil diubah',
                'data' => new MenuResource($menu)
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal mengubah status menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Reorder menus
     */
    public function reorder(Request $request): JsonResponse
    {
        $request->validate([
            'menu_ids' => 'required|array',
            'menu_ids.*' => 'required|integer|exists:menus,id'
        ]);

        try {
            $this->menuService->reorder($request->menu_ids);

            return response()->json([
                'success' => true,
                'message' => 'Urutan menu berhasil diperbarui'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Gagal memperbarui urutan menu',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
