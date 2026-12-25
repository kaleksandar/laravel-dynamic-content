<?php

namespace DynamicContent\Support;

/** The Laravel starter kits the dashboard is available for. */
enum StarterKit: string
{
    case Vue = 'vue';
    case React = 'react';

    /**
     * The kits this app uses, according to its package.json. Normally one.
     *
     * @return list<self>
     */
    public static function installed(): array
    {
        $file = base_path('package.json');
        $package = is_file($file) ? json_decode((string) file_get_contents($file), true) : null;
        $dependencies = [
            ...(array) ($package['dependencies'] ?? []),
            ...(array) ($package['devDependencies'] ?? []),
        ];

        return array_values(array_filter(self::cases(), fn (self $kit) => isset($dependencies[$kit->inertiaAdapter()])));
    }

    /** The npm package that every app with this kit has. */
    public function inertiaAdapter(): string
    {
        return match ($this) {
            self::Vue => '@inertiajs/vue3',
            self::React => '@inertiajs/react',
        };
    }

    public function publishTag(): string
    {
        return "dynamic-content-{$this->value}";
    }

    /**
     * The frontend files of this kit and where they go in the app.
     *
     * @return array<string, string>
     */
    public function files(): array
    {
        $stubs = dirname(__DIR__, 2).'/stubs';
        $page = 'pages/auth/AcceptInvitation.'.($this === self::Vue ? 'vue' : 'tsx');

        return [
            "{$stubs}/shared/components/dynamic-content" => resource_path('js/components/dynamic-content'),
            "{$stubs}/{$this->value}/components/dynamic-content" => resource_path('js/components/dynamic-content'),
            "{$stubs}/{$this->value}/pages/dynamic-content" => resource_path('js/pages/dynamic-content'),
            "{$stubs}/{$this->value}/{$page}" => resource_path("js/{$page}"),
        ];
    }

    /** The sidebar component and the sidebar of the starter kit to add it to. */
    public function sidebar(): array
    {
        return match ($this) {
            self::Vue => ['NavCollections.vue', 'AppSidebar.vue'],
            self::React => ['nav-collections.tsx', 'app-sidebar.tsx'],
        };
    }
}
