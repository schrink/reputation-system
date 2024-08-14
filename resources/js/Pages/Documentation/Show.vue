<script setup>
import { ref, onMounted, nextTick } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MenuItem from '@/Components/MenuItem.vue';
import hljs from 'highlight.js';
import bash from 'highlight.js/lib/languages/bash';
import 'highlight.js/styles/atom-one-dark.css';
import 'highlightjs-copy/styles/highlightjs-copy.css';
import CopyButtonPlugin from 'highlightjs-copy';

const { props } = usePage();
const doc = ref(props.doc);
const menu = ref(props.menu);

onMounted(async () => {
    await nextTick();  // Ensure the DOM is updated
    // hljs.registerLanguage('bash', bash);
    hljs.configure({
        languages: ['bash']
    });
    // Register the CopyButtonPlugin with a simplified hook
    hljs.addPlugin(new CopyButtonPlugin());

    hljs.highlightAll();

    const tocLinks = document.querySelectorAll('.toc-sidebar a');
    tocLinks.forEach(link => {
        link.addEventListener('click', function (event) {
            event.preventDefault();
            const targetId = this.getAttribute('href');
            const targetElement = document.querySelector(targetId);
            if (targetElement) {
                targetElement.scrollIntoView({ behavior: 'smooth' });
            }
        });
    });

    // finding youtube thumbnail links, and adding overlay with video play button
    /* const ytThumbnailImages = document.querySelectorAll('img[src^="https://img.youtube.com"]')
    ytThumbnailImages.forEach(img => {     
        
        // removing margin from thumbnails and adding to parent with extra classes
        img.classList.add('mt-0','mb-0')
        const parentElement = img.parentElement
        parentElement.classList.add('mt-2','mb-2','relative','inline-block')

        // finding video title and making it a block element
        const videoTitle = parentElement.previousElementSibling
        if(videoTitle){
            const display = window.getComputedStyle(videoTitle).display
            if(display === 'inline' || display === 'inline-block'){
                videoTitle.classList.add('block')
            }
        }
        
        // creating and styling overlay with svg button inside
        const overlay = document.createElement('div')
        overlay.innerHTML = `
                <svg width="100" height="100" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
                    <circle cx="50" cy="50" r="45" fill="currentColor" stroke="#ffffff" stroke-width="5"/>
                    <polygon points="40,30 70,50 40,70" fill="#ffffff"/>
                </svg>`

        overlay.classList.add('absolute','top-0','left-0','w-full','h-full','bg-slate-500/0','hover:bg-slate-500/10','text-red-800/85','hover:text-red-700/85','flex','justify-center','items-center')

        // adding overlay to the thumbnail url
        parentElement.appendChild(overlay)

    }) */

    // Select the anchor tags with the YouTube link
    var anchors = document.querySelectorAll('a[href^="https://www.youtube.com"], a[href^="https://youtube.com"]');
    anchors.forEach(anchor => {
        // Get the href attribute (the YouTube link)
        var youtubeUrl = anchor.getAttribute('href');
        
        // Extract the video ID from the YouTube link
        var videoId = youtubeUrl.split('v=')[1];
        var ampersandPosition = videoId.indexOf('&');
        if (ampersandPosition !== -1) {
            videoId = videoId.substring(0, ampersandPosition);
        }
        
        // Create the iframe element
        var iframe = document.createElement('iframe');
        iframe.setAttribute('src', 'https://www.youtube.com/embed/' + videoId);
        iframe.setAttribute('frameborder', '0');
        iframe.setAttribute('allow', 'accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture');
        iframe.setAttribute('allowfullscreen', 'true');
        
        // Create a container div for the iframe
        var container = document.createElement('div');
        container.classList.add('youtube-container');
        container.appendChild(iframe);
        
        // Replace the anchor tag with the container div
        anchor.parentNode.replaceChild(container, anchor);
    });

    // mobile guide menu
    const menuToggler = document.querySelector('#on-this-page') // click on this triggers animation
    const menu = document.querySelector(".sidebar.sidebar-mobile > ul");
    const chevron = document.querySelector('#chevron')

    menuToggler.addEventListener("click", () => {
        if (menu.style.height === "0px" || menu.style.height === "") {
            menu.style.height = menu.scrollHeight + "px"; // Expand to full height
        } else {
            menu.style.height = "0px"; // Collapse to initial height
        }
        chevron.classList.toggle('rotated')
    });
});
</script>

<template>
    <AppLayout title="Documentation">
        <div class="documentation-container flex flex-col lg:flex-row lg:justify-between">
            <!-- mobile version - visible below lg: -->
            <aside
                class="sidebar sidebar-mobile bg-slate-100 text-base block lg:hidden">
                <div id="on-this-page" class="text-base font-semibold text-slate-900 border-b border-slate-500 hover:cursor-pointer flex justify-between items-center px-2">
                    <span>Other Documentation Guides</span>
                    <svg id="chevron" class="inline-block ml-2 transition-transform duration-300 mr-2" xmlns="http://www.w3.org/2000/svg" width="35" height="35" viewBox="0 0 24 24"><path d="M8.707 10.707L12 14.414l3.293-3.707 1.414 1.414-4.707 4.707-4.707-4.707z"/></svg>
                </div>
                <ul style="height:0px" class="-ml-0.5 py-7 pl-2 space-y-8 xl:pr-16 pr-8 overflow-hidden">
                    <menu-item v-for="item in menu.menuItems" :key="item.id" :item="item" :depth="0"></menu-item>
                </ul>
            </aside>
            
            <!-- desktop version - visible above lg: -->
            <aside
                class="sidebar sidebar-desktop bg-slate-100 static lg:sticky lg:w-64 text-base lg:text-sm xl:w-72 lg:h-[100vh] min-w-[200px] hidden lg:block">
                <ul class="-ml-0.5 overflow-y-auto py-7 pl-2 space-y-8 mt-2 xl:pr-16 pr-8">
                    <menu-item v-for="item in menu.menuItems" :key="item.id" :item="item" :depth="0"></menu-item>
                </ul>
            </aside>

            <main class="content bg-slate-50">
                <!-- TODO Nick- fix route -->
                <div v-if="doc.hero_image" :style="{ backgroundImage: `url(${doc.hero_image})` }" class="hero-image"></div>
                <div class="prose prose-stone 2xl:max-w-[958px] xl:max-w-[700px] pt-4 ml-auto mr-auto px-4" v-html="doc.content"></div>
            </main>
            
            <aside class="toc-sidebar text-sm hidden lg:block">
                <ul v-html="doc.toc" class="mt-3 grid grid-cols-1 gap-6 "></ul>
            </aside>
        </div>
    </AppLayout>
</template>

<style scoped>

.content {
    flex:1;
    /* padding: 1rem; */
}

.hero-image {
    width:100%;
    height:170px;
    background-repeat:no-repeat;
    background-position: center center;
    background-size: cover;
}
</style>
