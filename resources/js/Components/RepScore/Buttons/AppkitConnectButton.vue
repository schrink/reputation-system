<script setup>
/**
 * AppkitConnectButton.vue
 *
 * This component acts as a wrapper for the button used to connect/ sign in with a wallet.
 * Its purpose is to intercept the first click on the connect button for users on mobile devices
 * that are not using the MetaMask browser. If such a case is detected (via the showMobileBugBox prop),
 * the first click will show a warning about the MetaMask mobile bug instead of immediately triggering
 * the connect flow. After the warning has been shown once (hasShownMobileBugBoxOnce), or if the bug
 * does not apply, clicking the button will open the appkit modal for connecting/login.
 */

import { computed, ref } from 'vue';
import { useAppKit } from '@reown/appkit/vue';
import MetamaskMobileBugPopup from '@/Components/RepScore/Widgets/MetamaskMobileBugPopup.vue';
import { isNonMetamaskMobileBrowser } from "@/Composables/RepScore/isNonMetamaskMobileBrowser";

const { open: appKitOpen } = useAppKit()

const props = defineProps({
  label: String,
  variant: {
    type: String,
    default: 'regular',
    validator: value => ['regular', 'mobileFullScreen','mobileFullScreenWithShadow'].includes(value)
  }
})

const shouldShowMobileBugBox = isNonMetamaskMobileBrowser() // tells us if we will need to show the metamask bug warning upon first click of "sign up"
const hasShowMobileBugBoxOnce = ref(false); // false if we have not shown the metamask mobile bug. As soon as we do, this is fixed to true
const renderMobileBugBox = ref(false)

// This computed property determines whether to allow login or show the mobile bug popup
// It returns true if either:
//   1. The mobile MetaMask bug warning does not apply at all (so we can always allow login).
//   2. The mobile MetaMask bug warning should be shown AND it has already been shown once (so it's safe to allow login now), OR
const allowLogin = computed(() => {
    if(shouldShowMobileBugBox === false) {
        return true;
    }
    if(shouldShowMobileBugBox === true && hasShowMobileBugBoxOnce.value === true) {
        return true;
    }
    return false;
});

// Handle button click - either show popup or open appkit
const handleButtonClick = () => {
    allowLogin.value ? appKitOpen() : showMetamaskBugBox();
};

// Shows metamask mobile bug popup and prevents the user from logging in with this button click
// also update the internal state to prevent the popup from being shown again
const showMetamaskBugBox = () => {
    document.body.style.overflow = 'hidden';
    hasShowMobileBugBoxOnce.value = true;
    renderMobileBugBox.value = true;
}

// Handle closing the popup
const closeMetamaskBugPopup = () => {
    document.body.style.overflow = 'auto';
    renderMobileBugBox.value = false;
};
</script>

<template>
    <!-- The popup for the mobile browser login bug. -->
    <MetamaskMobileBugPopup v-if="renderMobileBugBox" @closeMetamaskBugPopup="closeMetamaskBugPopup"/>
    
    <button :class="['appkit-connect-button-styles', variant]" @click="handleButtonClick">{{ label }}</button>
</template>

<style scoped>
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