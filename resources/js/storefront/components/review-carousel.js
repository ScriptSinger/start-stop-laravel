import scrollCarousel from './scroll-carousel';

export default () => {
    const carousel = scrollCarousel({items: {0: 1, 740: 2, 1050: 3}});

    return {
        ...carousel,
        source: '',
        range: '',

        selectSource(source) {
            this.source = source;
            this.$nextTick(() => {
                this.$refs.track.scrollLeft = 0;
                this.update();
            });
        },

        update() {
            carousel.update.call(this);
            const track = this.$refs.track;
            const cards = track.querySelectorAll(this.source ? '[data-source="' + this.source + '"]' : '[data-source]');
            if (!cards.length || !track.clientWidth) return;

            const gap = parseFloat(getComputedStyle(track).columnGap) || 0;
            const step = cards[0].getBoundingClientRect().width + gap;
            if (!step) return;

            const start = Math.round(track.scrollLeft / step) + 1;
            const end = Math.min(cards.length, start - 1 + Math.round((track.clientWidth + gap) / step));
            this.range = (start === end ? start : start + '–' + end) + ' из ' + cards.length;
        },
    };
};
