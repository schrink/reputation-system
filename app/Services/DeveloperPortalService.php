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

class DeveloperPortalService
{
    private ?MarkdownConverter $markdownConverter = null;

    /**
     * Build full API response in db.json shape: posts, learn, network, ecosystem.
     */
    public function getFullPayload(): array
    {
        return [
            'posts' => $this->getPosts(),
            'ecosystem' => $this->getEcosystem(),
            'network' => $this->getNetwork(),
            'learn' => $this->getLearn(),
        ];
    }

    /**
     * Get posts array: full post items (with content) and post-group items (with children).
     * Order: config post_order if set, else legacy menu order + new-portal-only docs.
     * Post-groups: from config when present, else from legacy menu.
     */
    public function getPosts(): array
    {
        $docs = $this->getPublicDocsKeyedBySlug();
        $orderedSlugs = $this->getOrderedSlugsForPosts();
        $postsWithContent = $this->buildPostsWithContent($docs, $orderedSlugs);
        $postGroups = $this->hasConfigNav() ? $this->buildPostGroupsFromConfig($docs) : $this->buildPostGroupsFromMenu($this->getDocsMenuTree() ?? [], $docs);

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
     * Navigation trees. Uses config/developer-portal.php when defined (new portal);
     * otherwise falls back to legacy docs menu (old frontend structure).
     */
    public function getLearn(): array
    {
        $config = config('developer-portal.learn', []);
        return $this->hasConfigNav() && !empty($config) ? $this->buildNavTreeFromConfig($config) : $this->buildNavTreeFromMenu();
    }

    public function getNetwork(): array
    {
        $config = config('developer-portal.network', []);
        return $this->hasConfigNav() && !empty($config) ? $this->buildNavTreeFromConfig($config) : $this->buildNavTreeFromMenu();
    }

    public function getEcosystem(): array
    {
        $config = config('developer-portal.ecosystem', []);
        return $this->hasConfigNav() && !empty($config) ? $this->buildNavTreeFromConfig($config) : $this->buildNavTreeFromMenu();
    }

    private function hasConfigNav(): bool
    {
        $learn = config('developer-portal.learn', []);
        $network = config('developer-portal.network', []);
        $ecosystem = config('developer-portal.ecosystem', []);
        return !empty($learn) || !empty($network) || !empty($ecosystem);
    }

    /**
     * Ordered slugs for posts: config post_order, or legacy menu order + docs not in menu.
     */
    private function getOrderedSlugsForPosts(): array
    {
        $configOrder = config('developer-portal.post_order', []);
        if (!empty($configOrder)) {
            return $configOrder;
        }
        $docs = $this->getPublicDocsKeyedBySlug();
        $menu = $this->getDocsMenuTree();
        $menuSlugs = $menu ? $this->flattenMenuToOrderedSlugs($menu) : [];
        $allSlugs = array_keys($docs);
        $ordered = array_values(array_unique(array_merge($menuSlugs, $allSlugs)));
        return $ordered;
    }

    /**
     * Build nav tree from config (learn/network/ecosystem). Resolves slugs to doc refs.
     */
    private function buildNavTreeFromConfig(array $sections): array
    {
        $docs = $this->getPublicDocsKeyedBySlug();
        $out = [];
        foreach ($sections as $section) {
            $id = $section['id'] ?? Str::slug($section['title'] ?? '');
            $item = [
                'id' => $id,
                'title' => $section['title'] ?? '',
                'type' => $section['type'] ?? 'section',
                'children' => $this->resolveConfigNavChildren($section['children'] ?? [], $docs),
            ];
            if (!empty($section['isIndex'])) {
                $item['isIndex'] = true;
            }
            $out[] = $item;
        }
        return $out;
    }

    private function resolveConfigNavChildren(array $children, array $docsBySlug): array
    {
        $out = [];
        foreach ($children as $child) {
            $type = $child['type'] ?? 'post';
            if ($type === 'post-group' && !empty($child['slugs'])) {
                $refs = [];
                foreach ($child['slugs'] as $slug) {
                    if (isset($docsBySlug[$slug])) {
                        $doc = $docsBySlug[$slug];
                        $refs[] = [
                            'id' => $doc->slug,
                            'title' => $doc->title,
                            'type' => 'post',
                            'readTime' => $this->estimateReadTime($doc->content),
                            'createdAt' => $doc->created_at->toIso8601String(),
                        ];
                    }
                }
                $out[] = [
                    'id' => $child['id'] ?? Str::slug($child['title'] ?? ''),
                    'title' => $child['title'] ?? '',
                    'type' => 'post-group',
                    'subtitle' => $child['subtitle'] ?? null,
                    'color' => $child['color'] ?? '#077368',
                    'image' => $child['image'] ?? null,
                    'children' => $refs,
                ];
            } elseif ($type === 'post' && !empty($child['slug'])) {
                $slug = $child['slug'];
                if (isset($docsBySlug[$slug])) {
                    $doc = $docsBySlug[$slug];
                    $out[] = [
                        'id' => $doc->slug,
                        'title' => $child['title'] ?? $doc->title,
                        'type' => 'post',
                        'readTime' => $this->estimateReadTime($doc->content),
                        'createdAt' => $doc->created_at->toIso8601String(),
                    ];
                }
            }
        }
        return $out;
    }

    /**
     * Collect post-groups from config (learn, network, ecosystem) for the /posts array.
     */
    private function buildPostGroupsFromConfig(array $docsBySlug): array
    {
        $groups = [];
        $seen = [];
        foreach (['learn', 'network', 'ecosystem'] as $key) {
            $sections = config("developer-portal.{$key}", []);
            foreach ($sections as $section) {
                foreach ($section['children'] ?? [] as $child) {
                    if (($child['type'] ?? '') !== 'post-group' || empty($child['slugs'])) {
                        continue;
                    }
                    $id = $child['id'] ?? Str::slug($child['title'] ?? '');
                    if (isset($seen[$id])) {
                        continue;
                    }
                    $seen[$id] = true;
                    $refs = [];
                    foreach ($child['slugs'] as $slug) {
                        if (isset($docsBySlug[$slug])) {
                            $doc = $docsBySlug[$slug];
                            $refs[] = [
                                'id' => $doc->slug,
                                'title' => $doc->title,
                                'type' => 'post',
                                'readTime' => $this->estimateReadTime($doc->content),
                                'createdAt' => $doc->created_at->toIso8601String(),
                            ];
                        }
                    }
                    if (count($refs) > 0) {
                        $groups[] = [
                            'id' => $id,
                            'title' => $child['title'] ?? '',
                            'type' => 'post-group',
                            'subtitle' => $child['subtitle'] ?? null,
                            'color' => $child['color'] ?? '#077368',
                            'image' => $child['image'] ?? null,
                            'children' => $refs,
                        ];
                    }
                }
            }
        }
        return $groups;
    }

    private function getPublicDocsKeyedBySlug(): array
    {
        return Documentation::where('role', '!=', 'admin')
            ->orderBy('updated_at')
            ->get()
            ->keyBy('slug')
            ->all();
    }

    /**
     * Get docs menu as tree of menu items (raw MenuItem with value, data, children).
     */
    private function getDocsMenuTree(): ?array
    {
        $menu = Menu::where('slug', 'docs')->first();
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
        $path = parse_url($value, PHP_URL_PATH) ?? $value;
        $prefix = '/documentation/';
        if (str_starts_with($path, $prefix)) {
            return Str::after($path, $prefix) ?: null;
        }
        return null;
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

    private function buildPostGroupsFromMenu(array $menuItems, array $docsBySlug): array
    {
        $groups = [];
        foreach ($menuItems as $item) {
            if (empty($item['children'])) {
                continue;
            }
            $childRefs = $this->collectChildRefs($item['children'], $docsBySlug);
            if (count($childRefs) === 0) {
                continue;
            }
            $id = Str::slug($item['name']);
            $groups[] = [
                'id' => $id,
                'title' => $item['name'],
                'type' => 'post-group',
                'color' => '#077368',
                'image' => null,
                'children' => $childRefs,
            ];
        }
        return $groups;
    }

    private function collectChildRefs(array $children, array $docsBySlug): array
    {
        $refs = [];
        foreach ($children as $child) {
            if (!empty($child['slug']) && isset($docsBySlug[$child['slug']])) {
                $doc = $docsBySlug[$child['slug']];
                $refs[] = [
                    'id' => $doc->slug,
                    'title' => $doc->title,
                    'type' => 'post',
                    'readTime' => $this->estimateReadTime($doc->content),
                    'createdAt' => $doc->created_at->toIso8601String(),
                ];
            }
            if (!empty($child['children'])) {
                $refs = array_merge($refs, $this->collectChildRefs($child['children'], $docsBySlug));
            }
        }
        return $refs;
    }


    /**
     * Build nav tree in db.json shape: sections with children (post-groups / posts).
     */
    private function buildNavTreeFromMenu(): array
    {
        $menu = $this->getDocsMenuTree();
        if ($menu === null || empty($menu)) {
            return [];
        }

        $sections = [];
        foreach ($menu as $item) {
            $section = [
                'id' => Str::slug($item['name']),
                'title' => $item['name'],
                'type' => 'section',
                'children' => $this->navChildrenFromMenuItems($item['children'] ?? []),
            ];
            $sections[] = $section;
        }
        return $sections;
    }

    private function navChildrenFromMenuItems(array $items): array
    {
        $out = [];
        foreach ($items as $item) {
            if (!empty($item['children'])) {
                $out[] = [
                    'id' => Str::slug($item['name']),
                    'title' => $item['name'],
                    'type' => 'post-group',
                    'color' => '#077368',
                    'children' => $this->navChildRefs($item['children']),
                ];
            } elseif (!empty($item['slug'])) {
                $out[] = [
                    'id' => $item['slug'],
                    'title' => $item['name'],
                    'type' => 'post',
                    'readTime' => '5 min',
                    'createdAt' => now()->toIso8601String(),
                ];
            }
        }
        return $out;
    }

    private function navChildRefs(array $children): array
    {
        $refs = [];
        foreach ($children as $child) {
            if (!empty($child['slug'])) {
                $refs[] = [
                    'id' => $child['slug'],
                    'title' => $child['name'],
                    'type' => 'post',
                    'readTime' => '5 min',
                    'createdAt' => now()->toIso8601String(),
                ];
            }
            if (!empty($child['children'])) {
                $refs = array_merge($refs, $this->navChildRefs($child['children']));
            }
        }
        return $refs;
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
