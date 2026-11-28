export default function transactionsPage() {
    return {
        filterOpen: false, group: null,
        pop: null, px: 0, py: 0,
        editing: null, adding: false,
        openPop(e, id) {
            const rect = e.currentTarget.getBoundingClientRect();
            const keyboard = e.detail === 0;
            this.pop = id;
            this.px = keyboard ? rect.left + 24 : e.clientX;
            this.py = keyboard ? rect.bottom - 12 : e.clientY;
        }
    };
}
