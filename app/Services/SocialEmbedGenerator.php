<?php

namespace App\Services;
class SocialEmbedGenerator
{
    protected $url;

    public function __construct($url)
    {
        $this->url = $url;
    }

    public function generateEmbedCode()
    {
        if (strpos($this->url, 'facebook.com') !== false) {
            return $this->generateFacebookEmbed();
        } elseif (strpos($this->url, 'twitter.com') !== false) {
            return $this->generateTwitterEmbed();
        } elseif (strpos($this->url, 'instagram.com') !== false) {
            return $this->generateInstagramEmbed();
        } elseif (strpos($this->url, 'tiktok.com') !== false) {
            return $this->generateTikTokEmbed();
        } elseif (strpos($this->url, 'youtube.com') !== false || strpos($this->url, 'youtu.be') !== false) {
            return $this->generateYouTubeEmbed();
        } elseif (strpos($this->url, 'linkedin.com') !== false) {
            return $this->generateLinkedInEmbed();
        } elseif (strpos($this->url, 'reddit.com') !== false) {
            return $this->generateRedditEmbed();
        } elseif (strpos($this->url, 'pinterest.com') !== false) {
            return $this->generatePinterestEmbed();
        } else {
            return 'Unsupported URL';
        }
    }

    protected function generateFacebookEmbed()
    {
        return '<iframe src="https://www.facebook.com/plugins/post.php?href=' . urlencode($this->url) . '&show_text=true" width="500" height="500" frameborder="0" allow="autoplay; clipboard-write; encrypted-media; picture-in-picture; web-share" allowfullscreen></iframe>';
    }

    protected function generateTwitterEmbed()
    {
        return '<blockquote class="twitter-tweet"><a href="' . $this->url . '"></a></blockquote><script async src="https://platform.twitter.com/widgets.js" charset="utf-8"></script>';
    }

    protected function generateInstagramEmbed()
    {
        return '<blockquote class="instagram-media" data-instgrm-permalink="' . $this->url . '" data-instgrm-version="14"></blockquote><script async src="//www.instagram.com/embed.js"></script>';
    }

    protected function generateTikTokEmbed()
    {
        return '<blockquote class="tiktok-embed" cite="' . $this->url . '" data-video-id="' . $this->extractTikTokVideoId() . '" style="max-width: 605px;min-width: 325px;" > <section> </section></blockquote><script async src="https://www.tiktok.com/embed.js"></script>';
    }

    protected function generateYouTubeEmbed()
    {
        $videoId = $this->extractYouTubeVideoId();
        return '<iframe width="560" height="315" src="https://www.youtube.com/embed/' . $videoId . '" frameborder="0" allow="accelerometer; autoplay; encrypted-media; gyroscope; picture-in-picture" allowfullscreen></iframe>';
    }

    protected function generateLinkedInEmbed()
    {
        return '<iframe src="https://www.linkedin.com/embed/feed/update/' . $this->extractLinkedInPostId() . '" height="300" width="504" frameborder="0" allowfullscreen="" title="LinkedIn Post"></iframe>';
    }

    protected function generateRedditEmbed()
    {
        return '<blockquote class="reddit-card"><a href="' . $this->url . '"></a></blockquote><script async src="https://embed.redditmedia.com/widgets/platform.js" charset="UTF-8"></script>';
    }

    protected function generatePinterestEmbed()
    {
        return '<a data-pin-do="embedPin" href="' . $this->url . '"></a><script async src="//assets.pinterest.com/js/pinit.js"></script>';
    }

    protected function extractYouTubeVideoId()
    {
        preg_match('/(?:youtube\.com\/(?:[^\/]+\/.+\/|(?:v|e(?:mbed)?)\/|.*[?&]v=)|youtu\.be\/)([^"&?\/\s]{11})/i', $this->url, $matches);
        return $matches[1] ?? null;
    }

    protected function extractTikTokVideoId()
    {
        preg_match('/\/video\/(\d+)/', $this->url, $matches);
        return $matches[1] ?? null;
    }

    protected function extractLinkedInPostId()
    {
        preg_match('/\/posts\/([a-zA-Z0-9_-]+)/', $this->url, $matches);
        return $matches[1] ?? null;
    }
}
