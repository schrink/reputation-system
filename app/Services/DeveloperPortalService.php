<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Documentation;
use Illuminate\Support\Str;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\MarkdownConverter;
use Outl1ne\MenuBuilder\Models\Menu;
use Outl1ne\MenuBuilder\Models\MenuItem;

/**
 * Service for the new developer portal API.
 * Navigation (learn, network, ecosystem) is managed via Nova Menu Builder.
 */
class DeveloperPortalService
{
    private ?MarkdownConverter $markdownConverter = null;

    /**
     * Build full API response in db.json shape: posts, learn, network, ecosystem, build.
     */
    public function getFullPayload(): array
    {
        return [
            'posts' => $this->getPosts(),
            'ecosystem' => $this->getEcosystem(),
            'network' => $this->getNetwork(),
            'learn' => $this->getLearn(),
            'build' => $this->getBuild(),
        ];
    }

    /**
     * Get posts array: full post items (with content) and post-group items (with children).
     * Order: all portal menus slugs first, then legacy docs menu, then remaining public docs.
     */
    public function getPosts(): array
    {
        $docs = $this->getPublicDocsKeyedBySlug();
        $orderedSlugs = $this->getOrderedSlugsForPosts();
        $postsWithContent = $this->buildPostsWithContent($docs, $orderedSlugs);
        $postGroups = $this->buildPostGroupsFromPortalMenus($docs);

        return array_merge($postsWithContent, $postGroups);
    }

    /**
     * Get single post by id (slug). Returns null if not found or not public.
     */
    public function getPostById(string $id): ?array
    {
        $doc = Documentation::where('slug', $id)->first();
        if ($doc === null || $doc->role === 'admin') {
            return null;
        }

        $docs = $this->getPublicDocsKeyedBySlug();
        $orderedSlugs = $this->getOrderedSlugsForPosts();
        $idx = array_search($id, $orderedSlugs, true);
        $prev = $idx !== false && $idx > 0 ? $orderedSlugs[$idx - 1] : null;
        $next = $idx !== false && $idx < count($orderedSlugs) - 1 ? $orderedSlugs[$idx + 1] : null;

        return $this->docToPost($doc, $docs, $prev, $next);
    }

    /**
     * Navigation trees from Nova Menu Builder menus.
     */
    public function getLearn(): array
    {
        return $this->buildNavTreeFromPortalMenu('portal-learn');
    }

    public function getNetwork(): array
    {
        return $this->buildNavTreeFromPortalMenu('portal-network');
    }

    public function getEcosystem(): array
    {
        return $this->buildNavTreeFromPortalMenu('portal-ecosystem');
    }

    public function getBuild(): array
    {
        return $this->buildNavTreeFromPortalMenu('portal-build');
    }

    /**
     * Ordered slugs for posts: portal menus + legacy docs menu + remaining public docs.
     */
    private function getOrderedSlugsForPosts(): array
    {
        $slugs = [];

        // Collect from all portal menus
        foreach (['portal-learn', 'portal-network', 'portal-ecosystem', 'portal-build'] as $menuSlug) {
            $menuTree = $this->getMenuTree($menuSlug);
            if ($menuTree) {
                $slugs = array_merge($slugs, $this->flattenMenuToOrderedSlugs($menuTree));
            }
        }

        // Legacy docs menu
        $legacyTree = $this->getMenuTree('docs');
        if ($legacyTree) {
            $slugs = array_merge($slugs, $this->flattenMenuToOrderedSlugs($legacyTree));
        }

        // All public docs (for any not yet in menus)
        $allSlugs = array_keys($this->getPublicDocsKeyedBySlug());
        $slugs = array_merge($slugs, $allSlugs);

        return array_values(array_unique($slugs));
    }

    /**
     * Build nav tree from a portal menu (portal-learn, portal-network, portal-ecosystem).
     * Structure: root items = sections, items with children = post-groups, leaf items = posts.
     * Metadata (color, subtitle, image, isIndex) can be set in MenuItem data field.
     */
    private function buildNavTreeFromPortalMenu(string $menuSlug): array
    {
        $menuTree = $this->getMenuTree($menuSlug);
        if ($menuTree === null || empty($menuTree)) {
            return [];
        }

        $docs = $this->getPublicDocsKeyedBySlug();
        $sections = [];

        foreach ($menuTree as $item) {
            $data = $item['data'] ?? [];
            $section = [
                'id' => Str::slug($item['name']),
                'title' => $item['name'],
                'type' => 'section',
                'children' => $this->buildNavChildren($item['children'] ?? [], $docs),
            ];
            if (!empty($data['isIndex'])) {
                $section['isIndex'] = true;
            }
            $sections[] = $section;
        }

        return $sections;
    }

