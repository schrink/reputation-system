<script setup>
import {ref, onMounted, inject, computed} from 'vue';
import {Link, usePage} from '@inertiajs/vue3';
import WalletDesktop from "@/Components/Wallet/WalletDesktop/WalletDesktop.vue";
import RepModal from "@/Components/RepModal.vue";
import ApplicationMark from '@/Components/ApplicationMark.vue';
import NavLink from '@/Components/NavLink.vue';

const page = usePage();

// Compute reputation score category color (same logic as RepScoreLayoutFullMenu)
const reputationScoreCategoryColor = computed(() => {
    return page.props.auth.user?.profile?.reputation_score_category_color || '#F25041';
});

/* if passed to repScoreLayout.vue and set to true
the padding set around the container will be removed.
From there the developer should add padding manually to all child elements found in <slot/> of this component, as necessary. */
const {removeContainerPadding} = defineProps({
    removeContainerPadding: {
        type: Boolean,
        required: false
    },
})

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
    <div :style="{ backgroundImage: `url(${backgroundImage})` }" class="bg-[#161616] bg-repeat bg-top min-h-screen">


        <div class="hidden sm:flex sm:items-center sm:ml-6 justify-end pt-4 pr-8" v-if="page.props.auth.user">
            <!-- Authentication Links -->
            <div class="ml-3 relative">
                <Link href="/profile" class="text-gray-600 hover:text-gray-800">
                    <WalletDesktop :reputationScoreCategoryColor="reputationScoreCategoryColor"/>
                </Link>
            </div>
        </div>

        <RepModal :isOpen="isModalOpen" @close="closeModal" :hasOverlay="hasOverlay" :hasClose="hasClose">
            <slot name="modal-content"></slot>
        </RepModal>

        <main class="">
            <div :class="!removeContainerPadding && 'px-6 lg:px-8'" class="max-w-7xl mx-auto">
                <slot/>
            </div>
        </main>
    </div>
</template>
