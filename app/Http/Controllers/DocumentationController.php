<?php

namespace App\Http\Controllers;

use App\Models\Documentation;
use Illuminate\Http\Request;
use Inertia\Inertia;
use League\CommonMark\CommonMarkConverter;
use League\CommonMark\Environment\Environment;
use League\CommonMark\Extension\CommonMark\CommonMarkCoreExtension;
use League\CommonMark\Extension\GithubFlavoredMarkdownExtension;
use League\CommonMark\Extension\HeadingPermalink\HeadingPermalinkExtension;
use League\CommonMark\Extension\TableOfContents\TableOfContentsExtension;
use League\CommonMark\Extension\ExternalLink\ExternalLinkExtension;
use League\CommonMark\Extension\Table\TableExtension;
use League\CommonMark\MarkdownConverter;
use Symfony\Component\DomCrawler\Crawler;

class DocumentationController extends Controller
{
    public function show($slug = null)
    {
        // Fetch the documentation content based on the slug

        if (!$slug) {
            $doc = Documentation::where('slug', 'home')->firstOrFail();
        } else {
            $doc = Documentation::where('slug', $slug)->firstOrFail();
        }
        // Fetch the menu structure (you may need to adjust this based on your Nova menu setup)
        $menu = nova_get_menu_by_slug('docs');

        $config = [
            'table' => [
                'wrap' => [
                    'enabled' => false,
                    'tag' => 'div',
                    'attributes' => [],
                ],
            ],
            'table_of_contents' => [
                'html_class' => 'toc',
                'position' => 'top', // TOC will be added at the beginning of the document
                'style' => 'bullet',
                'min_heading_level' => 1,
                'max_heading_level' => 6,
            ],
            'heading_permalink' => [
                'html_class' => 'heading-permalink',
                'id_prefix' => 'content',
                'insert' => 'after',
                'title' => 'Permalink',
                'symbol' => " ",
                'apply_id_to_heading' => true,
            ],
            'external_link' => [
                'internal_hosts' => 'developers.apexfusion.org', // TODO: Don't forget to set this!
                'open_in_new_window' => true,
                'html_class' => 'external-link',
                'nofollow' => '',
                'noopener' => 'external',
                'noreferrer' => 'external',
            ],
        ];

        // Create a new CommonMark environment
        $environment = new Environment($config);
        $environment->addExtension(new CommonMarkCoreExtension());
        $environment->addExtension(new TableExtension());
        $environment->addExtension(new HeadingPermalinkExtension());
        $environment->addExtension(new TableOfContentsExtension());
        $environment->addExtension(new GithubFlavoredMarkdownExtension());
        $environment->addExtension(new ExternalLinkExtension());

        // Create a new CommonMark converter with the GFM extension enabled
        $converter = new MarkdownConverter($environment);

        // Convert the markdown content to HTML
        $htmlContent = $converter->convert($doc->content)->getContent();

        // Extract the TOC from the HTML
        $crawler = new Crawler($htmlContent);
        
        $tocFiltered = $crawler->filter('.toc');
        
        // If toc has no elements (no headings in file present), set doc->toc to NULL, otherwise handle toc
        if(count($tocFiltered) <= 0){
            $doc->toc = NULL;
        } else {
            $tocHtml = $tocFiltered->html();
            $doc->toc = $tocHtml;
            
            $tocFiltered->each(function ($node) {
                foreach ($node as $child) {
                    $child->parentNode->removeChild($child);
                }
            });
        }
        
        $doc->content = $crawler->html();
        
        // TODO - this should come from the database
        // $doc->hero_image = 'https://apexfusion.org/build/assets/manifesto-hero-bg-DxpPxDlp.webp';
        
        return Inertia::render('Documentation/Show', [
            'doc' => $doc,
            'menu' => $menu,
            'toc' => $doc->toc,
        ]);
    }

    private function filterEnabledItems($items)
    {
        $filteredItems = [];

        foreach ($items as $item) {
            // Check if the item is an array and if it is enabled
            if (is_array($item) && isset($item['enabled']) && !$item['enabled']) {
                continue;
            }

            // If the item is an array and has children that are also an array, filter the children as well
            if (is_array($item) && isset($item['children']) && is_array($item['children']) && count($item['children']) > 0) {
                $item['children'] = $this->filterEnabledItems($item['children']);
            }

            $filteredItems[] = $item;
        }

        return $filteredItems;
    }
}