    /**
     * Recursively build nav children. Items with children become post-groups; leaf items become posts.
     */
    private function buildNavChildren(array $items, array $docsBySlug): array
    {
        $out = [];
        foreach ($items as $item) {
            $data = $item['data'] ?? [];
            $hasChildren = !empty($item['children']);
            $slug = $item['slug'] ?? null;

            if ($hasChildren) {
                // Post-group
                $out[] = [
                    'id' => Str::slug($item['name']),
                    'title' => $item['name'],
                    'type' => 'post-group',
                    'subtitle' => $data['subtitle'] ?? null,
                    'color' => $data['color'] ?? '#077368',
                    'image' => $data['image'] ?? null,
                    'children' => $this->buildNavChildRefs($item['children'], $docsBySlug),
                ];
            } elseif ($slug !== null && isset($docsBySlug[$slug])) {
                // Direct post ref
                $doc = $docsBySlug[$slug];
                $out[] = [
                    'id' => $doc->slug,
                    'title' => $item['name'] ?: $doc->title,
                    'type' => 'post',
                    'readTime' => $this->estimateReadTime($doc->content),
                    'createdAt' => $doc->created_at->toIso8601String(),
                ];
            }
        }
        return $out;
    }

    /**
     * Build post refs from leaf menu items (children of a post-group).
     */
    private function buildNavChildRefs(array $children, array $docsBySlug): array
    {
        $refs = [];
        foreach ($children as $child) {
            $slug = $child['slug'] ?? null;
            if ($slug !== null && isset($docsBySlug[$slug])) {
                $doc = $docsBySlug[$slug];
                $refs[] = [
                    'id' => $doc->slug,
                    'title' => $child['name'] ?: $doc->title,
                    'type' => 'post',
                    'readTime' => $this->estimateReadTime($doc->content),
                    'createdAt' => $doc->created_at->toIso8601String(),
                ];
            }
            // Recurse if there are nested children
            if (!empty($child['children'])) {
                $refs = array_merge($refs, $this->buildNavChildRefs($child['children'], $docsBySlug));
            }
        }
        return $refs;
    }

    /**
     * Build post-groups from all portal menus for /posts endpoint.
     */
    private function buildPostGroupsFromPortalMenus(array $docsBySlug): array
    {
        $groups = [];
        $seen = [];

        foreach (['portal-learn', 'portal-network', 'portal-ecosystem', 'portal-build'] as $menuSlug) {
            $menuTree = $this->getMenuTree($menuSlug);
            if ($menuTree === null) {
                continue;
            }
            $this->collectPostGroupsRecursive($menuTree, $docsBySlug, $groups, $seen);
        }

        return $groups;
    }

    /**
     * Recursively collect post-groups from menu tree.
     */
    private function collectPostGroupsRecursive(array $items, array $docsBySlug, array &$groups, array &$seen): void
    {
        foreach ($items as $item) {
            $hasChildren = !empty($item['children']);
            if (!$hasChildren) {
                continue;
            }

            $id = Str::slug($item['name']);
            if (isset($seen[$id])) {
                continue;
            }

            // Check if children are leaf nodes (posts) or nested groups
            $childRefs = $this->collectChildPostRefs($item['children'], $docsBySlug);
            if (count($childRefs) > 0) {
                $seen[$id] = true;
                $data = $item['data'] ?? [];
                $groups[] = [
                    'id' => $id,
                    'title' => $item['name'],
                    'type' => 'post-group',
                    'subtitle' => $data['subtitle'] ?? null,
                    'color' => $data['color'] ?? '#077368',
                    'image' => $data['image'] ?? null,
                    'children' => $childRefs,
                ];
            }

            // Recurse into children for nested groups
            $this->collectPostGroupsRecursive($item['children'], $docsBySlug, $groups, $seen);
        }
    }

    /**
     * Collect post refs from children (for post-group children array).
     */
    private function collectChildPostRefs(array $children, array $docsBySlug): array
    {
        $refs = [];
        foreach ($children as $child) {
            $slug = $child['slug'] ?? null;
            if ($slug !== null && isset($docsBySlug[$slug])) {
                $doc = $docsBySlug[$slug];
                $refs[] = [
                    'id' => $doc->slug,
                    'title' => $doc->title,
                    'type' => 'post',
                    'readTime' => $this->estimateReadTime($doc->content),
                    'createdAt' => $doc->created_at->toIso8601String(),
                ];
            }
            if (!empty($child['children'])) {
                $refs = array_merge($refs, $this->collectChildPostRefs($child['children'], $docsBySlug));
            }
        }
        return $refs;
    }

    // -------------------------------------------------------------------------
    // Shared helpers
    // -------------------------------------------------------------------------

    private function getPublicDocsKeyedBySlug(): array
    {
        return Documentation::where('role', '!=', 'admin')
            ->orderBy('updated_at')
            ->get()
            ->keyBy('slug')
            ->all();
    }

