<template>
    <div class="max-w-xl mx-auto p-4">
      <h2 class="text-2xl font-bold mb-6 text-center">Frequently Asked Questions</h2>
      <div
        v-for="(faq, index) in faqs"
        :key="index"
        class="border-b border-gray-300 py-4"
      >
        <button
          @click="toggleAnswer(index)"
          class="flex justify-between items-center w-full text-left focus:outline-none"
        >
          <span class="text-lg font-semibold">{{ faq.question }}</span>
          <svg
            :class="{ 'transform rotate-180': activeIndex === index }"
            class="w-5 h-5 transition-transform duration-200"
            fill="none"
            viewBox="0 0 24 24"
            stroke="currentColor"
          >
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
          </svg>
        </button>
        <transition
          @enter="enter"
          @leave="leave"
        >
          <div
            v-show="activeIndex === index"
            ref="answerRef"
            class="overflow-hidden"
          >
            <div class="mt-2 text-gray-600 p-2">
              {{ faq.answer }}
            </div>
          </div>
        </transition>
      </div>
    </div>
  </template>
  
  <script>
  import { ref } from 'vue';
  
  export default {
    data() {
      return {
        activeIndex: null,
        faqs: [
          {
            question: 'What is your return policy?',
            answer: 'Our return policy lasts 30 days. If 30 days have gone by since your purchase, unfortunately we can’t offer you a refund or exchange.',
          },
          {
            question: 'How do I track my order?',
            answer: 'Once your order is shipped, we will send you an email with the tracking number and link to track your order.',
          },
          {
            question: 'Do you ship internationally?',
            answer: 'Yes, we ship worldwide. Please note that international shipping charges and delivery times may vary.',
          },
        ],
      };
    },
    methods: {
      toggleAnswer(index) {
        this.activeIndex = this.activeIndex === index ? null : index;
      },
      enter(el) {
        el.style.maxHeight = '0';
        el.style.opacity = '0';
        setTimeout(() => {
          el.style.transition = 'max-height 0.3s ease, opacity 0.3s ease';
          el.style.maxHeight = `${el.scrollHeight}px`;
          el.style.opacity = '1';
        });
      },
      leave(el) {
        el.style.maxHeight = `${el.scrollHeight}px`;
        el.style.opacity = '1';
        setTimeout(() => {
          el.style.transition = 'max-height 0.3s ease, opacity 0.3s ease';
          el.style.maxHeight = '0';
          el.style.opacity = '0';
        });
      },
    },
  };
  </script>
  
  <style scoped>
  /* Optional styling */
  </style>
  