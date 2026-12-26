<script setup lang="ts">
import { CalendarCheck, GraduationCap, Wallet } from '@lucide/vue'

import { RouterView } from 'vue-router'
</script>

<template>
  <div class="grid min-h-dvh lg:grid-cols-[minmax(0,1fr)_minmax(0,1.1fr)]">
    <section class="relative hidden overflow-hidden bg-brand text-white lg:flex lg:flex-col lg:justify-between lg:p-12">
      <div class="pointer-events-none absolute -top-24 -right-24 size-96 rounded-full bg-gold-500/10 blur-3xl" aria-hidden="true" />
      <div class="pointer-events-none absolute -bottom-32 -left-20 size-96 rounded-full bg-navy-500/20 blur-3xl" aria-hidden="true" />

      <div class="relative flex items-center gap-3">
        <span class="grid size-12 place-items-center overflow-hidden rounded-xl bg-white p-1 ring-1 ring-gold-500/60">
          <img src="/img/aligarh-crest.png" alt="" class="size-full object-contain" />
        </span>
        <span class="text-lg font-semibold tracking-wide">ALIGARH</span>
      </div>

      <div class="relative max-w-md">
        <h2 class="text-3xl leading-tight font-semibold">Run your school's day in one place.</h2>
        <p class="mt-3 text-navy-200">Admissions, attendance, fees and results, with each school's data kept separate and safe.</p>
        <ul class="mt-8 grid gap-4 text-sm text-navy-100">
          <li class="flex items-center gap-3"><CalendarCheck class="size-5 text-gold-400" aria-hidden="true" />Mark attendance in a minute</li>
          <li class="flex items-center gap-3"><Wallet class="size-5 text-gold-400" aria-hidden="true" />Collect fees and print challans</li>
          <li class="flex items-center gap-3"><GraduationCap class="size-5 text-gold-400" aria-hidden="true" />Exams, results and report cards</li>
        </ul>
      </div>

      <p class="relative text-xs text-navy-300">© {{ new Date().getFullYear() }} Aligarh school management</p>
    </section>

    <main class="flex items-center justify-center bg-background px-4 py-10 sm:px-8">
      <div class="w-full max-w-sm">
        <!-- On a phone the side panel is hidden, so the crest goes above the form. -->
        <div class="mb-8 flex items-center gap-3 lg:hidden">
          <img src="/img/aligarh-crest.png" alt="" class="size-12 object-contain" />
          <span class="text-lg font-semibold tracking-wide text-foreground">ALIGARH</span>
        </div>
        <RouterView />
      </div>
    </main>
  </div>
</template>