    /**
     * Get menu tree by slug. Returns array of items or null if menu doesn't exist.
     */
    private function getMenuTree(string $menuSlug): ?array
    {
        $menu = Menu::where('slug', $menuSlug)->first();
        if ($menu === null) {
            return null;
        }

        $locale = config('nova-menu.locales') ? array_key_first(config('nova-menu.locales')) : 'en_US';
        $rootItems = MenuItem::where('menu_id', $menu->id)
            ->whereNull('parent_id')
            ->where('locale', $locale)
            ->where('enabled', true)
            ->orderBy('order')
            ->get();

        return $rootItems->map(fn (MenuItem $item) => $this->menuItemToArray($item))->all();
    }

    private function menuItemToArray(MenuItem $item): array
    {
        $value = $item->value ?? '';
        $data = $item->data ?? [];
        $slug = $this->slugFromMenuValue($value);
        $children = $item->children->where('enabled', true)->sortBy('order')->values();
        $childrenArr = $children->map(fn (MenuItem $c) => $this->menuItemToArray($c))->all();

        return [
            'name' => $item->name,
            'value' => $value,
            'data' => $data,
            'slug' => $slug,
            'documentation_id' => $data['documentation_id'] ?? null,
            'children' => $childrenArr,
        ];
    }

    private function slugFromMenuValue(string $value): ?string
    {
        if (empty($value) || $value === '#') {
            return null;
        }

        $path = parse_url($value, PHP_URL_PATH) ?? $value;
        
        // Try /documentation/slug format first (legacy)
        $prefix = '/documentation/';
        if (str_starts_with($path, $prefix)) {
            return Str::after($path, $prefix) ?: null;
        }

        // Otherwise use the last path segment as slug
        // e.g. /learn/what-is-apex-fusion -> what-is-apex-fusion
        // e.g. http://localhost/learn/apex-basics -> apex-basics
        $segments = array_filter(explode('/', trim($path, '/')));
        if (empty($segments)) {
            return null;
        }

        return end($segments) ?: null;
    }

    /**
     * Flatten menu tree to ordered list of slugs (only items that link to a doc).
     */
    private function flattenMenuToOrderedSlugs(array $menuItems): array
    {
        $slugs = [];
        foreach ($menuItems as $item) {
            if (!empty($item['slug'])) {
                $slugs[] = $item['slug'];
            }
            if (!empty($item['children'])) {
                $slugs = array_merge($slugs, $this->flattenMenuToOrderedSlugs($item['children']));
            }
        }
        return $slugs;
    }

    private function buildPostsWithContent(array $docsBySlug, array $orderedSlugs): array
    {
        $posts = [];
        $uniqueOrdered = array_values(array_unique($orderedSlugs));
        foreach ($uniqueOrdered as $i => $slug) {
            $doc = $docsBySlug[$slug] ?? null;
            if ($doc === null) {
                continue;
            }
            $prev = $i > 0 ? ($docsBySlug[$uniqueOrdered[$i - 1]] ?? null) : null;
            $next = $i < count($uniqueOrdered) - 1 ? ($docsBySlug[$uniqueOrdered[$i + 1]] ?? null) : null;
            $prevSlug = $prev ? $prev->slug : null;
            $nextSlug = $next ? $next->slug : null;
            $posts[] = $this->docToPost($doc, $docsBySlug, $prevSlug, $nextSlug);
        }
        return $posts;
    }

    private function docToPost(Documentation $doc, array $docsBySlug, ?string $prevSlug, ?string $nextSlug): array
    {
        $html = $this->markdownToHtml($doc->content);
        $description = Str::limit(strip_tags($html), 200);

        $post = [
            'id' => $doc->slug,
            'title' => $doc->title,
            'image' => $this->docImageUrl($doc),
            'description' => $description,
            'content' => $html,
            'type' => 'post',
            'readTime' => $this->estimateReadTime($doc->content),
            'createdAt' => $doc->created_at->toIso8601String(),
        ];

        if ($prevSlug !== null && isset($docsBySlug[$prevSlug])) {
            $post['previous'] = [
                'id' => $prevSlug,
                'title' => $docsBySlug[$prevSlug]->title,
            ];
        }
        if ($nextSlug !== null && isset($docsBySlug[$nextSlug])) {
            $post['next'] = [
                'id' => $nextSlug,
                'title' => $docsBySlug[$nextSlug]->title,
            ];
        }

        return $post;
    }

    private function markdownToHtml(string $markdown): string
    {
        if ($this->markdownConverter === null) {
            $config = [
                'html_input' => 'strip',
                'allow_unsafe_links' => false,
            ];
            $environment = new Environment($config);
            $environment->addExtension(new CommonMarkCoreExtension());
            $environment->addExtension(new GithubFlavoredMarkdownExtension());
            $this->markdownConverter = new MarkdownConverter($environment);
        }
        return (string) $this->markdownConverter->convert($markdown)->getContent();
    }

    private function docImageUrl(Documentation $doc): ?string
    {
        if (empty($doc->hero_image)) {
            return null;
        }
        return asset('storage/' . $doc->hero_image);
    }

    private function estimateReadTime(string $content): string
    {
        $wordCount = str_word_count(strip_tags($content));
        $minutes = (int) max(1, round($wordCount / 200));
        return $minutes . ' min';
    }
}
