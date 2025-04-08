import { computed } from 'vue';

export function useInputPlaceholder(messageFilter, selectedUser) {
  // Computed property for placeholder text
  const inputPlaceholder = computed(() => {
    if (messageFilter.value === 'hal8') {
      return 'Ask HAL8 ...';
    }
    if (messageFilter.value === 'direct') {
      return selectedUser.value
        ? `Direct message to ${selectedUser.value.category || 'Unknown Craft'} ${selectedUser.value.name}...`
        : 'Select a contact from radar or search below...';
    }
    return 'Enter fleet broadcast message...';
  });

  // Computed property to disable send button
  const isSendDisabled = computed(() => {
    return messageFilter.value === 'direct' && !selectedUser.value;
  });

  return {
    inputPlaceholder,
    isSendDisabled
  };
} 