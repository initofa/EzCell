<div class="x-toast-stack" aria-live="polite" aria-atomic="true">
    <template x-for="item in toasts" :key="item.id">
        <div class="x-toast" x-text="item.message"></div>
    </template>
</div>
