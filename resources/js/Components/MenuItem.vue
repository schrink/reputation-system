<script setup>
import { computed, ref } from 'vue';
const props = defineProps({
    item: {
        type: Object,
        required: true
    },
    depth: {
        type: Number,
        default: 0
    },

    // value is inherited by sub-menus
    variant: {
        type: String,
        default:'light', // light|dark
        validator: function(value) {
        // Define allowed enum values
            const allowedValues = ['light', 'dark'];
            // Check if the value is one of the allowed enum values
            return allowedValues.includes(value);
      }
    }
});

/** 
 * checks if depth is 1, and if dropdown has any children.
 * Inn this case, we apply the animated submenu dropdown.
 * */
const animateChildrenDropdown = computed(() => {
    return props.depth  === 1 && props.item.children.length > 0;
});

const menuItemStyles = computed(() => {
    const styles = {
        'padding-left': props.depth === 0 ? '1rem' : `${Math.log(props.depth + 1) * 3.5}rem`
        
    };
    
    // Added only to first level of menu items
    if (props.depth === 0) {
        styles['font-size'] = '1rem';
    } else {
        // Use a slightly lighter gray for "dark" variant instead of white
        if (props.variant === 'dark') {
            styles['color'] = '#d7d9db';
        }
    }
    
    return styles;
});

// This computed property checks if this page is active or any submenu item (or its children) are active (matches current location)
const itItemOrChildrenOfItemActive = computed(() => {
    // First check if this item itself is active
    if (props.item.value && window.location.pathname === props.item.value) {
        return true;
    }
    
    // Then check if any children are active
    function checkActive(children) {
        if (!children) return false;
        return children.some(child => {
            if (window.location.pathname === child.value) return true;
            return checkActive(child.children);
        });
    }
    return checkActive(props.item.children);
});

// Whether the children submenu dropdown is open or closed. Only applicable if animateChildrenDropdown is being applied (true)
const isChildrenDropdownOpen = ref(!animateChildrenDropdown.value || itItemOrChildrenOfItemActive.value);

// Opening and closing the children submenu dropdown, if animateChildrenDropdown is being applied (true)
const toggleSubmenuDropdown = (e) => {
    e.preventDefault();
    isChildrenDropdownOpen.value = !isChildrenDropdownOpen.value;
}

const isSelected = computed(() => window.location.pathname === props.item.value);
</script>

<template>
    <li v-if="item.enabled" :class="depth === 0 ? 'mt-4' : ''">
        <!-- if item is a link -->
        <a v-if="item.value" :href="item.value" 
            :class="variant === 'light' ? 'text-slate-900 hover:text-slate-800' : 'text-white', isSelected && 'selected-menu-item'"
            class="m-0 px-2 py-1 block flex items-center justify-between w-full" 
            :style="menuItemStyles"
        >
            <span>{{ item.name }}</span>
            <button class="inline-block mr-1 hover:text-white" v-if="animateChildrenDropdown" @click="toggleSubmenuDropdown">
                <svg
                    class="w-5 h-5 transition-transform duration-200"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    :style="{ transform: isChildrenDropdownOpen ? 'rotate(180deg)' : 'rotate(0deg)' }"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
        </a>

        <!-- if item is not a link, but just text -->
        <div v-else 
            class="font-semibold tracking-tight flex items-center justify-between"
            :class="variant === 'light' ? 'text-slate-900' : 'text-white'"
            :style="menuItemStyles"
        >
            <!-- if children of this item are not animated, simply display item.name -->
            <span v-if="!animateChildrenDropdown" class="pr-2">{{ item.name }}</span>
            
            <!-- if children of this element are animated, adding button with arrow to trigger dropdown -->
            <button v-else class="flex items-center w-full justify-between mr-1 hover:text-white pr-2" @click="toggleSubmenuDropdown">
                <span >{{ item.name }}</span>
                <svg
                    class="w-5 h-5 transition-transform duration-200"
                    fill="none"
                    viewBox="0 0 24 24"
                    stroke="currentColor"
                    :style="{ transform: isChildrenDropdownOpen ? 'rotate(180deg)' : 'rotate(0deg)' }"
                >
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7"></path>
                </svg>
            </button>
        </div>

        <!-- Submenu, either animated... -->
        <template v-if="animateChildrenDropdown">
            <transition name="dropdown">
                <ul v-if="item.children.length > 0 && isChildrenDropdownOpen" class="-ml-0.5 pl-0.5 submenu-dropdown">
                    <menu-item :variant="variant" v-for="child in item.children" :key="child.id" :item="child" :depth="depth + 1"></menu-item>
                </ul>
            </transition>
        </template>
        
        <!-- ...or static, fixed and shown -->
        <ul v-else-if="item.children.length > 0" class="-ml-0.5 pl-0.5">
            <menu-item :variant="variant" v-for="child in item.children" :key="child.id" :item="child" :depth="depth + 1"></menu-item>
        </ul>
    </li>
</template>
<style scoped>
.submenu-dropdown {
    overflow: hidden;
}

/* Vue transition classes for dropdown animation */
.dropdown-enter-active,
.dropdown-leave-active {
    transition: max-height 0.3s ease-in-out, opacity 0.3s ease-in-out;
    overflow: hidden;
}

.dropdown-enter-from {
    max-height: 0;
    opacity: 0;
}

.dropdown-enter-to {
    max-height: 1000px; /* Adjust based on your max expected height */
    opacity: 1;
}

.dropdown-leave-from {
    max-height: 1000px;
    opacity: 1;
}

.dropdown-leave-to {
    max-height: 0;
    opacity: 0;
}
</style>
