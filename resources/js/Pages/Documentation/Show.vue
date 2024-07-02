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

});
</script>

<template>
    <AppLayout title="Documentation">
        <div class="documentation-container flex flex-col md:flex-row">
            <aside
                class="sidebar bg-slate-100 static md:sticky top-[4.5rem] md:w-64 pr-8 text-base lg:text-sm xl:w-72 xl:pr-16">
                <ul class="-ml-0.5 md:h-[calc(100vh-4.5rem)] overflow-y-auto py-7 pl-2 space-y-8 mt-2">
                    <menu-item v-for="item in menu.menuItems" :key="item.id" :item="item" :depth="0"></menu-item>
                </ul>
            </aside>
            <main class="content bg-slate-50">
                <div class="prose prose-stone pt-4" v-html="doc.content"></div>
            </main>
            <aside class="toc-sidebar text-sm hidden md:block">
                <ul v-html="doc.toc" class="mt-3 grid grid-cols-1 gap-6 "></ul>
            </aside>
        </div>
    </AppLayout>
</template>

<style scoped>
.documentation-container {
    display: flex;
}


.content {
    flex: 1;
    padding: 1rem;
}
</style>
