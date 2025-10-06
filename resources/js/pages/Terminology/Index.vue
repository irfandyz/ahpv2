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
        
        <!-- Quick Add Button in Header -->
        <div class="pt-4">
          <Button as-child class="bg-gradient-to-r from-blue-600 to-indigo-600 hover:from-blue-700 hover:to-indigo-700 shadow-lg hover:shadow-xl transition-all duration-300">
            <Link :href="route('terminology.create')" class="flex items-center space-x-2">
              <Icon name="plus" class="h-5 w-5" />
              <span>Add New Term</span>
            </Link>
          </Button>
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
                  class="w-full pl-12 pr-32 py-4 border-2 border-blue-300 rounded-xl focus:ring-4 focus:ring-blue-200 focus:border-blue-500 text-lg placeholder-gray-500"
                  @input="performSearch"
                />
                <div class="absolute inset-y-0 left-0 flex items-center pl-4">
                  <Icon name="search" class="h-6 w-6 text-blue-500" />
                </div>
                <div class="absolute inset-y-0 right-0 flex items-center space-x-2 pr-4">
                  <div class="text-sm text-gray-400 bg-white px-2 py-1 rounded-full border">
                    {{ filteredTerminologies.length }} terms
                  </div>
                  <Link 
                    :href="route('terminology.create')"
                    class="bg-blue-600 hover:bg-blue-700 text-white p-2 rounded-lg transition-colors duration-200 flex items-center justify-center"
                    title="Add New Term"
                  >
                    <Icon name="plus" class="h-4 w-4" />
                  </Link>
                </div>
              </div>

              
            </div>
          </CardContent>
        </Card>
      </div>


      <!-- Alphabetical Navigation - Hidden from main content -->
      <div class="hidden">
        <!-- This section is hidden but kept for reference -->
      </div>

      <!-- Terms Display -->
      <div class="max-w-6xl mx-auto relative">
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
          <!-- Terms starting with Numbers and Symbols - Moved to top -->
          <div v-if="getNonAlphabeticTerms().length > 0" id="non-alphabetic-section" class="space-y-4">
            <div class="flex items-center space-x-4">
              <div 
                :class="[
                  'w-12 h-12 rounded-full flex items-center justify-center text-white font-bold text-xl shadow-lg transition-all duration-300',
                  selectedLetter === '#' 
                    ? 'bg-gradient-to-br from-orange-600 to-red-700 scale-110 ring-4 ring-orange-200' 
                    : 'bg-gradient-to-br from-orange-500 to-red-600'
                ]"
              >
                #
              </div>
              <h2 
                :class="[
                  'text-2xl font-bold transition-colors duration-300',
                  selectedLetter === '#' ? 'text-orange-600' : 'text-gray-800'
                ]"
              >
                Numbers & Symbols - Terms
              </h2>
            </div>
            
            <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 gap-4">
              <div
                v-for="term in getNonAlphabeticTerms()"
                :key="term.id"
                class="group bg-white border-2 border-gray-200 rounded-xl p-6 hover:border-orange-300 hover:shadow-lg transition-all duration-300 cursor-pointer"
                @click="showTermDetail(term)"
              >
                <div class="flex items-start justify-between mb-3">
                  <h3 class="text-lg font-bold text-gray-900 group-hover:text-orange-600 transition-colors">
                    {{ term.name }}
                  </h3>
                  <div class="flex items-center space-x-2">
                    <button
                      @click.stop="confirmDelete(term)"
                      class="delete-button opacity-0 group-hover:opacity-100 transition-opacity duration-200 p-1 rounded-full hover:bg-red-100 text-red-500 hover:text-red-700"
                      title="Delete term"
                    >
                      <Icon name="trash-2" class="h-4 w-4" />
                    </button>
                    <Icon name="external-link" class="h-4 w-4 text-gray-400 group-hover:text-orange-500 transition-colors" />
                  </div>
                </div>
                <p class="text-gray-600 text-sm line-clamp-3 leading-relaxed">
                  {{ term.description }}
                </p>
                <div class="mt-4 pt-3 border-t border-gray-100">
                  <div class="flex items-center justify-between text-xs text-gray-500">
                    <span>Added: {{ formatDate(term.created_at) }}</span>
                    <span class="bg-orange-100 text-orange-700 px-2 py-1 rounded-full font-medium">
                      Numbers & Symbols
                    </span>
                  </div>
                </div>
              </div>
            </div>
          </div>

          <!-- Alphabetical sections A-Z -->
          <div
            v-for="letter in alphabet"
            :key="letter"
            :id="`letter-${letter}`"
            :class="[
              'space-y-4 transition-all duration-300',
              selectedLetter === letter ? 'active-section' : ''
            ]"
          >
            <div class="flex items-center space-x-4">
              <div 
                :class="[
                  'w-12 h-12 rounded-full flex items-center justify-center text-white font-bold text-xl shadow-lg transition-all duration-300',
                  selectedLetter === letter 
                    ? 'bg-gradient-to-br from-blue-600 to-indigo-700 scale-110 ring-4 ring-blue-200' 
                    : 'bg-gradient-to-br from-blue-500 to-indigo-600'
                ]"
              >
                {{ letter }}
              </div>
              <h2 
                :class="[
                  'text-2xl font-bold transition-colors duration-300',
                  selectedLetter === letter ? 'text-blue-600' : 'text-gray-800'
                ]"
              >
                {{ letter }} - Terms
              </h2>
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
                  <div class="flex items-center space-x-2">
                    <button
                      @click.stop="confirmDelete(term)"
                      class="delete-button opacity-0 group-hover:opacity-100 transition-opacity duration-200 p-1 rounded-full hover:bg-red-100 text-red-500 hover:text-red-700"
                      title="Delete term"
                    >
                      <Icon name="trash-2" class="h-4 w-4" />
                    </button>
                    <Icon name="external-link" class="h-4 w-4 text-gray-400 group-hover:text-blue-500 transition-colors" />
                  </div>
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
                <div class="flex items-center space-x-2">
                  <button
                    @click.stop="confirmDelete(term)"
                    class="delete-button opacity-0 group-hover:opacity-100 transition-opacity duration-200 p-1 rounded-full hover:bg-red-100 text-red-500 hover:text-red-700"
                    title="Delete term"
                  >
                    <Icon name="trash-2" class="h-4 w-4" />
                  </button>
                  <Icon name="external-link" class="h-4 w-4 text-gray-400 group-hover:text-blue-500 transition-colors" />
                </div>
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
          <Icon name="search" class="h-16 w-16 mx-auto text-gray-300 mb-4" />
          <h3 class="text-xl font-medium text-gray-900 mb-2">No terms found</h3>
          <p class="text-gray-500 mb-4">Try searching with different keywords or browse our alphabetical index</p>
          <Button @click="clearSearch" variant="outline">
            <Icon name="arrow-left" class="h-4 w-4 mr-2" />
            Clear Search
          </Button>
        </div>
      </div>

      <!-- Floating Vertical Alphabet Navigation - Desktop -->
      <div v-if="!searchQuery" class="fixed right-6 top-1/2 transform -translate-y-1/2 z-40 hidden lg:block">
        <div class="floating-nav rounded-2xl shadow-2xl border border-gray-200 p-3 space-y-1 max-h-96 overflow-y-auto floating-nav-animation">
          <!-- Non-alphabetic navigation - Moved to top -->
          <div v-if="getNonAlphabeticTerms().length > 0" class="pb-2 border-b border-gray-200">
            <div class="text-center mb-2">
              <div class="w-8 h-8 bg-gradient-to-br from-orange-500 to-red-600 rounded-full flex items-center justify-center text-white font-bold text-sm mx-auto">
                #
              </div>
            </div>
            <button
              @click="scrollToNonAlphabetic"
              :class="[
                'w-8 h-8 rounded-full font-bold text-xs transition-all duration-300 flex items-center justify-center',
                selectedLetter === '#'
                  ? 'bg-orange-600 text-white shadow-lg scale-110 ring-2 ring-orange-300 animate-pulse'
                  : 'bg-gray-100 text-gray-600 hover:bg-orange-100 hover:text-orange-700 hover:scale-105'
              ]"
              title="Go to Numbers & Symbols section"
            >
              #
            </button>
          </div>
          
          <div class="text-center mb-2">
            <div class="w-8 h-8 bg-gradient-to-br from-blue-500 to-indigo-600 rounded-full flex items-center justify-center text-white font-bold text-sm mx-auto">
              A-Z
            </div>
          </div>
          <button
            v-for="letter in alphabet"
            :key="letter"
            @click="scrollToLetter(letter)"
            :class="[
              'w-8 h-8 rounded-full font-bold text-xs transition-all duration-300 flex items-center justify-center',
              selectedLetter === letter
                ? 'bg-blue-600 text-white shadow-lg scale-110 ring-2 ring-blue-300 animate-pulse'
                : 'bg-gray-100 text-gray-600 hover:bg-blue-100 hover:text-blue-700 hover:scale-105'
            ]"
            :title="`Go to ${letter} section`"
          >
            {{ letter }}
          </button>
        </div>
      </div>

      <!-- Floating Vertical Alphabet Navigation - Mobile/Tablet -->
      <div v-if="!searchQuery" class="fixed bottom-20 left-1/2 transform -translate-x-1/2 z-40 lg:hidden">
        <div class="floating-nav rounded-2xl shadow-2xl border border-gray-200 p-2">
          <div class="flex space-x-1 overflow-x-auto max-w-xs mobile-nav-scroll">
            <!-- Non-alphabetic navigation for mobile - Moved to start -->
            <button
              v-if="getNonAlphabeticTerms().length > 0"
              @click="scrollToNonAlphabetic"
              :class="[
                'w-8 h-8 rounded-full font-bold text-xs transition-all duration-300 flex items-center justify-center flex-shrink-0',
                selectedLetter === '#'
                  ? 'bg-orange-600 text-white shadow-lg scale-110 ring-2 ring-orange-300 animate-pulse'
                  : 'bg-gray-100 text-gray-600 hover:bg-orange-100 hover:text-orange-700 hover:scale-105'
              ]"
              title="Go to Numbers & Symbols section"
            >
              #
            </button>
            
            <button
              v-for="letter in alphabet"
              :key="letter"
              @click="scrollToLetter(letter)"
              :class="[
                'w-8 h-8 rounded-full font-bold text-xs transition-all duration-300 flex items-center justify-center flex-shrink-0',
                selectedLetter === letter
                  ? 'bg-blue-600 text-white shadow-lg scale-110 ring-2 ring-blue-300 animate-pulse'
                  : 'bg-gray-100 text-gray-600 hover:bg-blue-100 hover:text-blue-700 hover:scale-105'
              ]"
              :title="`Go to ${letter} section`"
            >
              {{ letter }}
            </button>
          </div>
        </div>
      </div>

      <!-- Quick Actions - Hidden from main content -->
      <div class="hidden">
        <!-- This section is hidden but kept for reference -->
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
          <Button 
            @click="confirmDelete(selectedTerm!)" 
            class="bg-red-600 hover:bg-red-700 text-white"
          >
            <Icon name="trash-2" class="h-4 w-4 mr-2" />
            Delete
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

    <!-- Delete Confirmation Modal -->
    <Dialog :open="showDeleteModal" @update:open="showDeleteModal = false">
      <DialogContent class="max-w-md">
        <DialogHeader>
          <DialogTitle class="text-xl font-bold text-gray-900 flex items-center space-x-2">
            <Icon name="alert-triangle" class="h-6 w-6 text-red-500" />
            <span>Delete Term</span>
          </DialogTitle>
          <DialogDescription class="text-gray-600">
            This action cannot be undone. Are you sure you want to delete this term?
          </DialogDescription>
        </DialogHeader>
        
        <div class="space-y-4">
          <div class="bg-red-50 border border-red-200 rounded-lg p-4">
            <h4 class="font-semibold text-red-900 mb-2">Term to be deleted:</h4>
            <p class="text-red-800 font-medium">{{ termToDelete?.name }}</p>
            <p class="text-red-700 text-sm mt-1">{{ termToDelete?.description }}</p>
          </div>
        </div>
        
        <DialogFooter class="flex space-x-2">
          <Button variant="outline" @click="showDeleteModal = false">
            Cancel
          </Button>
          <Button 
            @click="deleteTerm" 
            class="bg-red-600 hover:bg-red-700 text-white"
            :disabled="isDeleting"
          >
            <Icon v-if="isDeleting" name="loader-2" class="h-4 w-4 mr-2 animate-spin" />
            <Icon v-else name="trash-2" class="h-4 w-4 mr-2" />
            {{ isDeleting ? 'Deleting...' : 'Delete Term' }}
          </Button>
        </DialogFooter>
      </DialogContent>
    </Dialog>
    
    <!-- Floating Action Buttons -->
    <div class="fixed bottom-6 right-6 z-50 flex flex-col space-y-3 fab-float">
      <!-- Add New Term FAB -->
      <Link 
        :href="route('terminology.create')"
        class="group relative"
      >
        <div class="flex items-center space-x-3">
          <!-- Tooltip -->
          <div class="absolute right-16 opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none">
            <div class="bg-gray-900 text-white text-sm px-3 py-2 rounded-lg whitespace-nowrap">
              Add New Term
              <div class="absolute right-0 top-1/2 transform translate-x-1 -translate-y-1/2 w-0 h-0 border-l-4 border-l-gray-900 border-t-4 border-t-transparent border-b-4 border-b-transparent"></div>
            </div>
          </div>
          
          <!-- Main FAB -->
          <button
            class="w-14 h-14 rounded-full bg-gradient-to-r from-blue-600 to-indigo-600 text-white shadow-xl hover:shadow-2xl hover:scale-110 focus:outline-none focus:ring-4 focus:ring-blue-300 transition-all duration-300 flex items-center justify-center group-hover:from-blue-700 group-hover:to-indigo-700 fab-hover"
            aria-label="Add new term"
            type="button"
          >
            <Icon name="plus" class="h-6 w-6" />
          </button>
        </div>
      </Link>

      <!-- Refresh Dictionary FAB -->
      <Link 
        :href="route('terminology.index')"
        class="group relative"
      >
        <div class="flex items-center space-x-3">
          <!-- Tooltip -->
          <div class="absolute right-16 opacity-0 group-hover:opacity-100 transition-opacity duration-300 pointer-events-none">
            <div class="bg-gray-900 text-white text-sm px-3 py-2 rounded-lg whitespace-nowrap">
              Refresh Dictionary
              <div class="absolute right-0 top-1/2 transform translate-x-1 -translate-y-1/2 w-0 h-0 border-l-4 border-l-gray-900 border-t-4 border-t-transparent border-b-4 border-b-transparent"></div>
            </div>
          </div>
          
          <!-- Main FAB -->
          <button
            class="w-12 h-12 rounded-full bg-white text-gray-600 shadow-lg hover:shadow-xl hover:scale-110 focus:outline-none focus:ring-4 focus:ring-gray-300 transition-all duration-300 flex items-center justify-center border-2 border-gray-200 hover:border-gray-300"
            aria-label="Refresh dictionary"
            type="button"
          >
            <Icon name="rotate-ccw" class="h-5 w-5" />
          </button>
        </div>
      </Link>

      <!-- Scroll To Top FAB -->
      <button
        @click="scrollToTop"
        class="w-12 h-12 rounded-full bg-gray-600 text-white shadow-lg hover:bg-gray-700 hover:scale-110 focus:outline-none focus:ring-4 focus:ring-gray-300 transition-all duration-300 flex items-center justify-center"
        aria-label="Scroll to top"
        type="button"
      >
        <Icon name="arrow-up" class="h-5 w-5" />
      </button>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Link, router } from '@inertiajs/vue3'
