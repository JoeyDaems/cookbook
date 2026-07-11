<script setup lang="ts">
import type { HTMLAttributes } from "vue"
import { cn } from "@/lib/utils"

const props = defineProps<{
  class?: HTMLAttributes["class"]
}>()
</script>

<template>
  <div
    data-slot="card"
    :class="
      cn(
        'bg-card/72 text-card-foreground flex flex-col gap-6 rounded-[1.5rem] border border-border/70 py-6 shadow-[0_24px_70px_-54px_rgba(32,40,31,0.65)] backdrop-blur-sm',
        props.class,
      )
    "
  >
    <slot />
  </div>
</template>
