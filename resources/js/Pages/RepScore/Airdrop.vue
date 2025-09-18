<script setup>
import { Head } from '@inertiajs/vue3';
import {ref, onMounted, onUnmounted} from "vue";
import AirdropContent from "@/Components/RepScore/Airdrop/AirdropContent.vue";
import ApplicationMark from "@/Components/ApplicationMark.vue";


defineProps({
    backUrl: {
        type: String,
        required: false,
        default: route('rep.dashboard')
    },
});

const isNavHidden = ref(false)
const isNearTop = ref(true)
let lastScrollY = 0

const handleScroll = () => {
  const currentY = window.scrollY || window.pageYOffset
  // set near-top background state
  isNearTop.value = currentY <= 80

  if (currentY <= 80) {
    if (isNavHidden.value) isNavHidden.value = false
  } else if (currentY > lastScrollY) {
    if (!isNavHidden.value) isNavHidden.value = true
  } else {
    if (isNavHidden.value) isNavHidden.value = false
  }
  lastScrollY = currentY
}

onMounted(() => {
  window.addEventListener('scroll', handleScroll, { passive: true })
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})

</script>

<template>
    <!-- <rep-score-layout-full-menu style="background-color: #000;" :removeContainerPadding="true" :removeContainerMaxWidth="true"> -->
    <div style="background-color: #000;">
        <Head>
            <title>Reputation Score</title>
        </Head>
        <nav class="fixed-header" :class="{ 'nav-hidden': isNavHidden, 'near-top': !isNearTop }" style="z-index:22">
            <div class="max-w-7xl mx-auto flex justify-between items-center px-4 sm:px-6 lg:px-8 py-3">
            <a href="/" class="text-white hover:text-rep_primary transition-colors flex items-center pr-4 py-2">
                <ApplicationMark class="block h-5 w-auto"/>
                <span class="ml-3 text-sm font-mono">Reputation System</span>
            </a>
            <!-- Main nav links -->
            <ul class="flex font-secondary text-[14px]">
                <li>
                <a
                    class="px-4 py-2 inline-block text-white transition-colors border border-transparent appkit-connect-button-styles"
                    href="https://reputation.apexfusion.org"
                >
                    Sign Up
                </a>
                </li>
            </ul>
            </div>
        </nav>

        <airdrop-content :backUrl="backUrl"/>
    </div>
    <!-- </rep-score-layout-full-menu> -->
</template>
<style scoped>
/* Fixed header with hide/show animation */
.fixed-header {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  background: transparent;
  transform: translateY(0);
  transition: transform 0.25s ease-in-out, background-color 0.25s ease-in-out;
}

.fixed-header.nav-hidden {
  transform: translateY(-100%);
}

.fixed-header.near-top {
  background: rgba(22,22,22,0.95);
}

.appkit-connect-button-styles {
        background: var(--wui-color-accent-100);
        border: 1px solid var(--wui-color-gray-glass-010);
        border-radius: var(--wui-border-radius-m);
        gap: var(--wui-spacing-xs);
        padding: 9px 16px;
        font-size: 15px;
        font-family: Inter, Segoe UI, Roboto, Oxygen, Ubuntu, Cantarell, Fira Sans, Droid Sans, Helvetica Neue, sans-serif;
        box-sizing: border-box;
        font-style: normal;
        -webkit-font-smoothing: antialiased;
        font-weight: 600;
    }

    @media (max-width: 767px) {
        .appkit-connect-button-styles.mobileFullScreen { 
            width: 100%;
            min-height: 64px;
        }

        .appkit-connect-button-styles.mobileFullScreenWithShadow { 
            width: 100%;
            min-height: 64px;
            box-shadow: 0 16px 64px 0 rgba(0,0,0,1), 0 3px 12px 0 rgba(0,0,0,1);
        }
    }
</style>