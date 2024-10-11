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
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Auth;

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
        
        // checking if user has permission
        if($doc['role'] === 'admin'){
            $user = Auth::user();
            // if no user, or user not not admin nor superadmin
            if(!$user
                || (!$user->isAdmin() && !$user->isSuperAdmin())){
              return abort(403);
            }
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
        
        // $doc->hero = 'https://apexfusion.org/build/assets/manifesto-hero-bg-DxpPxDlp.webp';
        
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

    public function search(Request $request)
    {
        $query = $request->input('query');
        
        if(!$query || $query === ''){
            return [];
        }

        // Perform search using Algolia
        /* $results = Documentation::search($query)->get(); // TODO - implement 'raw' to get the slug. its indexed

        $newResults = $results->map(function($item){
            return [
                'title'=>$item->title,
                'content'=>Str::limit($this->stripMarkdown($item->content),150), // see if there is a way for you to display the text where there is a match, some text around it too
                'slug'=>$item->slug,
            ];
        });

        return json_encode($newResults); */
        
        $results = Documentation::search($query)->raw(); // TODO - implement 'raw' to get the slug. its indexed
        
        /* echo "<pre>";
        var_dump($results['hits']);
        echo "</pre>";
        return; */
        // Loop through the hits and access the _highlightResult

        $newResults = array_map(function($hit){
            return [
                'title'=>$hit['title'],
                'content'=>Str::limit(
                    $this->extractTextWithStrong(
                        $this->stripMarkdown($hit['_highlightResult']['content']['value'])
                    )
                    ,200), // see if there is a way for you to display the text where there is a match, some text around it too
                'slug'=>$hit['slug'],
            ];
        },$results['hits']);
        return json_encode($newResults);
    }


    // returns a cleartext string stripped of common markdown elements
    protected function stripMarkdown($markdown)
    {
        // Remove headings (#, ##, ###, etc.)
        $text = preg_replace('/^#{1,6}\s*(.*)/m', '$1', $markdown);
        
        // Remove bold (**text** or __text__)
        $text = preg_replace('/(\*\*|__)(.*?)\1/', '$2', $text);
        
        // Remove italics (*text* or _text_)
        $text = preg_replace('/(\*|_)(.*?)\1/', '$2', $text);
        
        // Remove strikethrough (~~text~~)
        $text = preg_replace('/~~(.*?)~~/', '$1', $text);
        
        // Remove links but keep the link text ([text](url))
        $text = preg_replace('/\[([^\]]+)\]\([^\)]+\)/', '$1', $text);
        
        // Remove images (![alt text](url)) and keep alt text
        $text = preg_replace('/!\[([^\]]*)\]\([^\)]+\)/', '$1', $text);
        
        // Remove blockquotes (>)
        $text = preg_replace('/^\s*>+/', '', $text);
        
        // Remove inline code (`code`) and block code (```code```)
        $text = preg_replace('/`{1,2}(.*?)`{1,2}/', '$1', $text);  // Inline code
        $text = preg_replace('/```[\s\S]*?```/', '', $text);      // Code blocks
        
        // Remove unordered list markers (-, *, +)
        $text = preg_replace('/^\s*[-*+]\s*/m', '', $text);
        
        // Remove ordered list markers (1., 2., etc.)
        $text = preg_replace('/^\s*\d+\.\s*/m', '', $text);
        
        // Remove horizontal rules (---, ***)
        $text = preg_replace('/^-{3,}|^\*{3,}/m', '', $text);
        
        // Trim excessive newlines and spaces
        $text = preg_replace('/\n{2,}/', "\n\n", $text); // Keep single newlines
        $text = trim($text);
    
        return $text;
    }

    protected function extractTextWithStrong($inputString) {
        // Define the regex to match up to 4 words before the <strong> tag and the remaining string
        $regex = '/(?:\b\w+\b\s+){0,4}(<strong>.*?<\/strong>.*)/';
    
        // Perform the regex match
        if (preg_match($regex, $inputString, $matches)) {
            // Return the full match
            return $matches[0]; // TODO - can be improved later
        } else {
            $inputString;
        }
    }
}
