<template>
  <AppLayout title="Logistics Terminology Dictionary">
    <div class="space-y-6 p-5 mt-5">
      <!-- Header Section -->
      <div class="text-center space-y-4">
        <div class="flex justify-center">
          <div class="relative">
            <Icon name="book-open" class="h-20 w-20 text-blue-600" />
            <Icon name="truck" class="h-8 w-8 text-orange-500 absolute -bottom-2 -right-2" />
          </div>
        </div>
        <div>
          <h1 class="text-4xl font-bold text-gray-900">Logistics Terminology Dictionary</h1>
          <p class="text-xl text-gray-600 mt-2">Comprehensive guide to shipping, freight, and expedition terms</p>
          <p class="text-sm text-gray-500 mt-1">Essential knowledge for logistics professionals</p>
        </div>
      </div>

      <!-- Search and Filter Section -->
      <div class="max-w-4xl mx-auto">
        <Card class="bg-gradient-to-r from-blue-50 to-indigo-50 border-blue-200">
          <CardContent class="p-6">
            <div class="space-y-4">
              <!-- Search Bar -->
              <div class="relative">
                <input
                  v-model="searchQuery"
                  type="text"
                  placeholder="Search for logistics terms like CIF, FOB, LCL, FCL, ETA, ETD..."
                  class="w-full pl-12 pr-4 py-4 border-2 border-blue-300 rounded-xl focus:ring-4 focus:ring-blue-200 focus:border-blue-500 text-lg placeholder-gray-500"
                  @input="performSearch"
                />
                <div class="absolute inset-y-0 left-0 flex items-center pl-4">
                  <Icon name="search" class="h-6 w-6 text-blue-500" />
                </div>
                <div class="absolute inset-y-0 right-0 flex items-center pr-4">
                  <div class="text-sm text-gray-400 bg-white px-2 py-1 rounded-full border">
                    {{ filteredTerminologies.length }} terms
                  </div>
                </div>
              </div>

              
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Alphabetical Navigation -->
      <div class="max-w-4xl mx-auto">
        <Card>
          <CardContent class="p-4">
            <div class="flex flex-wrap justify-center gap-1">
              <button
                v-for="letter in alphabet"
                :key="letter"
                @click="scrollToLetter(letter)"
                :class="[
                  'w-10 h-10 rounded-lg font-bold text-sm transition-all duration-200',
                  selectedLetter === letter
                    ? 'bg-blue-600 text-white shadow-lg scale-110'
                    : 'bg-gray-100 text-gray-600 hover:bg-blue-100 hover:text-blue-700'
                ]"
              >
                {{ letter }}
              </button>
            </div>
          </CardContent>
        </Card>
      </div>

      <!-- Terms Display -->
      <div class="max-w-6xl mx-auto">
        <!-- Loading State -->
        <div v-if="isLoading" class="text-center py-12">
          <div class="inline-flex items-center space-x-2">
            <div class="w-4 h-4 bg-blue-600 rounded-full animate-bounce"></div>
            <div class="w-4 h-4 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0.1s"></div>
            <div class="w-4 h-4 bg-blue-600 rounded-full animate-bounce" style="animation-delay: 0.2s"></div>
          </div>
          <p class="text-gray-500 mt-2">Loading terminology...</p>
        </div>

        <!-- Terms by Letter -->
        <div v-else-if="!searchQuery" class="space-y-8">
          <div
            v-for="letter in alphabet"
            :key="letter"
            :id="`letter-${letter}`"
            class="space-y-4"
          >
            <div class="flex items-center space-x-4">
              <div class="w-12 h-12 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold text-xl shadow-lg">
                {{ letter }}
              </div>
              <h2 class="text-2xl font-bold text-gray-800">{{ letter }} - Terms</h2>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <div
                v-for="term in getTermsByLetter(letter)"
                :key="term.id"
                class="group bg-white border-2 border-gray-200 rounded-xl p-6 hover:border-blue-300 hover:shadow-lg transition-all duration-300 cursor-pointer"
                @click="showTermDetail(term)"
              >
                <div class="flex items-start justify-between mb-3">
                  <h3 class="text-lg font-bold text-gray-900 group-hover:text-blue-600 transition-colors">
                    {{ term.name }}
                  </h3>
                  <Icon name="external-link" class="h-4 w-4 text-gray-400 group-hover:text-blue-500 transition-colors" />
                </div>
                <p class="text-gray-600 text-sm line-clamp-3 leading-relaxed">
                  {{ term.description }}
                </p>
                <div class="mt-4 pt-3 border-t border-gray-100">
                  <div class="flex items-center justify-between text-xs text-gray-500">
                    <span>Added: {{ formatDate(term.created_at) }}</span>
                    <span class="bg-blue-100 text-blue-700 px-2 py-1 rounded-full font-medium">
                      Logistics
                    </span>
                  </div>
                </div>
              </div>
            </div>

            <!-- No terms for this letter -->
            <div v-if="getTermsByLetter(letter).length === 0" class="text-center py-8 text-gray-500">
              <Icon name="book-open" class="h-12 w-12 mx-auto text-gray-300 mb-2" />
              <p>No terms starting with "{{ letter }}"</p>
            </div>
          </div>
        </div>

        <!-- Search Results -->
        <div v-else-if="searchQuery && filteredTerminologies.length > 0" class="space-y-4">
          <div class="text-center mb-6">
            <h2 class="text-2xl font-bold text-gray-800">Search Results</h2>
            <p class="text-gray-600">Found {{ filteredTerminologies.length }} terms matching "{{ searchQuery }}"</p>
          </div>
          
          <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
            <div
              v-for="term in filteredTerminologies"
              :key="term.id"
              class="group bg-white border-2 border-gray-200 rounded-xl p-6 hover:border-blue-300 hover:shadow-lg transition-all duration-300 cursor-pointer"
              @click="showTermDetail(term)"
            >
              <div class="flex items-start justify-between mb-3">
                <h3 class="text-lg font-bold text-gray-900 group-hover:text-blue-600 transition-colors">
                  {{ term.name }}
                </h3>
                <Icon name="external-link" class="h-4 w-4 text-gray-400 group-hover:text-blue-500 transition-colors" />
              </div>
              <p class="text-gray-600 text-sm line-clamp-3 leading-relaxed">
                {{ term.description }}
              </p>
              <div class="mt-4 pt-3 border-t border-gray-100">
                <div class="flex items-center justify-between text-xs text-gray-500">
                  <span>Added: {{ formatDate(term.created_at) }}</span>
                  <span class="bg-green-100 text-green-700 px-2 py-1 rounded-full font-medium">
                    Match
                  </span>
                </div>
              </div>
            </div>
          </div>
        </div>

        <!-- No Search Results -->
        <div v-else-if="searchQuery && filteredTerminologies.length === 0" class="text-center py-12">
          <Icon name="search-x" class="h-16 w-16 mx-auto text-gray-300 mb-4" />
          <h3 class="text-xl font-medium text-gray-900 mb-2">No terms found</h3>
          <p class="text-gray-500 mb-4">Try searching with different keywords or browse our alphabetical index</p>
          <Button @click="clearSearch" variant="outline">
            <Icon name="arrow-left" class="h-4 w-4 mr-2" />
            Clear Search
          </Button>
        </div>
      </div>

      <!-- Quick Actions -->
      <div class="text-center pt-8 border-t border-gray-200">
        <div class="flex flex-col sm:flex-row items-center justify-center space-y-3 sm:space-y-0 sm:space-x-6">
          <Button as-child class="bg-blue-600 hover:bg-blue-700">
            <Link :href="route('terminology.create')">
              <Icon name="plus" class="h-4 w-4 mr-2" />
              Add New Term
            </Link>
          </Button>
          <Button variant="outline" as-child>
            <Link :href="route('terminology.index')">
              <Icon name="refresh-cw" class="h-4 w-4 mr-2" />
              Refresh Dictionary
            </Link>
          </Button>
        </div>
      </div>
    </div>

    <!-- Term Detail Modal -->
    <Dialog :open="showModal" @update:open="showModal = false">
      <DialogContent class="max-w-2xl">
        <DialogHeader>
          <DialogTitle class="text-2xl font-bold text-gray-900">
            {{ selectedTerm?.name }}
          </DialogTitle>
          <DialogDescription class="text-gray-600">
            Logistics & Expedition Terminology
          </DialogDescription>
        </DialogHeader>
        
        <div class="space-y-4">
          <div class="bg-blue-50 border border-blue-200 rounded-lg p-4">
            <h4 class="font-semibold text-blue-900 mb-2">Definition</h4>
            <p class="text-blue-800 leading-relaxed">{{ selectedTerm?.description }}</p>
          </div>
          
          <div class="grid grid-cols-2 gap-4 text-sm">
            <div>
              <span class="font-medium text-gray-700">Added:</span>
              <span class="text-gray-600 ml-2">{{ formatDate(selectedTerm?.created_at) }}</span>
            </div>
            <div>
              <span class="font-medium text-gray-700">Last Updated:</span>
              <span class="text-gray-600 ml-2">{{ formatDate(selectedTerm?.updated_at) }}</span>
            </div>
          </div>
        </div>
        
        <DialogFooter class="flex space-x-2">
          <Button variant="outline" @click="showModal = false">
            Close
          </Button>
          <Button as-child>
            <Link :href="route('terminology.edit', selectedTerm?.id)">
              <Icon name="edit" class="h-4 w-4 mr-2" />
              Edit Term
            </Link>
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
    
    <!-- Scroll To Top Bubble (bottom-left) -->
    <button
      @click="scrollToTop"
      class="fixed bottom-6 right-6 z-50 rounded-full bg-blue-600 text-white shadow-lg hover:bg-blue-700 focus:outline-none focus:ring-4 focus:ring-blue-300 w-12 h-12 flex items-center justify-center"
      aria-label="Scroll to top"
      type="button"
    >
      <Icon name="arrowUp" class="h-5 w-5" />
    </button>
  </AppLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import { ref, computed, onMounted } from 'vue'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'
