<script setup lang="ts">
/**
 * Shown on every page while using a demo account ("Entrar sem cadastro"),
 * so it is clear that the data is temporary.
 */
import { Link, usePage } from '@inertiajs/vue3';
import { computed } from 'vue';
import { register } from '@/routes';

const page = usePage();
const isDemo = computed(() => page.props.auth.user?.is_demo === true);
</script>

<template>
    <div
        v-if="isDemo"
        class="border-b bg-muted px-4 py-2 text-sm text-muted-foreground"
        role="status"
        data-test="demo-banner"
    >
        Você está numa conta de demonstração. Ela e tudo o que você fizer nela
        são apagados em {{ page.props.demo.lifetimeDays }} dias.
        <Link
            :href="register()"
            class="font-medium text-foreground underline underline-offset-4"
            >Criar uma conta</Link
        >
        para guardar seu histórico.
    </div>
</template>
