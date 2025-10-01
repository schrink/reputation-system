<template>
  <div class="quest-content">
    <!-- Quest Title -->
    <h1 class="quest-title">{{ quest.title }}</h1>

    <!-- Quest Description -->
    <p class="quest-description">{{ quest.description }}</p>

    <!-- Quest Steps -->
    <div class="quest-steps">
      <div
        v-for="(step, index) in quest.steps"
        :key="index"
        class="quest-step"
      >
        <!-- Step Content Header -->
        <h2 class="step-title">
          Step {{ index + 1 }}: {{ step.title }}
        </h2>

        <!-- Step Description -->
        <p class="step-description">{{ step.description }}</p>

        <!-- Step Tasks -->
        <ul class="step-tasks">
          <li v-for="(task, taskIndex) in step.tasks" :key="taskIndex" class="step-task">
            {{ task.description }}
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<script>
export default {
  props: {
    quest: {
      type: Object,
      required: true,
    },
  },
};
</script>

<style scoped>
.quest-content {
  padding: 20px;
}

.quest-title {
  font-size: 2em;
  margin-bottom: 10px;
}

.quest-description {
  margin-bottom: 20px;
}

.quest-steps {
  margin-top: 20px;
}

.quest-step {
  margin-bottom: 20px;
  padding: 15px;
  border: 1px solid #ddd;
  border-radius: 5px;
}

.step-title {
  font-size: 1.5em;
  margin-bottom: 10px;
}

.step-description {
  margin-bottom: 10px;
}

.step-tasks {
  list-style-type: disc;
  padding-left: 20px;
}

.step-task {
  margin-bottom: 5px;
}
</style>

