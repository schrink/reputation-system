import { ref, computed } from 'vue';

export function useContactSearch(contacts, selectedUser) {
  const contactSearchTerm = ref('');
  const showContactDropdown = ref(false);

  // Filter contacts based on search term
  const filteredContacts = computed(() => {
    if (!contactSearchTerm.value) return contacts.value.slice(0, 10); // Show first 10 by default
    
    const searchTerm = contactSearchTerm.value.toLowerCase();
    return contacts.value.filter(contact =>
      contact.name.toLowerCase().includes(searchTerm) ||
      (contact.category && contact.category.toLowerCase().includes(searchTerm))
    );
  });

  const onSearchBlur = () => {
    // Delay hiding the dropdown to allow for click events
    setTimeout(() => {
      showContactDropdown.value = false;
    }, 200);
  };

  const clearSearchTerm = () => {
    contactSearchTerm.value = '';
  };

  return {
    contactSearchTerm,
    showContactDropdown,
    filteredContacts,
    onSearchBlur,
    clearSearchTerm
  };
} 