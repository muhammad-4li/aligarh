<script setup lang="ts">
import { ShieldX } from '@lucide/vue'
import { RouterLink } from 'vue-router'
import EmptyState from '@/components/app/EmptyState.vue'
import { Button, Card } from '@/components/ui'
</script>

<template>
  <Card class="mx-auto mt-10 max-w-xl">
    <EmptyState
      :icon="ShieldX"
      title="You don't have access to this page"
      description="Your role does not include it, or the school has switched this part off. Ask your school's administrator if you need it."
    >
      <Button as-child variant="outline"><RouterLink :to="{ name: 'dashboard' }">Go to the dashboard</RouterLink></Button>
    </EmptyState>
  </Card>
</template>