import { ref, computed, onMounted, onUnmounted } from 'vue'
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
  terminologies: Terminology[]
  filters: {
    search: string
  }
}

const props = defineProps<Props>()

// Reactive state
const searchQuery = ref('')
const selectedLetter = ref('')
const showModal = ref(false)
const selectedTerm = ref<Terminology | null>(null)
const isLoading = ref(false)
const isScrolling = ref(false)
const showDeleteModal = ref(false)
const termToDelete = ref<Terminology | null>(null)
const isDeleting = ref(false)

// Alphabet for navigation
const alphabet = 'ABCDEFGHIJKLMNOPQRSTUVWXYZ'.split('')


// Computed properties
const filteredTerminologies = computed(() => {
  if (!searchQuery.value.trim()) {
    return props.terminologies
  }
  
  const query = searchQuery.value.toLowerCase()
  return props.terminologies.filter(term => 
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
  isScrolling.value = true
  const element = document.getElementById(`letter-${letter}`)
  if (element) {
    element.scrollIntoView({ behavior: 'smooth', block: 'start' })
    // Reset scrolling flag after animation
    setTimeout(() => {
      isScrolling.value = false
    }, 1000)
  }
}

const scrollToNonAlphabetic = () => {
  selectedLetter.value = '#'
  isScrolling.value = true
  const element = document.getElementById('non-alphabetic-section')
  if (element) {
    element.scrollIntoView({ behavior: 'smooth', block: 'start' })
    // Reset scrolling flag after animation
    setTimeout(() => {
      isScrolling.value = false
    }, 1000)
  }
}

const getTermsByLetter = (letter: string) => {
  return props.terminologies.filter(term => 
    term.name.toUpperCase().startsWith(letter)
  )
}

const getNonAlphabeticTerms = () => {
  return props.terminologies.filter(term => {
    const firstChar = term.name.charAt(0).toUpperCase()
    // Check if first character is not a letter (A-Z)
    return !/[A-Z]/.test(firstChar)
  })
}


const showTermDetail = (term: Terminology) => {
  selectedTerm.value = term
  showModal.value = true
}

const clearSearch = () => {
  searchQuery.value = ''
  selectedLetter.value = ''
}


const confirmDelete = (term: Terminology) => {
  termToDelete.value = term
  showDeleteModal.value = true
}

const deleteTerm = async () => {
  if (!termToDelete.value) return
  
  isDeleting.value = true
  
  try {
    await router.delete(route('terminology.destroy', termToDelete.value.id), {
      onSuccess: (page) => {
        showDeleteModal.value = false
        termToDelete.value = null
        showModal.value = false // Close term detail modal if open
        // Success message will be shown via Laravel flash message
      },
      onError: (errors) => {
        console.error('Delete failed:', errors)
        alert('Failed to delete term. Please try again.')
      }
    })
  } catch (error) {
    console.error('Delete error:', error)
    alert('An error occurred while deleting the term.')
  } finally {
    isDeleting.value = false
  }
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

// Function to detect which letter section is currently in view
const detectActiveSection = () => {
  if (isScrolling.value || searchQuery.value) return
  
  const sections = alphabet.map(letter => {
    const element = document.getElementById(`letter-${letter}`)
    if (!element) return null
    
    const rect = element.getBoundingClientRect()
    const viewportHeight = window.innerHeight
    const threshold = viewportHeight * 0.3
    
    // Check if section is in the top 30% of viewport
    const isVisible = rect.top <= threshold && rect.bottom >= threshold
    const distanceFromTop = Math.abs(rect.top)
    
    return { letter, element, rect, isVisible, distanceFromTop }
  }).filter((section): section is NonNullable<typeof section> => section !== null)
  
  // Find the section that is most visible or closest to top
  const visibleSections = sections.filter(section => section.isVisible)
  
  if (visibleSections.length > 0) {
    // Get the section closest to the top of the viewport
    const closestSection = visibleSections.reduce((closest, current) => {
      return current.distanceFromTop < closest.distanceFromTop ? current : closest
    })
    
    if (closestSection && closestSection.letter !== selectedLetter.value) {
      selectedLetter.value = closestSection.letter
    }
  } else {
    // If no sections are in the threshold, find the closest one
    const closestSection = sections.reduce((closest, current) => {
      return current.distanceFromTop < closest.distanceFromTop ? current : closest
    })
    
    if (closestSection && closestSection.letter !== selectedLetter.value) {
      selectedLetter.value = closestSection.letter
    }
  }
}

// Throttled scroll handler
let scrollTimeout: number | null = null
const handleScroll = () => {
  if (scrollTimeout) {
    clearTimeout(scrollTimeout)
  }
  
  scrollTimeout = setTimeout(() => {
    detectActiveSection()
  }, 100)
}

// Lifecycle
onMounted(() => {
  // Auto-select first letter if no search
  if (props.terminologies.length > 0) {
    const firstTerm = props.terminologies[0]
    const firstLetter = firstTerm.name.toUpperCase().charAt(0)
    selectedLetter.value = firstLetter
  }
  
  // Add scroll event listener
  window.addEventListener('scroll', handleScroll, { passive: true })
  
  // Initial detection
  setTimeout(() => {
    detectActiveSection()
  }, 500)
})

// Cleanup on unmount
onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
  if (scrollTimeout) {
    clearTimeout(scrollTimeout)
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

/* Floating navigation styles */
.floating-nav {
  backdrop-filter: blur(10px);
  background: rgba(255, 255, 255, 0.95);
}

/* Custom scrollbar for floating nav */
.floating-nav::-webkit-scrollbar {
  width: 4px;
}

.floating-nav::-webkit-scrollbar-track {
  background: transparent;
}

.floating-nav::-webkit-scrollbar-thumb {
  background: rgba(59, 130, 246, 0.3);
  border-radius: 2px;
}

.floating-nav::-webkit-scrollbar-thumb:hover {
  background: rgba(59, 130, 246, 0.5);
}

/* Animation for floating nav */
@keyframes float {
  0%, 100% { transform: translateY(0px); }
  50% { transform: translateY(-2px); }
}

.floating-nav-animation {
  animation: float 3s ease-in-out infinite;
}

/* Mobile navigation scrollbar */
.mobile-nav-scroll::-webkit-scrollbar {
  height: 4px;
}

.mobile-nav-scroll::-webkit-scrollbar-track {
  background: transparent;
}

.mobile-nav-scroll::-webkit-scrollbar-thumb {
  background: rgba(59, 130, 246, 0.3);
  border-radius: 2px;
}

/* Smooth scroll behavior */
html {
  scroll-behavior: smooth;
}

/* Active section highlight */
.active-section {
  position: relative;
}

.active-section::before {
  content: '';
  position: absolute;
  left: -20px;
  top: 0;
  bottom: 0;
  width: 4px;
  background: linear-gradient(to bottom, #3b82f6, #1d4ed8);
  border-radius: 2px;
  animation: slideIn 0.3s ease-out;
}

@keyframes slideIn {
  from {
    opacity: 0;
    transform: translateX(-10px);
  }
  to {
    opacity: 1;
    transform: translateX(0);
  }
}

/* Pulse animation for active navigation */
@keyframes activePulse {
  0%, 100% {
    box-shadow: 0 0 0 0 rgba(59, 130, 246, 0.4);
  }
  50% {
    box-shadow: 0 0 0 8px rgba(59, 130, 246, 0.1);
  }
}

/* Floating Action Button animations */
@keyframes fabFloat {
  0%, 100% {
    transform: translateY(0px);
  }
  50% {
    transform: translateY(-2px);
  }
}

.fab-float {
  animation: fabFloat 3s ease-in-out infinite;
}

/* FAB hover effects */
.fab-hover {
  transition: all 0.3s cubic-bezier(0.4, 0, 0.2, 1);
}

.fab-hover:hover {
  transform: translateY(-2px) scale(1.05);
}

/* Tooltip animations */
.tooltip-enter {
  opacity: 0;
  transform: translateX(10px);
}

.tooltip-enter-active {
  transition: all 0.3s ease-out;
}

.tooltip-enter-to {
  opacity: 1;
  transform: translateX(0);
}

/* Delete button animations */
.delete-button {
  transition: all 0.2s ease-in-out;
}

.delete-button:hover {
  transform: scale(1.1);
}

/* Delete confirmation modal animations */
@keyframes shake {
  0%, 100% { transform: translateX(0); }
  25% { transform: translateX(-5px); }
  75% { transform: translateX(5px); }
}

.shake {
  animation: shake 0.5s ease-in-out;
}

/* Loading spinner for delete button */
@keyframes spin {
  from { transform: rotate(0deg); }
  to { transform: rotate(360deg); }
}

.animate-spin {
  animation: spin 1s linear infinite;
}
</style>
