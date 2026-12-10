document.addEventListener('alpine:init', () => {
    window.Alpine.data('gallery', (count) => ({
        index: 0,
        count,
        fullscreen: false,
        touchX: null,
        go(i) {
            this.index = (i + this.count) % this.count;
            const thumb = this.$refs.thumbs?.children[this.index];
            thumb?.scrollIntoView({ block: 'nearest', inline: 'center', behavior: 'smooth' });
        },
        next() { this.go(this.index + 1); },
        prev() { this.go(this.index - 1); },
        open() { this.fullscreen = true; document.body.style.overflow = 'hidden'; },
        close() { this.fullscreen = false; document.body.style.overflow = ''; },
        touchStart(e) { this.touchX = e.changedTouches[0].clientX; },
        touchEnd(e) {
            if (this.touchX === null) return;
            const dx = e.changedTouches[0].clientX - this.touchX;
            if (Math.abs(dx) > 40) (dx < 0 ? this.next() : this.prev());
            this.touchX = null;
        },
    }));
});
