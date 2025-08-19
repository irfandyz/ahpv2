<template>
  <div class="min-h-screen bg-gray-50">
    <div class="bg-white border-b border-gray-200 px-6 py-4 sticky top-0 z-10">
      <div class="flex items-center justify-between">
        <div class="flex items-center space-x-4">
          <button @click="goBack" class="flex items-center text-gray-600 hover:text-gray-900 transition-colors">
            <svg class="w-5 h-5 mr-2" fill="none" stroke="currentColor" viewBox="0 0 24 24">
              <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 19l-7-7m0 0l7-7m-7 7h18"></path>
            </svg>
            Back to Expeditions
          </button>
          <div class="h-6 w-px bg-gray-300"></div>
          <h1 class="text-xl font-semibold text-gray-900">Dispatch/Receive - {{ expedition?.order_number }}</h1>
        </div>
        <div class="flex items-center space-x-3">
          <Button @click="printDocument" class="bg-blue-600 hover:bg-blue-700 text-white flex items-center">
            <Icon name="printer" class="mr-2 h-4 w-4" />
            Print
          </Button>
        </div>
      </div>
    </div>

    <div>
      <div v-if="expedition" class="bg-white rounded-lg shadow-sm">
        <DispatchReceivePrint :expedition="expedition" />
      </div>
      <div v-else class="text-center py-12">
        <div class="animate-spin rounded-full h-12 w-12 border-b-2 border-blue-600 mx-auto mb-4"></div>
        <p class="text-gray-600">Loading expedition data...</p>
      </div>
    </div>
  </div>
</template>

<script setup lang="ts">
import { ref, onMounted } from 'vue'
import { router } from '@inertiajs/vue3'
import Button from '@/components/ui/button/Button.vue'
import Icon from '@/components/Icon.vue'
import DispatchReceivePrint from '@/components/DispatchReceivePrint.vue'

interface Expedition {
  id: number
  order_number: string
}

interface Props { expedition?: Expedition }
const props = defineProps<Props>()
const expedition = ref<Expedition | undefined>(props.expedition)

onMounted(() => {
  if (!expedition.value) expedition.value = props.expedition
})

const goBack = () => {
  router.visit(route('expeditions.index'))
}

const printDocument = () => {
  const printHeader = document.querySelector('.sticky.top-0')
  if (printHeader) printHeader.classList.add('hidden')
  window.print()
  if (printHeader) printHeader.classList.remove('hidden')
}
</script>

<style scoped>
@media print {
  .sticky.top-0 { display: none !important; }
  body { margin: 0; padding: 0; }
}
</style>


