<script setup>
import AppLayout from '@/Layouts/AppLayout.vue';
import PrimaryButton from '@/Components/PrimaryButton.vue';
import {Link} from '@inertiajs/vue3';
import {
    LinkIcon as ExternalLinkIcon,
    ArrowDownTrayIcon as DownloadIcon,
    PencilIcon,
    TrashIcon
} from '@heroicons/vue/24/solid';
import copy from 'clipboard-copy';
import axios from 'axios';


const props = defineProps({
    spos: Object
});

let tooltipContent = 'Copied to clipboard!';
const copyLinkToClipboard = (spo) => {
    const link = route('spo.show', spo.id);
    copy(link);
    tooltipContent = 'Copied to clipboard!';
    setTimeout(() => {
        tooltipContent = '';
    }, 200);
};

const deleteSpo = (spo) => {
    if (window.confirm('Are you sure you want to delete this?')) {
        // Perform the delete action
        axios.get(route('spo.delete', spo.id))
            .then(() => {
                // Refresh the page after deletion
                location.reload();
            })
    }
};

</script>

<template>
    <AppLayout title="Stake Pools Metadata">
        <template #header>
            <h2 class="font-semibold text-xl text-gray-800 dark:text-gray-200 leading-tight">
                Stake Pools Metadata Generator
            </h2>
        </template>


        <div>
            <div class="max-w-7xl mx-auto py-10 sm:px-6 lg:px-8">

                <div class="py-10">

                    <Link :href="route('spo.create')"
                          class="inline-flex items-center px-4 py-2 bg-gray-800 dark:bg-gray-200 border border-transparent rounded-md font-semibold text-xs text-white dark:text-gray-800 uppercase tracking-widest hover:bg-gray-700 dark:hover:bg-white focus:bg-gray-700 dark:focus:bg-white active:bg-gray-900 dark:active:bg-gray-300 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:ring-offset-2 dark:focus:ring-offset-gray-800 disabled:opacity-50 transition ease-in-out duration-150">
                        Create New Metadata
                    </Link>

                </div>

                <div class="relative overflow-x-auto">
                    <table class="w-full text-sm text-left rtl:text-right text-gray-500 dark:text-gray-400">
                        <thead class="text-xs text-gray-700 uppercase bg-gray-50 dark:bg-gray-700 dark:text-gray-400">
                        <tr>
                            <th scope="col" class="px-6 py-3">
                                Stake Pool Name
                            </th>
                            <th scope="col" class="px-6 py-3">
                                Description
                            </th>
                            <th scope="col" class="px-6 py-3">
                                Ticker
                            </th>
                            <th scope="col" class="px-6 py-3">

                            </th>
                            <th scope="col" class="px-6 py-3">
                                Actions
                            </th>
                        </tr>
                        </thead>
                        <tbody>
                        <tr class="bg-white border-b dark:bg-gray-800 dark:border-gray-700" v-for="spo in spos">
                            <th scope="row"
                                class="px-6 py-4 font-medium text-gray-900 whitespace-nowrap dark:text-white">
                                <Link :href="route('spo.edit', spo.id)">{{ spo.name }}</Link>
                            </th>
                            <td class="px-6 py-4">
                                {{ spo.description }}
                            </td>
                            <td class="px-6 py-4">
                                {{ spo.ticker }}
                            </td>
                            <td class="px-6 py-4" v-if="spo.info">
                                <img :src="'/storage/' + spo.info?.url_png_logo" alt="" width="30" v-if="spo.info?.url_png_logo">
                                <img :src="'/storage/' + spo.info?.url_png_icon_64x64" alt="" width="30" v-else-if="spo.info?.url_png_icon_64x64">
                            </td>
                            <td class="px-6 py-4 flex space-x-2">
                                <ExternalLinkIcon v-tooltip:[spo.id]="{
                                                content: tooltipContent,
                                                triggers: ['click'],
                                                autoHide: true,
                                                hideTriggers: ['click'],
                                                delay: {show: 0, hide: 200}
                                              }" @click="copyLinkToClipboard(spo)"
                                                  class="h-5 w-5 text-gray-500 hover:text-gray-700 cursor-pointer"/>
                                <a :href="route('spo.download', spo.id)" target="_blank">
                                    <DownloadIcon class="h-5 w-5 text-gray-500 hover:text-gray-700 cursor-pointer"/>
                                </a>
                                <Link :href="route('spo.edit', spo.id)">
                                    <PencilIcon class="h-5 w-5 text-gray-500 hover:text-gray-700 cursor-pointer"/>
                                </Link>
                                <button @click="deleteSpo(spo)">
                                    <TrashIcon class="h-5 w-5 text-gray-500 hover:text-gray-700 cursor-pointer"/>
                                </button>
                            </td>
                        </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

    </AppLayout>
</template>
