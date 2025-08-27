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

import { computed } from 'vue';

import { useAppKit } from '@reown/appkit/vue';
const { open } = useAppKit()

const props = defineProps({
  label: String,
  shouldShowMobileBugBox: Boolean,
  hasShownMobileBugBoxOnce: Boolean,
  variant: {
    type: String,
    default: 'regular',
    validator: value => ['regular', 'mobileFullScreen','mobileFullScreenWithShadow'].includes(value)
  }
})

// This computed property determines whether to show the real <appkit-connect-button> or not.
// It returns true if either:
//   1. The mobile MetaMask bug warning should be shown AND it has already been shown once (so it's safe to show the real button now), OR
//   2. The mobile MetaMask bug warning does not apply at all (so we can always show the real button).
const showAppkitButton = computed(() => {
    return (
        (props.shouldShowMobileBugBox === true && props.hasShownMobileBugBoxOnce === true) ||
        props.shouldShowMobileBugBox === false
    );
});

</script>
<template>
    <button :class="['appkit-connect-button-styles', variant]" @click="open" v-if="showAppkitButton">{{ label }}</button>
    <button :class="['appkit-connect-button-styles', variant]" v-else @click="$emit('triggerShowMetamaskBugBox')">{{ label }}</button>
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