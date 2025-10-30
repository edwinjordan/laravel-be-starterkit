<?php

namespace App\Services;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

class MenuService
{
    /**
     * Get all menus in hierarchical structure
     */
    public function getHierarchical(): Collection
    {
        return Menu::getHierarchical();
    }

    /**
     * Get all active menus
     */
    public function getActive(): Collection
    {
        return Menu::active()->orderBy('sort_order')->get();
    }

    /**
     * Create new menu
     */
    public function create(array $data): Menu
    {
        return Menu::create($data);
    }

    /**
     * Update menu
     */
    public function update(Menu $menu, array $data): Menu
    {
        $menu->update($data);
        return $menu->fresh();
    }

    /**
     * Delete menu
     */
    public function delete(Menu $menu): bool
    {
        // Delete children first
        $menu->children()->delete();
        
        return $menu->delete();
    }

    /**
     * Toggle menu status
     */
    public function toggleStatus(Menu $menu): Menu
    {
        $menu->update(['is_active' => !$menu->is_active]);
        return $menu->fresh();
    }

    /**
     * Reorder menus
     */
    public function reorder(array $menuIds): bool
    {
        foreach ($menuIds as $index => $menuId) {
            Menu::where('id', $menuId)->update(['sort_order' => $index + 1]);
        }

        return true;
    }

    /**
     * Get menu by slug
     */
    public function getBySlug(string $slug): ?Menu
    {
        return Menu::where('slug', $slug)->first();
    }
}