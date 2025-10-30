<?php

namespace Tests\Traits;

use App\Models\Menu;

trait CreatesMenus
{
    /**
     * Create a parent menu
     */
    protected function createParentMenu($attributes = []): Menu
    {
        return Menu::factory()->parent()->create($attributes);
    }

    /**
     * Create a child menu
     */
    protected function createChildMenu($parentId = null, $attributes = []): Menu
    {
        if ($parentId === null) {
            $parent = $this->createParentMenu();
            $parentId = $parent->id;
        }
        
        return Menu::factory()->child($parentId)->create($attributes);
    }

    /**
     * Create menu hierarchy (parent with children)
     */
    protected function createMenuHierarchy($childrenCount = 2): array
    {
        $parent = $this->createParentMenu();
        $children = collect();
        
        for ($i = 0; $i < $childrenCount; $i++) {
            $children->push($this->createChildMenu($parent->id));
        }
        
        return [
            'parent' => $parent,
            'children' => $children
        ];
    }

    /**
     * Create multiple parent menus
     */
    protected function createParentMenus($count = 3): \Illuminate\Database\Eloquent\Collection
    {
        return Menu::factory()->parent()->count($count)->create();
    }
}