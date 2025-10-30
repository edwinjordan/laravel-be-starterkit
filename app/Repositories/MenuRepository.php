<?php

namespace App\Repositories;

use App\Models\Menu;
use Illuminate\Database\Eloquent\Collection;

class MenuRepository extends BaseRepository
{
    public function __construct(Menu $model)
    {
        parent::__construct($model);
    }

    /**
     * Get active menus
     */
    public function getActive(): Collection
    {
        return $this->model->active()->orderBy('sort_order')->get();
    }

    /**
     * Get parent menus only
     */
    public function getParents(): Collection
    {
        return $this->model->parents()->orderBy('sort_order')->get();
    }

    /**
     * Get hierarchical menu structure
     */
    public function getHierarchical(): Collection
    {
        return $this->model->getHierarchical();
    }

    /**
     * Find menu by slug
     */
    public function findBySlug(string $slug): ?Menu
    {
        return $this->model->where('slug', $slug)->first();
    }

    /**
     * Check if slug exists
     */
    public function slugExists(string $slug, ?int $excludeId = null): bool
    {
        $query = $this->model->where('slug', $slug);
        
        if ($excludeId) {
            $query->where('id', '!=', $excludeId);
        }
        
        return $query->exists();
    }

    /**
     * Get children of a menu
     */
    public function getChildren(int $parentId): Collection
    {
        return $this->model
            ->where('parent_id', $parentId)
            ->orderBy('sort_order')
            ->get();
    }

    /**
     * Get menu with children
     */
    public function getWithChildren(int $id): ?Menu
    {
        return $this->model
            ->with(['children' => function ($query) {
                $query->active()->orderBy('sort_order');
            }])
            ->find($id);
    }

    /**
     * Update sort order for multiple menus
     */
    public function updateSortOrder(array $menuIds): bool
    {
        foreach ($menuIds as $index => $menuId) {
            $this->model->where('id', $menuId)->update(['sort_order' => $index + 1]);
        }

        return true;
    }

    /**
     * Get menus by permission
     */
    public function getByPermission(string $permission): Collection
    {
        return $this->model
            ->whereJsonContains('permissions', $permission)
            ->active()
            ->orderBy('sort_order')
            ->get();
    }
}