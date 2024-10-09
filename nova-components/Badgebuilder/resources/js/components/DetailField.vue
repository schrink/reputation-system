<!-- resources/js/components/DetailField.vue -->
<template>
  <PanelItem :index="index" :field="field">
    <template #value>
      <div class="badge-detail mt-4">
        <BadgePreview
          :background="badgeData.background"
          :figure="badgeData.figure"
          :text="badgeData.text"
          :text-position="badgeData.text_position"
        />
      </div>
    </template>
  </PanelItem>
</template>

<script>
import BadgePreview from './BadgePreview.vue';

export default {
  props: ['index', 'resource', 'resourceName', 'resourceId', 'field'],

  components: { BadgePreview },

  computed: {
    badgeData() {
      return this.field.value ? JSON.parse(this.field.value) : {};
    },
  },
};
</script>

<style scoped>
.badge-detail {
  text-align: center;
}
</style>
