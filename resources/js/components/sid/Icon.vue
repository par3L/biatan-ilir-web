<script setup lang="ts">
/**
 * renders a lucide icon from a name supplied by the server.
 *
 * the map is explicit rather than a dynamic import so the bundle only carries
 * icons the site actually uses, and an unknown name degrades to a neutral
 * placeholder instead of breaking the page. one outline set, 1.5px stroke
 * (design system §5).
 */
import {
    Archive,
    Baby,
    Building2,
    CircleCheckBig,
    CircleHelp,
    CircleX,
    Clock,
    FileCheck,
    FileHeart,
    Files,
    FileText,
    HandHeart,
    House,
    IdCard,
    Inbox,
    Pencil,
    PenLine,
    Send,
    ShieldCheck,
    Store,
    TriangleAlert,
    Truck,
    Users,
} from '@lucide/vue';
import type { LucideIcon } from '@lucide/vue';
import { computed } from 'vue';

const props = withDefaults(
    defineProps<{
        name: string;
        size?: number;
    }>(),
    { size: 20 },
);

const REGISTRY: Record<string, LucideIcon> = {
    archive: Archive,
    baby: Baby,
    'building-2': Building2,
    'circle-check-big': CircleCheckBig,
    'circle-x': CircleX,
    clock: Clock,
    'file-check': FileCheck,
    'file-heart': FileHeart,
    'file-text': FileText,
    files: Files,
    'hand-heart': HandHeart,
    house: House,
    'id-card': IdCard,
    inbox: Inbox,
    pencil: Pencil,
    'pen-line': PenLine,
    send: Send,
    'shield-check': ShieldCheck,
    store: Store,
    'triangle-alert': TriangleAlert,
    truck: Truck,
    users: Users,
};

const component = computed<LucideIcon>(
    () => REGISTRY[props.name] ?? CircleHelp,
);
</script>

<template>
    <component
        :is="component"
        :size="size"
        :stroke-width="1.5"
        aria-hidden="true"
        focusable="false"
    />
</template>
