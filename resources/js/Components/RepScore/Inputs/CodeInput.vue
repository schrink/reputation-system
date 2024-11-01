<template>
    <div class="w-full">
        <CodeEditor class="w-full m-auto"  width="100%" height="250px" font-size="14px" v-model="codeContent" :languages="[ ['json', 'JSON'], ['javascript', 'JS']]" border="transparent" theme="github" :line-nums="true" />
    </div>
</template>

<script setup>
import { ref, watch } from 'vue';
import hljs from 'highlight.js';

import CodeEditor from 'simple-code-editor'

const codeContent = ref('');

</script>
