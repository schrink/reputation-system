<template>
  <div>
    <slot></slot>
  </div>
</template>

<script setup>
import { usePresence } from '../Composables/usePresence';
import { usePage } from '@inertiajs/vue3';
import { onMounted, onUnmounted, computed, watch } from 'vue';

// Initialize presence service for authenticated routes
const { connectToPresence, disconnectFromPresence, refreshUserList, activeUsers } = usePresence();
const page = usePage();

// Check if user is authenticated
const isAuthenticated = computed(() => {
  return page.props.auth && page.props.auth.user;
});

// Check if we're on REP_DOMAIN
const isOnRepDomain = computed(() => {
  if (typeof window === 'undefined') return false;
  const repDomain = page.props.rep_domain;
  if (!repDomain) return false;
  return window.location.hostname === repDomain;
});

// Track the current route to detect navigation changes
const currentPath = computed(() => page.url);

// Watch for route changes and refresh presence data when returning to Dashboard
watch(currentPath, (newPath, oldPath) => {
  if (isAuthenticated.value && isOnRepDomain.value) {
    if (newPath === '/dashboard' && oldPath !== '/dashboard') {
      console.log('Returned to Dashboard, refreshing presence data');
      // On dashboard specifically, force update the presence data
      setTimeout(() => refreshUserList(), 100);
    }
  }
});

// Connect to presence channel on mount if user is authenticated and on REP_DOMAIN
onMounted(() => {
  if (isAuthenticated.value && isOnRepDomain.value) {
    console.log('App container mounted, connecting to presence channel...');
    connectToPresence();
    
    // If we're on the dashboard directly (e.g., from page refresh), ensure data is fresh
    if (currentPath.value === '/dashboard') {
      console.log('On dashboard, ensuring presence data is updated');
      setTimeout(() => {
        // Only refresh if we don't have any users yet
        if (!activeUsers.value || activeUsers.value.length === 0) {
          console.log('No users found on mount, forcing refresh');
          refreshUserList();
        } else {
          console.log('Users already loaded:', activeUsers.value.length);
        }
      }, 500);
    }
  } else if (isAuthenticated.value && !isOnRepDomain.value) {
    console.log('User authenticated but not on REP_DOMAIN. Skipping presence connection.');
    // Disconnect if we were previously connected (e.g., user navigated away from REP_DOMAIN)
    disconnectFromPresence();
  }
});

// Disconnect from presence channel on unmount (app shutdown)
// Always disconnect regardless of auth/domain state - disconnectFromPresence() safely handles being called when no connection exists
// This ensures cleanup happens even if user logs out (auth state changes before unmount)
onUnmounted(() => {
  disconnectFromPresence();
});
</script> 