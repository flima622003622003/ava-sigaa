<script setup>
import { computed } from 'vue';
import { Pagination, PaginationContent, PaginationEllipsis, PaginationItem, PaginationNext, PaginationPrevious } from '@/Components/ui/pagination';
import Select from './Select.vue';

defineOptions({ inheritAttrs: false });
const props = defineProps({ first: Number, rows: Number, totalRecords: Number, rowsPerPageOptions: Array, rotulo: String });
const emit = defineEmits(['page']);
const pagina = computed(() => Math.floor(props.first / props.rows) + 1);
const ir = (p, rows = props.rows) => emit('page', { page: p - 1, first: (p - 1) * rows, rows });
</script>

<template>
    <div class="flex flex-wrap items-center gap-2">
        <Pagination v-slot="{ page }" :page="pagina" :items-per-page="rows" :total="totalRecords" :sibling-count="1" :aria-label="rotulo" class="mx-0 w-auto" @update:page="(p) => ir(p)">
            <PaginationContent v-slot="{ items }">
                <PaginationPrevious size="sm" aria-label="Página anterior" />
                <template v-for="(i, n) in items" :key="n">
                    <PaginationItem v-if="i.type === 'page'" :value="i.value" size="icon-sm" :is-active="i.value === page" :aria-label="`Página ${i.value}`">{{ i.value }}</PaginationItem>
                    <PaginationEllipsis v-else :index="n" />
                </template>
                <PaginationNext size="sm" aria-label="Próxima página" />
            </PaginationContent>
        </Pagination>
        <Select :model-value="rows" :options="rowsPerPageOptions" size="small" aria-label="Itens por página" @update:model-value="(r) => ir(1, r)" />
    </div>
</template>
