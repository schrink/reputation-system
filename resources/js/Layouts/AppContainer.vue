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

// Track the current route to detect navigation changes
const currentPath = computed(() => page.url);

// Watch for route changes and refresh presence data when returning to Dashboard
watch(currentPath, (newPath, oldPath) => {
  if (isAuthenticated.value) {
    if (newPath === '/dashboard' && oldPath !== '/dashboard') {
      console.log('Returned to Dashboard, refreshing presence data');
      // On dashboard specifically, force update the presence data
      setTimeout(() => refreshUserList(), 100);
    }
  }
});

// Connect to presence channel on mount if user is authenticated
onMounted(() => {
  if (isAuthenticated.value) {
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
  }
});

// Disconnect from presence channel on unmount (app shutdown)
onUnmounted(() => {
  if (isAuthenticated.value) {
    console.log('Disconnecting from presence channel...');
    disconnectFromPresence();
  }
});
</script> 