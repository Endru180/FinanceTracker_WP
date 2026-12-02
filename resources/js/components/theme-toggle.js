export default function themeToggle() {

    return {
        light: document.documentElement.dataset.theme === 'light',

        toggle() {
            this.light = !this.light;
            const theme = this.light ? 'light' : 'dark';
            document.documentElement.dataset.theme = theme;
            try {
                localStorage.setItem('finance-theme', theme);
            } catch {
                
            } 
        }
    };

}
