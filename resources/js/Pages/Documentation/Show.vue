<script setup>
import { ref, onMounted, nextTick } from 'vue';
import { usePage } from '@inertiajs/vue3';
import AppLayout from '@/Layouts/AppLayout.vue';
import MenuItem from '@/Components/MenuItem.vue';
import SearchBar from '@/Components/SearchBar.vue';
import hljs from 'highlight.js';
import bash from 'highlight.js/lib/languages/bash';
import 'highlight.js/styles/atom-one-dark.css';
import 'highlightjs-copy/styles/highlightjs-copy.css';
import CopyButtonPlugin from 'highlightjs-copy';
import VanillaScrollspy from 'vanillajs-scrollspy';

const { props } = usePage();
const doc = ref(props.doc);
const menu = ref(props.menu);
const showSearchBox = ref(false);

function setShowSearchBox(value){
    showSearchBox.value = value
    if(value === true){
        document.querySelector('body').classList.add('overflow-hidden') // disable scroll
    } else {
        document.querySelector('body').classList.remove('overflow-hidden') // re-enable scroll
    }
}

// mobile guide menu toggling
function toggleDocumentationMenu(){
    const menu = document.querySelector(".sidebar.sidebar-mobile > ul");
    const chevron = document.querySelector('#chevron')

    if (menu.style.height === "0px" || menu.style.height === "") {
        menu.style.height = menu.scrollHeight + "px"; // Expand to full height
    } else {
        menu.style.height = "0px"; // Collapse to initial height
    }
    
    chevron.classList.toggle('rotated')
}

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

    initScrollspy();

    renderYtVideoLinksToIframes();

    addDocsSearchUIEventListeners();

});

function handleScroll(scrollableElementClass, imageClass, maxDegAmount = 40, proportionalToScroll = true){
    const scrollEl = document.querySelector(scrollableElementClass)
    const el = document.querySelector(imageClass)
    
    if(scrollEl && el) {
        const scrollAmount = Math.floor(scrollEl.scrollTop)
        
        if(proportionalToScroll){
            const scrollablePixels = scrollEl.scrollHeight - scrollEl.clientHeight - 1;
            const percentageScrolled = Number((scrollAmount / scrollablePixels).toFixed(2))
            
            el.style.transform = `rotate(${(maxDegAmount * percentageScrolled)}deg)`
        } else {
            el.style.transform = `rotate(${scrollAmount < maxDegAmount ? scrollAmount : maxDegAmount}deg)`
        }
    }
}

