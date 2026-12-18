<script setup>
import { RouterView } from 'vue-router'
import SiteHeader from './components/SiteHeader.vue';
import SiteFooter from './components/SiteFooter.vue';
</script>

<template>
  <SiteHeader />

  <div class="content">
    <RouterView />
  </div>

  <SiteFooter />
</template>

<style lang="scss">
.content {
  position: relative;
  z-index: 1;
  flex: 1;
}

/* Pagination (utilisée par l'admin) */
.pagination {
  display: flex;
  justify-content: center;
  gap: .3rem;
  margin-top: 2rem;

  li {
    list-style: none;

    button {
      border: none;
      width: 25px;
      height: 25px;
      display: flex;
      align-items: center;
      justify-content: center;
      border-radius: 5px;
      cursor: pointer;
      transition: .3s;

      &.active,
      &:hover {
        background-color: #71f79f;
        color: #0f172a;
      }
    }
  }
}
</style>
