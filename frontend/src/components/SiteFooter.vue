<template>
    <footer class="s-footer">
        <div class="s-container s-footer-inner">
            <span>© {{ year }} lucas-detling.com</span>
            <div class="s-footer-links">
                <a href="https://github.com/LuDetling" target="_blank" rel="noopener" aria-label="GitHub">
                    <font-awesome-icon :icon="['fab', 'github']" /> GitHub
                </a>
                <a href="https://www.linkedin.com/in/lucas-detling/" target="_blank" rel="noopener" aria-label="LinkedIn">
                    <font-awesome-icon :icon="['fab', 'linkedin']" /> LinkedIn
                </a>
            </div>
        </div>
    </footer>
</template>

<script setup>
const year = new Date().getFullYear();
</script>

<style scoped lang="scss">
.s-footer {
    margin-top: auto;
    border-top: 1px solid var(--s-border);
    position: relative;
    z-index: 1;
}

.s-footer-inner {
    display: flex;
    flex-wrap: wrap;
    justify-content: space-between;
    align-items: center;
    gap: 16px;
    padding-top: 28px;
    padding-bottom: 28px;
    font-size: 14px;
    color: var(--s-faint);
}

.s-footer-links {
    display: flex;
    gap: 24px;

    a {
        display: inline-flex;
        align-items: center;
        gap: 8px;
        color: var(--s-blue);
        text-decoration: none;
        transition: color .2s;

        &:hover {
            color: var(--s-green);
        }
    }
}
</style>