import Card from '@/components/ui/card/Card.vue'
import CardContent from '@/components/ui/card/CardContent.vue'
import Dialog from '@/components/ui/dialog/Dialog.vue'
import DialogContent from '@/components/ui/dialog/DialogContent.vue'
import DialogDescription from '@/components/ui/dialog/DialogDescription.vue'
import DialogFooter from '@/components/ui/dialog/DialogFooter.vue'
import DialogHeader from '@/components/ui/dialog/DialogHeader.vue'
import DialogTitle from '@/components/ui/dialog/DialogTitle.vue'

interface Terminology {
  id: number
  name: string
  description: string
  created_at: string
  updated_at: string
}

interface Props {
  terminologies: {
    data: Terminology[]
    current_page: number
    last_page: number
    per_page: number
    total: number
  }
}

const props = defineProps<Props>()

// Reactive state
const searchQuery = ref('')
const selectedLetter = ref('')
const showModal = ref(false)
const selectedTerm = ref<Terminology | null>(null)
const isLoading = ref(false)

// Alphabet for navigation
const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('')

// Removed popular categories as requested

// Computed properties
const filteredTerminologies = computed(() => {
  if (!searchQuery.value.trim()) {
    return props.terminologies.data
  }
  
  const query = searchQuery.value.toLowerCase()
  return props.terminologies.data.filter(term => 
    term.name.toLowerCase().includes(query) ||
    term.description.toLowerCase().includes(query)
  )
})

