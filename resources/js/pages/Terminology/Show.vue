<template>
  <AppLayout title="Term Details">
    <div class="space-y-6 p-5">
      <!-- Header -->
      <div class="flex flex-col space-y-4 sm:flex-row sm:items-center sm:justify-between sm:space-y-0">
        <div>
          <h1 class="text-2xl font-bold">{{ terminology.name }}</h1>
          <p class="text-muted-foreground">Terminology details and information</p>
        </div>
        <div class="flex items-center space-x-3">
          <Button v-if="canManageContent()" variant="outline" as-child>
            <Link :href="route('terminology.edit', terminology.id)">
              <Icon name="edit" class="h-4 w-4 mr-2" />
              Edit Term
            </Link>
          </Button>
          <Button variant="outline" as-child>
            <Link :href="route('terminology.index')">
              <Icon name="arrow-left" class="h-4 w-4 mr-2" />
              Back to Dictionary
            </Link>
          </Button>
        </div>
      </div>

      <!-- Term Information -->
      <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <!-- Main Content -->
        <div class="lg:col-span-2 space-y-6">
          <!-- Term Description -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center space-x-2">
                <Icon name="book-open" class="h-5 w-5 text-blue-600" />
                <span>Description</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="prose max-w-none">
                <p class="text-gray-700 leading-relaxed">{{ terminology.description }}</p>
              </div>
            </CardContent>
          </Card>

          <!-- Related Terms (Future Feature) -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center space-x-2">
                <Icon name="link" class="h-5 w-5 text-green-600" />
                <span>Related Terms</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="text-center py-8">
                <Icon name="link" class="h-12 w-12 mx-auto text-gray-300 mb-4" />
                <p class="text-gray-500">Related terms feature coming soon</p>
                <p class="text-sm text-gray-400">This will show terms that are semantically related</p>
              </div>
            </CardContent>
          </Card>
        </div>

        <!-- Sidebar -->
        <div class="space-y-6">
          <!-- Term Details -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center space-x-2">
                <Icon name="info" class="h-5 w-5 text-blue-600" />
                <span>Term Details</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-4">
                <div>
                  <span class="text-sm font-medium text-gray-500">Term Name</span>
                  <p class="text-gray-900 font-medium">{{ terminology.name }}</p>
                </div>
                <div>
                  <span class="text-sm font-medium text-gray-500">Created</span>
                  <p class="text-gray-900">{{ formatDate(terminology.created_at) }}</p>
                </div>
                <div>
                  <span class="text-sm font-medium text-gray-500">Last Updated</span>
                  <p class="text-gray-900">{{ formatDate(terminology.updated_at) }}</p>
                </div>
                <div>
                  <span class="text-sm font-medium text-gray-500">Term ID</span>
                  <p class="text-gray-900 font-mono text-sm">{{ terminology.id }}</p>
                </div>
              </div>
            </CardContent>
          </Card>

          <!-- Quick Actions -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center space-x-2">
                <Icon name="zap" class="h-5 w-5 text-yellow-600" />
                <span>Quick Actions</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="space-y-3">
                <Button v-if="canManageContent()" variant="outline" class="w-full justify-start" as-child>
                  <Link :href="route('terminology.edit', terminology.id)">
                    <Icon name="edit" class="h-4 w-4 mr-2" />
                    Edit Term
                  </Link>
                </Button>
                <Button variant="outline" class="w-full justify-start" as-child>
                  <Link :href="route('terminology.index')">
                    <Icon name="list" class="h-4 w-4 mr-2" />
                    View All Terms
                  </Link>
                </Button>
                <Button v-if="canManageContent()" variant="outline" class="w-full justify-start" as-child>
                  <Link :href="route('terminology.create')">
                    <Icon name="plus" class="h-4 w-4 mr-2" />
                    Add New Term
                  </Link>
                </Button>
              </div>
            </CardContent>
          </Card>

          <!-- Usage Statistics (Future Feature) -->
          <Card>
            <CardHeader>
              <CardTitle class="flex items-center space-x-2">
                <Icon name="bar-chart-3" class="h-5 w-5 text-purple-600" />
                <span>Usage Statistics</span>
              </CardTitle>
            </CardHeader>
            <CardContent>
              <div class="text-center py-6">
                <Icon name="bar-chart-3" class="h-10 w-10 mx-auto text-gray-300 mb-3" />
                <p class="text-gray-500 text-sm">Statistics coming soon</p>
              </div>
            </CardContent>
          </Card>
        </div>
      </div>

      <!-- Navigation Footer -->
      <div class="flex items-center justify-between pt-6 border-t border-gray-200">
        <div class="flex items-center space-x-2 text-sm text-gray-500">
          <Icon name="book-open" class="h-4 w-4" />
          <span>Part of the Terminology Dictionary</span>
        </div>
        <div class="flex items-center space-x-3">
          <Button variant="ghost" size="sm" as-child>
            <Link :href="route('terminology.index')">
              <Icon name="arrow-left" class="h-4 w-4 mr-1" />
              Dictionary
            </Link>
          </Button>
          <Button variant="ghost" size="sm" as-child>
            <Link :href="route('terminology.create')">
              <Icon name="plus" class="h-4 w-4 mr-1" />
              Add Term
            </Link>
          </Button>
        </div>
      </div>
    </div>
  </AppLayout>
</template>

<script setup lang="ts">
import { Link } from '@inertiajs/vue3'
import AppLayout from '@/layouts/AppLayout.vue'
import Icon from '@/components/Icon.vue'
import Button from '@/components/ui/button/Button.vue'
import Card from '@/components/ui/card/Card.vue'
import CardContent from '@/components/ui/card/CardContent.vue'
import CardHeader from '@/components/ui/card/CardHeader.vue'
import CardTitle from '@/components/ui/card/CardTitle.vue'
import { useRole } from '@/composables/useRole'

interface Terminology {
  id: number
  name: string
  description: string
  created_at: string
  updated_at: string
}

interface Props {
  terminology: Terminology
}

const props = defineProps<Props>()
const { canManageContent } = useRole()

const formatDate = (dateString: string) => {
  const date = new Date(dateString)
  return date.toLocaleDateString('id-ID', {
    day: '2-digit',
    month: '2-digit',
    year: 'numeric',
    hour: '2-digit',
    minute: '2-digit'
  })
}
</script>
