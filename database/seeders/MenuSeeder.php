<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\Menu;

class MenuSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        // Parent menus
        $dashboard = Menu::create([
            'name' => 'Dashboard',
            'slug' => 'dashboard',
            'url' => '/dashboard',
            'icon' => 'fas fa-tachometer-alt',
            'sort_order' => 1,
            'is_active' => true,
            'permissions' => ['view_dashboard']
        ]);

        $users = Menu::create([
            'name' => 'User Management',
            'slug' => 'users',
            'url' => '/users',
            'icon' => 'fas fa-users',
            'sort_order' => 2,
            'is_active' => true,
            'permissions' => ['manage_users']
        ]);

        $settings = Menu::create([
            'name' => 'Settings',
            'slug' => 'settings',
            'url' => '/settings',
            'icon' => 'fas fa-cog',
            'sort_order' => 3,
            'is_active' => true,
            'permissions' => ['manage_settings']
        ]);

        // Child menus for User Management
        Menu::create([
            'name' => 'All Users',
            'slug' => 'users-list',
            'url' => '/users/list',
            'icon' => 'fas fa-list',
            'parent_id' => $users->id,
            'sort_order' => 1,
            'is_active' => true,
            'permissions' => ['view_users']
        ]);

        Menu::create([
            'name' => 'Add User',
            'slug' => 'users-create',
            'url' => '/users/create',
            'icon' => 'fas fa-plus',
            'parent_id' => $users->id,
            'sort_order' => 2,
            'is_active' => true,
            'permissions' => ['create_users']
        ]);

        // Child menus for Settings
        Menu::create([
            'name' => 'System Settings',
            'slug' => 'system-settings',
            'url' => '/settings/system',
            'icon' => 'fas fa-cogs',
            'parent_id' => $settings->id,
            'sort_order' => 1,
            'is_active' => true,
            'permissions' => ['manage_system_settings']
        ]);

        Menu::create([
            'name' => 'Menu Management',
            'slug' => 'menu-management',
            'url' => '/settings/menus',
            'icon' => 'fas fa-bars',
            'parent_id' => $settings->id,
            'sort_order' => 2,
            'is_active' => true,
            'permissions' => ['manage_menus']
        ]);
    }
}
