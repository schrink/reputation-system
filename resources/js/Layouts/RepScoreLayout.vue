<script setup>
import {ref, onMounted, inject} from 'vue';
import {Head, Link, usePage} from '@inertiajs/vue3';
import Wallet from "@/Components/Wallet.vue";
import RepModal from "@/Components/RepModal.vue";
import ApplicationMark from '@/Components/ApplicationMark.vue';
import NavLink from '@/Components/NavLink.vue';

const page = usePage();
const showingNavigationDropdown = ref(false);

const isModalOpen = ref(false);
const hasOverlay = ref(true);
const hasClose = ref(true);

const openModal = (overlay = true, close = true) => {
    isModalOpen.value = true;
    hasOverlay.value = overlay;
    hasClose.value = close;
};

const closeModal = () => {
    isModalOpen.value = false;
};

onMounted(() => {
    window.addEventListener('open-modal', (event) => {
        const {hasOverlay} = event.detail;
        const {hasClose} = event.detail;
        openModal(hasOverlay, hasClose);
    });
});


const backgroundImage = inject('backgroundImage', '')


</script>

<template>
    <div :style="{ backgroundImage: `url(${backgroundImage})` }" class="bg-cover bg-background bg-center min-h-screen">


        <div class="hidden sm:flex sm:items-center sm:ml-6 justify-end pt-4 pr-8" v-if="page.props.auth.user">
            <!-- Authentication Links -->
            <div class="ml-3 relative">
                <Link href="/profile" class="text-gray-600 hover:text-gray-800">
                    <Wallet/>
                </Link>
            </div>
        </div>

        <RepModal :isOpen="isModalOpen" @close="closeModal" :hasOverlay="hasOverlay" :hasClose="hasClose">
            <slot name="modal-content"></slot>
        </RepModal>

        <main class="">
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
                <slot/>
            </div>
        </main>
    </div>
</template>
