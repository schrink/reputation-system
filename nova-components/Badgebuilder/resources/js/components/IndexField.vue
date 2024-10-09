<!-- resources/js/components/IndexField.vue -->
<template>
  <span>
    <BadgePreview
      :background="badgeData.background"
      :figure="badgeData.figure"
      :text="badgeData.text"
      :text-position="badgeData.text_position"
      :figure-position="badgeData.figure_position"
      :figure-scale="badgeData.figure_scale"
      size="small"
    />
  </span>
</template>

<script>
import BadgePreview from './BadgePreview.vue';

export default {
  props: ['resourceName', 'field'],

  components: { BadgePreview },

  computed: {
    badgeData() {
      return this.field.value ? JSON.parse(this.field.value) : {};
    },
  },
};
</script>

<style scoped>
.badge-container.badge-small {
  width: 40px;
  height: 40px;
}
</style>