// Methods
const performSearch = () => {
  // Search is performed automatically via computed property
}

// Removed category search helper

const scrollToLetter = (letter: string) => {
  selectedLetter.value = letter
  const element = document.getElementById(`letter-${letter}`)
  if (element) {
    element.scrollIntoView({ behavior: 'smooth', block: 'start' })
  }
}

const getTermsByLetter = (letter: string) => {
  return props.terminologies.data.filter(term => 
    term.name.toUpperCase().startsWith(letter)
  )
}

const showTermDetail = (term: Terminology) => {
  selectedTerm.value = term
  showModal.value = true
}

const clearSearch = () => {
  searchQuery.value = ''
  selectedLetter.value = ''
}

const scrollToTop = () => {
  window.scrollTo({ top: 0, behavior: 'smooth' })
}

const formatDate = (dateString?: string): string => {
  if (!dateString) return 'N/A'
  return new Date(dateString).toLocaleDateString('en-US', {
    year: 'numeric',
    month: 'short',
    day: 'numeric'
  })
}

// Lifecycle
onMounted(() => {
  // Auto-select first letter if no search
  if (props.terminologies.data.length > 0) {
    const firstTerm = props.terminologies.data[0]
    const firstLetter = firstTerm.name.toUpperCase().charAt(0)
    selectedLetter.value = firstLetter
  }
})
</script>

<style scoped>
.line-clamp-3 {
  display: -webkit-box;
  line-clamp: 3;
  -webkit-line-clamp: 3;
  -webkit-box-orient: vertical;
  overflow: hidden;
}

/* Smooth scrolling for letter navigation */
html {
  scroll-behavior: smooth;
}
</style>
