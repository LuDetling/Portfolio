<script setup>
import ProjetsTable from "@/components/admin/ProjetsTable.vue";
</script>

<template>
    <main class="site-page">
        <div class="s-container admin-page">
            <header class="admin-head">
                <p class="s-eyebrow">~/admin</p>
                <h1 class="s-h2">Administration</h1>
            </header>

            <!-- Les tags se gèrent depuis le formulaire d'un projet (section « Technologies ») -->
            <ProjetsTable />
        </div>
    </main>
</template>

<style scoped lang="scss">
.admin-page {
    padding-top: 48px;
    padding-bottom: 80px;
}

.admin-head {
    margin-bottom: 32px;
}
</style>