// Render anchor tags linking to a youtube *video* to an embedded youtube iframe
const renderYtVideoLinksToIframes = () =>{
    // Select the anchor tags with the YouTube link
    var anchors = document.querySelectorAll('a[href^="https://www.youtube.com"], a[href^="https://youtube.com"]');
    anchors.forEach(anchor => {
        // Get the href attribute (the YouTube link)
        const ytUrl = anchor.getAttribute('href');
        if(!ytUrl) return
        
        // Extract the video ID from the YouTube link
        const videoId = new URL(ytUrl).searchParams.get('v');
        if(!videoId) return
        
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
}

// Initialize the scrollspy for the table of contents of the current page
const initScrollspy = () =>{
    const menu = document.querySelector('#toc-sidebar-scrollspy')
    const scrollspy = VanillaScrollspy({ menu })
    scrollspy.init()
}

// Add keyboard event listeners which will show or hide the documentation search box
const addDocsSearchUIEventListeners = () =>{
    // if the searchbox is open and user presses escape, it will close
    document.addEventListener('keydown',(e)=>{
        if(e.key === 'Escape' && showSearchBox.value === true){
            setShowSearchBox(false)
        }
        
        if (e.ctrlKey && e.key === 'k' && showSearchBox.value === false) {
            e.preventDefault(); // Prevent the default behavior (such as opening browser search)
            setShowSearchBox(true)
        }
    })
}
</script>

<template>
    <AppLayout title="Documentation">
        <div class="documentation-container flex flex-col lg:flex-row lg:justify-between">
            <!-- mobile version - visible below lg: -->
            <aside
                class="sidebar sidebar-mobile bg-slate-100 text-base block lg:hidden">
                
                <div>
                    <button tabindex="2" @click="setShowSearchBox(true)" class="absolute top-[13px] right-[60px] z-[55] text-black bg-white border border-black rounded-full px-3 pr-4 py-2 text-left flex justify-start align-center">
                        <svg width="20" height="20" class="DocSearch-Search-Icon mt-[2px]" viewBox="0 0 20 20"><path d="M14.386 14.386l4.0877 4.0877-4.0877-4.0877c-2.9418 2.9419-7.7115 2.9419-10.6533 0-2.9419-2.9418-2.9419-7.7115 0-10.6533 2.9418-2.9419 7.7115-2.9419 10.6533 0 2.9419 2.9418 2.9419 7.7115 0 10.6533z" stroke="currentColor" fill="none" fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                        <span class="pl-2">Search Docs</span>
                    </button>
                </div>

                <button @click="toggleDocumentationMenu" id="on-this-page" class="w-full text-base font-semibold text-slate-900 border-b border-slate-500 hover:cursor-pointer flex justify-between items-center px-2">
                    <span>Other Documentation Guides</span>
                    <svg id="chevron" class="inline-block ml-2 transition-transform duration-300 mr-2" xmlns="http://www.w3.org/2000/svg" width="35" height="35" viewBox="0 0 24 24"><path d="M8.707 10.707L12 14.414l3.293-3.707 1.414 1.414-4.707 4.707-4.707-4.707z"/></svg>
                </button>
                <ul style="height:0px" class="-ml-0.5 py-7 pl-2 space-y-8 xl:pr-16 pr-8 overflow-hidden">
                    <menu-item v-for="item in menu.menuItems" :key="item.id" :item="item" :depth="0"></menu-item>
                </ul>
            </aside>
            
            <!-- desktop version - visible above lg: -->
            <aside
                @scroll="()=>handleScroll('.sidebar-desktop','.sidebar-image')"
                class="sidebar sidebar-desktop static lg:sticky lg:w-64 text-base lg:text-sm xl:w-72 lg:h-[100vh] min-w-[200px] hidden lg:block"
            >
                <button @click="setShowSearchBox(true)" class="ml-4 text-black bg-white min-w-[170px] rounded-full px-4 py-2 text-left flex justify-start align-center">
                    <svg width="20" height="20" class="DocSearch-Search-Icon" viewBox="0 0 20 20"><path d="M14.386 14.386l4.0877 4.0877-4.0877-4.0877c-2.9418 2.9419-7.7115 2.9419-10.6533 0-2.9419-2.9418-2.9419-7.7115 0-10.6533 2.9418-2.9419 7.7115-2.9419 10.6533 0 2.9419 2.9418 2.9419 7.7115 0 10.6533z" stroke="currentColor" fill="none" fill-rule="evenodd" stroke-linecap="round" stroke-linejoin="round"></path></svg>
                    <div>
                        <span class="pl-2">Quick Search</span>
                        <span class="ml-3">Ctrl+K</span>
                    </div>
                </button>
                
                <ul class="overflow-y-auto py-7 pl-2 mt-2 xl:pr-16 pr-8">
                    <menu-item variant="dark" v-for="item in menu.menuItems" :key="item.id" :item="item" :depth="0"></menu-item>
                </ul>

                <div class="sidebar-image" style="transform: rotate(0deg);"></div>
            </aside>
            
            <main class="content bg-slate-50 pb-10">
                <SearchBar v-if="showSearchBox === true" :setShowSearchBox="setShowSearchBox"/>
                

                <div v-if="doc.hero_image" :style="{ backgroundImage: `url(/storage/${doc.hero_image})` }" class="hero-image"></div>
                <div class="prose prose-stone 2xl:max-w-[958px] xl:max-w-[700px] pt-4 ml-auto mr-auto px-4" v-html="doc.content"></div>
            </main>
            
            <aside
                class="toc-sidebar text-sm hidden xl:block"
                @scroll="()=>handleScroll('.toc-sidebar','.toc-sidebar-image',40,false)"
            >
                <p v-if="doc.toc" class="font-semibold" style="padding: 0.25rem 1rem; font-size: 1rem; margin-left: 2px;">On This Page</p>
                <ul id="toc-sidebar-scrollspy" v-html="doc.toc"></ul>
                
                <div class="toc-sidebar-image" style="transform: rotate(0deg);"></div>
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
    margin-bottom: 16px;
    background-color: #2e2e2e;
}
</style>
