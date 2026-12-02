export default function transactionsPage() {

    return {
        filterOpen: false,
        group: null,
        activePopupId: null,
        px: 0,
        py: 0,
        editing: null,
        adding: false,

        openPop(event, transactionId) {
            this.activePopupId = transactionId;

            if (event.detail === 0) {
                const rect = event.currentTarget.getBoundingClientRect();
                this.px = rect.left + 24;
                this.py = rect.bottom - 12;
                return;
            }

            this.px = event.clientX;
            this.py = event.clientY;
        }
    };
    
}
