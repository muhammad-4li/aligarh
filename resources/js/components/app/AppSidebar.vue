<script setup lang="ts">
import { ExternalLink } from '@lucide/vue'
import { computed } from 'vue'
import { RouterLink, useRoute } from 'vue-router'
import Tooltip from '@/components/ui/Tooltip.vue'
import { cn } from '@/lib/cn'
import { visibleNavigation, type NavItem } from '@/router/nav'
import { useAuthStore } from '@/stores/auth'
import AppLogo from './AppLogo.vue'
import BrandMark from './BrandMark.vue'
import PoweredBy from './PoweredBy.vue'

const props = defineProps<{ collapsed?: boolean }>()
const emit = defineEmits<{ navigate: [] }>()

const auth = useAuthStore()
const route = useRoute()
const groups = computed(() => visibleNavigation((rule) => auth.can(rule)))

/** Active on the item's own page and on pages nested under it (e.g. a student's profile under Students). */
function isActive(item: NavItem): boolean {
  if (!item.to || typeof item.to !== 'object' || !('name' in item.to) || !item.to.name) return false
  const name = item.to.name
  return route.meta.navName === name || route.matched.some((record) => record.name === name)
}

const itemClass = (active: boolean) =>
  cn(
    'group relative flex h-9 items-center gap-3 rounded-md px-2.5 text-sm text-sidebar-foreground/90 transition-colors hover:bg-sidebar-active hover:text-white focus-visible:outline-2 focus-visible:outline-offset-[-2px] focus-visible:outline-gold-400',
    active && 'bg-sidebar-active font-medium text-white before:absolute before:inset-y-1.5 before:left-0 before:w-0.5 before:rounded-full before:bg-gold-400',
    props.collapsed && 'justify-center px-0',
  )
</script>

<template>
  <nav aria-label="Main" class="flex h-full flex-col bg-sidebar text-sidebar-foreground">
    <div :class="cn('flex h-16 shrink-0 items-center border-b border-sidebar-border px-4', collapsed && 'justify-center px-0')">
      <AppLogo :src="auth.school?.logo_url" :name="auth.school?.name" :compact="collapsed" />
    </div>

    <div class="min-h-0 flex-1 overflow-y-auto px-3 py-4 [scrollbar-width:thin]">
      <div v-for="group in groups" :key="group.label" class="mb-5 last:mb-0">
        <p v-if="!collapsed" class="mb-1.5 px-2.5 text-[11px] font-semibold tracking-wider text-sidebar-muted uppercase">
          {{ group.label }}
        </p>
        <div v-else class="mx-auto mb-2 h-px w-6 bg-sidebar-border" aria-hidden="true" />
        <ul class="grid gap-0.5">
          <li v-for="item in group.items" :key="group.label + item.label">
            <Tooltip :text="item.label" side="right" :disabled="!collapsed">
              <RouterLink v-if="item.to" :to="item.to" :class="itemClass(isActive(item))" :aria-current="isActive(item) ? 'page' : undefined" @click="emit('navigate')">
                <component :is="item.icon" class="size-4 shrink-0" aria-hidden="true" />
                <span v-if="!collapsed" class="truncate">{{ item.label }}</span>
                <span v-else class="sr-only">{{ item.label }}</span>
              </RouterLink>
              <a v-else :href="item.legacy" :class="itemClass(false)" @click="emit('navigate')">
                <component :is="item.icon" class="size-4 shrink-0" aria-hidden="true" />
                <span v-if="!collapsed" class="flex min-w-0 flex-1 items-center justify-between gap-2">
                  <span class="truncate">{{ item.label }}</span>
                  <ExternalLink class="size-3 shrink-0 opacity-0 transition-opacity group-hover:opacity-60" aria-hidden="true" />
                </span>
                <span class="sr-only">{{ collapsed ? item.label : '' }} (opens the classic screen)</span>
              </a>
            </Tooltip>
          </li>
        </ul>
      </div>
    </div>

    <div :class="cn('shrink-0 border-t border-sidebar-border px-4 py-3', collapsed && 'flex justify-center px-0')">
      <BrandMark v-if="collapsed" variant="on-dark" :spark="false" class="size-5" title="Aligarh, powered by HashManagement" />
      <PoweredBy v-else on-dark />
    </div>
  </nav>
</template>
